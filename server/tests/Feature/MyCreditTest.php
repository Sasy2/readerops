<?php

namespace Tests\Feature;

use App\Credit\CreditLedger;
use App\Models\Allocation;
use App\Models\PriceSetting;
use App\Models\Profile;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * D-41 to D-43: a distributor sees what they owe, each unpaid allocation's due date and their
 * repayments. X-01: only their own. Every amount is whole pesewas.
 */
class MyCreditTest extends TestCase
{
    use RefreshDatabase;

    private CreditLedger $ledger;

    private Profile $distributor;

    protected function setUp(): void
    {
        parent::setUp();

        $this->ledger = app(CreditLedger::class);
        PriceSetting::current()->fill([
            'retail_price_pesewas' => 5000,
            'sale_commission_pesewas' => 1000,
            'second_pair_commission_pesewas' => 500,
            'unit_cost_pesewas' => 2500,
        ])->save();
        $this->distributor = $this->actingAsDistributor();
    }

    public function test_a_distributor_with_no_debt_owes_nothing(): void
    {
        $this->getJson('/api/distributor/credit')
            ->assertOk()
            ->assertExactJson(['data' => [
                'balance_pesewas' => 0,
                'next_due_on' => null,
                'overdue' => false,
                'unpaid_charges' => [],
                'repayments' => [],
            ]]);
    }

    public function test_a_charge_due_soon_shows_its_due_date_and_is_not_late(): void
    {
        $dueOn = now()->addDays(3)->toDateString();
        $allocation = $this->charge($this->distributor, 4, $dueOn);

        $this->getJson('/api/distributor/credit')
            ->assertOk()
            // 4 pairs × 2500 = 10000.
            ->assertJsonPath('data.balance_pesewas', 10000)
            ->assertJsonPath('data.next_due_on', $dueOn)
            ->assertJsonPath('data.overdue', false)
            ->assertJsonPath('data.unpaid_charges', [[
                'allocation_id' => $allocation->id,
                'quantity' => 4,
                'amount_pesewas' => 10000,
                'remaining_pesewas' => 10000,
                'due_on' => $dueOn,
                'overdue' => false,
            ]]);
    }

    public function test_a_charge_past_its_due_date_is_overdue(): void
    {
        $dueOn = now()->subDay()->toDateString();
        $this->charge($this->distributor, 4, $dueOn);

        $this->getJson('/api/distributor/credit')
            ->assertOk()
            ->assertJsonPath('data.next_due_on', $dueOn)
            ->assertJsonPath('data.overdue', true)
            ->assertJsonPath('data.unpaid_charges.0.overdue', true);
    }

    public function test_a_repayment_clears_the_oldest_charge_first_and_appears_in_the_history(): void
    {
        $older = $this->charge($this->distributor, 2, now()->subDay()->toDateString());
        $newer = $this->charge($this->distributor, 4, now()->addDays(10)->toDateString());
        // An admin received it: the distributor must not see who, or the admin's note.
        $this->ledger->recordRepayment($this->distributor->id, 6000, '2026-12-03', Profile::factory()->admin()->create()->id, 'Receipt 12');

        $response = $this->getJson('/api/distributor/credit')
            ->assertOk()
            // 5000 + 10000 charged − 6000 paid = 9000. The 6000 clears the older 5000 first.
            ->assertJsonPath('data.balance_pesewas', 9000)
            ->assertJsonPath('data.next_due_on', now()->addDays(10)->toDateString())
            ->assertJsonPath('data.overdue', false)
            ->assertJsonCount(1, 'data.unpaid_charges')
            ->assertJsonPath('data.unpaid_charges.0.allocation_id', $newer->id)
            ->assertJsonPath('data.unpaid_charges.0.amount_pesewas', 10000)
            ->assertJsonPath('data.unpaid_charges.0.remaining_pesewas', 9000)
            ->assertJsonCount(1, 'data.repayments')
            ->assertJsonPath('data.repayments.0.amount_pesewas', 6000)
            ->assertJsonPath('data.repayments.0.paid_on', '2026-12-03');

        $this->assertNotSame($older->id, $response->json('data.unpaid_charges.0.allocation_id'));
        $this->assertArrayNotHasKey('recorded_by', $response->json('data.repayments.0'));
        $this->assertArrayNotHasKey('note', $response->json('data.repayments.0'));
    }

    public function test_a_distributor_only_ever_sees_their_own_credit(): void
    {
        $other = Profile::factory()->distributor()->create();
        $this->charge($other, 8, now()->subDay()->toDateString());
        $this->ledger->recordRepayment($other->id, 1000, '2026-12-03', null, null);
        $this->charge($this->distributor, 2, now()->addDays(3)->toDateString());

        // X-01: a distributor id in the request is ignored.
        $this->getJson("/api/distributor/credit?distributor_id={$other->id}")
            ->assertOk()
            ->assertJsonPath('data.balance_pesewas', 5000)
            ->assertJsonPath('data.overdue', false)
            ->assertJsonCount(1, 'data.unpaid_charges')
            ->assertJsonCount(0, 'data.repayments');
    }

    public function test_an_admin_cannot_use_the_distributor_credit_endpoint(): void
    {
        $this->actingAsAdmin();

        $this->getJson('/api/distributor/credit')->assertForbidden();
    }

    private function charge(Profile $distributor, int $pairs, string $dueOn): Allocation
    {
        $allocation = Allocation::factory()->create(['distributor_id' => $distributor->id, 'repayment_due_on' => $dueOn]);
        $allocation->lines()->create(['lens_power' => '2.00', 'quantity' => $pairs]);
        $this->ledger->charge($allocation->load('lines'));

        return $allocation;
    }
}
