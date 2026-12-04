<?php

namespace Tests\Feature;

use App\Credit\CreditLedger;
use App\Credit\CreditSummary;
use App\Enums\CreditEntryType;
use App\Models\Allocation;
use App\Models\CreditEntry;
use App\Models\DistributorStock;
use App\Models\PriceSetting;
use App\Models\Profile;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Validation\ValidationException;
use LogicException;
use Tests\TestCase;

/**
 * A-60 to A-67: what each distributor owes for stock. Every amount is whole pesewas.
 */
class StockCreditTest extends TestCase
{
    use RefreshDatabase;

    private CreditLedger $ledger;

    private Profile $distributor;

    protected function setUp(): void
    {
        parent::setUp();

        $this->ledger = app(CreditLedger::class);
        $this->distributor = Profile::factory()->distributor()->create(['full_name' => 'Kofi Asante']);
        $this->setUnitCost(2500);
    }

    public function test_a_confirmed_allocation_charges_received_pairs_times_unit_cost(): void
    {
        $allocation = $this->allocation(['2.00' => [10, 9], '2.50' => [5, null]], '2027-01-10');

        $charge = $this->ledger->charge($allocation);

        // D-23: 9 received + 5 sent (not yet counted) = 14 pairs × 2500 = 35000.
        $this->assertSame(CreditEntryType::Charge, $charge->type);
        $this->assertSame(14, $charge->quantity);
        $this->assertSame(2500, $charge->unit_cost_pesewas);
        $this->assertSame(35000, $charge->amount_pesewas);
        $this->assertSame('2027-01-10', $charge->due_on->toDateString());
    }

    public function test_charging_the_same_allocation_twice_charges_once(): void
    {
        $allocation = $this->allocation(['2.00' => [10, 10]]);

        $first = $this->ledger->charge($allocation);
        $second = $this->ledger->charge($allocation);

        $this->assertTrue($first->is($second));
        $this->assertDatabaseCount('credit_entries', 1);
    }

    public function test_a_later_price_change_does_not_change_an_old_charge(): void
    {
        $this->ledger->charge($this->allocation(['2.00' => [4, 4]]));
        $this->setUnitCost(9999);

        $this->assertSame(10000, $this->balance());
    }

    public function test_stock_cannot_be_charged_before_a_unit_cost_is_set(): void
    {
        PriceSetting::current()->forceFill(['unit_cost_pesewas' => null])->save();

        $this->expectException(ValidationException::class);
        $this->ledger->charge($this->allocation(['2.00' => [4, 4]]));
    }

    public function test_an_admin_records_a_repayment_with_the_day_and_who_received_it(): void
    {
        $admin = $this->actingAsAdmin();
        $this->ledger->charge($this->allocation(['2.00' => [10, 10]], '2027-01-10'));

        $this->postJson("/api/admin/distributors/{$this->distributor->id}/repayments", [
            'amount_pesewas' => 5000,
            'paid_on' => '2026-12-03',
            'note' => 'Receipt 12',
        ])
            ->assertCreated()
            // 25000 charged − 5000 paid = 20000.
            ->assertJsonPath('data.balance_pesewas', 20000)
            ->assertJsonPath('data.entries.0.type', 'repayment')
            ->assertJsonPath('data.entries.0.amount_pesewas', -5000)
            ->assertJsonPath('data.entries.0.paid_on', '2026-12-03')
            ->assertJsonPath('data.entries.0.recorded_by', $admin->id)
            ->assertJsonPath('data.entries.0.note', 'Receipt 12');
    }

    public function test_a_repayment_cannot_be_more_than_they_owe(): void
    {
        $this->actingAsAdmin();
        $this->ledger->charge($this->allocation(['2.00' => [2, 2]]));

        $this->postJson("/api/admin/distributors/{$this->distributor->id}/repayments", ['amount_pesewas' => 5001, 'paid_on' => '2026-12-03'])
            ->assertUnprocessable()
            ->assertJsonPath('error.details.amount_pesewas.0', 'This is more than they owe (5000 pesewas).');
        $this->postJson("/api/admin/distributors/{$this->distributor->id}/repayments", ['amount_pesewas' => 5000, 'paid_on' => '2026-12-03'])
            ->assertCreated()
            ->assertJsonPath('data.balance_pesewas', 0);
    }

    public function test_a_repayment_needs_a_whole_positive_amount_and_a_past_day(): void
    {
        $this->actingAsAdmin();

        $this->postJson("/api/admin/distributors/{$this->distributor->id}/repayments", ['amount_pesewas' => 12.5, 'paid_on' => now()->addDay()->toDateString()])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['amount_pesewas', 'paid_on'], 'error.details');
        $this->postJson("/api/admin/distributors/{$this->distributor->id}/repayments", ['amount_pesewas' => 0, 'paid_on' => '2026-12-03'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['amount_pesewas'], 'error.details');
    }

    public function test_returned_stock_lowers_the_balance_at_the_unit_cost_it_was_charged_at(): void
    {
        $this->actingAsAdmin();
        $this->ledger->charge($this->allocation(['2.00' => [10, 10]]));
        DistributorStock::factory()->create(['distributor_id' => $this->distributor->id, 'lens_power' => '2.00', 'quantity' => 10]);
        $this->setUnitCost(4000);

        $this->postJson('/api/admin/stock/returns', ['distributor_id' => $this->distributor->id, 'items' => [['lens_power' => 2.0, 'quantity' => 3]]])
            ->assertCreated();

        // A-66: 25000 − 3 × 2500 (the charged cost, not today's 4000) = 17500.
        $this->assertSame(17500, $this->balance());
        $this->assertDatabaseHas('credit_entries', ['type' => 'return_credit', 'quantity' => 3, 'unit_cost_pesewas' => 2500, 'amount_pesewas' => -7500]);
    }

    public function test_a_return_never_takes_the_balance_below_zero(): void
    {
        $this->ledger->charge($this->allocation(['2.00' => [4, 4]]));
        $this->ledger->recordRepayment($this->distributor->id, 8000, '2026-12-03', null, null);

        // 10000 − 8000 = 2000 owed; returning 2 pairs is worth 5000, so only 2000 is credited.
        $credit = $this->ledger->creditReturn($this->distributor->id, 2, null);

        $this->assertSame(-2000, $credit->amount_pesewas);
        $this->assertSame(0, $this->balance());
        $this->assertNull($this->ledger->creditReturn($this->distributor->id, 1, null));
    }

    public function test_a_write_off_does_not_change_what_they_owe(): void
    {
        $this->actingAsAdmin();
        $this->ledger->charge($this->allocation(['2.00' => [4, 4]]));
        DistributorStock::factory()->create(['distributor_id' => $this->distributor->id, 'lens_power' => '2.00', 'quantity' => 4]);

        $this->postJson('/api/admin/stock/write-offs', ['distributor_id' => $this->distributor->id, 'items' => [['lens_power' => 2.0, 'quantity' => 4]], 'reason' => 'Lost'])
            ->assertCreated();

        $this->assertSame(10000, $this->balance());
    }

    public function test_payments_clear_the_oldest_charge_first_for_the_next_due_date(): void
    {
        $this->ledger->charge($this->allocation(['2.00' => [4, 4]], '2027-02-10'));
        $this->ledger->charge($this->allocation(['2.00' => [2, 2]], '2027-01-10'));

        $this->assertSame('2027-01-10', $this->summary()->nextDueOn->toDateString());

        // The January charge is 5000: paying it moves the next due date to February.
        $this->ledger->recordRepayment($this->distributor->id, 5000, '2026-12-03', null, null);
        $this->assertSame('2027-02-10', $this->summary()->nextDueOn->toDateString());

        $this->ledger->recordRepayment($this->distributor->id, 10000, '2026-12-03', null, null);
        $this->assertNull($this->summary()->nextDueOn);
        $this->assertSame(0, $this->summary()->balancePesewas);
    }

    public function test_a_charge_is_overdue_only_after_its_due_day(): void
    {
        $this->ledger->charge($this->allocation(['2.00' => [4, 4]], '2027-01-10'));
        $entries = CreditEntry::all();

        $this->assertFalse($this->ledger->summarize($entries, Carbon::parse('2027-01-10'))->overdue);
        $this->assertTrue($this->ledger->summarize($entries, Carbon::parse('2027-01-11'))->overdue);
    }

    public function test_an_admin_sees_every_distributors_balance_and_filters_the_overdue(): void
    {
        $this->actingAsAdmin();
        $abena = Profile::factory()->distributor()->create(['full_name' => 'Abena Boateng']);
        $this->ledger->charge($this->allocation(['2.00' => [4, 4]], now()->subDay()->toDateString()));

        $this->getJson('/api/admin/credit')
            ->assertOk()
            ->assertExactJson(['data' => [
                ['distributor' => ['id' => $abena->id, 'full_name' => 'Abena Boateng'], 'balance_pesewas' => 0, 'next_due_on' => null, 'overdue' => false],
                ['distributor' => ['id' => $this->distributor->id, 'full_name' => 'Kofi Asante'], 'balance_pesewas' => 10000, 'next_due_on' => now()->subDay()->toDateString(), 'overdue' => true],
            ]]);
        $this->getJson('/api/admin/credit?overdue=true')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.distributor.id', $this->distributor->id);
    }

    public function test_an_admin_sees_a_distributors_full_credit_history_newest_first(): void
    {
        $this->actingAsAdmin();
        $this->ledger->charge($this->allocation(['2.00' => [4, 4]], '2027-01-10'));
        $this->ledger->recordRepayment($this->distributor->id, 1000, '2026-12-03', null, null);

        $this->getJson("/api/admin/distributors/{$this->distributor->id}/credit")
            ->assertOk()
            ->assertJsonPath('data.balance_pesewas', 9000)
            ->assertJsonPath('data.next_due_on', '2027-01-10')
            ->assertJsonPath('data.overdue', false)
            ->assertJsonCount(2, 'data.entries')
            ->assertJsonPath('data.entries.0.type', 'repayment')
            ->assertJsonPath('data.entries.1.type', 'charge')
            ->assertJsonPath('data.entries.1.due_on', '2027-01-10');
        $this->getJson('/api/admin/distributors/'.Profile::factory()->admin()->create()->id.'/credit')->assertNotFound();
    }

    public function test_credit_entries_are_append_only(): void
    {
        $charge = $this->ledger->charge($this->allocation(['2.00' => [4, 4]]));

        $this->expectException(LogicException::class);
        $charge->update(['amount_pesewas' => 1]);
    }

    public function test_a_distributor_cannot_use_the_admin_credit_endpoints(): void
    {
        $this->actingAsProfile($this->distributor);

        $this->getJson('/api/admin/credit')->assertForbidden();
        $this->getJson("/api/admin/distributors/{$this->distributor->id}/credit")->assertForbidden();
        $this->postJson("/api/admin/distributors/{$this->distributor->id}/repayments", [])->assertForbidden();
    }

    /**
     * @param  array<string, array{0: int, 1: int|null}>  $lines  lens power => [sent, received]
     */
    private function allocation(array $lines, string $dueOn = '2027-01-10'): Allocation
    {
        $allocation = Allocation::factory()->create(['distributor_id' => $this->distributor->id, 'repayment_due_on' => $dueOn]);
        foreach ($lines as $lensPower => [$sent, $received]) {
            $line = $allocation->lines()->create(['lens_power' => $lensPower, 'quantity' => $sent]);
            $line->forceFill(['received_quantity' => $received])->save();
        }

        return $allocation->load('lines');
    }

    private function setUnitCost(int $pesewas): void
    {
        PriceSetting::current()->fill([
            'retail_price_pesewas' => 5000,
            'sale_commission_pesewas' => 1000,
            'second_pair_commission_pesewas' => 500,
            'unit_cost_pesewas' => $pesewas,
        ])->save();
    }

    private function balance(): int
    {
        return $this->summary()->balancePesewas;
    }

    private function summary(): CreditSummary
    {
        return $this->ledger->summarize(CreditEntry::where('distributor_id', $this->distributor->id)->get());
    }
}
