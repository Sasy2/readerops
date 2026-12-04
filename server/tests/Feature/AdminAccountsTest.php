<?php

namespace Tests\Feature;

use App\Enums\ProfileRole;
use App\Enums\ProfileStatus;
use App\Models\Profile;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

/**
 * A-52, A-53: admins list, invite and remove other admins.
 */
class AdminAccountsTest extends TestCase
{
    use RefreshDatabase;

    private const INVITE_URL = 'http://supabase.test/auth/v1/invite';

    private const ADMIN_USERS = 'http://supabase.test/auth/v1/admin/users';

    private const NEW_ADMIN_ID = '6a1c2d3e-1111-4222-8333-444455556666';

    protected function setUp(): void
    {
        parent::setUp();

        config(['services.supabase.service_role_key' => 'sb_secret_test_service_role_key']);
    }

    public function test_an_admin_lists_every_admin_with_access_newest_first(): void
    {
        $me = $this->actingAsAdmin();
        $me->forceFill(['created_at' => now()->subDays(2)])->save();
        $invited = Profile::factory()->admin()->create(['full_name' => 'Esi Owusu', 'created_at' => now()->subDay()]);
        Profile::factory()->admin()->deactivated()->create();
        Profile::factory()->distributor()->create();
        Http::fake([
            self::ADMIN_USERS.'/'.$me->id => Http::response(['id' => $me->id, 'email' => 'ama@example.test', 'last_sign_in_at' => '2026-12-01T09:00:00Z']),
            self::ADMIN_USERS.'/'.$invited->id => Http::response(['id' => $invited->id, 'email' => 'esi@example.test', 'last_sign_in_at' => null]),
        ]);

        $this->getJson('/api/admin/admins')
            ->assertOk()
            ->assertExactJson(['data' => [
                [
                    'id' => $invited->id,
                    'full_name' => 'Esi Owusu',
                    'email' => 'esi@example.test',
                    'role' => 'admin',
                    'status' => 'invited',
                    'is_me' => false,
                ],
                [
                    'id' => $me->id,
                    'full_name' => $me->full_name,
                    'email' => 'ama@example.test',
                    'role' => 'admin',
                    'status' => 'active',
                    'is_me' => true,
                ],
            ]]);
    }

    public function test_an_admin_whose_supabase_login_is_gone_is_still_listed(): void
    {
        $me = $this->actingAsAdmin();
        $orphan = Profile::factory()->admin()->create();
        Http::fake([
            self::ADMIN_USERS.'/'.$me->id => Http::response(['id' => $me->id, 'email' => 'ama@example.test', 'last_sign_in_at' => '2026-12-01T09:00:00Z']),
            self::ADMIN_USERS.'/'.$orphan->id => Http::response(['code' => 404, 'error_code' => 'user_not_found'], 404),
        ]);

        $this->getJson('/api/admin/admins')
            ->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonFragment(['id' => $orphan->id, 'email' => null, 'status' => 'active', 'is_me' => false]);
    }

    public function test_a_distributor_cannot_list_admins(): void
    {
        $this->actingAsDistributor();

        $this->getJson('/api/admin/admins')->assertForbidden();
        Http::assertNotSent(fn (Request $request): bool => str_starts_with($request->url(), self::ADMIN_USERS));
    }

    public function test_an_admin_invites_an_admin_by_email(): void
    {
        $this->actingAsAdmin();
        Http::fake([self::INVITE_URL => Http::response(['id' => self::NEW_ADMIN_ID, 'email' => 'esi@example.test'])]);

        $this->postJson('/api/admin/admins', ['email' => 'esi@example.test', 'full_name' => 'Esi Owusu'])
            ->assertCreated()
            ->assertExactJson(['data' => [
                'id' => self::NEW_ADMIN_ID,
                'full_name' => 'Esi Owusu',
                'email' => 'esi@example.test',
                'role' => 'admin',
                'status' => 'invited',
                'is_me' => false,
            ]]);

        Http::assertSent(fn (Request $request): bool => $request->url() === self::INVITE_URL && $request->data() === ['email' => 'esi@example.test']);
        $this->assertDatabaseHas('profiles', ['id' => self::NEW_ADMIN_ID, 'role' => 'admin', 'status' => 'active']);
    }

    public function test_inviting_someone_who_has_not_accepted_yet_sends_the_email_again(): void
    {
        $this->actingAsAdmin();
        Profile::factory()->admin()->create(['id' => self::NEW_ADMIN_ID, 'full_name' => 'Esi Owusu']);
        Http::fake([self::INVITE_URL => Http::response(['id' => self::NEW_ADMIN_ID])]);

        $this->postJson('/api/admin/admins', ['email' => 'esi@example.test', 'full_name' => 'Esi Owusu'])
            ->assertCreated()
            ->assertJsonPath('data.id', self::NEW_ADMIN_ID);

        $this->assertDatabaseCount('profiles', 2);
        Http::assertNotSent(fn (Request $request): bool => $request->method() === 'DELETE');
    }

    public function test_an_email_that_already_has_an_account_is_a_validation_error(): void
    {
        $this->actingAsAdmin();
        Http::fake([self::INVITE_URL => Http::response(['code' => 422, 'error_code' => 'email_exists'], 422)]);

        $this->postJson('/api/admin/admins', ['email' => 'kofi@example.test', 'full_name' => 'Kofi Asante'])
            ->assertUnprocessable()
            ->assertJsonPath('error.code', 'validation_failed')
            ->assertJsonPath('error.details.email.0', 'This email already has an account.');
    }

    public function test_the_invite_needs_an_email_and_a_name(): void
    {
        $this->actingAsAdmin();

        $this->postJson('/api/admin/admins', ['email' => 'not-an-email'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['email', 'full_name'], 'error.details');
        Http::assertNotSent(fn (Request $request): bool => $request->url() === self::INVITE_URL);
    }

    public function test_a_distributor_cannot_invite_admins(): void
    {
        $this->actingAsDistributor();

        $this->postJson('/api/admin/admins', ['email' => 'esi@example.test', 'full_name' => 'Esi Owusu'])->assertForbidden();
        Http::assertNotSent(fn (Request $request): bool => $request->url() === self::INVITE_URL);
    }

    public function test_an_admin_removes_an_admin(): void
    {
        $this->actingAsAdmin();
        $other = Profile::factory()->admin()->create();
        Http::fake([self::ADMIN_USERS.'/'.$other->id => Http::response(['id' => $other->id])]);

        $this->deleteJson("/api/admin/admins/{$other->id}")->assertNoContent();

        $this->assertSame(ProfileStatus::Deactivated, $other->fresh()->status);
        Http::assertSent(fn (Request $request): bool => $request->method() === 'PUT' && $request->data() === ['ban_duration' => '876000h']);
    }

    public function test_a_removed_admin_gets_403(): void
    {
        $removed = Profile::factory()->admin()->create();
        Http::fake([self::ADMIN_USERS.'/'.$removed->id => Http::response(['id' => $removed->id])]);
        $this->actingAsAdmin();
        $this->deleteJson("/api/admin/admins/{$removed->id}")->assertNoContent();

        // Their token is still unexpired, but the deactivated profile is refused at once.
        $this->actingAsProfile($removed->fresh());
        $this->postJson('/api/admin/admins', ['email' => 'x@example.test', 'full_name' => 'X'])->assertForbidden();
        $this->getJson('/api/me')->assertForbidden();
    }

    public function test_an_admin_cannot_remove_themselves(): void
    {
        $admin = $this->actingAsAdmin();

        $this->deleteJson("/api/admin/admins/{$admin->id}")
            ->assertStatus(409)
            ->assertJsonPath('error.code', 'conflict');

        $this->assertSame(ProfileStatus::Active, $admin->fresh()->status);
        Http::assertNotSent(fn (Request $request): bool => str_starts_with($request->url(), self::ADMIN_USERS));
    }

    public function test_only_admin_accounts_can_be_removed_here(): void
    {
        $this->actingAsAdmin();
        $distributor = Profile::factory()->distributor()->create();

        $this->deleteJson("/api/admin/admins/{$distributor->id}")->assertNotFound();
        $this->deleteJson('/api/admin/admins/00000000-0000-4000-8000-000000000000')->assertNotFound();

        $this->assertSame(ProfileRole::Distributor, $distributor->fresh()->role);
        $this->assertSame(ProfileStatus::Active, $distributor->fresh()->status);
    }

    public function test_removing_an_admin_whose_supabase_login_is_gone_still_works(): void
    {
        $this->actingAsAdmin();
        $other = Profile::factory()->admin()->create();
        Http::fake([self::ADMIN_USERS.'/*' => Http::response(['code' => 404, 'error_code' => 'user_not_found'], 404)]);

        $this->deleteJson("/api/admin/admins/{$other->id}")->assertNoContent();

        $this->assertSame(ProfileStatus::Deactivated, $other->fresh()->status);
    }
}
