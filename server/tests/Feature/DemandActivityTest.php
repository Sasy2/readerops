<?php

namespace Tests\Feature;

use App\Models\DemandActivity;
use App\Models\Region;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * A-37: admins log demand-building activities (date, area, people reached) and list them.
 */
class DemandActivityTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo('2026-12-06 12:00:00');
    }

    public function test_an_admin_logs_an_activity(): void
    {
        $admin = $this->actingAsAdmin();
        $region = Region::factory()->create(['name' => 'Greater Accra']);

        $this->postJson('/api/admin/demand-activities', [
            'held_on' => '2026-12-05',
            'region_id' => $region->id,
            'area' => 'Makola market',
            'people_reached' => 120,
            'description' => 'Talk at the market entrance',
        ])
            ->assertCreated()
            ->assertJsonPath('data.held_on', '2026-12-05')
            ->assertJsonPath('data.region', ['id' => $region->id, 'name' => 'Greater Accra'])
            ->assertJsonPath('data.area', 'Makola market')
            ->assertJsonPath('data.people_reached', 120)
            ->assertJsonPath('data.description', 'Talk at the market entrance')
            // From the sign-in, never the body.
            ->assertJsonPath('data.recorded_by', $admin->id);

        $this->assertSame(1, DemandActivity::count());
    }

    public function test_the_region_and_description_are_optional(): void
    {
        $this->actingAsAdmin();

        $this->postJson('/api/admin/demand-activities', ['held_on' => '2026-12-06', 'area' => 'Church hall, Tema', 'people_reached' => 0])
            ->assertCreated()
            ->assertJsonPath('data.region', null)
            ->assertJsonPath('data.description', null);
    }

    public function test_invalid_input_is_refused(): void
    {
        $this->actingAsAdmin();

        $this->postJson('/api/admin/demand-activities', [])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['held_on', 'area', 'people_reached'], 'error.details');

        $valid = ['held_on' => '2026-12-05', 'area' => 'Makola market', 'people_reached' => 120];
        $cases = [
            'held_on' => ['held_on' => '2026-12-07'],
            'people_reached' => ['people_reached' => -1],
            'region_id' => ['region_id' => 999],
            'area' => ['area' => str_repeat('a', 121)],
        ];
        foreach ($cases as $field => $change) {
            $this->postJson('/api/admin/demand-activities', [...$valid, ...$change])
                ->assertUnprocessable()
                ->assertJsonValidationErrors([$field], 'error.details');
        }
        $this->assertSame(0, DemandActivity::count());
    }

    public function test_activities_are_listed_most_recent_first_and_filtered(): void
    {
        [$north, $south] = Region::factory()->count(2)->create();
        $older = DemandActivity::factory()->create(['held_on' => '2026-11-20', 'region_id' => $north->id]);
        $newer = DemandActivity::factory()->create(['held_on' => '2026-12-04', 'region_id' => $north->id]);
        $elsewhere = DemandActivity::factory()->create(['held_on' => '2026-12-01', 'region_id' => $south->id]);
        $this->actingAsAdmin();

        $this->getJson('/api/admin/demand-activities')
            ->assertOk()
            ->assertJsonPath('data.*.id', [$newer->id, $elsewhere->id, $older->id])
            ->assertJsonPath('meta.total', 3);
        $this->getJson("/api/admin/demand-activities?region_id={$north->id}")
            ->assertJsonPath('data.*.id', [$newer->id, $older->id]);
        $this->getJson('/api/admin/demand-activities?from=2026-12-01&to=2026-12-04')
            ->assertJsonPath('data.*.id', [$newer->id, $elsewhere->id]);
        $this->getJson('/api/admin/demand-activities?from=2026-12-05&to=2026-12-01')
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['to'], 'error.details');
    }

    public function test_logging_an_activity_is_audited(): void
    {
        $admin = $this->actingAsAdmin();

        $id = $this->postJson('/api/admin/demand-activities', ['held_on' => '2026-12-05', 'area' => 'Makola market', 'people_reached' => 120])
            ->assertCreated()
            ->json('data.id');

        $this->assertDatabaseHas('audit_logs', ['entity_type' => 'demand_activities', 'entity_id' => (string) $id, 'action' => 'created', 'user_id' => $admin->id]);
    }

    public function test_distributors_and_signed_out_requests_cannot_use_the_log(): void
    {
        $this->actingAsDistributor();
        $this->getJson('/api/admin/demand-activities')->assertForbidden();
        $this->postJson('/api/admin/demand-activities', ['held_on' => '2026-12-05', 'area' => 'Makola market', 'people_reached' => 120])->assertForbidden();

        $this->withToken('')->getJson('/api/admin/demand-activities')->assertUnauthorized();
        $this->assertSame(0, DemandActivity::count());
    }
}
