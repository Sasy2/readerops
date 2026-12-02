<?php

namespace Tests\Feature;

use App\Models\Profile;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Route;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

/**
 * A-05, X-02: `auth.supabase` ties every protected request to a verified, active profile
 * (docs/auth.md > How Laravel verifies a token).
 */
class SupabaseAuthTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        // A throwaway protected route that reports who the request belongs to.
        Route::middleware(['api', 'auth.supabase'])->get('api/test-auth/whoami', fn (Request $request): array => [
            'id' => $request->user()->id,
            'role' => $request->user()->role,
        ]);
    }

    public function test_a_valid_token_reaches_the_route_as_its_profile(): void
    {
        $profile = Profile::factory()->create();

        $this->withToken($this->supabaseToken(['sub' => $profile->id]))
            ->getJson('/api/test-auth/whoami')
            ->assertOk()
            ->assertExactJson(['id' => $profile->id, 'role' => 'distributor']);
    }

    public function test_the_acting_as_helpers_sign_in_an_admin_and_a_distributor(): void
    {
        $this->actingAsAdmin();
        $this->getJson('/api/test-auth/whoami')->assertOk()->assertJsonPath('role', 'admin');

        $this->actingAsDistributor();
        $this->getJson('/api/test-auth/whoami')->assertOk()->assertJsonPath('role', 'distributor');
    }

    public function test_401_without_a_token(): void
    {
        $this->assertUnauthenticated($this->getJson('/api/test-auth/whoami'));
    }

    public function test_401_for_a_token_that_is_not_a_jwt(): void
    {
        $this->assertUnauthenticated($this->withToken('not-a-token')->getJson('/api/test-auth/whoami'));
    }

    public function test_401_for_an_expired_token(): void
    {
        $profile = Profile::factory()->create();

        $this->assertUnauthenticated($this->withToken(
            $this->supabaseToken(['sub' => $profile->id, 'iat' => time() - 7200, 'exp' => time() - 3600])
        )->getJson('/api/test-auth/whoami'));
    }

    public function test_401_for_a_token_without_an_expiry(): void
    {
        $profile = Profile::factory()->create();

        $this->assertUnauthenticated($this->withToken(
            $this->supabaseToken(['sub' => $profile->id, 'exp' => null])
        )->getJson('/api/test-auth/whoami'));
    }

    public function test_401_for_a_token_signed_with_a_key_supabase_never_published(): void
    {
        $profile = Profile::factory()->create();

        // Same key id as the real key, so only the signature check can catch it.
        $this->assertUnauthenticated($this->withToken(
            $this->supabaseToken(['sub' => $profile->id], signingKey: 'attacker')
        )->getJson('/api/test-auth/whoami'));
    }

    public function test_401_for_a_token_from_another_supabase_project(): void
    {
        $profile = Profile::factory()->create();

        $this->assertUnauthenticated($this->withToken(
            $this->supabaseToken(['sub' => $profile->id, 'iss' => 'https://other-project.supabase.co/auth/v1'])
        )->getJson('/api/test-auth/whoami'));
    }

    public function test_401_for_a_token_meant_for_another_audience(): void
    {
        $profile = Profile::factory()->create();

        // e.g. the anon key: a valid Supabase JWT, but not a signed-in user.
        $this->assertUnauthenticated($this->withToken(
            $this->supabaseToken(['sub' => $profile->id, 'aud' => 'anon'])
        )->getJson('/api/test-auth/whoami'));
    }

    public function test_403_for_a_deactivated_profile(): void
    {
        $profile = Profile::factory()->deactivated()->create();

        $this->assertForbidden($this->withToken($this->supabaseToken(['sub' => $profile->id]))->getJson('/api/test-auth/whoami'));
    }

    public function test_403_for_a_supabase_user_without_a_profile(): void
    {
        $this->assertForbidden($this->withToken($this->supabaseToken())->getJson('/api/test-auth/whoami'));
    }

    public function test_supabase_keys_are_fetched_once_and_cached(): void
    {
        $this->actingAsDistributor();

        $this->getJson('/api/test-auth/whoami')->assertOk();
        $this->getJson('/api/test-auth/whoami')->assertOk();

        Http::assertSentCount(1);
    }

    public function test_a_rotated_key_is_picked_up_by_refetching_once(): void
    {
        $profile = Profile::factory()->create();

        // The server caches Supabase's keys while only the old key exists...
        $this->fakeSupabaseKeys(['old-key']);
        $this->withToken($this->supabaseToken(['sub' => $profile->id], keyId: 'old-key'))
            ->getJson('/api/test-auth/whoami')->assertOk();

        // ...then Supabase rotates: tokens signed with the new key must still work.
        $this->fakeSupabaseKeys(['old-key', 'new-key']);
        $this->withToken($this->supabaseToken(['sub' => $profile->id], keyId: 'new-key'))
            ->getJson('/api/test-auth/whoami')->assertOk();

        Http::assertSentCount(2);
    }

    public function test_made_up_key_ids_cannot_force_repeated_refetches(): void
    {
        $profile = Profile::factory()->create();

        foreach (['made-up-1', 'made-up-2', 'made-up-3'] as $keyId) {
            $this->assertUnauthenticated($this->withToken(
                $this->supabaseToken(['sub' => $profile->id], keyId: $keyId)
            )->getJson('/api/test-auth/whoami'));
        }

        // One fetch to fill the cache, one refetch for the first unknown key id, then the cooldown.
        Http::assertSentCount(2);
    }

    public function test_503_when_supabase_keys_cannot_be_fetched(): void
    {
        $token = $this->supabaseToken();
        $this->makeSupabaseKeysUnavailable();

        $this->withToken($token)->getJson('/api/test-auth/whoami')
            ->assertStatus(503)
            ->assertJsonPath('error.code', 'service_unavailable');
    }

    public function test_each_signed_in_user_gets_their_own_rate_limit(): void
    {
        config(['api.rate_limit_per_minute' => 1]);

        $this->actingAsDistributor();
        $this->getJson('/api/test-auth/whoami')->assertOk();
        $this->getJson('/api/test-auth/whoami')->assertStatus(429);

        // Same IP, another user: the limiter counts by user because auth runs first.
        $this->actingAsDistributor();
        $this->getJson('/api/test-auth/whoami')->assertOk();
    }

    private function assertUnauthenticated(TestResponse $response): void
    {
        $response->assertStatus(401)->assertJsonPath('error.code', 'unauthenticated');
    }

    private function assertForbidden(TestResponse $response): void
    {
        $response->assertStatus(403)->assertJsonPath('error.code', 'forbidden');
    }
}
