<?php

namespace App\Http\Controllers\Distributor;

use App\Enums\ReferralStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Distributor\RecordReferralOutcomeRequest;
use App\Http\Resources\AssignedReferralResource;
use App\Models\Referral;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;

/**
 * A distributor follows up the referrals an admin assigned to them and records how each
 * ended (D-34, D-35). They see only those (X-01).
 */
class ReferralController extends Controller
{
    private const PER_PAGE = 50;

    private const RELATIONS = ['customer', 'screening'];

    /**
     * My referrals.
     *
     * The referrals assigned to the signed-in distributor: open ones first, each group the
     * longest waiting first (A-45), 50 per page.
     *
     * @throws AuthenticationException 401: not signed in
     * @throws AuthorizationException 403: not an active distributor
     */
    public function index(Request $request): AnonymousResourceCollection
    {
        // X-01: a list is filtered in the query; the policy only checks one record.
        $referrals = Referral::with(self::RELATIONS)
            ->where('assigned_to', $request->user()->id)
            ->orderByRaw('CASE WHEN status = ? THEN 0 ELSE 1 END', [ReferralStatus::Open->value])
            ->oldest()
            ->orderBy('id')
            ->paginate(self::PER_PAGE);

        return AssignedReferralResource::collection($referrals);
    }

    /**
     * One of my referrals.
     *
     * @throws AuthenticationException 401: not signed in
     * @throws AuthorizationException 403: not an active distributor, or not assigned to you
     * @throws ModelNotFoundException 404: no referral with this id
     */
    public function show(Referral $referral): AssignedReferralResource
    {
        Gate::authorize('view', $referral);

        return new AssignedReferralResource($referral->load(self::RELATIONS));
    }

    /**
     * Record a follow-up outcome.
     *
     * Closes one of my referrals with how the follow-up ended: `completed`, `declined` or
     * `unreachable` (D-35), the same as an admin closing it. A closed referral can't be
     * changed.
     *
     * @throws AuthenticationException 401: not signed in
     * @throws AuthorizationException 403: not an active distributor, or not assigned to you
     * @throws ModelNotFoundException 404: no referral with this id
     * @throws ValidationException 422: not a closing status, or a note over 255 characters
     * @throws ConflictHttpException 409: the referral is already closed
     */
    public function recordOutcome(RecordReferralOutcomeRequest $request, Referral $referral): AssignedReferralResource
    {
        $referral = $referral->changeWhileOpen(function (Referral $open) use ($request): void {
            // Checked again under the lock: an admin may have reassigned it since the request began.
            Gate::authorize('update', $open);

            $open->close(
                ReferralStatus::from($request->validated('status')),
                $request->validated('note'),
                $request->user()->id,
            );
        });

        return new AssignedReferralResource($referral->load(self::RELATIONS));
    }
}
