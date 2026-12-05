<?php

namespace App\Http\Resources;

use App\Models\Screening;
use App\Models\ScreeningSymbol;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * One screening in full, for an admin inspecting it (A-36): who did it, for whom, what the
 * phone recorded step by step, what the server decided and what it flagged.
 *
 * @mixin Screening
 */
class AdminScreeningResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'distributor' => [
                'id' => $this->distributor->id,
                'full_name' => $this->distributor->full_name,
            ],
            /**
             * The phone number is never shown here (X-14). Name is `null` once the customer's
             * personal data is deleted (#29).
             */
            'customer' => [
                'id' => $this->customer->id,
                'name' => $this->customer->name,
                /** The age gates and starting power use it (S-21, S-77). */
                'date_of_birth' => $this->customer->date_of_birth->toDateString(),
                'sex' => $this->customer->sex,
            ],
            'protocol_version' => $this->protocol_version,
            /** S-105: the server's outcome; `null` only for screenings stored before server scoring. */
            'outcome' => $this->outcome,
            'outcome_reason' => $this->outcome_reason,
            /** The power the server's fit check confirmed, for a BUY. */
            'fit_power' => $this->fit_power,
            /** S-73: what the phone showed, kept to compare. */
            'provisional_outcome' => $this->provisional_outcome,
            'provisional_reason' => $this->provisional_reason,
            'started_at' => $this->started_at,
            'ended_at' => $this->ended_at,
            /**
             * Step name → when it started (ISO 8601), as the phone recorded it.
             *
             * @var array<string, string>
             */
            'step_times' => $this->step_times,
            'calibration' => $this->calibration,
            'brightness_confirmed' => $this->brightness_confirmed,
            /** Lux; `null` when the phone has no light sensor. */
            'ambient_lux' => $this->ambient_lux,
            'distance_string_confirmed' => $this->distance_string_confirmed,
            'near_string_confirmed' => $this->near_string_confirmed,
            /** @var list<array{question: string, answer: bool}> */
            'red_flag_answers' => $this->red_flag_answers,
            /** @var list<array{power: float, clarity: string|null}> */
            'fit_attempts' => $this->fit_attempts,
            'recommended_power' => $this->recommended_power,
            'chosen_power' => $this->chosen_power,
            /** Every symbol shown, in order. */
            'symbols' => $this->symbols->map(fn (ScreeningSymbol $symbol): array => [
                'sequence' => $symbol->sequence,
                'phase' => $symbol->phase,
                'level_index' => $symbol->level_index,
                'n' => $symbol->n,
                'logmar' => $symbol->logmar,
                'eye' => $symbol->eye,
                'pinhole' => $symbol->pinhole,
                'lens_power' => $symbol->lens_power,
                'shown' => $symbol->shown,
                /** `null` when not seen. */
                'answered' => $symbol->answered,
                'response_ms' => $symbol->response_ms,
                'stroke_device_px' => $symbol->stroke_device_px,
                'shown_at' => $symbol->shown_at,
            ])->all(),
            /** S-108 to S-116: what the integrity checks raised. */
            'quality_flags' => QualityFlagResource::collection($this->qualityFlags),
            /** When the server stored it. */
            'created_at' => $this->created_at,
        ];
    }
}
