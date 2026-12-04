<?php

namespace App\Http\Controllers\Admin;

use App\Enums\ReferralStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\AssignReferralRequest;
use App\Http\Requests\Admin\CloseReferralRequest;
use App\Http\Requests\Admin\ListReferralsRequest;
use App\Http\Resources\ReferralResource;
use App\Models\Referral;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;

/**
 * Admins follow up every referral (A-45 to A-47). The scorer raises them (#34); there is no
 * route to create or delete one.
 */
class ReferralController extends Controller
{
    private const PER_PAGE = 50;

    private const RELATIONS = ['customer', 'screening.distributor', 'assignee'];

    /**
     * List referrals.
     *
     * Open referrals by default, the longest waiting first (A-45), 50 per page. Filter by
     * `status` or by `assigned_to` (a distributor's id).
     *
     * @throws AuthenticationException 401: not signed in
     * @throws AuthorizationException 403: not an active admin
     */
    public function index(ListReferralsRequest $request): AnonymousResourceCollection
    {
        $referrals = Referral::with(self::RELATIONS)
            ->where('status', $request->validated('status', ReferralStatus::Open->value))
            ->when($request->validated('assigned_to'), fn ($query, string $id) => $query->where('assigned_to', $id))
            ->oldest()
            ->orderBy('id')
            ->paginate(self::PER_PAGE);

        return ReferralResource::collection($referrals);
    }

    /**
     * Show a referral.
     *
     * @throws AuthenticationException 401: not signed in
     * @throws AuthorizationException 403: not an active admin
     * @throws ModelNotFoundException 404: no referral with this id
     */
    public function show(Referral $referral): ReferralResource
    {
        return new ReferralResource($referral->load(self::RELATIONS));
    }

    /**
     * Assign a referral.
     *
     * Hands the follow-up to an active distributor (A-46). Assigning again replaces the last
     * assignee.
     *
     * @throws AuthenticationException 401: not signed in
     * @throws AuthorizationException 403: not an active admin
     * @throws ModelNotFoundException 404: no referral with this id
     * @throws ConflictHttpException 409: the referral is already closed
     */
    public function assign(AssignReferralRequest $request, Referral $referral): ReferralResource
    {
        $referral = $this->whileOpen($referral, fn (Referral $open) => $open->assignTo(
            $request->validated('distributor_id'),
            $request->user()?->getAuthIdentifier(),
        ));

        return new ReferralResource($referral->load(self::RELATIONS));
    }

    /**
     * Close a referral.
     *
     * Records how the follow-up ended: `completed`, `declined` or `unreachable` (A-47). A
     * closed referral can't be changed.
     *
     * @throws AuthenticationException 401: not signed in
     * @throws AuthorizationException 403: not an active admin
     * @throws ModelNotFoundException 404: no referral with this id
     * @throws ConflictHttpException 409: the referral is already closed
     */
    public function close(CloseReferralRequest $request, Referral $referral): ReferralResource
    {
        $referral = $this->whileOpen($referral, fn (Referral $open) => $open->close(
            ReferralStatus::from($request->validated('status')),
            $request->validated('note'),
            $request->user()?->getAuthIdentifier(),
        ));

        return new ReferralResource($referral->load(self::RELATIONS));
    }

    /**
     * Runs the change on the referral re-read under a lock, so two admins acting at once
     * get one 409, not a closed referral reassigned or closed twice.
     *
     * @param  callable(Referral): void  $change
     */
    private function whileOpen(Referral $referral, callable $change): Referral
    {
        return DB::transaction(function () use ($referral, $change): Referral {
            $locked = Referral::lockForUpdate()->findOrFail($referral->id);
            if (! $locked->isOpen()) {
                throw new ConflictHttpException('This referral is already closed.');
            }
            $change($locked);

            return $locked;
        });
    }
}
