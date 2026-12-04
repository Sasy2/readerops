<?php

namespace Tests\Feature;

use App\Enums\ProfileStatus;
use App\Enums\ReferralStatus;
use App\Models\Customer;
use App\Models\Profile;
use App\Models\Referral;
use App\Models\Screening;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * A-45 to A-47: admins list open referrals by how long they have waited, assign each to a
 * distributor, and close it with how it ended.
 */
class ReferralsTest extends TestCase
{
    use RefreshDatabase;

    public function test_open_referrals_are_listed_longest_waiting_first(): void
    {
        $this->actingAsAdmin();
        $screener = Profile::factory()->distributor()->create(['full_name' => 'Kofi Asante']);
        $customer = Customer::factory()->create(['distributor_id' => $screener->id, 'name' => 'Ama Owusu', 'phone' => '+233241234567']);
        $this->travel(-9)->days();
        $oldest = Referral::factory()->create([
            'screening_id' => Screening::factory()->refer()->create(['customer_id' => $customer->id]),
        ]);
        $this->travelBack();
        $this->travel(-2)->days();
        $newest = Referral::factory()->create();
        $this->travelBack();
        Referral::factory()->create()->close(ReferralStatus::Completed, null, null);

        $this->getJson('/api/admin/referrals')
            ->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('data.0.id', $oldest->id)
            ->assertJsonPath('data.0.days_open', 9)
            ->assertJsonPath('data.0.status', 'open')
            ->assertJsonPath('data.0.customer', ['id' => $customer->id, 'name' => 'Ama Owusu', 'phone' => '+233241234567'])
            ->assertJsonPath('data.0.reason', 'red_flag')
            ->assertJsonPath('data.0.screened_by', ['id' => $screener->id, 'full_name' => 'Kofi Asante'])
            ->assertJsonPath('data.0.assignee', null)
            ->assertJsonPath('data.1.id', $newest->id)
            ->assertJsonPath('data.1.days_open', 2);
    }

    public function test_referrals_filter_by_status_and_assignee(): void
    {
        $this->actingAsAdmin();
        $distributor = Profile::factory()->distributor()->create();
        $assigned = Referral::factory()->create();
        $assigned->assignTo($distributor->id, null);
        Referral::factory()->create();
        $declined = Referral::factory()->create();
        $declined->close(ReferralStatus::Declined, null, null);

        $this->getJson("/api/admin/referrals?assigned_to={$distributor->id}")
            ->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.id', $assigned->id);
        $this->getJson('/api/admin/referrals?status=declined')
            ->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.id', $declined->id);
        $this->getJson('/api/admin/referrals?status=lost')->assertUnprocessable();
    }

    public function test_an_admin_assigns_a_referral_to_a_distributor(): void
    {
        $admin = $this->actingAsAdmin();
        $distributor = Profile::factory()->distributor()->create(['full_name' => 'Efua Mensah']);
        $referral = Referral::factory()->create();

        $this->putJson("/api/admin/referrals/{$referral->id}/assignee", ['distributor_id' => $distributor->id])
            ->assertOk()
            ->assertJsonPath('data.assignee', ['id' => $distributor->id, 'full_name' => 'Efua Mensah'])
            ->assertJsonPath('data.status', 'open');

        $this->assertDatabaseHas('referrals', ['id' => $referral->id, 'assigned_to' => $distributor->id, 'assigned_by' => $admin->id]);
        $this->assertDatabaseHas('audit_logs', ['entity_type' => 'referrals', 'action' => 'updated', 'user_id' => $admin->id]);
    }

    public function test_a_referral_is_assigned_only_to_an_active_distributor(): void
    {
        $this->actingAsAdmin();
        $referral = Referral::factory()->create();
        $inactive = Profile::factory()->distributor()->create(['status' => ProfileStatus::Deactivated]);
        $admin = Profile::factory()->admin()->create();

        foreach ([$inactive->id, $admin->id] as $id) {
            $this->putJson("/api/admin/referrals/{$referral->id}/assignee", ['distributor_id' => $id])
                ->assertUnprocessable()
                ->assertJsonPath('error.details', ['distributor_id' => ['Choose an active distributor.']]);
        }
    }

    public function test_an_admin_closes_a_referral_with_how_it_ended(): void
    {
        $admin = $this->actingAsAdmin();
        $referral = Referral::factory()->create();

        $this->postJson("/api/admin/referrals/{$referral->id}/close", ['status' => 'unreachable', 'note' => 'Phone off, three tries'])
            ->assertOk()
            ->assertJsonPath('data.status', 'unreachable')
            ->assertJsonPath('data.close_note', 'Phone off, three tries');

        $this->assertDatabaseHas('referrals', ['id' => $referral->id, 'status' => 'unreachable', 'closed_by' => $admin->id]);
        $this->assertNotNull($referral->fresh()->closed_at);
    }

    public function test_a_referral_cannot_be_closed_as_open(): void
    {
        $this->actingAsAdmin();
        $referral = Referral::factory()->create();

        $this->postJson("/api/admin/referrals/{$referral->id}/close", ['status' => 'open'])->assertUnprocessable();
        $this->postJson("/api/admin/referrals/{$referral->id}/close", [])->assertUnprocessable();
    }

    public function test_a_closed_referral_cannot_be_assigned_or_closed_again(): void
    {
        $this->actingAsAdmin();
        $distributor = Profile::factory()->distributor()->create();
        $referral = Referral::factory()->create();
        $referral->close(ReferralStatus::Completed, null, null);

        $this->putJson("/api/admin/referrals/{$referral->id}/assignee", ['distributor_id' => $distributor->id])->assertConflict();
        $this->postJson("/api/admin/referrals/{$referral->id}/close", ['status' => 'declined'])->assertConflict();

        $this->assertSame('completed', $referral->fresh()->status->value);
    }

    public function test_an_admin_views_one_referral(): void
    {
        $this->actingAsAdmin();
        $referral = Referral::factory()->create();

        $this->getJson("/api/admin/referrals/{$referral->id}")->assertOk()->assertJsonPath('data.id', $referral->id);
        $this->getJson('/api/admin/referrals/999999')->assertNotFound();
    }

    public function test_a_screening_raises_at_most_one_referral(): void
    {
        $referral = Referral::factory()->create();

        $this->expectException(UniqueConstraintViolationException::class);
        Referral::create(['screening_id' => $referral->screening_id, 'customer_id' => $referral->customer_id]);
    }

    public function test_distributors_cannot_use_the_admin_referral_endpoints(): void
    {
        $this->actingAsDistributor();
        $referral = Referral::factory()->create();

        $this->getJson('/api/admin/referrals')->assertForbidden();
        $this->postJson("/api/admin/referrals/{$referral->id}/close", ['status' => 'completed'])->assertForbidden();
    }
}
