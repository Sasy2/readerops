<?php

namespace App\Credit;

use Illuminate\Support\Carbon;

/**
 * A distributor's standing (A-64, A-65): what they owe now, when the next payment is due, and
 * whether it is late.
 */
final readonly class CreditSummary
{
    public function __construct(
        public int $balancePesewas,
        public ?Carbon $nextDueOn,
        public bool $overdue,
    ) {}
}
