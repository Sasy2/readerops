<?php

namespace App\Stock;

use App\Credit\CreditLedger;
use App\Enums\AllocationStatus;
use App\Models\Allocation;
use App\Models\AllocationLine;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;

/**
 * A distributor confirms what arrived of an allocation (D-23). The only place an allocation
 * becomes confirmed.
 */
class AllocationConfirmer
{
    public function __construct(private StockLedger $stock, private CreditLedger $credit) {}

    /**
     * Confirm an allocation with the pairs that arrived per lens power, in one transaction:
     * set each line's received_quantity, mark it confirmed, move the received pairs from the
     * store to the distributor (A-21) and charge them to the distributor's balance (A-60).
     * If any step fails, nothing is saved.
     *
     * X-06: confirming again with the same quantities returns the allocation and changes
     * nothing, so a retried sync never moves stock or charges twice.
     *
     * @param  list<array{lens_power: float|string, received_quantity: int}>  $lines  one per line of the allocation
     *
     * @throws ValidationException on `lines` / `lines.N.*` when the lines don't match the allocation,
     *                             a line received more than was sent, or the store holds too few pairs;
     *                             on `unit_cost_pesewas` when no unit cost is set yet
     * @throws ConflictHttpException when it was already confirmed with other quantities
     */
    public function confirm(Allocation $allocation, array $lines): Allocation
    {
        return DB::transaction(function () use ($allocation, $lines): Allocation {
            // Re-read under a lock, so two confirmations sent at once move the stock once.
            $allocation = Allocation::whereKey($allocation->getKey())->lockForUpdate()->firstOrFail();
            $allocation->load(['lines', 'distributor']);
            $received = $this->receivedByPower($lines);

            if ($allocation->status === AllocationStatus::Confirmed) {
                return $this->alreadyConfirmed($allocation, $received);
            }

            $this->ensureLinesMatch($allocation, $lines);

            foreach ($allocation->lines as $line) {
                $line->received_quantity = $received[$line->lens_power];
                $line->save();
            }
            $allocation->status = AllocationStatus::Confirmed;
            $allocation->confirmed_at = now();
            $allocation->save();

            // D-23: only the pairs that arrived move; the store keeps the rest.
            $this->stock->moveToDistributor(
                $allocation->distributor_id,
                array_map(fn (array $line): array => ['lens_power' => $line['lens_power'], 'quantity' => $line['received_quantity']], $lines),
                "Allocation {$allocation->id}",
                'lines.%d.received_quantity',
            );
            $this->credit->charge($allocation);

            return $allocation;
        });
    }

    /**
     * X-06: a retry with the same quantities is answered with the stored allocation.
     *
     * @param  array<string, int>  $received
     *
     * @throws ConflictHttpException
     */
    private function alreadyConfirmed(Allocation $allocation, array $received): Allocation
    {
        $stored = $allocation->lines->mapWithKeys(fn (AllocationLine $line): array => [$line->lens_power => $line->received_quantity])->all();
        ksort($stored);
        ksort($received);

        if ($stored !== $received) {
            throw new ConflictHttpException('This allocation was already confirmed with different quantities.');
        }

        return $allocation;
    }

    /**
     * Every line of the allocation is confirmed once, and no line received more than was sent.
     *
     * @param  list<array{lens_power: float|string, received_quantity: int}>  $lines
     *
     * @throws ValidationException
     */
    private function ensureLinesMatch(Allocation $allocation, array $lines): void
    {
        $sent = $allocation->lines->mapWithKeys(fn (AllocationLine $line): array => [$line->lens_power => $line->quantity]);
        $errors = [];

        foreach ($lines as $position => $line) {
            $lensPower = $this->lensPowerKey($line['lens_power']);
            if (! $sent->has($lensPower)) {
                $errors["lines.$position.lens_power"] = 'This lens power is not in the allocation.';
            } elseif ($line['received_quantity'] > $sent[$lensPower]) {
                $errors["lines.$position.received_quantity"] = "Only {$sent[$lensPower]} pairs of this power were sent.";
            }
        }

        $missing = $sent->keys()->diff(array_keys($this->receivedByPower($lines)));
        if ($missing->isNotEmpty()) {
            $errors['lines'] = 'Say how many pairs arrived of every lens power: '.$missing->implode(', ').'.';
        }

        if ($errors !== []) {
            throw ValidationException::withMessages($errors);
        }
    }

    /**
     * @param  list<array{lens_power: float|string, received_quantity: int}>  $lines
     * @return array<string, int> pairs received, keyed by lens power as stored ("2.25")
     */
    private function receivedByPower(array $lines): array
    {
        $received = [];
        foreach ($lines as $line) {
            $received[$this->lensPowerKey($line['lens_power'])] = (int) $line['received_quantity'];
        }

        return $received;
    }

    private function lensPowerKey(float|string $lensPower): string
    {
        return number_format((float) $lensPower, 2, '.', '');
    }
}
