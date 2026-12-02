<?php

namespace Tests\Feature;

use Tests\TestCase;

class ApiDocsTest extends TestCase
{
    public function test_docs_are_closed_in_production(): void
    {
        $this->app->detectEnvironment(fn () => 'production');

        $this->get('/docs/api')->assertForbidden();
        $this->get('/docs/api.json')->assertForbidden();
    }

    public function test_spec_lists_the_health_endpoint_and_the_bearer_scheme(): void
    {
        $this->app->detectEnvironment(fn () => 'local');

        $this->get('/docs/api')->assertOk();

        $this->getJson('/docs/api.json')
            ->assertOk()
            ->assertJsonPath('paths./health.get.operationId', 'health')
            ->assertJsonPath('components.securitySchemes.http.scheme', 'bearer');
    }
}
