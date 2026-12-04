<?php

namespace App\Http\Controllers\Distributor;

use App\Http\Controllers\Controller;
use App\Http\Requests\Distributor\StoreScreeningRequest;
use App\Http\Resources\ScreeningResource;
use App\Models\Profile;
use App\Screening\ScreeningRecorder;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Http\JsonResponse;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;

/**
 * The only way a screening enters the system (S-93). The phone sends what it observed; the
 * server decides what it means (S-69).
 */
class ScreeningController extends Controller
{
    public function __construct(private ScreeningRecorder $recorder) {}

    /**
     * Submit a screening.
     *
     * Stores one screening exactly as the phone recorded it: calibration, step times and
     * every symbol shown with the direction answered. Never send a correctness value or an
     * outcome: the server works those out (S-69) and they are refused with `422`.
     *
     * `201` when stored. Sending the same `idempotency_key` again returns the screening
     * already stored with `200` and stores nothing (S-106), so a retried sync is safe.
     *
     * The response carries the server's outcome, which replaces the phone's (S-105). A REFER
     * also raises a referral for admins to follow up (S-26).
     *
     * @status 201
     *
     * @throws AuthenticationException 401: not signed in
     * @throws AuthorizationException 403: not an active distributor
     * @throws AccessDeniedHttpException 403: training not recorded yet (A-04)
     * @throws ConflictHttpException 409: the key or the id belongs to a different screening
     * @throws ValidationException 422: invalid payload, not your customer, or an unpublished protocol
     */
    public function store(StoreScreeningRequest $request): JsonResponse
    {
        /** @var Profile $distributor */
        $distributor = $request->user();

        // A-04: only a trained distributor may screen.
        if (! $distributor->distributor?->canScreen()) {
            throw new AccessDeniedHttpException('Your training has not been recorded yet, so you cannot screen.');
        }

        ['screening' => $screening, 'created' => $created] = $this->recorder->record($request->validated(), $distributor->id);

        $resource = new ScreeningResource($screening->loadCount('symbols'));
        if (! $created) {
            // S-106: a retry gets the screening already stored.
            return $resource->response()->setStatusCode(200);
        }

        return $resource->response()->setStatusCode(201);
    }
}
