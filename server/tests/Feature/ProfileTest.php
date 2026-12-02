<?php

namespace Tests\Feature;

use App\Enums\ProfileRole;
use App\Enums\ProfileStatus;
use App\Models\Profile;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

/**
 * X-02: every signed-in user has a profile with a role and a status.
 */
class ProfileTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_factory_makes_an_active_distributor_keyed_by_a_supabase_user_id(): void
    {
        $profile = Profile::factory()->create();

        $this->assertTrue(Str::isUuid($profile->id));
        $this->assertSame(ProfileRole::Distributor, $profile->role);
        $this->assertSame(ProfileStatus::Active, $profile->status);
        $this->assertDatabaseHas('profiles', ['id' => $profile->id, 'role' => 'distributor', 'status' => 'active']);
    }

    public function test_the_admin_distributor_and_deactivated_states(): void
    {
        $this->assertSame(ProfileRole::Admin, Profile::factory()->admin()->create()->role);
        $this->assertSame(ProfileRole::Distributor, Profile::factory()->distributor()->create()->role);

        $deactivatedAdmin = Profile::factory()->admin()->deactivated()->create();
        $this->assertSame(ProfileRole::Admin, $deactivatedAdmin->role);
        $this->assertSame(ProfileStatus::Deactivated, $deactivatedAdmin->status);
    }

    public function test_the_id_is_the_supabase_user_id_not_a_generated_one(): void
    {
        $supabaseUserId = (string) Str::uuid();

        $profile = Profile::create(['id' => $supabaseUserId, 'role' => ProfileRole::Admin, 'full_name' => 'Ama Mensah']);

        $this->assertSame($supabaseUserId, $profile->id);
        $this->assertSame($supabaseUserId, Profile::findOrFail($supabaseUserId)->id);
    }

    public function test_a_new_profile_is_active_unless_told_otherwise(): void
    {
        $profile = Profile::create(['id' => (string) Str::uuid(), 'role' => ProfileRole::Distributor, 'full_name' => 'Kofi Asante']);

        $this->assertSame(ProfileStatus::Active, $profile->status);
        $this->assertSame('active', $profile->fresh()->getRawOriginal('status'));
    }

    public function test_the_database_refuses_an_unknown_role(): void
    {
        $this->expectException(QueryException::class);

        Profile::query()->insert([
            'id' => (string) Str::uuid(),
            'role' => 'superuser',
            'full_name' => 'Nobody',
            'status' => 'active',
        ]);
    }
}
