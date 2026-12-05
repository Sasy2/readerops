<?php

namespace App\Metrics;

/**
 * The numbers the D-Prize report needs over a period (A-34), as App\Metrics\DPrizeMetricsQuery
 * counts them. Plain counts only: no names, phones or screening results (X-14).
 */
final readonly class DPrizeMetrics
{
    /**
     * @param  array{buy: int, refer: int, blocked: int, no_correction_needed: int, incomplete: int, not_scored: int}  $peopleByOutcome  each person once, by their latest screening in the period
     */
    public function __construct(
        public string $from,
        public string $to,
        public ?int $regionId,
        public int $deliveryPointsOpen,
        public int $deliveryPointsSelling,
        public int $trainedInPeriod,
        public int $trainedToDate,
        public int $attritionJudged,
        public int $attritionStopped,
        public ?float $attritionRate,
        public int $stoppedAfterDays,
        public int $demandActivities,
        public int $demandActivityPeopleReached,
        public int $demandSmsSent,
        public int $demandSmsPeopleReached,
        public int $screenings,
        public int $peopleScreened,
        public array $peopleByOutcome,
        public int $peopleWhoBought,
        public int $firstPairSales,
        public int $secondPairSales,
        public int $referralsMade,
        public int $referralsCompleted,
    ) {}
}
