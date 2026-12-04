<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreDemandActivityRequest;
use App\Http\Resources\DemandActivityResource;
use App\Models\DemandActivity;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

/**
 * Admins log outreach activities that build demand (A-37).
 */
class DemandActivityController extends Controller
{
    private const PER_PAGE = 50;

    /**
     * List demand-building activities.
     *
     * Newest activity first, 50 per page.
     *
     * @throws AuthenticationException 401: not signed in
     * @throws AuthorizationException 403: not an active admin
     */
    public function index(): AnonymousResourceCollection
    {
        $activities = DemandActivity::orderByDesc('activity_date')->orderByDesc('id')->paginate(self::PER_PAGE);

        return DemandActivityResource::collection($activities);
    }

    /**
     * Log a demand-building activity.
     *
     * Records the date, the area and the estimated number of people reached. The signed-in
     * admin is stored as the one who logged it.
     *
     * @status 201
     *
     * @throws AuthenticationException 401: not signed in
     * @throws AuthorizationException 403: not an active admin
     */
    public function store(StoreDemandActivityRequest $request): JsonResponse
    {
        $activity = DemandActivity::create([
            ...$request->validated(),
            'logged_by' => $request->user()->id,
        ]);

        return (new DemandActivityResource($activity))->response()->setStatusCode(201);
    }
}
