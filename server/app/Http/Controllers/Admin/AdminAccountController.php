<?php

namespace App\Http\Controllers\Admin;

use App\Auth\SupabaseAdminException;
use App\Auth\SupabaseAuthService;
use App\Auth\SupabaseLogin;
use App\Enums\ProfileRole;
use App\Enums\ProfileStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\InviteAdminRequest;
use App\Http\Resources\AdminResource;
use App\Models\Profile;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;
use Symfony\Component\HttpKernel\Exception\ServiceUnavailableHttpException;

/**
 * Admins manage other admins (A-52, A-53).
 */
class AdminAccountController extends Controller
{
    public function __construct(private SupabaseAuthService $supabase) {}

    /**
     * List admins.
     *
     * Every admin who has access (invited or active), newest first, so the dashboard can show
     * who has access and remove one. Removed admins are not listed. Not paginated: there are
     * only a handful. Emails and invite state come from Supabase.
     *
     * @throws AuthenticationException 401: not signed in
     * @throws AuthorizationException 403: not an active admin
     * @throws ServiceUnavailableHttpException 503: Supabase cannot be reached
     */
    public function index(): AnonymousResourceCollection
    {
        $admins = Profile::where('role', ProfileRole::Admin)
            ->where('status', ProfileStatus::Active)
            ->latest()
            ->get();

        return AdminResource::collection($admins->map(
            fn (Profile $admin): AdminResource => new AdminResource($admin, $this->supabase->findLogin($admin->id)),
        ));
    }

    /**
     * Invite an admin.
     *
     * Supabase emails them a link to set their password; they become an active admin. Inviting
     * someone who has not accepted yet sends the email again.
     *
     * @status 201
     *
     * @throws AuthenticationException 401: not signed in
     * @throws AuthorizationException 403: not an active admin
     */
    public function store(InviteAdminRequest $request): JsonResponse
    {
        try {
            $admin = $this->supabase->inviteAdmin($request->validated('email'), $request->validated('full_name'));
        } catch (SupabaseAdminException $refused) {
            if ($refused->isEmailTaken()) {
                throw ValidationException::withMessages(['email' => 'This email already has an account.']);
            }

            throw $refused;
        }

        // Just invited, so they have not signed in yet.
        $login = new SupabaseLogin($request->validated('email'), invited: true);

        return (new AdminResource($admin, $login))->response()->setStatusCode(201);
    }

    /**
     * Remove an admin.
     *
     * Their access ends at once: the profile is deactivated and their Supabase login banned.
     * An admin cannot remove themselves, so nobody locks themselves out by accident.
     *
     * @throws AuthenticationException 401: not signed in
     * @throws AuthorizationException 403: not an active admin
     * @throws ModelNotFoundException 404: no admin account with this id
     * @throws ConflictHttpException 409: an admin tried to remove themselves
     */
    public function destroy(Request $request, string $admin): Response
    {
        $profile = Profile::where('role', ProfileRole::Admin)->whereKey($admin)->firstOrFail();

        if ($profile->is($request->user())) {
            throw new ConflictHttpException('An admin cannot remove themselves.');
        }

        try {
            $this->supabase->disable($profile->id);
        } catch (SupabaseAdminException $refused) {
            // No Supabase login left to ban: the deactivated profile already blocks access.
            if (! $refused->isUserNotFound()) {
                throw $refused;
            }
        }

        return response()->noContent();
    }
}
