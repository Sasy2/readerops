<?php

namespace App\Http\Resources;

use App\Metrics\UsageMetrics;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * The programme's usage over a period (A-29 to A-33).
 *
 * @mixin UsageMetrics
 */
class UsageMetricsResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'period' => [
                'from' => $this->from,
                'to' => $this->to,
                /** `null` for every region. */
                'region_id' => $this->regionId,
            ],
            /** A-29: distributors who screened at least one person. */
            'active_distributors' => [
                /** The 7 days ending on `to`. */
                'last_7_days' => $this->activeLast7Days,
                /** The 30 days ending on `to`. */
                'last_30_days' => $this->activeLast30Days,
                /** Distributor accounts active now, whether or not they have screened. */
                'registered' => $this->registeredDistributors,
            ],
            /** A-30 */
            'screenings' => [
                'total' => $this->screenings,
                /** Screenings per distributor on the days they screened; `null` with no screenings. */
                'per_distributor_per_day' => $this->screeningsPerDistributorPerDay,
                /** Every day of the period, oldest first, with zeros. */
                'by_day' => $this->screeningsByDay,
            ],
            /** A-31 */
            'customers' => [
                /** Different people screened in the period. */
                'unique_screened' => $this->uniqueCustomersScreened,
                /** Customers registered in the period. */
                'registered' => $this->customersRegistered,
            ],
            /** A-32: distributors who screened in the 30 days before the last 30, but not since. */
            'attrition' => [
                /** Active in days 31 to 60 before `to`. */
                'active_before' => $this->activeBefore,
                /** Of those, how many screened no one in the last 30 days. */
                'lost' => $this->lostDistributors,
                /** `lost / active_before`, 0 to 1; `null` when no one was active before. */
                'rate' => $this->attritionRate,
            ],
            /** A-33, D-29: sales in the period. */
            'sales' => [
                'first_pair' => $this->firstPairSales,
                'second_pair' => $this->secondPairSales,
            ],
        ];
    }
}
