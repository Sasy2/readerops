<?php

namespace App\Http\Resources;

use App\Enums\ProfileRole;
use App\Models\ProtocolVersion;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * A protocol version: every number the screening uses, and its review (A-08 to A-14,
 * A-68 to A-83).
 *
 * @mixin ProtocolVersion
 */
class ProtocolVersionResource extends JsonResource
{
    /**
     * @param  bool|null  $isActive  whether this is the active version, when the caller
     *                               already knows; looked up otherwise
     */
    public function __construct(ProtocolVersion $resource, private ?bool $isActive = null)
    {
        parent::__construct($resource);
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            /** Semantic version, e.g. `1.0.0`. Screenings record it. */
            'version' => $this->version,
            /** `draft` (editable) or `published` (never changes again). */
            'status' => $this->status,
            /** A-13: true for the one version screenings run under now. */
            'is_active' => $this->isActive ?? $this->resource->is(ProtocolVersion::active()),
            /** A-08: youngest customer screened, in years. */
            'min_age' => $this->min_age,
            /** A-09: starting lens power (dioptres) by age (years). */
            'age_to_power' => $this->age_to_power,
            /** A-10: the red-flag questions, in order. */
            'red_flags' => $this->red_flags,
            /** A-11: shortest believable screening, in ms. */
            'min_screening_ms' => $this->min_screening_ms,
            /** A-69: levels, largest symbol to smallest. */
            'ladder' => $this->ladder,
            /** A-70 */
            'symbols_per_level' => $this->symbols_per_level,
            /** A-71 */
            'pass_mark' => $this->pass_mark,
            /** A-72: worse (higher) than this logMAR is impaired. */
            'impairment_logmar' => $this->impairment_logmar,
            /** A-73 */
            'near_distance_mm' => $this->near_distance_mm,
            /** ISO 8596 white field beyond the symbol, in degrees. */
            'test_field_margin_deg' => $this->test_field_margin_deg,
            /** A-74: index into `ladder`. */
            'start_level_index' => $this->start_level_index,
            /** A-75: thinnest stroke in device pixels; refuse a device below it. */
            'min_stroke_px' => $this->min_stroke_px,
            /** A-76 */
            'distance_check_mm' => $this->distance_check_mm,
            /** A-77 */
            'distance_check_logmar' => $this->distance_check_logmar,
            /** A-78: lens power range, in dioptres. */
            'power_min' => $this->power_min,
            'power_max' => $this->power_max,
            /** A-79: index into `ladder`. */
            'fit_check_level_index' => $this->fit_check_level_index,
            /** A-80: fastest believable answer, in ms. */
            'min_answer_ms' => $this->min_answer_ms,
            /** A-82: believable calibration range, in CSS px per mm. */
            'plausible_px_per_mm_min' => $this->plausible_px_per_mm_min,
            'plausible_px_per_mm_max' => $this->plausible_px_per_mm_max,
            /** S-42: the practice round. */
            'practice_level_index' => $this->practice_level_index,
            'practice_symbols' => $this->practice_symbols,
            'practice_pass_mark' => $this->practice_pass_mark,
            /** A-68: who reviewed it; `null` for a draft. */
            'reviewer_name' => $this->reviewer_name,
            /** A-68: the review day, `Y-m-d`; `null` for a draft. */
            'reviewed_on' => $this->reviewed_on?->toDateString(),
            /** `null` for a draft. */
            'published_at' => $this->published_at,
            /** Admins only: who published it (Supabase user id). */
            'published_by' => $this->when($request->user()?->role === ProfileRole::Admin, $this->published_by),
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
        ];
    }
}
