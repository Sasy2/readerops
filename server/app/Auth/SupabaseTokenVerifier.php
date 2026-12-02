<?php

namespace App\Auth;

use Firebase\JWT\JWK;
use Firebase\JWT\JWT;
use Firebase\JWT\Key;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Symfony\Component\HttpKernel\Exception\ServiceUnavailableHttpException;
use Throwable;

/**
 * Verifies a Supabase access token (docs/auth.md > How Laravel verifies a token) with the
 * project's public keys from its JWKS endpoint. Laravel holds no signing secret.
 */
class SupabaseTokenVerifier
{
    private const KEYS_CACHE_KEY = 'supabase.jwks';

    private const KEYS_CACHE_SECONDS = 3600;

    /**
     * A token with an unknown key id (Supabase rotated its keys) triggers a refetch, but at
     * most this often, so invented key ids cannot make us hammer Supabase.
     */
    private const REFETCH_COOLDOWN_SECONDS = 60;

    private const AUDIENCE = 'authenticated';

    /**
     * Verify the token and return its claims.
     *
     * @return array{sub: string, exp: int, aud: string|list<string>, iss: string, ...}
     *
     * @throws AuthenticationException when the token is malformed, forged, expired or not ours
     * @throws ServiceUnavailableHttpException when Supabase's public keys cannot be fetched
     */
    public function verify(string $token): array
    {
        // Rejected before any network call, so junk tokens cannot make us fetch keys.
        // Supabase always names the signing key (`kid`) in the token header.
        $keyId = $this->keyIdOf($token);
        if ($keyId === null) {
            throw new AuthenticationException('Invalid token.');
        }

        try {
            $claims = (array) JWT::decode($token, $this->keysFor($keyId));
        } catch (ServiceUnavailableHttpException $unavailable) {
            throw $unavailable;
        } catch (Throwable) {
            // Bad encoding, wrong signature, unknown key, expired, not yet valid: all a 401.
            throw new AuthenticationException('Invalid token.');
        }

        $this->assertIsOurs($claims);

        /** @var array{sub: string, exp: int, aud: string|list<string>, iss: string} $claims */
        return $claims;
    }

    /**
     * The library only checks the signature and time claims; these make sure the token was
     * issued by our project, for a signed-in user, and does expire.
     *
     * @param  array<string, mixed>  $claims
     */
    private function assertIsOurs(array $claims): void
    {
        $audiences = (array) ($claims['aud'] ?? []);

        $isOurs = isset($claims['exp'])
            && ($claims['iss'] ?? null) === $this->issuer()
            && in_array(self::AUDIENCE, $audiences, true)
            && is_string($claims['sub'] ?? null)
            && Str::isUuid($claims['sub']);

        if (! $isOurs) {
            throw new AuthenticationException('Invalid token.');
        }
    }

    /**
     * The public keys, refetched once if the token is signed with a key we have not seen.
     *
     * @return array<string, Key>
     */
    private function keysFor(string $keyId): array
    {
        $keys = JWK::parseKeySet(Cache::remember(self::KEYS_CACHE_KEY, self::KEYS_CACHE_SECONDS, $this->fetchKeys(...)));

        if (! isset($keys[$keyId]) && Cache::add(self::KEYS_CACHE_KEY.'.refetched', true, self::REFETCH_COOLDOWN_SECONDS)) {
            $jwks = $this->fetchKeys();
            Cache::put(self::KEYS_CACHE_KEY, $jwks, self::KEYS_CACHE_SECONDS);
            $keys = JWK::parseKeySet($jwks);
        }

        return $keys;
    }

    /**
     * @return array{keys: list<array<string, mixed>>}
     */
    private function fetchKeys(): array
    {
        try {
            return Http::timeout(5)->get($this->issuer().'/.well-known/jwks.json')->throw()->json();
        } catch (Throwable) {
            throw new ServiceUnavailableHttpException(30, 'Cannot fetch Supabase signing keys.');
        }
    }

    /**
     * The signing key id from the token header, or null if this is not a three-part JWT.
     */
    private function keyIdOf(string $token): ?string
    {
        $parts = explode('.', $token);
        if (count($parts) !== 3) {
            return null;
        }

        try {
            $header = json_decode(JWT::urlsafeB64Decode($parts[0]), true);
        } catch (Throwable) {
            return null;
        }

        return is_array($header) && is_string($header['kid'] ?? null) && $header['kid'] !== '' ? $header['kid'] : null;
    }

    private function issuer(): string
    {
        return config('services.supabase.url').'/auth/v1';
    }
}
