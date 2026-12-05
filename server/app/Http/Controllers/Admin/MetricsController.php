<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UsageMetricsRequest;
use App\Http\Resources\DPrizeMetricsResource;
use App\Http\Resources\UsageMetricsResource;
use App\Metrics\DPrizeMetricsQuery;
use App\Metrics\MetricsCsv;
use App\Metrics\UsageMetricsQuery;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Http\Response;
use Illuminate\Validation\ValidationException;

/**
 * How the programme is doing, for the admin analytics screens (A-29 to A-34).
 */
class MetricsController extends Controller
{
    /**
     * Usage metrics.
     *
     * Active distributors over 7 and 30 days, screenings per distributor per day, unique
     * customers, distributor attrition, and first- vs second-pair sales (A-29 to A-33), for a
     * period of whole days (default: the last 30) and optionally one region. A distributor is
     * active when they screened at least one person. Counts only: no names or phone numbers.
     *
     * `?format=csv` downloads the same numbers as a CSV file with two columns, `metric` and
     * `value`, e.g. `active_distributors.last_7_days,12` (A-35).
     *
     * @throws AuthenticationException 401: not signed in
     * @throws AuthorizationException 403: not an admin
     * @throws ValidationException 422: invalid dates, a period over 366 days, or an unknown region
     */
    public function usage(UsageMetricsRequest $request, UsageMetricsQuery $query, MetricsCsv $csv): UsageMetricsResource|Response
    {
        $metrics = $query->run($request->from(), $request->to(), $request->regionId());
        $resource = new UsageMetricsResource($metrics);
        if (! $request->wantsCsv()) {
            return $resource;
        }

        return $csv->download($resource->resolve($request), "usage-metrics-{$metrics->from}-to-{$metrics->to}.csv");
    }

    /**
     * D-Prize metrics.
     *
     * The numbers the D-Prize report needs (A-34), for a period of whole days (default: the last
     * 30) and optionally one region: delivery points, distributors trained, hub attrition,
     * demand-building outreach and SMS, people screened and their outcomes, people who bought,
     * first vs second pairs, and referrals made vs completed. People are counted once however
     * often they were screened or bought. Outcomes are the server's. Counts only: no names or
     * phone numbers. The definitions Q-24 leaves open are in `docs/api.md`.
     *
     * `?format=csv` downloads the same numbers as a `metric,value` CSV file (A-35).
     *
     * @throws AuthenticationException 401: not signed in
     * @throws AuthorizationException 403: not an admin
     * @throws ValidationException 422: invalid dates, a period over 366 days, or an unknown region
     */
    public function dprize(UsageMetricsRequest $request, DPrizeMetricsQuery $query, MetricsCsv $csv): DPrizeMetricsResource|Response
    {
        $metrics = $query->run($request->from(), $request->to(), $request->regionId());
        $resource = new DPrizeMetricsResource($metrics);
        if (! $request->wantsCsv()) {
            return $resource;
        }

        return $csv->download($resource->resolve($request), "dprize-metrics-{$metrics->from}-to-{$metrics->to}.csv");
    }
}
