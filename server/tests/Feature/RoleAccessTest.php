<?php

namespace Tests\Feature;

use App\Models\Profile;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;
use Tests\Fixtures\OwnedRecord;
use Tests\Fixtures\OwnedRecordPolicy;
use Tests\TestCase;

/**
 * X-01, X-02: admins reach admin routes only, and a distributor only ever sees their own data.
 */
class RoleAccessTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        // Throwaway endpoints with the same middleware as the real route groups (routes/api.php).
        Route::middleware(['api', 'auth.supabase'])->prefix('api')->group(function (): void {
            Route::middleware('role:admin')->get('admin/test-ping', fn (): array => ['area' => 'admin']);
            Route::middleware('role:distributor')->get('distributor/test-ping', fn (): array => ['area' => 'distributor']);

            Route::middleware('role:admin,distributor')->get('records/{record}', function (OwnedRecord $record): array {
                Gate::authorize('view', $record);

                return ['id' => $record->id];
            });
            Route::middleware('role:admin,distributor')->patch('records/{record}', function (Request $request, OwnedRecord $record): array {
                Gate::authorize('update', $record);

                return ['id' => $record->id];
            });
        });

        Schema::create('owned_records', function (Blueprint $table): void {
            $table->id();
            $table->uuid('distributor_id');
            $table->timestamps();
        });
        Gate::policy(OwnedRecord::class, OwnedRecordPolicy::class);
    }

    public function test_a_distributor_gets_403_on_admin_routes(): void
    {
        $this->actingAsDistributor();

        $this->getJson('/api/admin/test-ping')->assertForbidden()->assertJsonPath('error.code', 'forbidden');
    }

    public function test_an_admin_reaches_admin_routes(): void
    {
        $this->actingAsAdmin();

        $this->getJson('/api/admin/test-ping')->assertOk()->assertJsonPath('area', 'admin');
    }

    public function test_an_admin_gets_403_on_distributor_routes(): void
    {
        $this->actingAsAdmin();

        $this->getJson('/api/distributor/test-ping')->assertForbidden();
    }

    public function test_a_distributor_reaches_distributor_routes(): void
    {
        $this->actingAsDistributor();

        $this->getJson('/api/distributor/test-ping')->assertOk()->assertJsonPath('area', 'distributor');
    }

    public function test_a_reviewer_reaches_neither_area(): void
    {
        $this->actingAsProfile(Profile::factory()->state(['role' => 'reviewer'])->create());

        $this->getJson('/api/admin/test-ping')->assertForbidden();
        $this->getJson('/api/distributor/test-ping')->assertForbidden();
    }

    public function test_the_role_check_comes_after_sign_in(): void
    {
        $this->getJson('/api/admin/test-ping')->assertUnauthorized()->assertJsonPath('error.code', 'unauthenticated');
    }

    public function test_a_distributor_reads_their_own_record(): void
    {
        $distributor = $this->actingAsDistributor();
        $record = OwnedRecord::create(['distributor_id' => $distributor->id]);

        $this->getJson("/api/records/{$record->id}")->assertOk();
    }

    public function test_a_distributor_gets_403_reading_another_distributors_record(): void
    {
        $other = Profile::factory()->distributor()->create();
        $record = OwnedRecord::create(['distributor_id' => $other->id]);
        $this->actingAsDistributor();

        $this->getJson("/api/records/{$record->id}")->assertForbidden()->assertJsonPath('error.code', 'forbidden');
    }

    public function test_a_distributor_changes_only_their_own_records(): void
    {
        $distributor = $this->actingAsDistributor();
        $own = OwnedRecord::create(['distributor_id' => $distributor->id]);
        $notOwn = OwnedRecord::create(['distributor_id' => Profile::factory()->distributor()->create()->id]);

        $this->patchJson("/api/records/{$own->id}")->assertOk();
        $this->patchJson("/api/records/{$notOwn->id}")->assertForbidden();
    }

    public function test_an_admin_views_any_record_but_does_not_change_it_through_the_base_policy(): void
    {
        $record = OwnedRecord::create(['distributor_id' => Profile::factory()->distributor()->create()->id]);
        $this->actingAsAdmin();

        $this->getJson("/api/records/{$record->id}")->assertOk();
        $this->patchJson("/api/records/{$record->id}")->assertForbidden();
    }
}
