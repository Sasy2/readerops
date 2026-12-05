<?php

namespace App\Http\Controllers\Distributor;

use App\Http\Controllers\Controller;
use App\Http\Resources\DistributorStatsResource;
use App\Metrics\DistributorStats;
use App\Metrics\DistributorStatsQuery;
use App\Models\Profile;
use Carbon\CarbonImmutable;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Http\Request;

/**
 * The numbers for a distributor's own home and analytics screens (D-32).
 */
class StatsController extends Controller
{
    /**
     * My stats.
     *
     * Your screenings, sales, walk-aways and commission for this calendar month and last month,
     * in Ghana time. Only your own records count. Records still waiting on the phone to sync are
     * not here yet.
     *
     * @throws AuthenticationException 401: not signed in
     * @throws AuthorizationException 403: not an active distributor
     */
    public function show(Request $request, DistributorStatsQuery $query): DistributorStatsResource
    {
        /** @var Profile $distributor */
        $distributor = $request->user();
        $today = CarbonImmutable::today();

        return new DistributorStatsResource(new DistributorStats(
            thisMonth: $query->month($distributor->id, $today),
            lastMonth: $query->month($distributor->id, $today->subMonthNoOverflow()),
        ));
    }
}
