<?php

namespace App\Auth;

use App\Enums\ProfileRole;
use App\Enums\ProfileStatus;
use App\Models\Profile;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use InvalidArgumentException;
use RuntimeException;
use Symfony\Component\HttpKernel\Exception\ServiceUnavailableHttpException;
use Throwable;

/**
 * Creates and manages Supabase logins from the server (A-02, A-05, A-06; docs/auth.md >
 * Creating and managing accounts). Uses the Supabase Admin API with the service role key,
 * which is read from config here and sent only to Supabase: it never reaches a client.
 */
class SupabaseAuthService
{
    /**
     * "Banned" for 100 years: Supabase has no permanent ban, and a disabled login must not
     * come back by itself.
     */
    private const DISABLED_BAN_DURATION = '876000h';

    /**
     * Create a distributor login they sign in to with a real email + password, and their
     * profile. For phone + PIN sign-in use createDistributorPhoneLogin(). Pass a phone already
     * normalized (GhanaPhone::normalize). If the profile cannot be saved, the Supabase user is
     * deleted again, so no login exists without a profile.
     *
     * @throws SupabaseAdminException e.g. isEmailTaken(), isWeakPassword()
     */
    public function createDistributorLogin(string $email, string $password, string $fullName, ?string $phone = null): Profile
    {
        $user = $this->send(fn (PendingRequest $supabase): Response => $supabase->post('admin/users', [
            'email' => $email,
            'password' => $password,
            // Created by an admin: no confirmation email, the account works at once.
            'email_confirm' => true,
        ]));
        $userId = (string) $user->json('id');

        try {
            return Profile::create([
                'id' => $userId,
                'role' => ProfileRole::Distributor,
                'full_name' => $fullName,
                'phone' => $phone,
                'status' => ProfileStatus::Active,
            ]);
        } catch (Throwable $profileFailed) {
            $this->deleteUserQuietly($userId);

            throw $profileFailed;
        }
    }

    /**
     * Create a distributor login they sign in to with phone + PIN, with no SMS provider
     * (docs/auth.md > Distributor sign-in). The Supabase email is built from the phone
     * (GhanaPhone::loginEmail), the 6-digit PIN is the password, and the profile keeps the
     * phone as +233XXXXXXXXX.
     *
     * @throws InvalidArgumentException when the phone is not a Ghana number or the PIN is not 6 digits
     * @throws SupabaseAdminException e.g. isEmailTaken() when this phone already has a login
     */
    public function createDistributorPhoneLogin(string $phone, string $pin, string $fullName): Profile
    {
        $e164Phone = GhanaPhone::normalize($phone)
            ?? throw new InvalidArgumentException('The phone number is not a Ghana number.');

        if (preg_match('/^\d{6}$/', $pin) !== 1) {
            throw new InvalidArgumentException('The PIN must be exactly 6 digits.');
        }

        return $this->createDistributorLogin(GhanaPhone::loginEmail($e164Phone), $pin, $fullName, $e164Phone);
    }

    /**
     * Invite an admin by email (A-52): Supabase emails them a link to set their password,
     * and they get an active admin profile. Inviting someone who has not accepted yet sends
     * the email again and keeps their profile.
     *
     * @throws SupabaseAdminException e.g. isEmailTaken() when the email already has an account
     */
    public function inviteAdmin(string $email, string $fullName): Profile
    {
        $user = $this->send(fn (PendingRequest $supabase): Response => $supabase->post('invite', [
            'email' => $email,
        ]));
        $userId = (string) $user->json('id');

        $existing = Profile::find($userId);
        if ($existing !== null) {
            return $existing;
        }

        try {
            return Profile::create([
                'id' => $userId,
                'role' => ProfileRole::Admin,
                'full_name' => $fullName,
                'status' => ProfileStatus::Active,
            ]);
        } catch (Throwable $profileFailed) {
            $this->deleteUserQuietly($userId);

            throw $profileFailed;
        }
    }

    /**
     * Look up a login's email and invite state (A-52). A profile whose Supabase user is gone
     * gets an empty login: it is refused on every request anyway, but must still be listed
     * so an admin can remove it.
     *
     * @throws SupabaseAdminException when Supabase refuses for any other reason
     */
    public function findLogin(string $userId): SupabaseLogin
    {
        try {
            $user = $this->send(fn (PendingRequest $supabase): Response => $supabase->get("admin/users/$userId"));
        } catch (SupabaseAdminException $refused) {
            if ($refused->isUserNotFound()) {
                return new SupabaseLogin(email: null, invited: false);
            }

            throw $refused;
        }

        return SupabaseLogin::fromSupabaseUser($user->json());
    }

    /**
     * Set a new password for a login (A-06). Signed-in sessions are not ended by this.
     *
     * @throws SupabaseAdminException e.g. isUserNotFound(), isWeakPassword()
     */
    public function resetPassword(string $userId, string $password): void
    {
        $this->send(fn (PendingRequest $supabase): Response => $supabase->put("admin/users/$userId", [
            'password' => $password,
        ]));
    }

    /**
     * Cut off a login (A-05): the profile is deactivated first, which blocks every API
     * request at once (even with a still-valid token), then Supabase bans the user so they
     * cannot sign in or refresh their session.
     *
     * @throws SupabaseAdminException e.g. isUserNotFound()
     */
    public function disable(string $userId): void
    {
        Profile::whereKey($userId)->update(['status' => ProfileStatus::Deactivated]);

        $this->send(fn (PendingRequest $supabase): Response => $supabase->put("admin/users/$userId", [
            'ban_duration' => self::DISABLED_BAN_DURATION,
        ]));
    }

    /**
     * Send one Admin API request and turn any failure into an exception without the body.
     *
     * @param  callable(PendingRequest): Response  $call
     *
     * @throws SupabaseAdminException when Supabase refuses the request
     * @throws ServiceUnavailableHttpException when Supabase cannot be reached
     */
    private function send(callable $call): Response
    {
        try {
            $response = $call($this->supabase());
        } catch (ConnectionException) {
            throw new ServiceUnavailableHttpException(30, 'Supabase cannot be reached.');
        }

        if ($response->failed()) {
            throw new SupabaseAdminException($response->status(), $response->json('error_code'));
        }

        return $response;
    }

    private function supabase(): PendingRequest
    {
        $serviceRoleKey = config('services.supabase.service_role_key');
        if (! is_string($serviceRoleKey) || $serviceRoleKey === '') {
            throw new RuntimeException('SUPABASE_SERVICE_ROLE_KEY is not set in server/.env.');
        }

        // Both headers: the newer sb_secret_ keys accept either, the older JWT keys need both.
        return Http::baseUrl(config('services.supabase.url').'/auth/v1')
            ->withHeaders(['apikey' => $serviceRoleKey])
            ->withToken($serviceRoleKey)
            ->acceptJson()
            ->timeout(10);
    }

    private function deleteUserQuietly(string $userId): void
    {
        try {
            $this->supabase()->delete("admin/users/$userId");
        } catch (Throwable) {
            // The profile error is the one to report; an orphaned login has no profile, so it
            // is refused by every API request anyway (auth.supabase answers 403).
        }
    }
}
