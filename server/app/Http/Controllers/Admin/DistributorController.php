<?php

namespace App\Http\Controllers\Admin;

use App\Auth\GhanaPhone;
use App\Auth\SupabaseAdminException;
use App\Auth\SupabaseAuthService;
use App\Enums\ProfileRole;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreDistributorRequest;
use App\Http\Requests\Admin\UpdateDistributorRequest;
use App\Http\Resources\DistributorResource;
use App\Models\Distributor;
use App\Models\Profile;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\ServiceUnavailableHttpException;

/**
 * Admins register distributors and see them all (A-01, A-02, A-07).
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
