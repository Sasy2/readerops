<?php

namespace Tests\Feature;

use Illuminate\Auth\GenericUser;
use Tests\TestCase;

/**
 * X-12: /api/* is limited per signed-in user, or per IP when signed out.
 */
class RateLimitTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config(['api.rate_limit_per_minute' => 2]);
    }

    public function test_a_429_in_the_error_shape_after_the_limit(): void
    {
        $this->getJson('/api/health')->assertOk();
        $this->getJson('/api/health')->assertOk();

        $this->getJson('/api/health')
            ->assertStatus(429)
            ->assertHeader('Retry-After')
            ->assertJsonPath('error.code', 'too_many_requests');
    }

    public function test_each_ip_has_its_own_limit_when_signed_out(): void
    {
        $this->fromIp('10.0.0.1', 2);

        $this->withServerVariables(['REMOTE_ADDR' => '10.0.0.1'])->getJson('/api/health')->assertStatus(429);
        $this->withServerVariables(['REMOTE_ADDR' => '10.0.0.2'])->getJson('/api/health')->assertOk();
    }

    public function test_each_signed_in_user_has_their_own_limit_on_a_shared_ip(): void
    {
        $this->actingAs(new GenericUser(['id' => 1]));
        $this->fromIp('10.0.0.9', 2);
        $this->withServerVariables(['REMOTE_ADDR' => '10.0.0.9'])->getJson('/api/health')->assertStatus(429);

        // Same IP (e.g. distributors sharing a phone network), another user: not blocked.
        $this->actingAs(new GenericUser(['id' => 2]));
        $this->withServerVariables(['REMOTE_ADDR' => '10.0.0.9'])->getJson('/api/health')->assertOk();
    }

    public function test_the_limit_comes_from_config(): void
    {
        config(['api.rate_limit_per_minute' => 5]);

        $this->fromIp('10.0.0.3', 5);
        $this->withServerVariables(['REMOTE_ADDR' => '10.0.0.3'])->getJson('/api/health')->assertStatus(429);
    }

    private function fromIp(string $ip, int $times): void
    {
        for ($i = 0; $i < $times; $i++) {
            $this->withServerVariables(['REMOTE_ADDR' => $ip])->getJson('/api/health')->assertOk();
        }
    }
}
