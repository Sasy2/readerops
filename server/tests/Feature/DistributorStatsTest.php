<?php

namespace Tests\Feature;

use App\Enums\CommissionKind;
use App\Enums\CommissionStatus;
use App\Enums\ScreeningOutcome;
use App\Models\CommissionLine;
use App\Models\Customer;
use App\Models\Profile;
use App\Models\Sale;
use App\Models\Screening;
use App\Models\WalkAway;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * D-32: GET /api/distributor/stats counts the distributor's own screenings, sales, walk-aways
 * and commission for this month and last month.
 */
class DistributorStatsTest extends TestCase
{
    use RefreshDatabase;

    private Profile $distributor;

    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo('2026-12-15 12:00:00');
        $this->distributor = $this->actingAsDistributor();
    }

    public function test_this_month_and_last_month_are_counted(): void
    {
        // December: three screenings, from the first minute of the month; two sales, one
        // verified and one pending; one walk-away, whose screening is the third.
        $first = $this->screening('2026-12-01 00:00:00');
        $second = $this->screening('2026-12-14 09:00:00');
        $this->sale($first, '2026-12-01 00:10:00', 1000, CommissionStatus::Verified);
        $this->sale($second, '2026-12-14 09:10:00', 500, CommissionStatus::Pending);
        $this->walkAway('2026-12-10 10:00:00');
        // November: one screening on its last minute, sold then but only synced today.
        $late = $this->screening('2026-11-30 23:59:00');
        $this->sale($late, '2026-11-30 23:59:30', 1000, CommissionStatus::Verified);
        // October doesn't count.
        $this->screening('2026-10-31 12:00:00');

        $this->getJson('/api/distributor/stats')
            ->assertOk()
            ->assertExactJson(['data' => [
                'this_month' => [
                    'from' => '2026-12-01', 'to' => '2026-12-31',
                    'screenings' => 3, 'sales' => 2, 'walk_aways' => 1,
                    'earnings' => ['verified_pesewas' => 1000, 'pending_pesewas' => 500, 'total_pesewas' => 1500],
                ],
                'last_month' => [
                    'from' => '2026-11-01', 'to' => '2026-11-30',
                    'screenings' => 1, 'sales' => 1, 'walk_aways' => 0,
                    'earnings' => ['verified_pesewas' => 1000, 'pending_pesewas' => 0, 'total_pesewas' => 1000],
                ],
            ]]);
    }

    public function test_only_my_own_records_count(): void
    {
        // X-01: another distributor's work, this month.
        $other = Profile::factory()->distributor()->create();
        $theirs = $this->screening('2026-12-10 09:00:00', $other);
        $this->sale($theirs, '2026-12-10 09:10:00', 1000, CommissionStatus::Verified);

        $this->getJson('/api/distributor/stats')
            ->assertOk()
            ->assertJsonPath('data.this_month.screenings', 0)
            ->assertJsonPath('data.this_month.sales', 0)
            ->assertJsonPath('data.this_month.earnings.total_pesewas', 0);
    }

    public function test_with_nothing_recorded_every_number_is_zero(): void
    {
        $this->getJson('/api/distributor/stats')
            ->assertOk()
            ->assertJsonPath('data.this_month.screenings', 0)
            ->assertJsonPath('data.last_month.walk_aways', 0)
            ->assertJsonPath('data.last_month.earnings', ['verified_pesewas' => 0, 'pending_pesewas' => 0, 'total_pesewas' => 0]);
    }

    public function test_last_month_is_a_whole_calendar_month_at_the_end_of_a_long_month(): void
    {
        // On 31 March, last month is all of February, not "a month ago".
        $this->travelTo('2027-03-31 12:00:00');

        $this->getJson('/api/distributor/stats')
            ->assertJsonPath('data.this_month.from', '2027-03-01')
            ->assertJsonPath('data.last_month.from', '2027-02-01')
            ->assertJsonPath('data.last_month.to', '2027-02-28');
    }

    public function test_admins_and_signed_out_requests_cannot_read_stats(): void
    {
        $this->actingAsAdmin();
        $this->getJson('/api/distributor/stats')->assertForbidden();

        $this->withToken('')->getJson('/api/distributor/stats')->assertUnauthorized();
    }

    private function screening(string $startedAt, ?Profile $distributor = null): Screening
    {
        $customer = Customer::factory()->create(['distributor_id' => ($distributor ?? $this->distributor)->id]);

        return Screening::factory()->create(['customer_id' => $customer->id, 'started_at' => $startedAt, 'ended_at' => $startedAt]);
    }

    private function sale(Screening $screening, string $soldAt, int $commissionPesewas, CommissionStatus $status): void
    {
        $sale = Sale::factory()->create(['screening_id' => $screening->id, 'sold_at' => $soldAt]);
        CommissionLine::create([
            'sale_id' => $sale->id,
            'distributor_id' => $sale->distributor_id,
            'kind' => CommissionKind::Sale,
            'amount_pesewas' => $commissionPesewas,
            'status' => $status,
            'verified_at' => $status === CommissionStatus::Verified ? CarbonImmutable::parse($soldAt) : null,
        ]);
    }

    private function walkAway(string $recordedAt): void
    {
        $customer = Customer::factory()->create(['distributor_id' => $this->distributor->id]);
        $screening = Screening::factory()->create([
            'customer_id' => $customer->id, 'outcome' => ScreeningOutcome::Incomplete, 'outcome_reason' => 'walk_away',
            'fit_power' => null, 'started_at' => $recordedAt, 'ended_at' => $recordedAt,
        ]);
        WalkAway::factory()->create(['screening_id' => $screening->id, 'recorded_at' => $recordedAt]);
    }
}
