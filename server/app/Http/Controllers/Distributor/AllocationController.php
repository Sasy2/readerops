<?php

namespace App\Http\Controllers\Distributor;

use App\Http\Controllers\Controller;
use App\Http\Requests\Distributor\ConfirmAllocationRequest;
use App\Http\Requests\Distributor\ListMyAllocationsRequest;
use App\Http\Resources\AllocationResource;
use App\Models\Allocation;
use App\Stock\AllocationConfirmer;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;

/**
 * A distributor sees the stock sent to them and confirms what arrived (D-23). Only their own
 * allocations (X-01).
 */
class AllocationController extends Controller
{
    private const PER_PAGE = 50;

    public function __construct(private AllocationConfirmer $confirmer) {}

    /**
     * My allocations.
     *
     * Stock sent to the signed-in distributor, newest first, 50 per page. Filter with
     * `status=pending` for the ones still to confirm.
     *
     * @throws AuthenticationException 401: not signed in
     * @throws AuthorizationException 403: not an active distributor
     */
    public function index(ListMyAllocationsRequest $request): AnonymousResourceCollection
    {
        // X-01: a list is filtered in the query; the policy only checks one record.
        $allocations = Allocation::with(['distributor', 'lines'])
            ->where('distributor_id', $request->user()->id)
            ->when($request->validated('status'), fn ($query, string $status) => $query->where('status', $status))
            ->latest()
            ->orderByDesc('id')
            ->paginate(self::PER_PAGE);

        return AllocationResource::collection($allocations);
    }

    /**
     * One of my allocations.
     *
     * @throws AuthenticationException 401: not signed in
     * @throws AuthorizationException 403: not an active distributor, or another distributor's allocation
     * @throws ModelNotFoundException 404: no allocation with this id
     */
    public function show(Allocation $allocation): AllocationResource
    {
        Gate::authorize('view', $allocation);

        return new AllocationResource($allocation->load(['distributor', 'lines']));
    }

    /**
     * Confirm what arrived.
     *
     * Records the pairs that actually arrived for every lens power of the allocation (D-23).
     * In one step: the allocation becomes `confirmed`, the received pairs move from Eyecon's
     * store to your stock (A-21), and they are added to what you owe at the current unit
     * cost (A-60). Fewer pairs than were sent sets `mismatch` for admins to follow up (A-41).
     *
     * Sending the same quantities again returns the confirmed allocation and changes nothing
     * (X-06), so a retried sync is safe.
     *
     * @throws AuthenticationException 401: not signed in
     * @throws AuthorizationException 403: not an active distributor, or another distributor's allocation
     * @throws ModelNotFoundException 404: no allocation with this id
     * @throws ConflictHttpException 409: already confirmed with different quantities
     * @throws ValidationException 422: lines don't match the allocation, more pairs than were sent, or no unit cost set yet
     */
    public function confirm(ConfirmAllocationRequest $request, Allocation $allocation): AllocationResource
    {
        Gate::authorize('update', $allocation);

        $confirmed = $this->confirmer->confirm($allocation, $request->validated('lines'));

        return new AllocationResource($confirmed->load(['distributor', 'lines']));
    }
}
