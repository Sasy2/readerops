<?php

namespace App\Http\Requests\Admin;

use Closure;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

/**
 * Body of POST /api/admin/protocol-versions and PUT /api/admin/protocol-versions/{id}: a
 * whole draft protocol (A-12). Who may call it is decided by the route group (role:admin).
 *
 * The bounds only stop values the screening cannot run with (an index off the ladder, a pass
 * mark above the symbols shown). They do not choose clinical values: those are the admin's
 * and the reviewer's decision (A-68).
 */
class SaveProtocolVersionRequest extends FormRequest
{
    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $lensPower = ['required', 'numeric', 'multiple_of:0.25', 'min:0.25', 'max:6'];
        $logMAR = ['required', 'numeric', 'min:-0.3', 'max:2'];
        $index = ['required', 'integer', 'min:0'];

        return [
            /** Semantic version, e.g. `1.1.0`. Unique across all versions. */
            'version' => [
                'required', 'string', 'max:20', 'regex:/^\d+\.\d+\.\d+$/',
                Rule::unique('protocol_versions', 'version')->ignore($this->route('protocolVersion')),
            ],
            /** A-08: youngest customer screened, in years. Never under 18 (S-21). Q-02 is open. */
            'min_age' => ['required', 'integer', 'min:18', 'max:120'],
            /** A-09: starting lens power by age, rows in age order, ages not overlapping. */
            'age_to_power' => ['required', 'array', 'min:1'],
            'age_to_power.*.from' => ['required', 'integer', 'min:18', 'max:120'],
            'age_to_power.*.to' => ['required', 'integer', 'max:120', 'gte:age_to_power.*.from'],
            /** Dioptres, a multiple of 0.25 within `power_min` to `power_max`. */
            'age_to_power.*.power' => $lensPower,
            /** A-10: the red-flag questions, in the order they are asked. */
            'red_flags' => ['required', 'array', 'min:1'],
            'red_flags.*' => ['required', 'string', 'max:200', 'distinct'],
            /** A-11: a screening completed faster than this many ms is flagged. */
            'min_screening_ms' => ['required', 'integer', 'min:0', 'max:3600000'],
            /** A-69: the levels, largest symbol (highest logMAR) to smallest. */
            'ladder' => ['required', 'array', 'min:2', 'max:30'],
            /** The N-point name, e.g. `N6`. */
            'ladder.*.n' => ['required', 'string', 'max:10', 'distinct'],
            'ladder.*.logmar' => $logMAR,
            /** A-70: symbols shown per level. */
            'symbols_per_level' => ['required', 'integer', 'min:1', 'max:20'],
            /** A-71: correct answers needed to pass a level. */
            'pass_mark' => ['required', 'integer', 'min:1', 'lte:symbols_per_level'],
            /** A-72: a result worse (higher) than this logMAR counts as impaired. */
            'impairment_logmar' => $logMAR,
            /** A-73: test distance, in mm. */
            'near_distance_mm' => ['required', 'integer', 'min:100', 'max:1000'],
            /** ISO 8596: plain white field beyond the symbol, in degrees. */
            'test_field_margin_deg' => ['required', 'numeric', 'min:0', 'max:10'],
            /** A-74: index into `ladder` of the first level shown. */
            'start_level_index' => $index,
            /** A-75: thinnest stroke the screen must draw, in device pixels. Q-41 is open. */
            'min_stroke_px' => ['required', 'numeric', 'min:0.5', 'max:20'],
            /** A-76: distance check distance, in mm. */
            'distance_check_mm' => ['required', 'integer', 'min:1000', 'max:10000'],
            /** A-77: distance check level, in logMAR. */
            'distance_check_logmar' => $logMAR,
            /** A-78: lowest lens power a trial fit may use, in dioptres. */
            'power_min' => $lensPower,
            /** A-78: highest lens power a trial fit may use, in dioptres. */
            'power_max' => [...$lensPower, 'gte:power_min'],
            /** A-79: index into `ladder` the fit must reach (N10). */
            'fit_check_level_index' => $index,
            /** A-80: an answer faster than this many ms is flagged. */
            'min_answer_ms' => ['required', 'integer', 'min:0', 'max:10000'],
            /** A-82: lowest believable calibration, in CSS px per mm. */
            'plausible_px_per_mm_min' => ['required', 'numeric', 'gt:0', 'max:999'],
            /** A-82: highest believable calibration, in CSS px per mm. */
            'plausible_px_per_mm_max' => ['required', 'numeric', 'gt:plausible_px_per_mm_min', 'max:999'],
            /** S-42: index into `ladder` of the practice symbols. */
            'practice_level_index' => $index,
            /** S-42: symbols in the practice round. */
            'practice_symbols' => ['required', 'integer', 'min:1', 'max:20'],
            /** S-44: correct practice answers needed to go on. */
            'practice_pass_mark' => ['required', 'integer', 'min:1', 'lte:practice_symbols'],
        ];
    }

    /**
     * Checks that span several fields, run once every field is valid on its own.
     *
     * @return list<Closure(Validator): void>
     */
    public function after(): array
    {
        return [function (Validator $validator): void {
            if ($validator->errors()->isNotEmpty()) {
                return;
            }

            $this->checkLadderOrder($validator);
            $this->checkLadderIndexes($validator);
            $this->checkAgeRows($validator);
        }];
    }

    /**
     * A-69: each level is smaller (lower logMAR) than the one before.
     */
    private function checkLadderOrder(Validator $validator): void
    {
        $logMARs = array_column($this->input('ladder'), 'logmar');

        foreach (array_slice($logMARs, 1, preserve_keys: true) as $position => $logMAR) {
            if ($logMAR >= $logMARs[$position - 1]) {
                $validator->errors()->add("ladder.$position.logmar", 'Each level must be smaller (lower logMAR) than the one before.');
            }
        }
    }

    private function checkLadderIndexes(Validator $validator): void
    {
        $levels = count($this->input('ladder'));

        foreach (['start_level_index', 'fit_check_level_index', 'practice_level_index'] as $field) {
            if ($this->integer($field) >= $levels) {
                $validator->errors()->add($field, 'This must be a level on the ladder (0 to '.($levels - 1).').');
            }
        }
    }

    /**
     * A-09: rows in age order without overlap, each power inside the allowed range (A-78).
     */
    private function checkAgeRows(Validator $validator): void
    {
        $rows = $this->input('age_to_power');

        foreach ($rows as $position => $row) {
            if ($position > 0 && $row['from'] <= $rows[$position - 1]['to']) {
                $validator->errors()->add("age_to_power.$position.from", 'Age rows must be in order and must not overlap.');
            }

            if ($row['power'] < $this->float('power_min') || $row['power'] > $this->float('power_max')) {
                $validator->errors()->add("age_to_power.$position.power", 'The power must be between power_min and power_max.');
            }
        }
    }
}
