<?php

namespace Tests\Feature;

use App\Models\Distributor;
use App\Models\Profile;
use App\Models\Region;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * X-02: GET /api/me tells the client who is signed in and their role.
 */
class MeTest extends TestCase
{
    use RefreshDatabase;

    public function test_an_admin_gets_their_profile_without_distributor_fields(): void
    {
        $admin = $this->actingAsAdmin(Profile::factory()->admin()->create(['full_name' => 'Ama Mensah']));

        $this->getJson('/api/me')
            ->assertOk()
            ->assertExactJson(['data' => [
                'id' => $admin->id,
                'full_name' => 'Ama Mensah',
                'role' => 'admin',
                'status' => 'active',
            ]]);
    }

    public function test_a_distributor_gets_their_profile_with_region_and_community(): void
    {
        $distributor = $this->actingAsDistributor(Profile::factory()->distributor()->create(['full_name' => 'Kofi Asante']));
        Distributor::factory()->create([
            'profile_id' => $distributor->id,
            'region_id' => Region::factory()->create(['name' => 'Ashanti'])->id,
            'community' => 'Ejisu',
            'trained_on' => '2026-11-20',
        ]);

        $this->getJson('/api/me')
            ->assertOk()
            ->assertExactJson(['data' => [
                'id' => $distributor->id,
                'full_name' => 'Kofi Asante',
                'role' => 'distributor',
                'status' => 'active',
                'region' => 'Ashanti',
                'community' => 'Ejisu',
                'can_screen' => true,
            ]]);
    }

    public function test_a_distributor_registered_before_regions_gets_null_region_and_community(): void
    {
        $this->actingAsDistributor();

        $this->getJson('/api/me')
            ->assertOk()
            ->assertJsonPath('data.region', null)
            ->assertJsonPath('data.community', null)
            ->assertJsonPath('data.can_screen', false);
    }

    public function test_the_phone_number_is_not_returned(): void
    {
        $this->actingAsDistributor(Profile::factory()->distributor()->create(['phone' => '0244123456']));

        $this->assertStringNotContainsString('0244123456', $this->getJson('/api/me')->assertOk()->getContent());
    }

    public function test_401_without_signing_in(): void
    {
        $this->getJson('/api/me')->assertUnauthorized()->assertJsonPath('error.code', 'unauthenticated');
    }

    public function test_403_for_a_deactivated_profile(): void
    {
        $this->actingAsProfile(Profile::factory()->deactivated()->create());

        $this->getJson('/api/me')->assertForbidden()->assertJsonPath('error.code', 'forbidden');
    }
}
