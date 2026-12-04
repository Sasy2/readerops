<?php

namespace App\Screening;

use App\Models\ProtocolVersion;

/**
 * The protocol numbers the near acuity ladder is scored with (A-69 to A-75), copied out of a
 * protocol version so the scoring is plain PHP that unit tests can run without a database.
 */
final readonly class AcuityRules
{
    /**
     * @param  list<array{n: string, logmar: float}>  $ladder  largest symbol first (A-69)
     * @param  int  $symbolsPerLevel  symbols shown on each level (A-70)
     * @param  int  $passMark  correct answers needed to pass a level (A-71)
     * @param  float  $impairmentLogmar  worse (higher) than this is impaired (A-72)
     * @param  int  $nearDistanceMm  viewing distance (A-73)
     * @param  float  $minStrokePx  thinnest stroke the screen is trusted to draw, device px (A-75)
     */
    public function __construct(
        public array $ladder,
        public int $symbolsPerLevel,
        public int $passMark,
        public float $impairmentLogmar,
        public int $nearDistanceMm,
        public float $minStrokePx,
    ) {}

    public static function fromProtocol(ProtocolVersion $protocol): self
    {
        return new self(
            ladder: array_map(fn (array $level): array => ['n' => (string) $level['n'], 'logmar' => (float) $level['logmar']], $protocol->ladder),
            symbolsPerLevel: $protocol->symbols_per_level,
            passMark: $protocol->pass_mark,
            impairmentLogmar: (float) $protocol->impairment_logmar,
            nearDistanceMm: $protocol->near_distance_mm,
            minStrokePx: (float) $protocol->min_stroke_px,
        );
    }

    /**
     * S-67: whether a level's stroke would be thinner than the render floor on this screen.
     *
     * S-53: height (mm) = 2 × distance (mm) × tan(angle / 2), angle = 5′ × 10^logMAR
     * S-54, S-58: stroke (device px) = height / 5 × CSS px per mm × devicePixelRatio
     * Same formulas as the phone (apps/distributor/src/screening/optotype.ts).
     */
    public function belowRenderFloor(int $levelIndex, float $pxPerMm, float $dpr): bool
    {
        $angleRadians = deg2rad(5 / 60) * 10 ** $this->ladder[$levelIndex]['logmar'];
        $heightMm = 2 * $this->nearDistanceMm * tan($angleRadians / 2);

        return $heightMm / 5 * $pxPerMm * $dpr < $this->minStrokePx;
    }
}
