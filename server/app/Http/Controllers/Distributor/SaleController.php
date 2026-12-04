<?php

namespace App\Http\Controllers\Distributor;

use App\Http\Controllers\Controller;
use App\Http\Requests\Distributor\StoreSaleRequest;
use App\Http\Resources\SaleResource;
use App\Models\Profile;
use App\Sales\SaleRecorder;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Http\JsonResponse;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;

/**
 * Sales of readers, only against a screening the server scored BUY (D-26, S-90, X-04).
 */
class SaleController extends Controller
{
    public function __construct(private SaleRecorder $recorder) {}

    /**
     * Record a sale.
     *
     * Sells one pair from your own stock (D-27, D-28) against a screening you did the same day,
     * scored BUY with a confirmed fit (D-26, S-90). The server stores the power its fit check
     * confirmed as `recommended_power` next to the `sold_power` (S-89). A different power may be
     * sold; it raises a quality flag for an admin to review.
     *
     * `201` when stored. Sending the same `idempotency_key` again returns the sale already stored
     * with `200` and takes nothing more from your stock (X-06), so a retried sync is safe.
     *
     * @status 201
     *
     * @throws AuthenticationException 401: not signed in
     * @throws AuthorizationException 403: not an active distributor
     * @throws ConflictHttpException 409: the screening already has a sale, or the key belongs to a different sale
     * @throws ValidationException 422: invalid body; not your screening, not a BUY with a confirmed fit, not the same day; or the power is not in your stock
     */
    public function store(StoreSaleRequest $request): JsonResponse
    {
        /** @var Profile $distributor */
        $distributor = $request->user();

        ['sale' => $sale, 'created' => $created] = $this->recorder->record($request->validated(), $distributor->id);

        $resource = new SaleResource($sale);
        if (! $created) {
            // X-06: a retry gets the sale already stored.
            return $resource->response()->setStatusCode(200);
        }

        return $resource->response()->setStatusCode(201);
    }
}
