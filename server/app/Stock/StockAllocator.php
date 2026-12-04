<?php

namespace App\Stock;

use App\Enums\AllocationStatus;
use App\Models\Allocation;
use App\Models\AllocationLine;
use App\Models\StoreStock;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Creates allocations (A-19, A-61). An allocation only records what is on its way: no stock
 * moves and no stock_movements row is written until the distributor confirms it (A-21, see
 * AllocationConfirmer).
 */
class StockAllocator
{
    /**
     * Allocate stock to a distributor. Each line may ask for at most the pairs still free in
     * the store: its quantity minus what other pending allocations already promise, so the
     * confirmations that move the stock can never take the store below zero.
     *
     * @param  list<array{lens_power: float|string, quantity: int}>  $lines
     * @param  string  $repaymentDueOn  `Y-m-d`
     * @param  string|null  $createdBy  the admin's Supabase user id
     *
     * @throws ValidationException on `lines.N.quantity` when the store has too few pairs free
     */
    public function allocate(string $distributorId, array $lines, string $repaymentDueOn, ?string $note, ?string $createdBy): Allocation
    {
        return DB::transaction(function () use ($distributorId, $lines, $repaymentDueOn, $note, $createdBy): Allocation {
            $this->ensureStoreHasEnough($lines);

            $allocation = Allocation::create([
                'distributor_id' => $distributorId,
                'repayment_due_on' => $repaymentDueOn,
                'note' => $note,
                'created_by' => $createdBy,
            ]);

            foreach ($lines as $line) {
                $allocation->lines()->create([
                    'lens_power' => $line['lens_power'],
                    'quantity' => $line['quantity'],
                ]);
            }

            return $allocation;
        });
    }

    /**
     * @param  list<array{lens_power: float|string, quantity: int}>  $lines
     *
     * @throws ValidationException
     */
    private function ensureStoreHasEnough(array $lines): void
    {
        $errors = [];

        foreach ($lines as $position => $line) {
            $lensPower = number_format((float) $line['lens_power'], 2, '.', '');

            // Lock the store row so two allocations made at once can't promise the same pairs.
            $inStore = StoreStock::where('lens_power', $lensPower)->lockForUpdate()->value('quantity') ?? 0;
            $promised = (int) AllocationLine::where('lens_power', $lensPower)
                ->whereHas('allocation', fn ($query) => $query->where('status', AllocationStatus::Pending))
                ->sum('quantity');
            $free = max(0, $inStore - $promised);

            if ($line['quantity'] > $free) {
                $errors["lines.$position.quantity"] = "Only $free pairs of this power are free in the store.";
            }
        }

        if ($errors !== []) {
            throw ValidationException::withMessages($errors);
        }
    }
}
