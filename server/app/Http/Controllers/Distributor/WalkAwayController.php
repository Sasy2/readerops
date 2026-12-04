<?php

namespace App\Http\Controllers\Distributor;

use App\Http\Controllers\Controller;
use App\Http\Requests\Distributor\StoreWalkAwayRequest;
use App\Http\Resources\WalkAwayResource;
use App\Models\Profile;
use App\Sales\WalkAwayRecorder;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Http\JsonResponse;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;

/**
 * Customers who left because their power was out of stock (D-31, S-88, A-28).
 */
class WalkAwayController extends Controller
{
    public function __construct(private WalkAwayRecorder $recorder) {}

    /**
     * Record a walk-away.
     *
     * Records the lens power a customer needed that you didn't have, against your screening the
     * server scored INCOMPLETE `walk_away` (S-88). Send the screening first.
     *
     * `201` when stored. Sending the same `idempotency_key` again returns the walk-away already
     * stored with `200` (X-06), so a retried sync is safe. Can also be sent through sync.
     *
     * @status 201
     *
     * @throws AuthenticationException 401: not signed in
     * @throws AuthorizationException 403: not an active distributor
     * @throws ConflictHttpException 409: the screening already has a walk-away, or the key belongs to a different one
     * @throws ValidationException 422: invalid body; not your screening, or not scored a walk-away
     */
    public function store(StoreWalkAwayRequest $request): JsonResponse
    {
        /** @var Profile $distributor */
        $distributor = $request->user();

        ['walkAway' => $walkAway, 'created' => $created] = $this->recorder->record($request->validated(), $distributor->id);

        $resource = new WalkAwayResource($walkAway);
        if (! $created) {
            // X-06: a retry gets the walk-away already stored.
            return $resource->response()->setStatusCode(200);
        }

        return $resource->response()->setStatusCode(201);
    }
}
