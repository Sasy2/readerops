<?php

namespace App\Screening;

use App\Models\ProtocolVersion;

/**
 * The protocol numbers a screening's final outcome is decided with (A-08 to A-10, A-77 to
 * A-79), copied out of a protocol version so the scoring is plain PHP that unit tests can
 * run without a database.
 */
final readonly class ScoringRules
{
    /**
     * @param  int  $minAge  youngest customer who may be screened (A-08)
     * @param  list<array{from: int, to: int, power: float}>  $ageToPower  starting power by age (A-09)
     * @param  int  $redFlagCount  red-flag questions every customer is asked (A-10)
     * @param  float  $powerMin  lowest trial power a fit may use, dioptres (A-78)
     * @param  float  $powerMax  highest trial power a fit may use, dioptres (A-78)
     * @param  int  $fitCheckLevelIndex  ladder level read through the trial pair (A-79)
     * @param  AcuityRules  $acuity  the ladder, symbols per level and pass mark
     */
    public function __construct(
        public int $minAge,
        public array $ageToPower,
        public int $redFlagCount,
        public float $powerMin,
        public float $powerMax,
        public int $fitCheckLevelIndex,
        public AcuityRules $acuity,
    ) {}

    public static function fromProtocol(ProtocolVersion $protocol): self
    {
        return new self(
            minAge: $protocol->min_age,
            ageToPower: array_map(fn (array $row): array => ['from' => (int) $row['from'], 'to' => (int) $row['to'], 'power' => (float) $row['power']], $protocol->age_to_power),
            redFlagCount: count($protocol->red_flags),
            powerMin: (float) $protocol->power_min,
            powerMax: (float) $protocol->power_max,
            fitCheckLevelIndex: $protocol->fit_check_level_index,
            acuity: AcuityRules::fromProtocol($protocol),
        );
    }

    /**
     * S-77: the starting power for this age, or null when the age is in no row (S-78).
     */
    public function startingPower(int $age): ?float
    {
        foreach ($this->ageToPower as $row) {
            if ($age >= $row['from'] && $age <= $row['to']) {
                return $row['power'];
            }
        }

        return null;
    }
}
