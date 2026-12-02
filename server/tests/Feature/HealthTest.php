<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\DB;
use RuntimeException;
use Tests\TestCase;

class HealthTest extends TestCase
{
    public function test_health_reports_ok_when_the_database_answers(): void
    {
        $this->getJson('/api/health')
            ->assertOk()
            ->assertExactJson(['status' => 'ok', 'database' => 'ok']);
    }

    public function test_health_reports_degraded_when_the_database_is_down(): void
    {
        DB::shouldReceive('select')->andThrow(new RuntimeException('connection refused'));

        $this->getJson('/api/health')
            ->assertStatus(503)
            ->assertExactJson(['status' => 'degraded', 'database' => 'error']);
    }

    public function test_api_answers_json_even_when_the_client_does_not_ask_for_it(): void
    {
        $this->get('/api/does-not-exist', ['Accept' => 'text/html'])
            ->assertNotFound()
            ->assertHeader('Content-Type', 'application/json');
    }
}
