<?php

namespace Tests\Feature;

use App\Enums\CommissionKind;
use App\Enums\CommissionStatus;
use App\Enums\QualityFlagType;
use App\Enums\ScreeningOutcome;
use App\Enums\StockMovementType;
use App\Models\CommissionLine;
use App\Models\Customer;
use App\Models\DistributorStock;
use App\Models\PriceSetting;
use App\Models\Profile;
use App\Models\QualityFlag;
use App\Models\Sale;
use App\Models\Screening;
use App\Models\StockMovement;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

/**
 * D-26 to D-30, S-89, S-90, X-04, X-06: POST /api/distributor/sales sells one pair from the
 * distributor's own stock, only against their own same-day BUY screening, exactly once.
 */
class SaleTest extends TestCase
{
    use RefreshDatabase;

    private Profile $distributor;

    private Screening $screening;

    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo('2026-12-06 15:00:00');
        $this->distributor = $this->actingAsDistributor();
        $this->screening = $this->screeningBy($this->distributor);
        DistributorStock::factory()->create(['distributor_id' => $this->distributor->id, 'lens_power' => '2.00', 'quantity' => 3]);
        PriceSetting::current()->fill(['sale_commission_pesewas' => 1000, 'second_pair_commission_pesewas' => 500])->save();
    }

    public function test_a_sale_is_stored_and_takes_one_pair_from_stock(): void
    {
        $body = $this->sale();

        $response = $this->postJson('/api/distributor/sales', $body)->assertCreated();

        $sale = Sale::sole();
        $response->assertJsonPath('data.id', $sale->id)
            ->assertJsonPath('data.screening_id', $this->screening->id)
            ->assertJsonPath('data.customer_id', $this->screening->customer_id)
            ->assertJsonPath('data.recommended_power', '2.00')
            ->assertJsonPath('data.sold_power', '2.00')
            ->assertJsonPath('data.payment_method', 'mobile_money')
            ->assertJsonPath('data.second_pair', false)
            ->assertJsonPath('data.commission', ['amount_pesewas' => 1000, 'status' => 'verified']);
        $this->assertSame(2, $this->stockOf('2.00'));

        // X-05, A-49: one line, for the sale and the distributor who made it.
        $line = CommissionLine::sole();
        $this->assertSame([$sale->id, $this->distributor->id, CommissionKind::Sale, 1000, CommissionStatus::Verified], [$line->sale_id, $line->distributor_id, $line->kind, $line->amount_pesewas, $line->status]);

        $movement = StockMovement::sole();
        $this->assertSame([StockMovementType::Sold, -1, $this->distributor->id, $movement->id], [$movement->type, $movement->quantity, $movement->distributor_id, $sale->stock_movement_id]);
        $this->assertSame(0, QualityFlag::count());
    }

    public function test_a_customer_who_already_bought_gets_a_second_pair(): void
    {
        // D-29, A-33: their first pair came from another distributor (D-40).
        $customerId = $this->screening->customer_id;
        $earlier = Screening::factory()->create(['customer_id' => $customerId, 'distributor_id' => Profile::factory()->distributor(), 'started_at' => now()->subWeek()]);
        Sale::factory()->create(['screening_id' => $earlier->id]);

        $this->postJson('/api/distributor/sales', $this->sale())
            ->assertCreated()
            ->assertJsonPath('data.second_pair', true)
            ->assertJsonPath('data.commission.amount_pesewas', 500);
        $this->assertSame(CommissionKind::SecondPair, CommissionLine::sole()->kind);
    }

    public function test_another_customers_purchase_does_not_make_a_second_pair(): void
    {
        Sale::factory()->create();

        $this->postJson('/api/distributor/sales', $this->sale())
            ->assertCreated()
            ->assertJsonPath('data.second_pair', false);
    }

    public function test_a_retry_returns_the_sale_and_sells_nothing_more(): void
    {
        $body = $this->sale();
        $first = $this->postJson('/api/distributor/sales', $body)->assertCreated()->json('data.id');

        $this->postJson('/api/distributor/sales', $body)->assertOk()->assertJsonPath('data.id', $first);

        $this->assertSame(1, Sale::count());
        $this->assertSame(1, CommissionLine::count());
        $this->assertSame(2, $this->stockOf('2.00'));
    }

    public function test_a_screening_is_sold_only_once(): void
    {
        $this->postJson('/api/distributor/sales', $this->sale())->assertCreated();

        $this->postJson('/api/distributor/sales', $this->sale())->assertConflict();

        $this->assertSame(2, $this->stockOf('2.00'));
    }

    public function test_a_key_used_for_another_sale_is_refused(): void
    {
        $other = Sale::factory()->create();

        $this->postJson('/api/distributor/sales', $this->sale(['idempotency_key' => $other->idempotency_key]))->assertConflict();

        $this->assertSame(3, $this->stockOf('2.00'));
    }

    public function test_another_distributors_screening_cannot_be_sold(): void
    {
        $theirs = $this->screeningBy(Profile::factory()->distributor()->create());

        $this->refused(['screening_id' => $theirs->id], 'screening_id');
    }

    public function test_a_screening_not_scored_buy_cannot_be_sold(): void
    {
        $refer = Screening::factory()->refer()->create(['customer_id' => $this->screening->customer_id, 'started_at' => now()->subHour()]);

        $this->refused(['screening_id' => $refer->id], 'screening_id');
    }

    public function test_a_walk_away_cannot_be_sold(): void
    {
        // S-88: no fit was finished, so there is no confirmed power.
        $walkAway = $this->screeningBy($this->distributor, ['outcome' => ScreeningOutcome::Incomplete, 'outcome_reason' => 'walk_away', 'fit_power' => null]);

        $this->refused(['screening_id' => $walkAway->id], 'screening_id');
    }

    public function test_a_screening_stored_before_server_scoring_cannot_be_sold(): void
    {
        $unscored = $this->screeningBy($this->distributor, ['outcome' => null, 'outcome_reason' => null, 'fit_power' => null]);

        $this->refused(['screening_id' => $unscored->id], 'screening_id');
    }

    public function test_a_sale_on_another_day_is_refused(): void
    {
        // D-26: the screening was yesterday.
        $yesterday = $this->screeningBy($this->distributor, ['started_at' => now()->subDay()]);

        $this->refused(['screening_id' => $yesterday->id], 'sold_at');
    }

    public function test_a_sale_before_the_screening_started_is_refused(): void
    {
        $this->refused(['sold_at' => now()->subHours(2)->toIso8601String()], 'sold_at');
    }

    public function test_a_sale_in_the_future_is_refused(): void
    {
        $this->refused(['sold_at' => now()->addMinutes(10)->toIso8601String()], 'sold_at');
    }

    public function test_a_sale_synced_the_next_day_is_kept(): void
    {
        // D-36: sold offline yesterday afternoon, synced this morning.
        $body = $this->sale();
        $this->travelTo('2026-12-07 08:00:00');

        $this->postJson('/api/distributor/sales', $body)->assertCreated();
    }

    public function test_a_power_not_in_my_stock_cannot_be_sold(): void
    {
        // D-27: another distributor holds +2.50, which doesn't make it mine.
        DistributorStock::factory()->create(['lens_power' => '2.50', 'quantity' => 5]);

        $this->refused(['sold_power' => 2.5], 'sold_power');
    }

    public function test_the_last_pair_can_be_sold_but_not_one_more(): void
    {
        DistributorStock::where('distributor_id', $this->distributor->id)->update(['quantity' => 1]);
        $this->postJson('/api/distributor/sales', $this->sale())->assertCreated();
        $this->assertSame(0, $this->stockOf('2.00'));

        $next = $this->screeningBy($this->distributor);

        $this->refused(['screening_id' => $next->id], 'sold_power', expectedSales: 1);
    }

    public function test_an_unknown_payment_method_is_refused(): void
    {
        // D-30: cash or mobile money only.
        $this->refused(['payment_method' => 'card'], 'payment_method');
    }

    public function test_invalid_input_is_refused(): void
    {
        $this->postJson('/api/distributor/sales', [])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['idempotency_key', 'screening_id', 'sold_power', 'payment_method', 'sold_at'], 'error.details');
        $this->refused(['screening_id' => (string) Str::uuid()], 'screening_id');
    }

    public function test_a_power_other_than_the_fit_is_sold_and_flagged(): void
    {
        // S-89: allowed, but an admin reviews it.
        DistributorStock::factory()->create(['distributor_id' => $this->distributor->id, 'lens_power' => '2.50', 'quantity' => 1]);

        $this->postJson('/api/distributor/sales', $this->sale(['sold_power' => 2.5]))
            ->assertCreated()
            ->assertJsonPath('data.recommended_power', '2.00')
            ->assertJsonPath('data.sold_power', '2.50');

        $flag = QualityFlag::sole();
        $this->assertSame([QualityFlagType::PowerMismatch, $this->screening->id], [$flag->type, $flag->screening_id]);
        $this->assertEquals(['sold_power' => 2.5, 'fit_power' => 2.0], $flag->detail);
        // A-49: a flagged sale's commission waits for a person to review it.
        $line = CommissionLine::sole();
        $this->assertSame([CommissionStatus::Pending, null], [$line->status, $line->verified_at]);
        $this->assertSame(3, $this->stockOf('2.00'));
    }

    public function test_a_sale_is_refused_until_commission_rates_are_set(): void
    {
        // X-05: a sale earns at the rates in force; with none set, it can't be accepted.
        PriceSetting::current()->forceFill(['sale_commission_pesewas' => null])->save();

        $this->postJson('/api/distributor/sales', $this->sale())->assertConflict();

        $this->assertSame([0, 0, 3], [Sale::count(), CommissionLine::count(), $this->stockOf('2.00')]);
    }

    public function test_a_flag_on_the_screening_leaves_the_commission_pending(): void
    {
        QualityFlag::create(['distributor_id' => $this->distributor->id, 'screening_id' => $this->screening->id, 'type' => QualityFlagType::TooFast, 'detail' => null]);

        $this->postJson('/api/distributor/sales', $this->sale())
            ->assertCreated()
            ->assertJsonPath('data.commission.status', 'pending');
    }

    public function test_admins_and_signed_out_requests_cannot_sell(): void
    {
        $this->actingAsAdmin();
        $this->postJson('/api/distributor/sales', $this->sale())->assertForbidden();

        $this->withToken('')->postJson('/api/distributor/sales', $this->sale())->assertUnauthorized();
    }

    /**
     * Posts a sale with one field changed and checks it is refused on $field with nothing sold.
     *
     * @param  array<string, mixed>  $changes
     */
    private function refused(array $changes, string $field, int $expectedSales = 0): void
    {
        $before = $this->stockOf('2.00');

        $this->postJson('/api/distributor/sales', $this->sale($changes))
            ->assertUnprocessable()
            ->assertJsonValidationErrors([$field], 'error.details');

        $this->assertSame($expectedSales, Sale::count());
        $this->assertSame($before, $this->stockOf('2.00'));
        $this->assertSame($expectedSales, StockMovement::count());
        // X-05: a refused sale earns nothing.
        $this->assertSame($expectedSales, CommissionLine::count());
    }

    /**
     * @param  array<string, mixed>  $changes
     * @return array<string, mixed>
     */
    private function sale(array $changes = []): array
    {
        return [
            'idempotency_key' => (string) Str::uuid(),
            'screening_id' => $this->screening->id,
            'sold_power' => 2.0,
            'payment_method' => 'mobile_money',
            'sold_at' => now()->toIso8601String(),
            ...$changes,
        ];
    }

    /**
     * A BUY confirmed at +2.00, started an hour ago.
     *
     * @param  array<string, mixed>  $attributes
     */
    private function screeningBy(Profile $distributor, array $attributes = []): Screening
    {
        $customer = Customer::factory()->create(['distributor_id' => $distributor->id]);

        return Screening::factory()->create(['customer_id' => $customer->id, 'started_at' => now()->subHour(), ...$attributes]);
    }

    private function stockOf(string $lensPower): int
    {
        return (int) DistributorStock::where('distributor_id', $this->distributor->id)->where('lens_power', $lensPower)->value('quantity');
    }
}
