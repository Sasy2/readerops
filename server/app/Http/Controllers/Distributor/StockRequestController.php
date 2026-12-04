<?php

namespace App\Http\Controllers\Distributor;

use App\Http\Controllers\Controller;
use App\Http\Requests\Distributor\CreateStockRequestRequest;
use App\Http\Resources\StockRequestResource;
use App\Models\StockRequest;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

/**
 * A distributor asks Eyecon for more stock of a lens power (D-24) and sees their own
 * requests only (X-01).
 */
class StockRequestController extends Controller
{
    private const PER_PAGE = 50;

    /**
     * My stock requests.
     *
     * The signed-in distributor's own requests, newest first, 50 per page.
     *
     * @throws AuthenticationException 401: not signed in
     * @throws AuthorizationException 403: not an active distributor
     */
    public function index(Request $request): AnonymousResourceCollection
    {
        // X-01: a list is filtered in the query; the policy only checks one record.
        $requests = StockRequest::with('distributor')
            ->where('distributor_id', $request->user()->id)
            ->latest()
            ->orderByDesc('id')
            ->paginate(self::PER_PAGE);

        return StockRequestResource::collection($requests);
    }

    /**
     * Request more stock.
     *
     * Asks Eyecon for more pairs of one lens power, for the signed-in distributor. Nothing
     * moves yet: an admin sees the request and allocates stock separately.
     *
     * @status 201
     *
     * @throws AuthenticationException 401: not signed in
     * @throws AuthorizationException 403: not an active distributor
     * @throws ValidationException 422: not a stocked power, or not a whole number of pairs
     */
    public function store(CreateStockRequestRequest $request): JsonResponse
    {
        // The owner always comes from the token, never from the body (X-01).
        $stockRequest = StockRequest::create([
            ...$request->validated(),
            'distributor_id' => $request->user()->id,
        ]);

        return (new StockRequestResource($stockRequest->load('distributor')))
            ->response()
            ->setStatusCode(201);
    }

    /**
     * One of my stock requests.
     *
     * @throws AuthenticationException 401: not signed in
     * @throws AuthorizationException 403: not an active distributor, or another distributor's request
     */
    public function show(StockRequest $stockRequest): StockRequestResource
    {
        Gate::authorize('view', $stockRequest);

        return new StockRequestResource($stockRequest->load('distributor'));
    }
}
