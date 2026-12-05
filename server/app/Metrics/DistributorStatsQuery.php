<?php

namespace App\Metrics;

use App\Enums\CommissionStatus;
use App\Models\CommissionLine;
use App\Models\Sale;
use App\Models\Screening;
use App\Models\WalkAway;
use Carbon\CarbonImmutable;

/**
 * D-32: a distributor's own screenings, sales, walk-aways and earnings for a calendar month,
 * counted in Ghana time (UTC). Each record counts in the month it happened on the phone: a
 * screening when it started, a sale and its commission when it was sold, a walk-away when
 * it was recorded, so a record synced late still counts in the right month.
 */
class DistributorStatsQuery
{
    /**
     * @param  string  $distributorId  the signed-in distributor; only their own records count
     * @param  CarbonImmutable  $month  any day in the month
     */
    public function month(string $distributorId, CarbonImmutable $month): MonthStats
    {
        $from = $month->startOfMonth();
        $to = $month->endOfMonth();
        $between = [$from, $to];

        $commission = CommissionLine::where('commission_lines.distributor_id', $distributorId)
            ->join('sales', 'sales.id', '=', 'commission_lines.sale_id')
            ->whereBetween('sales.sold_at', $between)
            ->selectRaw('commission_lines.status, sum(commission_lines.amount_pesewas) as total')
            ->groupBy('commission_lines.status')
            ->pluck('total', 'status');

        return new MonthStats(
            from: $from->toDateString(),
            to: $to->toDateString(),
            screenings: Screening::where('distributor_id', $distributorId)->whereBetween('started_at', $between)->count(),
            sales: Sale::where('distributor_id', $distributorId)->whereBetween('sold_at', $between)->count(),
            walkAways: WalkAway::where('distributor_id', $distributorId)->whereBetween('recorded_at', $between)->count(),
            verifiedPesewas: (int) ($commission[CommissionStatus::Verified->value] ?? 0),
            pendingPesewas: (int) ($commission[CommissionStatus::Pending->value] ?? 0),
        );
    }
}
