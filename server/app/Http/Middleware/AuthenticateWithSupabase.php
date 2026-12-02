<?php

namespace App\Http\Middleware;

use App\Auth\SupabaseTokenVerifier;
use App\Enums\ProfileStatus;
use App\Models\Profile;
use Closure;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Contracts\Auth\Middleware\AuthenticatesRequests;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Context;
use Symfony\Component\HttpFoundation\Response;

/**
 * `auth.supabase`: ties every protected request to a verified, active profile (A-05, X-02).
 *
 * Implements AuthenticatesRequests so Laravel runs it before the rate limiter, which then
 * counts per user instead of per IP (#6).
 */
class AuthenticateWithSupabase implements AuthenticatesRequests
{
    public function __construct(private SupabaseTokenVerifier $verifier) {}

    /**
     * @param  Closure(Request): Response  $next
     *
     * @throws AuthenticationException 401: no token, or a token that fails verification
     * @throws AuthorizationException 403: a valid Supabase user with no profile, or a deactivated one
     */
    public function handle(Request $request, Closure $next): Response
    {
        $token = $request->bearerToken();
        if ($token === null || $token === '') {
            throw new AuthenticationException;
        }

        $claims = $this->verifier->verify($token);

        // Read on every request, so a role change or deactivation applies immediately.
        $profile = Profile::find($claims['sub']);
        if ($profile === null || $profile->status !== ProfileStatus::Active) {
            throw new AuthorizationException;
        }

        Auth::setUser($profile);
        // A pseudonymous id, not personal data: lets a log line be tied to an account (#5).
        Context::add('user_id', $profile->id);

        return $next($request);
    }
}
