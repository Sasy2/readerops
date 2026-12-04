<?php

namespace Tests\Feature;

use App\Enums\ProfileStatus;
use App\Models\Distributor;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

/**
 * A-03 to A-06: admins record a distributor's training, deactivate them and reset their PIN.
 */
class DistributorAccessTest extends TestCase
{
    use RefreshDatabase;

    private const ADMIN_USERS = 'http://supabase.test/auth/v1/admin/users';

    protected function setUp(): void
    {
        parent::setUp();

        config(['services.supabase.service_role_key' => 'sb_secret_test_service_role_key']);
    }

    public function test_a_distributor_cannot_screen_until_their_training_is_recorded(): void
    {
        $distributor = Distributor::factory()->create();

        $this->actingAsProfile($distributor->profile);
        $this->getJson('/api/me')->assertJsonPath('data.can_screen', false);

        $this->actingAsAdmin();
        $this->putJson("/api/admin/distributors/{$distributor->profile_id}/training", ['trained_on' => '2026-11-20'])
            ->assertOk()
            ->assertJsonPath('data.trained_on', '2026-11-20');

        $this->actingAsProfile($distributor->profile);
        $this->getJson('/api/me')->assertJsonPath('data.can_screen', true);
        $this->assertDatabaseHas('audit_logs', ['entity_type' => 'distributors', 'entity_id' => $distributor->profile_id, 'action' => 'updated']);
    }

    public function test_the_training_date_must_be_a_real_day_not_in_the_future(): void
    {
        $this->actingAsAdmin();
        $distributor = Distributor::factory()->create();

        $this->putJson("/api/admin/distributors/{$distributor->profile_id}/training", ['trained_on' => now()->addDay()->toDateString()])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['trained_on'], 'error.details');
        $this->putJson("/api/admin/distributors/{$distributor->profile_id}/training", ['trained_on' => '20/11/2026'])
            ->assertUnprocessable();

        $this->assertNull($distributor->fresh()->trained_on);
    }

    public function test_an_admin_deactivates_a_distributor_and_their_access_ends_at_once(): void
    {
        $this->actingAsAdmin();
        $distributor = Distributor::factory()->create();
        Http::fake([self::ADMIN_USERS.'/'.$distributor->profile_id => Http::response(['id' => $distributor->profile_id])]);

        $this->postJson("/api/admin/distributors/{$distributor->profile_id}/deactivate")
            ->assertOk()
            ->assertJsonPath('data.status', 'deactivated');

        Http::assertSent(fn (Request $request): bool => $request->method() === 'PUT' && $request->data() === ['ban_duration' => '876000h']);
        $this->assertSame(ProfileStatus::Deactivated, $distributor->profile->fresh()->status);

        // Their token is still unexpired, but the deactivated profile is refused.
        $this->actingAsProfile($distributor->profile->fresh());
        $this->getJson('/api/me')->assertForbidden();
    }

    public function test_deactivating_a_distributor_whose_login_is_gone_still_works(): void
    {
        $this->actingAsAdmin();
        $distributor = Distributor::factory()->create();
        Http::fake([self::ADMIN_USERS.'/*' => Http::response(['code' => 404, 'error_code' => 'user_not_found'], 404)]);

        $this->postJson("/api/admin/distributors/{$distributor->profile_id}/deactivate")
            ->assertOk()
            ->assertJsonPath('data.status', 'deactivated');
    }

    public function test_an_admin_resets_a_distributors_pin(): void
    {
        $this->actingAsAdmin();
        $distributor = Distributor::factory()->create();
        Http::fake([self::ADMIN_USERS.'/'.$distributor->profile_id => Http::response(['id' => $distributor->profile_id])]);

        $this->putJson("/api/admin/distributors/{$distributor->profile_id}/pin", ['pin' => '730215'])->assertNoContent();

        Http::assertSent(fn (Request $request): bool => $request->method() === 'PUT'
            && $request->url() === self::ADMIN_USERS.'/'.$distributor->profile_id
            && $request->data() === ['password' => '730215']);
    }

    public function test_a_new_pin_must_be_6_digits(): void
    {
        $this->actingAsAdmin();
        $distributor = Distributor::factory()->create();

        $this->putJson("/api/admin/distributors/{$distributor->profile_id}/pin", ['pin' => '12345'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['pin'], 'error.details');
        Http::assertNotSent(fn (Request $request): bool => str_starts_with($request->url(), self::ADMIN_USERS));
    }

    public function test_resetting_the_pin_of_a_distributor_with_no_login_is_404(): void
    {
        $this->actingAsAdmin();
        $distributor = Distributor::factory()->create();
        Http::fake([self::ADMIN_USERS.'/*' => Http::response(['code' => 404, 'error_code' => 'user_not_found'], 404)]);

        $this->putJson("/api/admin/distributors/{$distributor->profile_id}/pin", ['pin' => '730215'])->assertNotFound();
    }

    public function test_these_actions_only_work_on_distributors(): void
    {
        $admin = $this->actingAsAdmin();

        $this->putJson("/api/admin/distributors/{$admin->id}/training", ['trained_on' => '2026-11-20'])->assertNotFound();
        $this->postJson("/api/admin/distributors/{$admin->id}/deactivate")->assertNotFound();
        $this->putJson("/api/admin/distributors/{$admin->id}/pin", ['pin' => '730215'])->assertNotFound();
        $this->assertSame(ProfileStatus::Active, $admin->fresh()->status);
    }

    public function test_a_distributor_cannot_use_these_actions(): void
    {
        $distributor = $this->actingAsDistributor();

        $this->putJson("/api/admin/distributors/{$distributor->id}/training", ['trained_on' => '2026-11-20'])->assertForbidden();
        $this->postJson("/api/admin/distributors/{$distributor->id}/deactivate")->assertForbidden();
        $this->putJson("/api/admin/distributors/{$distributor->id}/pin", ['pin' => '730215'])->assertForbidden();
    }
}
