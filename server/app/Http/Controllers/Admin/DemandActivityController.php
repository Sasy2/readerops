<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ListDemandActivitiesRequest;
use App\Http\Requests\Admin\StoreDemandActivityRequest;
use App\Http\Resources\DemandActivityResource;
use App\Models\DemandActivity;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Validation\ValidationException;

/**
 * The log of outreach that builds demand for screenings (A-37).
 */
class DemandActivityController extends Controller
{
    private const PER_PAGE = 50;

    /**
     * List demand-building activities.
     *
     * Most recent first, 50 a page, filtered by the day it was held and by region.
     *
     * @throws AuthenticationException 401: not signed in
     * @throws AuthorizationException 403: not an admin
     * @throws ValidationException 422: an invalid filter
     */
    public function index(ListDemandActivitiesRequest $request): AnonymousResourceCollection
    {
        $activities = DemandActivity::with('region')
            ->when($request->validated('from'), fn (Builder $query, string $day) => $query->whereDate('held_on', '>=', $day))
            ->when($request->validated('to'), fn (Builder $query, string $day) => $query->whereDate('held_on', '<=', $day))
            ->when($request->validated('region_id'), fn (Builder $query, int|string $id) => $query->where('region_id', $id))
            ->orderByDesc('held_on')
            ->orderByDesc('id')
            ->paginate(self::PER_PAGE);

        return DemandActivityResource::collection($activities);
    }

    /**
     * Log a demand-building activity.
     *
     * When it happened, where, and roughly how many people it reached. The admin who logs it is
     * recorded from the sign-in, never the body.
     *
     * @status 201
     *
     * @throws AuthenticationException 401: not signed in
     * @throws AuthorizationException 403: not an admin
     * @throws ValidationException 422: invalid input
     */
    public function store(StoreDemandActivityRequest $request): JsonResponse
    {
        $activity = DemandActivity::create([...$request->validated(), 'recorded_by' => $request->user()?->getAuthIdentifier()]);

        return (new DemandActivityResource($activity->load('region')))->response()->setStatusCode(201);
    }
}
