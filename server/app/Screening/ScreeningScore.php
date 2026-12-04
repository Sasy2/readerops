<?php

namespace App\Screening;

use App\Enums\ScreeningOutcome;

/**
 * The server's decision on a screening (S-101 to S-105): the outcome, why, and what it was
 * based on.
 */
final readonly class ScreeningScore
{
    /**
     * @param  string  $reason  e.g. `red_flag`, `fit_confirmed`; at most 32 characters
     * @param  AcuityResult|null  $acuity  null when a gate decided before the near ladder
     * @param  float|null  $fitPower  the trial power that gave clear reading, for a BUY
     */
    public function __construct(
        public ScreeningOutcome $outcome,
        public string $reason,
        public ?AcuityResult $acuity = null,
        public ?float $fitPower = null,
    ) {}
}
