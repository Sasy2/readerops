<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UsageMetricsRequest;
use App\Http\Resources\UsageMetricsResource;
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
}
