<?php

namespace Tests\Feature;

use Illuminate\Support\Str;
use Tests\TestCase;

/**
 * X-07: every response carries an X-Request-Id that matches the logs.
 */
class RequestIdTest extends TestCase
{
    public function test_a_request_id_is_generated_when_the_client_sends_none(): void
    {
        $requestId = $this->getJson('/api/health')->headers->get('X-Request-Id');

        $this->assertTrue(Str::isUuid($requestId));
    }

    public function test_web_routes_get_a_request_id_too(): void
    {
        $this->assertTrue(Str::isUuid($this->get('/')->headers->get('X-Request-Id')));
    }

    public function test_a_safe_client_request_id_is_reused(): void
    {
        $this->getJson('/api/health', ['X-Request-Id' => 'client-abc.123_XYZ'])
            ->assertHeader('X-Request-Id', 'client-abc.123_XYZ');
    }

    public function test_an_unsafe_client_request_id_is_replaced(): void
    {
        foreach (["forged\nERROR: fake line", 'has spaces in it', 'short', str_repeat('a', 129)] as $unsafe) {
            $requestId = $this->getJson('/api/health', ['X-Request-Id' => $unsafe])->headers->get('X-Request-Id');

            $this->assertTrue(Str::isUuid($requestId), "Kept unsafe id: $unsafe");
        }
    }
}
