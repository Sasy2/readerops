<?php

namespace App\Http\Middleware;

use App\Enums\ProfileRole;
use App\Models\Profile;
use Closure;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * `role:admin`, `role:distributor` (or several, `role:admin,reviewer`): X-01, X-02. Lets the
 * request through only if the signed-in profile has one of the roles. Runs after
 * `auth.supabase`, which sets the profile.
 */
class EnsureRole
{
    /**
     * @param  Closure(Request): Response  $next
     *
     * @throws AuthorizationException 403 when the profile's role is not allowed here
     */
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $profile = $request->user();
        $allowed = array_map(ProfileRole::from(...), $roles);

        if (! $profile instanceof Profile || ! in_array($profile->role, $allowed, true)) {
            throw new AuthorizationException;
        }

        return $next($request);
    }
}
