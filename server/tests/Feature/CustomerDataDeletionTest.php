<?php

namespace Tests\Feature;

use App\Enums\ScreeningOutcome;
use App\Models\Customer;
use App\Models\Referral;
use App\Models\Screening;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * C-09, X-16: a customer's name and phone are deleted on request or after the retention
 * period; their screenings stay and still count.
 */
class CustomerDataDeletionTest extends TestCase
{
    use RefreshDatabase;

    public function test_an_admin_deletes_a_customers_personal_data_and_statistics_still_count(): void
    {
        $admin = $this->actingAsAdmin();
        $customer = Customer::factory()->create(['name' => 'Ama Owusu', 'phone' => '+233241234567']);
        Screening::factory()->create(['customer_id' => $customer->id]);
        Screening::factory()->refer()->create(['customer_id' => $customer->id]);

        $this->deleteJson("/api/admin/customers/{$customer->id}/personal-data")->assertNoContent();

        $customer->refresh();
        $this->assertNull($customer->name);
        $this->assertNull($customer->phone);
        $this->assertNotNull($customer->personal_data_deleted_at);
        // Nothing left that the old number could be matched against.
        $this->assertNull(DB::table('customers')->where('id', $customer->id)->value('phone_hash'));
        $this->assertFalse(Customer::withPhone('0241234567')->exists());

        // The screenings stay with the anonymous customer, so statistics still count them.
        $this->assertSame(2, $customer->screenings()->count());
        $this->assertSame(1, Screening::where('outcome', ScreeningOutcome::Refer)->count());

        $this->assertDatabaseHas('audit_logs', ['entity_type' => 'customers', 'entity_id' => (string) $customer->id, 'user_id' => $admin->id]);
    }

    public function test_the_audit_log_never_holds_the_deleted_values(): void
    {
        $this->actingAsAdmin();
        $customer = Customer::factory()->create(['name' => 'Ama Owusu', 'phone' => '+233241234567']);

        $this->deleteJson("/api/admin/customers/{$customer->id}/personal-data")->assertNoContent();

        $logged = DB::table('audit_logs')->where('entity_type', 'customers')->get()->toJson();
        $this->assertStringNotContainsString('Ama Owusu', $logged);
        $this->assertStringNotContainsString('241234567', $logged);
    }

    public function test_the_phone_can_register_a_new_customer_after_deletion(): void
    {
        $this->actingAsAdmin();
        $customer = Customer::factory()->create(['phone' => '+233241234567']);

        $this->deleteJson("/api/admin/customers/{$customer->id}/personal-data")->assertNoContent();

        // The unique phone_hash is cleared, so the same person can register again later.
        $this->assertNotNull(Customer::factory()->create(['phone' => '+233241234567'])->id);
    }

    public function test_deleting_again_changes_nothing(): void
    {
        $this->actingAsAdmin();
        $customer = Customer::factory()->create();

        $this->deleteJson("/api/admin/customers/{$customer->id}/personal-data")->assertNoContent();
        $deletedAt = $customer->fresh()->personal_data_deleted_at;
        $this->travel(1)->days();
        $this->deleteJson("/api/admin/customers/{$customer->id}/personal-data")->assertNoContent();

        $this->assertEquals($deletedAt, $customer->fresh()->personal_data_deleted_at);
        $this->assertSame(1, DB::table('audit_logs')->where('entity_type', 'customers')->count());
    }

    public function test_referrals_show_no_name_or_phone_after_deletion(): void
    {
        $this->actingAsAdmin();
        $referral = Referral::factory()->create();

        $this->deleteJson("/api/admin/customers/{$referral->customer_id}/personal-data")->assertNoContent();

        $this->getJson("/api/admin/referrals/{$referral->id}")
            ->assertOk()
            ->assertJsonPath('data.customer', ['id' => $referral->customer_id, 'name' => null, 'phone' => null]);
    }

    public function test_an_unknown_customer_is_a_404_and_distributors_are_refused(): void
    {
        $this->actingAsAdmin();
        $this->deleteJson('/api/admin/customers/999999/personal-data')->assertNotFound();

        $customer = Customer::factory()->create();
        $this->actingAsDistributor();
        $this->deleteJson("/api/admin/customers/{$customer->id}/personal-data")->assertForbidden();
        $this->assertNotNull($customer->fresh()->phone);
    }

    public function test_the_retention_job_deletes_only_customers_not_screened_within_the_period(): void
    {
        config(['privacy.customer_retention_days' => 365]);
        $this->travel(-400)->days();
        $expired = Customer::factory()->create();
        Screening::factory()->create(['customer_id' => $expired->id]);
        $returning = Customer::factory()->create();
        $this->travelBack();
        Screening::factory()->create(['customer_id' => $returning->id]);
        $recent = Customer::factory()->create();

        $this->artisan('customers:anonymise-expired')
            ->expectsOutput('Deleted the personal data of 1 customers.')
            ->assertSuccessful();

        $this->assertNull($expired->fresh()->phone);
        $this->assertNotNull($returning->fresh()->phone);
        $this->assertNotNull($recent->fresh()->phone);
        $this->assertDatabaseHas('audit_logs', ['entity_type' => 'customers', 'entity_id' => (string) $expired->id, 'user_id' => null]);
    }

    public function test_the_retention_job_does_nothing_without_a_period(): void
    {
        config(['privacy.customer_retention_days' => null]);
        $this->travel(-5)->years();
        $customer = Customer::factory()->create();
        $this->travelBack();

        $this->artisan('customers:anonymise-expired')->assertSuccessful();

        $this->assertNotNull($customer->fresh()->phone);
    }
}
