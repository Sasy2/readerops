<?php

namespace App\Screening;

use App\Enums\ScreeningOutcome;
use App\Models\Customer;
use App\Models\ProtocolVersion;
use App\Models\QualityFlag;
use App\Models\Referral;
use App\Models\Screening;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;

/**
 * Stores a screening the phone recorded, exactly once (S-93, S-106, X-06), with the outcome
 * the server decided (S-105). The only place a screening is written; the rows can never
 * change afterwards (S-107).
 */
class ScreeningRecorder
{
    public function __construct(private Scorer $scorer, private IntegrityChecks $integrity) {}

    /**
     * Scores the screening and stores it with its symbols, a referral for a REFER (S-26)
     * and any integrity flags (S-108 to S-116); or returns the one already stored under the same idempotency key. `created` is false
     * for a retry.
     *
     * @param  array<string, mixed>  $payload  the validated StoreScreeningRequest body
     * @param  string  $distributorId  the signed-in distributor, never taken from the body
     * @return array{screening: Screening, created: bool}
     *
     * @throws ConflictHttpException when the key or the id belongs to a different screening
     */
    public function record(array $payload, string $distributorId): array
    {
        $existing = $this->retryOf($payload, $distributorId);
        if ($existing !== null) {
            return ['screening' => $existing, 'created' => false];
        }

        try {
            $screening = DB::transaction(fn (): Screening => $this->store($payload, $distributorId));
        } catch (UniqueConstraintViolationException) {
            // Two copies of the same sync raced past the check above: the other one won.
            $existing = $this->retryOf($payload, $distributorId)
                ?? throw new ConflictHttpException('A different screening already has this id.');

            return ['screening' => $existing, 'created' => false];
        }

        return ['screening' => $screening, 'created' => true];
    }

    /**
     * S-106: the screening already stored under this idempotency key, if any.
     *
     * @param  array<string, mixed>  $payload
     *
     * @throws ConflictHttpException when the key or the id is another distributor's or another screening's
     */
    private function retryOf(array $payload, string $distributorId): ?Screening
    {
        $byKey = Screening::where('idempotency_key', $payload['idempotency_key'])->first();
        if ($byKey !== null) {
            // X-01: never hand one distributor's screening to another, even by a reused key.
            if ($byKey->distributor_id !== $distributorId || $byKey->id !== $payload['id']) {
                throw new ConflictHttpException('This idempotency key belongs to a different screening.');
            }

            return $byKey;
        }

        if (Screening::whereKey($payload['id'])->exists()) {
            throw new ConflictHttpException('A different screening already has this id.');
        }

        return null;
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    private function store(array $payload, string $distributorId): Screening
    {
        // Scored with the protocol the phone ran (A-13) and the customer's date of birth.
        $protocol = ProtocolVersion::where('version', $payload['protocol_version'])->firstOrFail();
        $customer = Customer::findOrFail($payload['customer_id']);
        $rules = IntegrityRules::fromProtocol($protocol);
        $score = $this->scorer->score($payload, $customer->date_of_birth, $rules->scoring);

        $screening = Screening::create([
            'id' => $payload['id'],
            'idempotency_key' => $payload['idempotency_key'],
            'customer_id' => $payload['customer_id'],
            'distributor_id' => $distributorId,
            'protocol_version' => $payload['protocol_version'],
            'calibration' => $payload['calibration'],
            'started_at' => $payload['started_at'],
            'ended_at' => $payload['ended_at'],
            'step_times' => $payload['step_times'],
            'brightness_confirmed' => $payload['brightness_confirmed'],
            'ambient_lux' => $payload['ambient_lux'] === null ? null : (int) round((float) $payload['ambient_lux']),
            'distance_string_confirmed' => $payload['distance_string_confirmed'],
            'near_string_confirmed' => $payload['near_string_confirmed'],
            'red_flag_answers' => $payload['red_flag_answers'],
            'fit_attempts' => $payload['fit_attempts'],
            'recommended_power' => $payload['recommended_power'],
            'chosen_power' => $payload['chosen_power'],
            'provisional_ladder' => $payload['ladder'],
            'provisional_outcome' => $payload['provisional']['outcome'] ?? null,
            'provisional_reason' => $payload['provisional']['reason'] ?? null,
            // S-105: the server's outcome replaces the phone's.
            'outcome' => $score->outcome,
            'outcome_reason' => $score->reason,
            // S-89, S-90: a sale is checked against the power the server confirmed.
            'fit_power' => $score->fitPower,
        ]);

        $screening->symbols()->createMany(array_map(fn (array $symbol): array => [
            'sequence' => $symbol['sequence'],
            'phase' => $symbol['phase'],
            'level_index' => $symbol['level_index'],
            'n' => $symbol['n'],
            'logmar' => $symbol['logmar'],
            'eye' => $symbol['eye'] ?? null,
            'pinhole' => $symbol['pinhole'] ?? null,
            'lens_power' => $symbol['lens_power'] ?? null,
            'shown' => $symbol['shown'],
            'answered' => $symbol['answered'],
            'response_ms' => $symbol['response_ms'],
            'stroke_device_px' => $symbol['stroke_device_px'],
            'shown_at' => $symbol['shown_at'],
        ], $payload['symbols']));

        // S-26: every referred customer is followed up (A-45 to A-47).
        if ($score->outcome === ScreeningOutcome::Refer) {
            Referral::create(['screening_id' => $screening->id, 'customer_id' => $screening->customer_id]);
        }

        // S-108 to S-116: flags for an admin to review. They never change the outcome above.
        foreach ($this->integrity->check($payload, $score, $customer->date_of_birth, $rules) as $flag) {
            QualityFlag::create([
                'distributor_id' => $distributorId,
                'screening_id' => $screening->id,
                'type' => $flag['type'],
                'detail' => $flag['detail'],
            ]);
        }

        return $screening;
    }
}
