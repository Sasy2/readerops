<?php

namespace App\Metrics;

/**
 * How the programme is doing over a period (A-29 to A-33), as App\Metrics\UsageMetricsQuery
 * counts it. Plain numbers only: no names, phones or screening results (X-14).
 */
final readonly class UsageMetrics
{
    /**
     * @param  list<array{date: string, screenings: int, distributors: int}>  $screeningsByDay  every day of the period, oldest first, zeros included
     */
    public function __construct(
        public string $from,
        public string $to,
        public ?int $regionId,
        public int $registeredDistributors,
        public int $activeLast7Days,
        public int $activeLast30Days,
        public int $screenings,
        public ?float $screeningsPerDistributorPerDay,
        public array $screeningsByDay,
        public int $uniqueCustomersScreened,
        public int $customersRegistered,
        public int $activeBefore,
        public int $lostDistributors,
        public ?float $attritionRate,
        public int $firstPairSales,
        public int $secondPairSales,
    ) {}
}
