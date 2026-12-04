<?php

namespace App\Http\Requests\Distributor;

use App\Enums\ScreeningOutcome;
use App\Models\Screening;
use App\Rules\LensPower;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

/**
 * Body of POST /api/distributor/walk-aways: the power a customer needed that the distributor
 * didn't have (D-31, S-88). The screening must be the signed-in distributor's own, and the
 * server must have scored it a walk-away, never the phone.
 */
class StoreWalkAwayRequest extends FormRequest
{
    /**
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        return [
            /** X-06: the same key on a retry returns the walk-away already stored. */
            'idempotency_key' => ['required', 'uuid'],
            /** A screening you did that the server scored INCOMPLETE `walk_away` (S-88). */
            'screening_id' => ['required', 'uuid', Rule::exists('screenings', 'id')],
            /** The lens power the customer needed, which you didn't have. */
            'lens_power' => ['required', 'numeric', new LensPower],
            /** ISO 8601, from the phone's clock: when the customer left. */
            'recorded_at' => ['required', 'date'],
        ];
    }

    /**
     * S-88, X-01: checks against the stored screening, once the fields themselves are valid.
     *
     * @return list<callable(Validator): void>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if ($validator->errors()->isNotEmpty()) {
                    return;
                }

                $screening = Screening::findOrFail($this->input('screening_id'));
                // X-01: another distributor's screening is refused like one that doesn't fit.
                if ($screening->distributor_id !== $this->user()?->getAuthIdentifier()) {
                    $validator->errors()->add('screening_id', 'Choose a screening you did.');
                } elseif ($screening->outcome !== ScreeningOutcome::Incomplete || $screening->outcome_reason !== 'walk_away') {
                    $validator->errors()->add('screening_id', 'Only a screening the server scored a walk-away can record one.');
                }
            },
        ];
    }
}
