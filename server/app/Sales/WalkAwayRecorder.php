<?php

namespace App\Sales;

use App\Models\Screening;
use App\Models\WalkAway;
use Illuminate\Database\UniqueConstraintViolationException;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;

/**
 * Stores a walk-away exactly once (X-06). The screening itself is checked by StoreWalkAwayRequest.
 */
class WalkAwayRecorder
{
    /**
     * Records the walk-away, or returns the one already stored under the same idempotency key.
     * `created` is false for a retry.
     *
     * @param  array{idempotency_key: string, screening_id: string, lens_power: float|int|string, recorded_at: string}  $payload  the validated StoreWalkAwayRequest body
     * @param  string  $distributorId  the signed-in distributor, never taken from the body
     * @return array{walkAway: WalkAway, created: bool}
     *
     * @throws ConflictHttpException when the key belongs to another walk-away, or the screening already has one
     */
    public function record(array $payload, string $distributorId): array
    {
        $existing = $this->retryOf($payload, $distributorId);
        if ($existing !== null) {
            return ['walkAway' => $existing, 'created' => false];
        }

        // One walk-away per screening.
        if (WalkAway::where('screening_id', $payload['screening_id'])->exists()) {
            throw new ConflictHttpException('This screening already has a walk-away.');
        }

        $screening = Screening::findOrFail($payload['screening_id']);
        try {
            $walkAway = WalkAway::create([
                'idempotency_key' => $payload['idempotency_key'],
                'screening_id' => $screening->id,
                'customer_id' => $screening->customer_id,
                'distributor_id' => $distributorId,
                'lens_power' => $payload['lens_power'],
                'recorded_at' => $payload['recorded_at'],
            ]);
        } catch (UniqueConstraintViolationException) {
            // Two copies of the same sync raced past the checks above: the other one won.
            $existing = $this->retryOf($payload, $distributorId)
                ?? throw new ConflictHttpException('This screening already has a walk-away.');

            return ['walkAway' => $existing, 'created' => false];
        }

        return ['walkAway' => $walkAway, 'created' => true];
    }

    /**
     * X-06: the walk-away already stored under this idempotency key, if any.
     *
     * @param  array{idempotency_key: string, screening_id: string}  $payload
     *
     * @throws ConflictHttpException when the key is another distributor's or another screening's
     */
    private function retryOf(array $payload, string $distributorId): ?WalkAway
    {
        $byKey = WalkAway::where('idempotency_key', $payload['idempotency_key'])->first();
        if ($byKey !== null && ($byKey->distributor_id !== $distributorId || $byKey->screening_id !== $payload['screening_id'])) {
            // X-01: never hand one distributor's record to another, even by a reused key.
            throw new ConflictHttpException('This idempotency key belongs to a different walk-away.');
        }

        return $byKey;
    }
}
