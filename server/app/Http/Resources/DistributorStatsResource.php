<?php

namespace App\Http\Resources;

use App\Metrics\DistributorStats;
use App\Metrics\MonthStats;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * A distributor's own numbers for this month and last month (D-32).
 *
 * @mixin DistributorStats
 */
class DistributorStatsResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'this_month' => $this->month($this->thisMonth),
            /** To compare with (#121). */
            'last_month' => $this->month($this->lastMonth),
        ];
    }

    /**
     * @return array{from: string, to: string, screenings: int, sales: int, walk_aways: int, earnings: array{verified_pesewas: int, pending_pesewas: int, total_pesewas: int}}
     */
    private function month(MonthStats $month): array
    {
        return [
            /** First day of the month, `YYYY-MM-DD`. */
            'from' => $month->from,
            /** Last day of the month. */
            'to' => $month->to,
            'screenings' => $month->screenings,
            'sales' => $month->sales,
            /** D-31: customers who left because their power was out of stock. */
            'walk_aways' => $month->walkAways,
            /**
             * X-05, A-49: commission on the month's sales, in whole pesewas. `verified` is
             * earned; `pending` waits for a person to review a quality flag on the sale.
             */
            'earnings' => [
                'verified_pesewas' => $month->verifiedPesewas,
                'pending_pesewas' => $month->pendingPesewas,
                'total_pesewas' => $month->verifiedPesewas + $month->pendingPesewas,
            ],
        ];
    }
}
