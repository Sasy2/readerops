<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreRegionRequest;
use App\Http\Requests\Admin\UpdateRegionRequest;
use App\Http\Resources\RegionResource;
use App\Models\Region;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

/**
 * Admins manage the regions distributors work in (A-01).
 */
class RegionController extends Controller
{
    /**
     * List regions.
     *
     * Every region, sorted by name. Not paginated: there are only a handful, and the
     * dashboard shows them all in one picker.
     *
     * @throws AuthenticationException 401: not signed in
     * @throws AuthorizationException 403: not an active admin
     */
    public function index(): AnonymousResourceCollection
    {
        return RegionResource::collection(Region::orderBy('name')->get());
    }

    /**
     * Create a region.
     *
     * @status 201
     *
     * @throws AuthenticationException 401: not signed in
     * @throws AuthorizationException 403: not an active admin
     */
    public function store(StoreRegionRequest $request): JsonResponse
    {
        $region = Region::create($request->validated());

        return (new RegionResource($region))->response()->setStatusCode(201);
    }

    /**
     * Show a region.
     *
     * @throws AuthenticationException 401: not signed in
     * @throws AuthorizationException 403: not an active admin
     * @throws ModelNotFoundException 404: no region with this id
     */
    public function show(Region $region): RegionResource
    {
        return new RegionResource($region);
    }

    /**
     * Edit a region.
     *
     * Only the fields sent are changed.
     *
     * @throws AuthenticationException 401: not signed in
     * @throws AuthorizationException 403: not an active admin
     * @throws ModelNotFoundException 404: no region with this id
     */
    public function update(UpdateRegionRequest $request, Region $region): RegionResource
    {
        $region->update($request->validated());

        return new RegionResource($region);
    }
}
