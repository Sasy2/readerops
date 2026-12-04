<?php

namespace App\Credit;

use App\Models\CreditEntry;

/**
 * A charge not yet fully paid off (D-42): the charge itself, what is still owed on it after
 * payments have cleared older charges first, and whether its due date has passed.
 */
final readonly class UnpaidCharge
{
    public function __construct(
        public CreditEntry $charge,
        public int $remainingPesewas,
        public bool $overdue,
    ) {}
}
