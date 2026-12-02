<?php

namespace Tests\Feature;

use Tests\TestCase;

/**
 * X-12: only the client at CLIENT_URL may call the API from a browser.
 */
class CorsTest extends TestCase
{
    private const CLIENT = 'http://localhost:3000';

    public function test_the_client_passes_the_preflight(): void
    {
        $this->call('OPTIONS', '/api/health', server: [
            'HTTP_ORIGIN' => self::CLIENT,
            'HTTP_ACCESS_CONTROL_REQUEST_METHOD' => 'POST',
            'HTTP_ACCESS_CONTROL_REQUEST_HEADERS' => 'authorization, content-type',
        ])
            ->assertNoContent()
            ->assertHeader('Access-Control-Allow-Origin', self::CLIENT)
            ->assertHeader('Access-Control-Max-Age', '3600');
    }

    public function test_the_client_can_call_the_api_and_read_the_request_id(): void
    {
        $response = $this->getJson('/api/health', ['Origin' => self::CLIENT])
            ->assertOk()
            ->assertHeader('Access-Control-Allow-Origin', self::CLIENT);

        $this->assertStringContainsString('X-Request-Id', $response->headers->get('Access-Control-Expose-Headers'));
    }

    public function test_other_sites_are_not_allowed(): void
    {
        $allowed = $this->getJson('/api/health', ['Origin' => 'https://evil.example'])
            ->headers->get('Access-Control-Allow-Origin');

        // With one allowed origin Laravel always answers with that origin; the browser
        // blocks the response because it does not match the calling site.
        $this->assertNotSame('https://evil.example', $allowed);
        $this->assertNotSame('*', $allowed);
    }
}
