<?php

namespace Tests\Feature;

use App\Models\Region;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * A-01: admins create, edit and list the regions distributors work in.
 */
class RegionsTest extends TestCase
{
    use RefreshDatabase;

    public function test_an_admin_lists_regions_sorted_by_name(): void
    {
        $this->actingAsAdmin();
        $volta = Region::factory()->create(['name' => 'Volta', 'description' => null]);
        $ashanti = Region::factory()->create(['name' => 'Ashanti', 'description' => 'Kumasi and around']);

        $this->getJson('/api/admin/regions')
            ->assertOk()
            ->assertExactJson(['data' => [
                ['id' => $ashanti->id, 'name' => 'Ashanti', 'description' => 'Kumasi and around'],
                ['id' => $volta->id, 'name' => 'Volta', 'description' => null],
            ]]);
    }

    public function test_the_list_is_empty_when_there_are_no_regions(): void
    {
        $this->actingAsAdmin();

        $this->getJson('/api/admin/regions')->assertOk()->assertExactJson(['data' => []]);
    }

    public function test_an_admin_creates_a_region(): void
    {
        $this->actingAsAdmin();

        $response = $this->postJson('/api/admin/regions', ['name' => 'Ashanti', 'description' => 'Kumasi and around'])
            ->assertCreated()
            ->assertJsonPath('data.name', 'Ashanti')
            ->assertJsonPath('data.description', 'Kumasi and around');

        $this->assertDatabaseHas('regions', ['id' => $response->json('data.id'), 'name' => 'Ashanti']);
    }

    public function test_a_region_can_be_created_without_a_description(): void
    {
        $this->actingAsAdmin();

        $this->postJson('/api/admin/regions', ['name' => 'Volta'])
            ->assertCreated()
            ->assertJsonPath('data.description', null);
    }

    public function test_a_new_region_needs_a_name(): void
    {
        $this->actingAsAdmin();

        $this->postJson('/api/admin/regions', ['description' => 'No name'])
            ->assertUnprocessable()
            ->assertJsonPath('error.code', 'validation_failed')
            ->assertJsonValidationErrors(['name'], 'error.details');

        $this->assertDatabaseCount('regions', 0);
    }

    public function test_region_names_are_unique(): void
    {
        $this->actingAsAdmin();
        Region::factory()->create(['name' => 'Ashanti']);

        $this->postJson('/api/admin/regions', ['name' => 'Ashanti'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['name'], 'error.details');

        $this->assertDatabaseCount('regions', 1);
    }

    public function test_a_name_or_description_that_is_too_long_is_refused(): void
    {
        $this->actingAsAdmin();

        $this->postJson('/api/admin/regions', ['name' => str_repeat('a', 121), 'description' => str_repeat('a', 1001)])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['name', 'description'], 'error.details');
    }

    public function test_an_admin_views_a_region(): void
    {
        $this->actingAsAdmin();
        $region = Region::factory()->create(['name' => 'Ashanti', 'description' => 'Kumasi and around']);

        $this->getJson("/api/admin/regions/{$region->id}")
            ->assertOk()
            ->assertExactJson(['data' => ['id' => $region->id, 'name' => 'Ashanti', 'description' => 'Kumasi and around']]);
    }

    public function test_an_admin_edits_a_region(): void
    {
        $this->actingAsAdmin();
        $region = Region::factory()->create(['name' => 'Ashanti', 'description' => 'Old notes']);

        $this->patchJson("/api/admin/regions/{$region->id}", ['name' => 'Ashanti North', 'description' => 'New notes'])
            ->assertOk()
            ->assertExactJson(['data' => ['id' => $region->id, 'name' => 'Ashanti North', 'description' => 'New notes']]);

        $this->assertDatabaseHas('regions', ['id' => $region->id, 'name' => 'Ashanti North', 'description' => 'New notes']);
    }

    public function test_an_edit_changes_only_the_fields_sent(): void
    {
        $this->actingAsAdmin();
        $region = Region::factory()->create(['name' => 'Ashanti', 'description' => 'Kumasi and around']);

        $this->patchJson("/api/admin/regions/{$region->id}", ['description' => null])
            ->assertOk()
            ->assertJsonPath('data.name', 'Ashanti')
            ->assertJsonPath('data.description', null);
    }

    public function test_a_region_can_keep_its_own_name_but_not_take_another_regions(): void
    {
        $this->actingAsAdmin();
        $ashanti = Region::factory()->create(['name' => 'Ashanti']);
        Region::factory()->create(['name' => 'Volta']);

        $this->patchJson("/api/admin/regions/{$ashanti->id}", ['name' => 'Ashanti'])->assertOk();

        $this->patchJson("/api/admin/regions/{$ashanti->id}", ['name' => 'Volta'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['name'], 'error.details');
        $this->assertSame('Ashanti', $ashanti->fresh()->name);
    }

    public function test_an_edit_cannot_blank_the_name(): void
    {
        $this->actingAsAdmin();
        $region = Region::factory()->create(['name' => 'Ashanti']);

        $this->patchJson("/api/admin/regions/{$region->id}", ['name' => ''])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['name'], 'error.details');
    }

    public function test_creating_and_editing_a_region_is_audited(): void
    {
        $admin = $this->actingAsAdmin();

        $id = $this->postJson('/api/admin/regions', ['name' => 'Ashanti'])->assertCreated()->json('data.id');
        $this->patchJson("/api/admin/regions/{$id}", ['name' => 'Ashanti North'])->assertOk();

        $this->assertDatabaseHas('audit_logs', ['entity_type' => 'regions', 'entity_id' => (string) $id, 'action' => 'created', 'user_id' => $admin->id]);
        $this->assertDatabaseHas('audit_logs', ['entity_type' => 'regions', 'entity_id' => (string) $id, 'action' => 'updated', 'user_id' => $admin->id]);
    }

    public function test_an_unknown_region_is_404(): void
    {
        $this->actingAsAdmin();

        $this->getJson('/api/admin/regions/999')->assertNotFound()->assertJsonPath('error.code', 'not_found');
        $this->patchJson('/api/admin/regions/999', ['name' => 'Volta'])->assertNotFound();
        $this->getJson('/api/admin/regions/not-a-number')->assertNotFound();
    }

    public function test_a_distributor_cannot_manage_regions(): void
    {
        $this->actingAsDistributor();
        $region = Region::factory()->create(['name' => 'Ashanti']);

        $this->getJson('/api/admin/regions')->assertForbidden();
        $this->getJson("/api/admin/regions/{$region->id}")->assertForbidden();
        $this->postJson('/api/admin/regions', ['name' => 'Volta'])->assertForbidden();
        $this->patchJson("/api/admin/regions/{$region->id}", ['name' => 'Volta'])->assertForbidden();

        $this->assertDatabaseCount('regions', 1);
        $this->assertSame('Ashanti', $region->fresh()->name);
    }

    public function test_regions_need_a_signed_in_user(): void
    {
        $this->getJson('/api/admin/regions')->assertUnauthorized();
        $this->postJson('/api/admin/regions', ['name' => 'Volta'])->assertUnauthorized();
    }
}
