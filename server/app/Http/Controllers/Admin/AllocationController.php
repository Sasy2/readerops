<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ListAllocationsRequest;
use App\Http\Requests\Admin\StoreAllocationRequest;
use App\Http\Resources\AllocationResource;
use App\Models\Allocation;
use App\Stock\StockAllocator;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

/**
 * Admins send stock to distributors (A-19, A-20, A-61). Nothing moves until the distributor
 * confirms what arrived (A-21, D-23).
 */
class AllocationController extends Controller
{
    private const PER_PAGE = 50;

    public function __construct(private StockAllocator $allocator) {}

    /**
     * List allocations.
     *
     * Newest first, 50 per page. Filter by `distributor_id` or `status` (`pending`,
     * `confirmed`).
     *
     * @throws AuthenticationException 401: not signed in
     * @throws AuthorizationException 403: not an active admin
     */
    public function index(ListAllocationsRequest $request): AnonymousResourceCollection
    {
        $allocations = Allocation::with(['distributor', 'lines'])
            ->when($request->validated('distributor_id'), fn ($query, string $id) => $query->where('distributor_id', $id))
            ->when($request->validated('status'), fn ($query, string $status) => $query->where('status', $status))
            ->latest()
            ->orderByDesc('id')
            ->paginate(self::PER_PAGE);

        return AllocationResource::collection($allocations);
    }

    /**
     * Allocate stock.
     *
     * Sends stock to an active distributor, one line per lens power, with the day it must be
     * paid for (A-61). It stays `pending` and **no stock moves** until the distributor
     * confirms what arrived (A-21). A line may ask for at most the pairs still free in the
     * store (in store, minus what pending allocations already promise).
     *
     * @status 201
     *
     * @throws AuthenticationException 401: not signed in
     * @throws AuthorizationException 403: not an active admin
     */
    public function store(StoreAllocationRequest $request): JsonResponse
    {
        $allocation = $this->allocator->allocate(
            $request->validated('distributor_id'),
            $request->validated('lines'),
            $request->validated('repayment_due_on'),
            $request->validated('note'),
            $request->user()?->getAuthIdentifier(),
        );

        return (new AllocationResource($allocation->load(['distributor', 'lines'])))->response()->setStatusCode(201);
    }

    /**
     * Show an allocation.
     *
     * @throws AuthenticationException 401: not signed in
     * @throws AuthorizationException 403: not an active admin
     * @throws ModelNotFoundException 404: no allocation with this id
     */
    public function show(Allocation $allocation): AllocationResource
    {
        return new AllocationResource($allocation->load(['distributor', 'lines']));
    }
}
