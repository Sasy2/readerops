<?php

namespace Tests\Feature;

use App\Models\DemandActivity;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

/**
 * A-37: admins log demand-building (outreach) activities: date, area, people reached.
 */
class DemandActivityTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Carbon::setTestNow('2026-12-04 10:00:00');
    }

    public function test_an_admin_logs_an_activity(): void
    {
        $admin = $this->actingAsAdmin();

        $response = $this->postJson('/api/admin/demand-activities', [
            'activity_date' => '2026-12-03',
            'area' => 'Makola Market',
            'people_reached' => 120,
        ]);

        $response->assertCreated()->assertExactJson(['data' => [
            'id' => $response->json('data.id'),
            'activity_date' => '2026-12-03',
            'area' => 'Makola Market',
            'people_reached' => 120,
            'logged_by' => $admin->id,
        ]]);
        $this->assertDatabaseHas('demand_activities', ['area' => 'Makola Market', 'people_reached' => 120, 'logged_by' => $admin->id]);
    }

    public function test_the_logger_is_the_signed_in_admin_whatever_the_body_says(): void
    {
        $admin = $this->actingAsAdmin();

        $this->postJson('/api/admin/demand-activities', [
            'activity_date' => '2026-12-03',
            'area' => 'Kejetia',
            'people_reached' => 40,
            'logged_by' => '00000000-0000-4000-8000-000000000000',
        ])->assertCreated()->assertJsonPath('data.logged_by', $admin->id);
    }

    public function test_date_area_and_people_reached_are_required(): void
    {
        $this->actingAsAdmin();

        $this->postJson('/api/admin/demand-activities', [])
            ->assertUnprocessable()
            ->assertJsonPath('error.code', 'validation_failed')
            ->assertJsonValidationErrors(['activity_date', 'area', 'people_reached'], 'error.details');
        $this->assertDatabaseCount('demand_activities', 0);
    }

    public function test_a_future_date_or_a_negative_count_is_refused(): void
    {
        $this->actingAsAdmin();

        $this->postJson('/api/admin/demand-activities', [
            'activity_date' => '2026-12-05',
            'area' => 'Tema',
            'people_reached' => -1,
        ])->assertUnprocessable()->assertJsonValidationErrors(['activity_date', 'people_reached'], 'error.details');
    }

    public function test_an_activity_today_with_nobody_reached_is_accepted(): void
    {
        $this->actingAsAdmin();

        $this->postJson('/api/admin/demand-activities', [
            'activity_date' => '2026-12-04',
            'area' => 'Tema',
            'people_reached' => 0,
        ])->assertCreated();
    }

    public function test_an_admin_lists_activities_newest_first(): void
    {
        $this->actingAsAdmin();
        DemandActivity::factory()->create(['activity_date' => '2026-11-01', 'area' => 'Older']);
        DemandActivity::factory()->create(['activity_date' => '2026-12-01', 'area' => 'Newer']);

        $this->getJson('/api/admin/demand-activities')
            ->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('data.0.area', 'Newer')
            ->assertJsonPath('data.1.area', 'Older')
            ->assertJsonPath('meta.total', 2);
    }

    public function test_an_empty_log_is_an_empty_list(): void
    {
        $this->actingAsAdmin();

        $this->getJson('/api/admin/demand-activities')->assertOk()->assertJsonCount(0, 'data');
    }

    public function test_a_distributor_can_neither_log_nor_list_activities(): void
    {
        $this->actingAsDistributor();
        DemandActivity::factory()->create();

        $this->getJson('/api/admin/demand-activities')->assertForbidden()->assertJsonPath('error.code', 'forbidden');
        $this->postJson('/api/admin/demand-activities', [
            'activity_date' => '2026-12-03',
            'area' => 'Tema',
            'people_reached' => 10,
        ])->assertForbidden();
        $this->assertDatabaseCount('demand_activities', 1);
    }

    public function test_signing_in_is_required(): void
    {
        $this->getJson('/api/admin/demand-activities')->assertUnauthorized();
        $this->postJson('/api/admin/demand-activities', [])->assertUnauthorized();
    }
}
