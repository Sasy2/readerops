<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Route;
use Tests\Fixtures\ErrorDocsController;
use Tests\TestCase;

class ApiDocsTest extends TestCase
{
    public function test_docs_are_closed_in_production(): void
    {
        $this->app->detectEnvironment(fn () => 'production');

        // https: production redirects plain http before the docs gate is reached.
        $this->get('https://localhost/docs/api')->assertForbidden();
        $this->get('https://localhost/docs/api.json')->assertForbidden();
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

    public function test_spec_documents_errors_in_the_api_error_shape(): void
    {
        $this->app->detectEnvironment(fn () => 'local');
        Route::middleware('api')->prefix('api')->post('error-docs', [ErrorDocsController::class, 'store']);

        $responses = $this->getJson('/docs/api.json')->assertOk()->json('paths./error-docs.post.responses');

        foreach ([422 => 'validation_failed', 403 => 'forbidden', 404 => 'not_found'] as $status => $code) {
            $error = $responses[$status]['content']['application/json']['schema']['properties']['error'] ?? null;

            $this->assertNotNull($error, "Swagger lists no $status response in the API error shape");
            $this->assertSame([$code], $error['properties']['code']['enum']);
            $this->assertSame(['code', 'message', 'details', 'request_id'], $error['required']);
        }
    }
}
