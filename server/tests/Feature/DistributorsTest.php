<?php

namespace Tests\Feature;

use App\Models\Distributor;
use App\Models\DistributorStock;
use App\Models\Profile;
use App\Models\Region;
use App\Models\StockRequest;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

/**
 * A-01, A-02, A-07: admins register distributors, list and view them, and move them between
 * regions.
 */
class DistributorsTest extends TestCase
{
    use RefreshDatabase;

    private const ADMIN_USERS = 'http://supabase.test/auth/v1/admin/users';

    private const NEW_USER_ID = '7b2d3e4f-2222-4333-8444-555566667777';

    protected function setUp(): void
    {
        parent::setUp();

        config(['services.supabase.service_role_key' => 'sb_secret_test_service_role_key']);
    }

    public function test_an_admin_registers_a_distributor_with_a_phone_and_pin(): void
    {
        $this->actingAsAdmin();
        $region = Region::factory()->create(['name' => 'Ashanti']);
        Http::fake([self::ADMIN_USERS => Http::response(['id' => self::NEW_USER_ID])]);

        $response = $this->postJson('/api/admin/distributors', [
            'full_name' => 'Kofi Asante',
            'phone' => '024 123 4567',
            'region_id' => $region->id,
            'community' => 'Ejisu',
            'pin' => '482913',
        ]);

        $response->assertCreated()
            ->assertJsonPath('data.id', self::NEW_USER_ID)
            ->assertJsonPath('data.phone', '+233241234567')
            ->assertJsonPath('data.region', ['id' => $region->id, 'name' => 'Ashanti'])
            ->assertJsonPath('data.community', 'Ejisu')
            ->assertJsonPath('data.trained_on', null)
            ->assertJsonPath('data.status', 'active')
            ->assertJsonPath('data.stock_held', 0)
            ->assertJsonPath('data.last_activity_at', null);

        // The login email is built from the phone, so the admin never types it.
        Http::assertSent(fn (Request $request): bool => $request->url() === self::ADMIN_USERS
            && $request->data()['email'] === '233241234567@phone.readerops.invalid'
            && $request->data()['password'] === '482913');
        $this->assertDatabaseHas('profiles', ['id' => self::NEW_USER_ID, 'role' => 'distributor', 'phone' => '+233241234567']);
        $this->assertDatabaseHas('distributors', ['profile_id' => self::NEW_USER_ID, 'region_id' => $region->id, 'community' => 'Ejisu']);
        $this->assertDatabaseHas('audit_logs', ['entity_type' => 'distributors', 'entity_id' => self::NEW_USER_ID, 'action' => 'created']);
    }

    public function test_an_admin_registers_a_distributor_with_an_email_and_password(): void
    {
        $this->actingAsAdmin();
        Http::fake([self::ADMIN_USERS => Http::response(['id' => self::NEW_USER_ID])]);

        $this->postJson('/api/admin/distributors', [
            'full_name' => 'Abena Boateng',
            'phone' => '0201234567',
            'region_id' => Region::factory()->create()->id,
            'community' => 'Bekwai',
            'email' => 'abena@example.test',
            'password' => 'long-enough-password',
        ])->assertCreated();

        Http::assertSent(fn (Request $request): bool => $request->url() === self::ADMIN_USERS
            && $request->data()['email'] === 'abena@example.test');
        $this->assertDatabaseHas('profiles', ['id' => self::NEW_USER_ID, 'phone' => '+233201234567']);
    }

    public function test_a_phone_that_already_has_a_login_is_a_validation_error(): void
    {
        $this->actingAsAdmin();
        Http::fake([self::ADMIN_USERS => Http::response(['code' => 422, 'error_code' => 'email_exists'], 422)]);

        $this->postJson('/api/admin/distributors', [
            'full_name' => 'Kofi Asante',
            'phone' => '024 123 4567',
            'region_id' => Region::factory()->create()->id,
            'community' => 'Ejisu',
            'pin' => '482913',
        ])
            ->assertUnprocessable()
            ->assertJsonPath('error.details.phone.0', 'This phone number already has an account.');

        $this->assertDatabaseCount('distributors', 0);
    }

    public function test_registering_needs_a_valid_phone_region_and_one_kind_of_login(): void
    {
        $this->actingAsAdmin();

        $this->postJson('/api/admin/distributors', ['full_name' => 'Kofi', 'phone' => '12345', 'region_id' => 999])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['phone', 'region_id', 'community', 'pin', 'email'], 'error.details');

        $this->postJson('/api/admin/distributors', [
            'full_name' => 'Kofi', 'phone' => '0241234567', 'region_id' => Region::factory()->create()->id,
            'community' => 'Ejisu', 'pin' => '12345', 'email' => 'kofi@example.test', 'password' => 'long-enough-password',
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['pin'], 'error.details');

        Http::assertNotSent(fn (Request $request): bool => $request->url() === self::ADMIN_USERS);
    }

    public function test_an_admin_lists_distributors_with_stock_held_and_last_activity(): void
    {
        $this->actingAsAdmin();
        $kofi = Distributor::factory()->create(['profile_id' => Profile::factory()->distributor()->create(['full_name' => 'Kofi Asante'])]);
        DistributorStock::factory()->create(['distributor_id' => $kofi->profile_id, 'lens_power' => '1.50', 'quantity' => 4]);
        DistributorStock::factory()->create(['distributor_id' => $kofi->profile_id, 'lens_power' => '2.00', 'quantity' => 6]);
        StockRequest::factory()->create(['distributor_id' => $kofi->profile_id, 'created_at' => '2026-12-03 10:00:00']);
        $abena = Profile::factory()->distributor()->deactivated()->create(['full_name' => 'Abena Boateng']);
        Profile::factory()->admin()->create();

        $this->getJson('/api/admin/distributors')
            ->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('data.0.id', $abena->id)
            ->assertJsonPath('data.0.status', 'deactivated')
            // Registered before #20: listed, with no region yet.
            ->assertJsonPath('data.0.region', null)
            ->assertJsonPath('data.0.stock_held', 0)
            ->assertJsonPath('data.1.id', $kofi->profile_id)
            ->assertJsonPath('data.1.stock_held', 10)
            ->assertJsonPath('data.1.last_activity_at', '2026-12-03T10:00:00Z')
            ->assertJsonPath('meta.per_page', 50);
    }

    public function test_an_admin_views_one_distributor(): void
    {
        $this->actingAsAdmin();
        $distributor = Distributor::factory()->create(['community' => 'Ejisu']);

        $this->getJson("/api/admin/distributors/{$distributor->profile_id}")
            ->assertOk()
            ->assertJsonPath('data.id', $distributor->profile_id)
            ->assertJsonPath('data.community', 'Ejisu');
    }

    public function test_only_distributors_are_found_here(): void
    {
        $admin = $this->actingAsAdmin();

        $this->getJson("/api/admin/distributors/{$admin->id}")->assertNotFound();
        $this->patchJson("/api/admin/distributors/{$admin->id}", ['community' => 'Ejisu'])->assertNotFound();
        $this->assertDatabaseCount('distributors', 0);
    }

    public function test_an_admin_moves_a_distributor_to_another_region(): void
    {
        $this->actingAsAdmin();
        $distributor = Distributor::factory()->create(['community' => 'Ejisu']);
        $volta = Region::factory()->create(['name' => 'Volta']);

        $this->patchJson("/api/admin/distributors/{$distributor->profile_id}", ['region_id' => $volta->id])
            ->assertOk()
            ->assertJsonPath('data.region.name', 'Volta')
            ->assertJsonPath('data.community', 'Ejisu');

        $this->assertDatabaseHas('audit_logs', ['entity_type' => 'distributors', 'action' => 'updated']);
    }

    public function test_moving_a_distributor_registered_before_regions_gives_them_a_row(): void
    {
        $this->actingAsAdmin();
        $profile = Profile::factory()->distributor()->create();
        $region = Region::factory()->create();

        $this->patchJson("/api/admin/distributors/{$profile->id}", ['region_id' => $region->id, 'community' => 'Ejisu'])
            ->assertOk()
            ->assertJsonPath('data.region.id', $region->id);

        $this->assertDatabaseHas('distributors', ['profile_id' => $profile->id, 'region_id' => $region->id]);
    }

    public function test_a_distributor_cannot_use_these_endpoints(): void
    {
        $distributor = $this->actingAsDistributor();

        $this->getJson('/api/admin/distributors')->assertForbidden();
        $this->getJson("/api/admin/distributors/{$distributor->id}")->assertForbidden();
        $this->postJson('/api/admin/distributors', [])->assertForbidden();
    }
}
