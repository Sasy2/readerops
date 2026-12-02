<?php

namespace Tests\Feature;

use Tests\TestCase;

/**
 * X-12: production only answers over HTTPS.
 */
class HttpsTest extends TestCase
{
    public function test_production_redirects_http_to_https_keeping_path_and_query(): void
    {
        $this->app->detectEnvironment(fn () => 'production');

        $this->get('http://api.example/api/health?x=1')
            ->assertStatus(308)
            ->assertRedirect('https://api.example/api/health?x=1');
    }

    public function test_production_redirect_keeps_the_method_for_a_post(): void
    {
        $this->app->detectEnvironment(fn () => 'production');

        // 308, unlike 301/302, tells the client to repeat the POST (with its body) on https.
        $this->post('http://api.example/api/health')->assertStatus(308);
    }

    public function test_production_serves_https_requests(): void
    {
        $this->app->detectEnvironment(fn () => 'production');

        $this->getJson('https://api.example/api/health')->assertOk();
    }

    public function test_production_behind_a_trusted_proxy_serves_requests_that_arrived_over_https(): void
    {
        $this->app->detectEnvironment(fn () => 'production');
        config(['trustedproxy.proxies' => '*']);

        $this->getJson('http://api.example/api/health', ['X-Forwarded-Proto' => 'https'])->assertOk();
    }

    public function test_an_untrusted_client_cannot_skip_the_redirect_with_a_forwarded_header(): void
    {
        $this->app->detectEnvironment(fn () => 'production');

        $this->get('http://api.example/api/health', ['X-Forwarded-Proto' => 'https'])->assertStatus(308);
    }

    public function test_local_development_stays_on_http(): void
    {
        $this->app->detectEnvironment(fn () => 'local');

        $this->getJson('http://localhost/api/health')->assertOk();
    }
}
