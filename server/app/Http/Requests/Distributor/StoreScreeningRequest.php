<?php

namespace App\Http\Requests\Distributor;

use App\Enums\ProtocolStatus;
use App\Enums\ScreeningOutcome;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

/**
 * Body of POST /api/distributor/screenings: one screening exactly as the phone recorded it
 * (S-93). Raw observations only: a correctness value or an outcome is refused, because the
 * server works those out (S-69). Who may call it is decided by the route group
 * (role:distributor); the screening is always stored for the signed-in distributor.
 */
class StoreScreeningRequest extends FormRequest
{
    private const DIRECTIONS = ['up', 'right', 'down', 'left'];

    /**
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        return [
            /** The id the phone gave the screening when it saved it (S-70). */
            'id' => ['required', 'uuid'],
            /** X-06, S-106: the same key on a retry returns the screening already stored. */
            'idempotency_key' => ['required', 'uuid'],
            /** A registered customer, yours or a returning one another distributor registered (D-40). */
            'customer_id' => ['required', 'integer', Rule::exists('customers', 'id')],
            /** A-13: the published protocol version the phone ran, e.g. `1.0.0`. */
            'protocol_version' => [
                'required', 'string',
                Rule::exists('protocol_versions', 'version')->where('status', ProtocolStatus::Published->value),
            ],

            /** S-04: the calibration used; `null` if the phone was not calibrated. */
            'calibration' => ['present', 'nullable', 'array'],
            'calibration.px_per_mm' => ['required_with:calibration', 'numeric', 'gt:0', 'max:1000'],
            'calibration.dpr' => ['required_with:calibration', 'numeric', 'gt:0', 'max:20'],
            'calibration.screen_width' => ['required_with:calibration', 'integer', 'min:1', 'max:20000'],
            'calibration.screen_height' => ['required_with:calibration', 'integer', 'min:1', 'max:20000'],
            'calibration.user_agent' => ['required_with:calibration', 'string', 'max:512'],
            'calibration.calibrated_at' => ['required_with:calibration', 'date'],
            /** S-07: smallest ladder index this device can draw above the render floor. */
            'calibration.smallest_drawable_index' => ['required_with:calibration', 'integer', 'min:0', 'max:255'],

            /** ISO 8601, from the phone's clock. */
            'started_at' => ['required', 'date'],
            /** `null` when the screening stopped before the end. */
            'ended_at' => ['present', 'nullable', 'date', 'after_or_equal:started_at'],
            /** Step name → when it started (ISO 8601), for timing checks (A-11). */
            'step_times' => ['present', 'array', 'max:50'],
            'step_times.*' => ['date'],

            'brightness_confirmed' => ['required', 'boolean'],
            /** Lux from the light sensor; `null` when the phone has none. */
            'ambient_lux' => ['present', 'nullable', 'numeric', 'min:0', 'max:200000'],
            'distance_string_confirmed' => ['required', 'boolean'],
            'near_string_confirmed' => ['required', 'boolean'],

            /** A-10: each red-flag question asked, in order, and the answer. */
            'red_flag_answers' => ['present', 'array', 'max:50'],
            'red_flag_answers.*.question' => ['required', 'string', 'max:255'],
            'red_flag_answers.*.answer' => ['required', 'boolean'],

            /** S-36, S-68: every symbol shown, in order. */
            'symbols' => ['present', 'array', 'max:1000'],
            'symbols.*.sequence' => ['required', 'integer', 'min:1', 'max:65535', 'distinct'],
            'symbols.*.phase' => ['required', 'string', Rule::in(['distance', 'practice', 'near', 'fit'])],
            /**
             * Index into the protocol's ladder (A-69). `null` for a distance symbol: the distance
             * check is one size, not a ladder level (S-36, #210). Required for every other phase.
             */
            'symbols.*.level_index' => [
                'required_unless:symbols.*.phase,distance', 'prohibited_if:symbols.*.phase,distance',
                'nullable', 'integer', 'min:0', 'max:255',
            ],
            /** The level's N-point name, e.g. `N8`. */
            'symbols.*.n' => ['required', 'string', 'max:10'],
            'symbols.*.logmar' => ['required', 'numeric', 'between:-1,3'],
            'symbols.*.eye' => ['sometimes', 'nullable', 'string', Rule::in(['both'])],
            'symbols.*.pinhole' => ['sometimes', 'nullable', 'boolean'],
            /** Dioptres of the trial lens worn, during the fit check. */
            'symbols.*.lens_power' => ['sometimes', 'nullable', 'numeric', 'between:0,20'],
            'symbols.*.shown' => ['required', 'string', Rule::in(self::DIRECTIONS)],
            /** `null` when the symbol was not seen ("I can't see it" or the timeout). */
            'symbols.*.answered' => ['present', 'nullable', 'string', Rule::in(self::DIRECTIONS)],
            'symbols.*.response_ms' => ['required', 'integer', 'min:0', 'max:3600000'],
            'symbols.*.stroke_device_px' => ['required', 'numeric', 'min:0', 'max:9999'],
            'symbols.*.shown_at' => ['required', 'date'],

            /** [{power, clarity}] in the order tried; clarity is `closer`, `at`, `farther` or `null`. */
            'fit_attempts' => ['present', 'array', 'max:50'],
            'fit_attempts.*.power' => ['required', 'numeric', 'between:0,20'],
            'fit_attempts.*.clarity' => ['present', 'nullable', 'string', Rule::in(['closer', 'at', 'farther'])],
            'recommended_power' => ['present', 'nullable', 'numeric', 'between:0,20'],
            'chosen_power' => ['present', 'nullable', 'numeric', 'between:0,20'],

            /** S-73: where the phone's ladder stopped. Kept to compare, never trusted. */
            'ladder' => ['present', 'nullable', 'array', 'required_array_keys:smallest_passed_index,stop_reason'],
            /** `null` when no level was passed. */
            'ladder.smallest_passed_index' => ['nullable', 'integer', 'min:0', 'max:255'],
            'ladder.stop_reason' => ['required_with:ladder', 'string', 'max:32'],
            /** S-73: what the phone showed as "pending check". Kept to compare, never trusted. */
            'provisional' => ['present', 'nullable', 'array'],
            'provisional.outcome' => ['required_with:provisional', Rule::enum(ScreeningOutcome::class)],
            'provisional.reason' => ['required_with:provisional', 'string', 'max:32'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'customer_id.exists' => 'Register the customer first.',
            'protocol_version.exists' => 'Use a published protocol version.',
        ];
    }

    /**
     * S-69: the phone observes, the server decides. An outcome or a correctness value is
     * refused, not silently dropped, so a client that sends one finds out.
     *
     * @return list<callable(Validator): void>
     */
    public function after(): array
    {
        return [function (Validator $validator): void {
            foreach (['outcome', 'outcome_reason'] as $field) {
                if ($this->has($field)) {
                    $validator->errors()->add($field, 'The server decides the outcome; do not send one.');
                }
            }
            foreach ((array) $this->input('symbols', []) as $index => $symbol) {
                foreach (['correct', 'is_correct'] as $field) {
                    if (is_array($symbol) && array_key_exists($field, $symbol)) {
                        $validator->errors()->add("symbols.$index.$field", 'The server works out correctness; send shown and answered only.');
                    }
                }
            }
        }];
    }
}
