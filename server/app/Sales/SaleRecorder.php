<?php

namespace App\Sales;

use App\Enums\CommissionKind;
use App\Enums\CommissionStatus;
use App\Enums\QualityFlagType;
use App\Models\Customer;
use App\Models\PriceSetting;
use App\Models\QualityFlag;
use App\Models\Sale;
use App\Models\Screening;
use App\Stock\StockLedger;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;

/**
 * Stores a sale exactly once (X-06) and takes the pair from the distributor's stock in the
 * same transaction (D-28), so a sale never exists without the stock movement behind it.
 * The screening itself is checked by StoreSaleRequest.
 */
class SaleRecorder
{
    public function __construct(private StockLedger $ledger) {}

    /**
     * Records the sale, or returns the one already stored under the same idempotency key.
     * `created` is false for a retry.
     *
     * @param  array{idempotency_key: string, screening_id: string, sold_power: float|int|string, payment_method: string, sold_at: string}  $payload  the validated StoreSaleRequest body
     * @param  string  $distributorId  the signed-in distributor, never taken from the body
     * @return array{sale: Sale, created: bool}
     *
     * @throws ConflictHttpException when the key belongs to another sale, the screening already has one, or no commission rate is set
     * @throws ValidationException on `sold_power` when the distributor holds none of that power
     */
    public function record(array $payload, string $distributorId): array
    {
        $existing = $this->retryOf($payload, $distributorId);
        if ($existing !== null) {
            return ['sale' => $existing, 'created' => false];
        }

        try {
            $sale = DB::transaction(fn (): Sale => $this->store($payload, $distributorId));
        } catch (UniqueConstraintViolationException) {
            // Two copies of the same sync raced past the check above: the other one won.
            $existing = $this->retryOf($payload, $distributorId)
                ?? throw new ConflictHttpException('This screening already has a sale.');

            return ['sale' => $existing, 'created' => false];
        }

        return ['sale' => $sale, 'created' => true];
    }

    /**
     * X-06: the sale already stored under this idempotency key, if any.
     *
     * @param  array{idempotency_key: string, screening_id: string}  $payload
     *
     * @throws ConflictHttpException when the key is another distributor's or another screening's
     */
    private function retryOf(array $payload, string $distributorId): ?Sale
    {
        $byKey = Sale::where('idempotency_key', $payload['idempotency_key'])->first();
        if ($byKey !== null && ($byKey->distributor_id !== $distributorId || $byKey->screening_id !== $payload['screening_id'])) {
            // X-01: never hand one distributor's sale to another, even by a reused key.
            throw new ConflictHttpException('This idempotency key belongs to a different sale.');
        }

        return $byKey;
    }

    /**
     * @param  array{idempotency_key: string, screening_id: string, sold_power: float|int|string, payment_method: string, sold_at: string}  $payload
     */
    private function store(array $payload, string $distributorId): Sale
    {
        $screening = Screening::findOrFail($payload['screening_id']);
        // D-29: lock the customer so two sales to them at once can't both count as the first.
        Customer::whereKey($screening->customer_id)->lockForUpdate()->firstOrFail();
        // S-90: one sale per screening.
        if (Sale::where('screening_id', $screening->id)->exists()) {
            throw new ConflictHttpException('This screening already has a sale.');
        }

        $sale = new Sale([
            'idempotency_key' => $payload['idempotency_key'],
            'screening_id' => $screening->id,
            'customer_id' => $screening->customer_id,
            'distributor_id' => $distributorId,
            'recommended_power' => $screening->fit_power,
            'sold_power' => $payload['sold_power'],
            'payment_method' => $payload['payment_method'],
            'sold_at' => $payload['sold_at'],
            // D-29, A-33: any earlier sale to this customer, by any distributor (D-40).
            'second_pair' => Sale::where('customer_id', $screening->customer_id)->exists(),
        ]);
        // X-05: commission uses the rates in force now; with none set, nothing can be earned.
        $rates = PriceSetting::current();
        $commission = $sale->second_pair ? $rates->second_pair_commission_pesewas : $rates->sale_commission_pesewas;
        if ($commission === null) {
            throw new ConflictHttpException('Commission rates are not set yet. Ask an admin to set them.');
        }
        $sale->id = $sale->newUniqueId();
        $sale->stock_movement_id = $this->ledger->sell($distributorId, $payload['sold_power'], "sale {$sale->id}")->id;
        $sale->save();

        // S-89: a power other than the one the fit confirmed is allowed, for a person to review.
        if (abs((float) $sale->sold_power - (float) $sale->recommended_power) > 0.001) {
            QualityFlag::create([
                'distributor_id' => $distributorId,
                'screening_id' => $screening->id,
                'type' => QualityFlagType::PowerMismatch,
                'detail' => ['sold_power' => (float) $sale->sold_power, 'fit_power' => (float) $sale->recommended_power],
            ]);
        }

        $this->createCommissionLine($sale, $commission);

        return $sale;
    }

    /**
     * X-05, A-49: the commission for the sale just stored, for the distributor who made it. It
     * is verified at once, unless the sale or its screening raised a quality flag: then it
     * stays pending until a person has looked (S-108 to S-116).
     */
    private function createCommissionLine(Sale $sale, int $amountPesewas): void
    {
        $flagged = QualityFlag::where('screening_id', $sale->screening_id)->exists();

        $sale->commissionLine()->create([
            'distributor_id' => $sale->distributor_id,
            'kind' => $sale->second_pair ? CommissionKind::SecondPair : CommissionKind::Sale,
            'amount_pesewas' => $amountPesewas,
            'status' => $flagged ? CommissionStatus::Pending : CommissionStatus::Verified,
            'verified_at' => $flagged ? null : now(),
        ]);
    }
}
