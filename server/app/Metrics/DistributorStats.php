<?php

namespace App\Metrics;

/**
 * A distributor's own numbers for this month and last month (D-32).
 */
final readonly class DistributorStats
{
    public function __construct(
        public MonthStats $thisMonth,
        public MonthStats $lastMonth,
    ) {}
}
