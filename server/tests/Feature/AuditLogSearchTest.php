<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\Profile;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

/**
 * A-55, A-56: admins search the audit log; nothing can edit or delete it.
 */
class AuditLogSearchTest extends TestCase
{
    use RefreshDatabase;

    public function test_an_admin_sees_the_log_newest_first(): void
    {
        $this->actingAsAdmin();
        $older = $this->log(['created_at' => '2026-12-01 09:00:00']);
        $newer = $this->log(['created_at' => '2026-12-02 09:00:00']);

        $this->getJson('/api/admin/audit-logs')
            ->assertOk()
            ->assertJsonPath('data.0.id', $newer->id)
            ->assertJsonPath('data.1.id', $older->id)
            ->assertJsonPath('data.0.new_values', ['name' => 'Kumasi'])
            ->assertJsonPath('meta.total', 2);
    }

    public function test_the_log_is_filtered_by_user(): void
    {
        $admin = $this->actingAsAdmin();
        $mine = $this->log(['user_id' => $admin->id]);
        $this->log(['user_id' => Profile::factory()->admin()->create()->id]);

        $this->getJson("/api/admin/audit-logs?user_id={$admin->id}")
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $mine->id);
    }

    public function test_the_log_is_filtered_by_action(): void
    {
        $this->actingAsAdmin();
        $this->log(['action' => 'created']);
        $deleted = $this->log(['action' => 'deleted']);

        $this->getJson('/api/admin/audit-logs?action=deleted')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $deleted->id);
    }

    public function test_the_date_range_includes_both_whole_days(): void
    {
        $this->actingAsAdmin();
        $this->log(['created_at' => '2026-11-30 23:59:59']);
        $first = $this->log(['created_at' => '2026-12-01 00:00:00']);
        $last = $this->log(['created_at' => '2026-12-02 23:59:59']);
        $this->log(['created_at' => '2026-12-03 00:00:00']);

        $this->getJson('/api/admin/audit-logs?from=2026-12-01&to=2026-12-02')
            ->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('data.0.id', $last->id)
            ->assertJsonPath('data.1.id', $first->id);
    }

    public function test_invalid_filters_are_a_validation_error(): void
    {
        $this->actingAsAdmin();

        $this->getJson('/api/admin/audit-logs?user_id=nope&action=edited&from=2026-12-02&to=2026-12-01')
            ->assertUnprocessable()
            ->assertJsonPath('error.code', 'validation_failed')
            ->assertJsonValidationErrors(['user_id', 'action', 'to'], 'error.details');
    }

    public function test_a_distributor_cannot_read_the_log(): void
    {
        $this->actingAsDistributor();

        $this->getJson('/api/admin/audit-logs')->assertForbidden();
    }

    public function test_a_signed_out_request_cannot_read_the_log(): void
    {
        $this->getJson('/api/admin/audit-logs')->assertUnauthorized();
    }

    public function test_no_route_edits_or_deletes_the_log(): void
    {
        $writeRoutes = collect(Route::getRoutes()->getRoutes())
            ->filter(fn ($route): bool => str_contains($route->uri(), 'audit-log'))
            ->flatMap(fn ($route): array => $route->methods())
            ->diff(['GET', 'HEAD']);

        $this->assertEmpty($writeRoutes);
    }

    /**
     * A log row, inserted with its created_at: the row can't be updated afterwards.
     *
     * @param  array<string, mixed>  $attributes
     */
    private function log(array $attributes = []): AuditLog
    {
        $log = (new AuditLog)->forceFill([
            'action' => 'created',
            'entity_type' => 'regions',
            'entity_id' => '1',
            'new_values' => ['name' => 'Kumasi'],
            ...$attributes,
        ]);
        $log->save();

        return $log;
    }
}
