<?php

namespace Tests;

use App\Models\Profile;
use Firebase\JWT\JWT;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Support\Facades\Http;
use OpenSSLAsymmetricKey;
use RuntimeException;

abstract class TestCase extends BaseTestCase
{
    /**
     * Key id of the fake Supabase signing key the token helpers use.
     */
    protected const TEST_KEY_ID = 'test-signing-key';

    /**
     * Fake Supabase signing keys, generated once per test run (EC P-256, as ES256 needs).
     *
     * @var array<string, OpenSSLAsymmetricKey>
     */
    private static array $signingKeys = [];

    /**
     * What the fake JWKS endpoint currently serves; null means the endpoint fails.
     *
     * @var array{keys: list<array<string, string>>}|null
     */
    private ?array $publishedSupabaseKeys = null;

    private bool $supabaseKeysFaked = false;

    /**
     * Boot the app for a test, refusing to run against anything but in-memory SQLite.
     *
     * Runs before RefreshDatabase migrates, which drops every table: pointed at Supabase
     * by mistake (a DB_* in the shell, an edited phpunit.xml), it would wipe real data.
     */
    public function createApplication(): Application
    {
        $app = parent::createApplication();

        $connection = $app['config']->get('database.default');
        $database = $app['config']->get("database.connections.$connection.database");

        if ($connection !== 'sqlite' || $database !== ':memory:') {
            throw new RuntimeException(
                "Tests must run on in-memory SQLite, never Supabase; got [$connection] [$database]. See CONTRIBUTING.md > How we test."
            );
        }

        return $app;
    }

    protected function setUp(): void
    {
        parent::setUp();

        // Tests never call the network; fake every outgoing HTTP call (Http::fake).
        Http::preventStrayRequests();
    }

    /**
     * Send the next requests as a signed-in admin, with a valid Supabase token.
     */
    protected function actingAsAdmin(?Profile $profile = null): Profile
    {
        return $this->actingAsProfile($profile ?? Profile::factory()->admin()->create());
    }

    /**
     * Send the next requests as a signed-in distributor, with a valid Supabase token.
     */
    protected function actingAsDistributor(?Profile $profile = null): Profile
    {
        return $this->actingAsProfile($profile ?? Profile::factory()->distributor()->create());
    }

    /**
     * Send the next requests with a valid Supabase token for this profile. The request goes
     * through the real `auth.supabase` checks; only Supabase itself is faked.
     */
    protected function actingAsProfile(Profile $profile): Profile
    {
        $this->withToken($this->supabaseToken(['sub' => $profile->id]));

        return $profile;
    }

    /**
     * A Supabase-style access token signed with the fake key, valid for an hour unless the
     * claims say otherwise. Publishes the fake key at Supabase's JWKS endpoint if the test
     * has not published keys itself.
     *
     * @param  array<string, mixed>  $claims  overrides, e.g. ['exp' => time() - 1]
     * @param  string  $signingKey  'trusted' (published in the JWKS) or any other name for a key Supabase never published
     */
    protected function supabaseToken(array $claims = [], string $signingKey = 'trusted', string $keyId = self::TEST_KEY_ID): string
    {
        if (! $this->supabaseKeysFaked) {
            $this->fakeSupabaseKeys();
        }

        $issuer = config('services.supabase.url').'/auth/v1';
        $payload = array_merge([
            'iss' => $issuer,
            'aud' => 'authenticated',
            'sub' => '00000000-0000-4000-8000-000000000000',
            'role' => 'authenticated',
            'iat' => time(),
            'exp' => time() + 3600,
        ], $claims);

        openssl_pkey_export(self::signingKey($signingKey), $privateKeyPem);

        return JWT::encode(array_filter($payload, fn (mixed $value): bool => $value !== null), $privateKeyPem, 'ES256', $keyId);
    }

    /**
     * Publish the trusted fake key at Supabase's JWKS endpoint, under these key ids. Call it
     * again to "rotate" keys: the fake always serves what was published last.
     *
     * @param  list<string>  $keyIds
     */
    protected function fakeSupabaseKeys(array $keyIds = [self::TEST_KEY_ID]): void
    {
        $details = openssl_pkey_get_details(self::signingKey('trusted'));
        // JWK coordinates are 32-byte big-endian values, base64url encoded (RFC 7518 §6.2.1).
        $coordinate = fn (string $bytes): string => JWT::urlsafeB64Encode(str_pad($bytes, 32, "\0", STR_PAD_LEFT));

        $this->publishedSupabaseKeys = ['keys' => array_map(fn (string $keyId): array => [
            'kty' => 'EC', 'crv' => 'P-256', 'alg' => 'ES256', 'use' => 'sig', 'kid' => $keyId,
            'x' => $coordinate($details['ec']['x']), 'y' => $coordinate($details['ec']['y']),
        ], $keyIds)];

        $this->registerSupabaseKeysFake();
    }

    /**
     * Make Supabase's JWKS endpoint fail, as if Supabase were down.
     */
    protected function makeSupabaseKeysUnavailable(): void
    {
        $this->publishedSupabaseKeys = null;

        $this->registerSupabaseKeysFake();
    }

    /**
     * Registered once per test: Http::fake uses the first matching fake, so this one reads
     * the currently published keys instead of being registered again.
     */
    private function registerSupabaseKeysFake(): void
    {
        if ($this->supabaseKeysFaked) {
            return;
        }

        $this->supabaseKeysFaked = true;
        Http::fake([config('services.supabase.url').'/auth/v1/.well-known/jwks.json' => fn () => $this->publishedSupabaseKeys === null
            ? Http::response('Service Unavailable', 503)
            : Http::response($this->publishedSupabaseKeys),
        ]);
    }

    private static function signingKey(string $name): OpenSSLAsymmetricKey
    {
        return self::$signingKeys[$name] ??= openssl_pkey_new([
            'private_key_type' => OPENSSL_KEYTYPE_EC,
            'curve_name' => 'prime256v1',
        ]);
    }
}
