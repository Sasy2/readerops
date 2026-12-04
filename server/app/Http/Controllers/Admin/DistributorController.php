<?php

namespace App\Http\Controllers\Admin;

use App\Auth\GhanaPhone;
use App\Auth\SupabaseAdminException;
use App\Auth\SupabaseAuthService;
use App\Enums\ProfileRole;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\RecordTrainingRequest;
use App\Http\Requests\Admin\ResetPinRequest;
use App\Http\Requests\Admin\StoreDistributorRequest;
use App\Http\Requests\Admin\UpdateDistributorRequest;
use App\Http\Resources\DistributorResource;
use App\Http\Resources\DistributorStockResource;
use App\Models\Distributor;
use App\Models\Profile;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\ServiceUnavailableHttpException;

/**
 * Admins register distributors, see them all, and control when they can screen and sign in
 * (A-01 to A-07).
 */
class DistributorController extends Controller
{
    private const PER_PAGE = 50;

    public function __construct(private SupabaseAuthService $supabase) {}

    /**
     * List distributors.
     *
     * Every distributor, active and deactivated, sorted by name, 50 per page, with the stock
     * they hold and when they were last active (A-07).
     *
     * @throws AuthenticationException 401: not signed in
     * @throws AuthorizationException 403: not an active admin
     */
    public function index(): AnonymousResourceCollection
    {
        $distributors = $this->forAdmins()->orderBy('full_name')->orderBy('id')->paginate(self::PER_PAGE);

        return DistributorResource::collection($distributors);
    }

    /**
     * Register a distributor.
     *
     * Creates their login (phone + PIN, or email + password) and their profile at once, so
     * they can sign in straight away (A-02).
     *
     * @status 201
     *
     * @throws AuthenticationException 401: not signed in
     * @throws AuthorizationException 403: not an active admin
     * @throws ServiceUnavailableHttpException 503: Supabase cannot be reached
     */
    public function store(StoreDistributorRequest $request): JsonResponse
    {
        $profile = $this->createLogin($request);

        Distributor::create([
            'profile_id' => $profile->id,
            'region_id' => $request->validated('region_id'),
            'community' => $request->validated('community'),
        ]);

        return (new DistributorResource($this->findForAdmins($profile->id)))->response()->setStatusCode(201);
    }

    /**
     * Show a distributor.
     *
     * @throws AuthenticationException 401: not signed in
     * @throws AuthorizationException 403: not an active admin
     * @throws ModelNotFoundException 404: no distributor with this id
     */
    public function show(string $distributor): DistributorResource
    {
        return new DistributorResource($this->findForAdmins($distributor));
    }

    /**
     * Move a distributor.
     *
     * Change their region or community. Only the fields sent are changed.
     *
     * @throws AuthenticationException 401: not signed in
     * @throws AuthorizationException 403: not an active admin
     * @throws ModelNotFoundException 404: no distributor with this id
     */
    public function update(UpdateDistributorRequest $request, string $distributor): DistributorResource
    {
        $profile = $this->findForAdmins($distributor);

        // Distributors registered before #20 have no row yet: this creates it.
        Distributor::firstOrNew(['profile_id' => $profile->id])->fill($request->validated())->save();

        return new DistributorResource($this->findForAdmins($profile->id));
    }

    /**
     * Record training.
     *
     * The day the distributor was trained (A-03). They cannot screen until it is set (A-04).
     * Sending it again corrects the date.
     *
     * @throws AuthenticationException 401: not signed in
     * @throws AuthorizationException 403: not an active admin
     * @throws ModelNotFoundException 404: no distributor with this id
     */
    public function recordTraining(RecordTrainingRequest $request, string $distributor): DistributorResource
    {
        $profile = $this->findForAdmins($distributor);

        Distributor::firstOrNew(['profile_id' => $profile->id])->fill($request->validated())->save();

        return new DistributorResource($this->findForAdmins($profile->id));
    }

    /**
     * Deactivate a distributor.
     *
     * Their access ends at once, even with a token that hasn't expired: the profile is
     * deactivated and their Supabase login banned (A-05). Their records are kept. Deactivating
     * again is fine.
     *
     * @throws AuthenticationException 401: not signed in
     * @throws AuthorizationException 403: not an active admin
     * @throws ModelNotFoundException 404: no distributor with this id
     * @throws ServiceUnavailableHttpException 503: Supabase cannot be reached
     */
    public function deactivate(string $distributor): DistributorResource
    {
        $profile = $this->findForAdmins($distributor);

        try {
            $this->supabase->disable($profile->id);
        } catch (SupabaseAdminException $refused) {
            // No Supabase login left to ban: the deactivated profile already blocks access.
            if (! $refused->isUserNotFound()) {
                throw $refused;
            }
        }

        return new DistributorResource($this->findForAdmins($profile->id));
    }

    /**
     * Reset a distributor's PIN.
     *
     * Sets a new 6-digit PIN for signing in with their phone (A-06). There is no self-service
     * reset, so the admin passes it on in person. Sessions already signed in stay signed in.
     *
     * @throws AuthenticationException 401: not signed in
     * @throws AuthorizationException 403: not an active admin
     * @throws ModelNotFoundException 404: no distributor with this id, or their login is gone
     * @throws ServiceUnavailableHttpException 503: Supabase cannot be reached
     */
    public function resetPin(ResetPinRequest $request, string $distributor): Response
    {
        $profile = $this->findForAdmins($distributor);

        try {
            $this->supabase->resetPassword($profile->id, $request->validated('pin'));
        } catch (SupabaseAdminException $refused) {
            if ($refused->isUserNotFound()) {
                throw new ModelNotFoundException('This distributor has no login to reset.');
            }

            throw $refused;
        }

        return response()->noContent();
    }

    /**
     * A distributor's stock.
     *
     * The pairs they hold now, by lens power, lowest power first (A-22). Only confirmed
     * allocations count: pending ones are in `GET /api/admin/allocations?status=pending`.
     * Powers they have run out of are listed with `0`.
     *
     * @throws AuthenticationException 401: not signed in
     * @throws AuthorizationException 403: not an active admin
     * @throws ModelNotFoundException 404: no distributor with this id
     */
    public function stock(string $distributor): AnonymousResourceCollection
    {
        $profile = Profile::where('role', ProfileRole::Distributor)->whereKey($distributor)->firstOrFail();

        return DistributorStockResource::collection($profile->distributorStock()->orderBy('lens_power')->get());
    }

    /**
     * Distributor profiles with everything DistributorResource shows.
     *
     * @return Builder<Profile>
     */
    private function forAdmins(): Builder
    {
        return Profile::where('role', ProfileRole::Distributor)
            ->with('distributor.region')
            ->withSum('distributorStock', 'quantity')
            // TODO(#31): count screenings and sales as activity once they are recorded.
            ->withMax('stockRequests', 'created_at');
    }

    private function findForAdmins(string $profileId): Profile
    {
        return $this->forAdmins()->whereKey($profileId)->firstOrFail();
    }

    /**
     * @throws ValidationException when the phone or email already has a login, or Supabase refuses the password
     */
    private function createLogin(StoreDistributorRequest $request): Profile
    {
        $fullName = $request->validated('full_name');
        $usesPin = $request->filled('pin');

        try {
            if ($usesPin) {
                return $this->supabase->createDistributorPhoneLogin($request->validated('phone'), $request->validated('pin'), $fullName);
            }

            return $this->supabase->createDistributorLogin(
                $request->validated('email'),
                $request->validated('password'),
                $fullName,
                GhanaPhone::normalize($request->validated('phone')),
            );
        } catch (SupabaseAdminException $refused) {
            if ($refused->isEmailTaken()) {
                // A phone login's email is built from the phone, so a taken one means the phone.
                throw ValidationException::withMessages([
                    $usesPin ? 'phone' : 'email' => $usesPin ? 'This phone number already has an account.' : 'This email already has an account.',
                ]);
            }
            if ($refused->isWeakPassword()) {
                throw ValidationException::withMessages(['password' => 'Choose a stronger password.']);
            }

            throw $refused;
        }
    }
}
