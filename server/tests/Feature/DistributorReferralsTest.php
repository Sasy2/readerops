<?php

namespace Tests\Feature;

use App\Enums\ReferralStatus;
use App\Models\Customer;
use App\Models\Profile;
use App\Models\Referral;
use App\Models\Screening;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

/**
 * D-34, D-35: a distributor follows up the referrals assigned to them and records how each
 * ended. X-01: they never see or change another distributor's referrals.
 */
class DistributorReferralsTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_distributor_lists_their_referrals_open_first_longest_waiting_first(): void
    {
        $distributor = $this->actingAsDistributor();
        $customer = Customer::factory()->create(['name' => 'Ama Owusu', 'phone' => '+233241234567']);
        $this->travel(-9)->days();
        $closedOldest = $this->referralAssignedTo($distributor);
        $closedOldest->close(ReferralStatus::Completed, 'Seen at the clinic', $distributor->id);
        $this->travelBack();
        $this->travel(-5)->days();
        $openOldest = $this->referralAssignedTo($distributor, [
            'screening_id' => Screening::factory()->refer()->create(['customer_id' => $customer->id]),
        ]);
        $this->travelBack();
        $this->travel(-2)->days();
        $openNewest = $this->referralAssignedTo($distributor);
        $this->travelBack();

        $this->getJson('/api/distributor/referrals')
            ->assertOk()
            ->assertJsonCount(3, 'data')
            ->assertJsonPath('meta.total', 3)
            ->assertJsonPath('data.0.id', $openOldest->id)
            ->assertJsonPath('data.0.status', 'open')
            ->assertJsonPath('data.0.days_open', 5)
            ->assertJsonPath('data.0.customer', ['id' => $customer->id, 'name' => 'Ama Owusu'])
            ->assertJsonPath('data.0.reason', 'red_flag')
            ->assertJsonPath('data.1.id', $openNewest->id)
            ->assertJsonPath('data.2.id', $closedOldest->id)
            ->assertJsonPath('data.2.status', 'completed')
            ->assertJsonPath('data.2.close_note', 'Seen at the clinic');
    }

    public function test_the_customer_phone_and_other_distributors_are_never_shown(): void
    {
        $distributor = $this->actingAsDistributor();
        $referral = $this->referralAssignedTo($distributor);

        $data = $this->getJson("/api/distributor/referrals/{$referral->id}")->assertOk()->json('data');

        $this->assertSame(['id', 'name'], array_keys($data['customer']));
        $this->assertArrayNotHasKey('screened_by', $data);
        $this->assertArrayNotHasKey('assignee', $data);
    }

    public function test_a_customer_whose_personal_data_was_deleted_has_no_name(): void
    {
        $distributor = $this->actingAsDistributor();
        $referral = $this->referralAssignedTo($distributor);
        $referral->customer->deletePersonalData(null);

        $this->getJson('/api/distributor/referrals')
            ->assertOk()
            ->assertJsonPath('data.0.customer', ['id' => $referral->customer_id, 'name' => null]);
        $this->postJson("/api/distributor/referrals/{$referral->id}/outcome", ['status' => 'unreachable'])
            ->assertOk()
            ->assertJsonPath('data.customer.name', null);
    }

    public function test_only_referrals_assigned_to_the_distributor_are_listed(): void
    {
        $distributor = $this->actingAsDistributor();
        $mine = $this->referralAssignedTo($distributor);
        $this->referralAssignedTo(Profile::factory()->distributor()->create());
        // Raised from this distributor's own screening, but not assigned to them.
        Referral::factory()->create([
            'screening_id' => Screening::factory()->refer()->create([
                'customer_id' => Customer::factory()->create(['distributor_id' => $distributor->id]),
            ]),
        ]);

        $this->getJson('/api/distributor/referrals')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $mine->id);
    }

    public function test_a_distributor_records_the_outcome_of_a_follow_up(): void
    {
        $distributor = $this->actingAsDistributor();
        $referral = $this->referralAssignedTo($distributor);

        $this->postJson("/api/distributor/referrals/{$referral->id}/outcome", ['status' => 'declined', 'note' => 'Will go after harvest'])
            ->assertOk()
            ->assertJsonPath('data.status', 'declined')
            ->assertJsonPath('data.close_note', 'Will go after harvest');

        $this->assertDatabaseHas('referrals', ['id' => $referral->id, 'status' => 'declined', 'closed_by' => $distributor->id]);
        $this->assertNotNull($referral->fresh()->closed_at);
        $this->assertDatabaseHas('audit_logs', [
            'entity_type' => 'referrals',
            'entity_id' => (string) $referral->id,
            'action' => 'updated',
            'user_id' => $distributor->id,
        ]);
    }

    public function test_an_outcome_must_be_a_closing_status_with_a_short_note(): void
    {
        $distributor = $this->actingAsDistributor();
        $referral = $this->referralAssignedTo($distributor);

        foreach ([[], ['status' => 'open'], ['status' => 'cured'], ['status' => 'completed', 'note' => Str::repeat('a', 256)]] as $body) {
            $this->postJson("/api/distributor/referrals/{$referral->id}/outcome", $body)
                ->assertUnprocessable()
                ->assertJsonPath('error.code', 'validation_failed');
        }

        $this->assertTrue($referral->fresh()->isOpen());
    }

    public function test_a_closed_referral_cannot_get_another_outcome(): void
    {
        $distributor = $this->actingAsDistributor();
        $referral = $this->referralAssignedTo($distributor);
        $referral->close(ReferralStatus::Completed, null, null);

        $this->postJson("/api/distributor/referrals/{$referral->id}/outcome", ['status' => 'declined'])
            ->assertConflict();

        $this->assertSame(ReferralStatus::Completed, $referral->fresh()->status);
    }

    public function test_distributor_a_cannot_see_or_update_distributor_bs_referrals(): void
    {
        $referralOfB = $this->referralAssignedTo(Profile::factory()->distributor()->create());
        $unassigned = Referral::factory()->create();
        $this->actingAsDistributor();

        foreach ([$referralOfB, $unassigned] as $referral) {
            $this->getJson("/api/distributor/referrals/{$referral->id}")
                ->assertForbidden()
                ->assertJsonPath('error.code', 'forbidden');
            $this->postJson("/api/distributor/referrals/{$referral->id}/outcome", ['status' => 'completed'])
                ->assertForbidden();
            // Refused before validation, so an empty body tells them nothing either.
            $this->postJson("/api/distributor/referrals/{$referral->id}/outcome", [])
                ->assertForbidden();
            $this->assertTrue($referral->fresh()->isOpen());
        }

        $this->getJson('/api/distributor/referrals/999999')->assertNotFound();
        $this->postJson('/api/distributor/referrals/999999/outcome', ['status' => 'completed'])->assertNotFound();
    }

    public function test_a_referral_reassigned_away_is_no_longer_theirs(): void
    {
        $distributor = $this->actingAsDistributor();
        $referral = $this->referralAssignedTo($distributor);
        $referral->assignTo(Profile::factory()->distributor()->create()->id, null);

        $this->getJson("/api/distributor/referrals/{$referral->id}")->assertForbidden();
        $this->getJson('/api/distributor/referrals')->assertOk()->assertJsonCount(0, 'data');
    }

    public function test_admins_cannot_use_the_distributor_referral_endpoints(): void
    {
        $referral = Referral::factory()->create();
        $this->actingAsAdmin();

        $this->getJson('/api/distributor/referrals')->assertForbidden();
        $this->getJson("/api/distributor/referrals/{$referral->id}")->assertForbidden();
        $this->postJson("/api/distributor/referrals/{$referral->id}/outcome", ['status' => 'completed'])->assertForbidden();
    }

    /**
     * An open referral an admin has assigned to this distributor.
     *
     * @param  array<string, mixed>  $attributes
     */
    private function referralAssignedTo(Profile $distributor, array $attributes = []): Referral
    {
        $referral = Referral::factory()->create($attributes);
        $referral->assignTo($distributor->id, null);

        return $referral;
    }
}
