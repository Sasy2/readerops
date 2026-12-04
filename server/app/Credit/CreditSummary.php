<?php

namespace App\Credit;

use Illuminate\Support\Carbon;

/**
 * A distributor's standing (A-64, A-65, D-41, D-42): what they owe now, when the next payment
 * is due, whether it is late, and each charge still unpaid, oldest due first.
 */
final readonly class CreditSummary
{
    public function __construct(
        public int $balancePesewas,
        public ?Carbon $nextDueOn,
        public bool $overdue,
        /** @var list<UnpaidCharge> */
        public array $unpaidCharges,
    ) {}
}
