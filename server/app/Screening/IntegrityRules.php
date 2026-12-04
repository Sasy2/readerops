<?php

namespace App\Screening;

use App\Models\ProtocolVersion;

/**
 * The thresholds a stored screening is checked against for integrity flags: the protocol
 * version's (A-11, A-75, A-80, A-82) and config/integrity.php's for the rest. Plain values,
 * so the checks run in unit tests without a database.
 */
final readonly class IntegrityRules
{
    public function __construct(
        public int $minScreeningMs,
        public int $minAnswerMs,
        public float $pxPerMmMin,
        public float $pxPerMmMax,
        public float $minStrokePx,
        public int $luxMin,
        public int $luxMax,
        public int $calibrationMaxAgeDays,
        public int $repeatedPatternMinAnswers,
        public ScoringRules $scoring,
    ) {}

    public static function fromProtocol(ProtocolVersion $protocol): self
    {
        return new self(
            minScreeningMs: $protocol->min_screening_ms,
            minAnswerMs: $protocol->min_answer_ms,
            pxPerMmMin: (float) $protocol->plausible_px_per_mm_min,
            pxPerMmMax: (float) $protocol->plausible_px_per_mm_max,
            minStrokePx: (float) $protocol->min_stroke_px,
            luxMin: (int) config('integrity.lux.min'),
            luxMax: (int) config('integrity.lux.max'),
            calibrationMaxAgeDays: (int) config('integrity.calibration_max_age_days'),
            repeatedPatternMinAnswers: (int) config('integrity.repeated_pattern_min_answers'),
            scoring: ScoringRules::fromProtocol($protocol),
        );
    }
}
