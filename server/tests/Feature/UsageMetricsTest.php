<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\Distributor;
use App\Models\Profile;
use App\Models\Region;
use App\Models\Sale;
use App\Models\Screening;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * A-29 to A-33: GET /api/admin/metrics/usage counts the programme's usage from seeded data.
 *
 * The seed, with today 2026-12-06 and the default period of the last 30 days:
 * - north: `$steady` screened today (twice, one customer), 3 days ago and 50 days ago;
 *   `$fading` screened 10 and 40 days ago; `$idle` never screened.
 * - south: `$gone` screened 45 days ago only.
 * - a deactivated distributor, who isn't counted as registered.
 */
class UsageMetricsTest extends TestCase
{
    use RefreshDatabase;

    private Region $north;

    private Region $south;

    private Profile $steady;

    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo('2026-12-06 12:00:00');
        [$this->north, $this->south] = Region::factory()->count(2)->create();
        $this->steady = $this->distributorIn($this->north);
        $fading = $this->distributorIn($this->north);
        $this->distributorIn($this->north);
        $gone = $this->distributorIn($this->south);
        Profile::factory()->distributor()->deactivated()->create();

        $regular = $this->customerOf($this->steady, now()->subDays(20));
        $today = $this->screen($this->steady, now()->subHours(2), $regular);
        $this->screen($this->steady, now()->subHour(), $regular);
        $threeDaysAgo = $this->screen($this->steady, now()->subDays(3));
        $this->screen($this->steady, now()->subDays(50));
        $this->screen($fading, now()->subDays(10));
        $this->screen($fading, now()->subDays(40));
        $this->screen($gone, now()->subDays(45));

        // A-33: one first pair and one second pair in the period; an older sale outside it.
        Sale::factory()->create(['screening_id' => $today->id, 'sold_at' => now()->subHours(2)]);
        Sale::factory()->create(['screening_id' => $threeDaysAgo->id, 'sold_at' => now()->subDays(3), 'second_pair' => true]);
        Sale::factory()->create(['screening_id' => Screening::where('started_at', '<', now()->subDays(45))->firstOrFail()->id, 'sold_at' => now()->subDays(50)]);

        $this->actingAsAdmin();
    }

    public function test_the_last_30_days_are_counted(): void
    {
        $response = $this->getJson('/api/admin/metrics/usage')->assertOk();

        $response->assertJsonPath('data.period', ['from' => '2026-11-07', 'to' => '2026-12-06', 'region_id' => null])
            // A-29: today's and 3 days ago count for 7 days; 10 days ago only for 30.
            ->assertJsonPath('data.active_distributors', ['last_7_days' => 1, 'last_30_days' => 2, 'registered' => 4])
            // A-30: 4 screenings on 3 distributor-days.
            ->assertJsonPath('data.screenings.total', 4)
            ->assertJsonPath('data.screenings.per_distributor_per_day', 1.33)
            // A-31: today's two screenings were one person.
            ->assertJsonPath('data.customers', ['unique_screened' => 3, 'registered' => 3])
            // A-32: three screened in the 30 days before; $gone hasn't screened since.
            ->assertJsonPath('data.attrition', ['active_before' => 3, 'lost' => 1, 'rate' => 0.33])
            ->assertJsonPath('data.sales', ['first_pair' => 1, 'second_pair' => 1]);

        $days = $response->json('data.screenings.by_day');
        $this->assertCount(30, $days);
        $this->assertSame(['date' => '2026-11-07', 'screenings' => 0, 'distributors' => 0], $days[0]);
        $this->assertSame(['date' => '2026-12-03', 'screenings' => 1, 'distributors' => 1], $days[26]);
        $this->assertSame(['date' => '2026-12-06', 'screenings' => 2, 'distributors' => 1], $days[29]);
    }

    public function test_one_region_is_counted_alone(): void
    {
        $this->getJson("/api/admin/metrics/usage?region_id={$this->south->id}")
            ->assertOk()
            ->assertJsonPath('data.period.region_id', $this->south->id)
            ->assertJsonPath('data.active_distributors', ['last_7_days' => 0, 'last_30_days' => 0, 'registered' => 1])
            ->assertJsonPath('data.screenings.total', 0)
            ->assertJsonPath('data.screenings.per_distributor_per_day', null)
            ->assertJsonPath('data.attrition', ['active_before' => 1, 'lost' => 1, 'rate' => 1])
            ->assertJsonPath('data.sales', ['first_pair' => 0, 'second_pair' => 0]);
    }

    public function test_a_chosen_period_is_counted(): void
    {
        // The 7 days to 3 days ago: today's screenings fall outside, and the activity windows
        // end on 3 December too.
        $this->getJson('/api/admin/metrics/usage?from=2026-11-27&to=2026-12-03')
            ->assertOk()
            ->assertJsonPath('data.screenings.total', 1)
            ->assertJsonCount(7, 'data.screenings.by_day')
            ->assertJsonPath('data.active_distributors', ['last_7_days' => 1, 'last_30_days' => 2, 'registered' => 4])
            ->assertJsonPath('data.sales', ['first_pair' => 0, 'second_pair' => 1]);
    }

    public function test_with_nothing_recorded_the_rates_are_null(): void
    {
        $this->getJson('/api/admin/metrics/usage?from=2025-01-01&to=2025-01-31')
            ->assertOk()
            ->assertJsonPath('data.screenings.per_distributor_per_day', null)
            ->assertJsonPath('data.attrition.rate', null);
    }

    public function test_the_metrics_download_as_csv(): void
    {
        // A-35: the same numbers as the JSON, one per row.
        $response = $this->get('/api/admin/metrics/usage?format=csv')->assertOk();

        $response->assertHeader('Content-Type', 'text/csv; charset=UTF-8')
            ->assertDownload('usage-metrics-2026-11-07-to-2026-12-06.csv');
        $rows = array_map(str_getcsv(...), explode("\n", trim($response->getContent())));
        $this->assertSame(['metric', 'value'], $rows[0]);
        $values = array_column(array_slice($rows, 1), 1, 0);
        $this->assertSame('2026-11-07', $values['period.from']);
        // Every region: an empty cell for null.
        $this->assertSame('', $values['period.region_id']);
        $this->assertSame('2', $values['active_distributors.last_30_days']);
        $this->assertSame('1.33', $values['screenings.per_distributor_per_day']);
        // The daily series is named by day.
        $this->assertSame('2', $values['screenings.by_day.2026-12-06.screenings']);
        $this->assertSame('0', $values['screenings.by_day.2026-11-07.distributors']);
        $this->assertSame('0.33', $values['attrition.rate']);
        $this->assertSame('1', $values['sales.second_pair']);
        // 3 period + 3 active + 2 screening totals + 30 days × 2 + 2 customers + 3 attrition + 2 sales.
        $this->assertCount(75, $values);
    }

    public function test_an_unknown_format_is_refused(): void
    {
        $this->getJson('/api/admin/metrics/usage?format=xlsx')
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['format'], 'error.details');
    }

    public function test_an_invalid_period_or_region_is_refused(): void
    {
        $cases = [
            'to' => 'to=2026-12-07',
            'from' => 'from=2025-12-05&to=2026-12-06',
            'region_id' => 'region_id=999',
        ];
        foreach ($cases as $field => $query) {
            $this->getJson("/api/admin/metrics/usage?$query")
                ->assertUnprocessable()
                ->assertJsonValidationErrors([$field], 'error.details');
        }

        // 366 days, today included, is the longest period.
        $this->getJson('/api/admin/metrics/usage?from=2025-12-06&to=2026-12-06')->assertOk();
        $this->getJson('/api/admin/metrics/usage?from=2026-12-05&to=2026-12-01')->assertUnprocessable();
    }

    public function test_distributors_and_signed_out_requests_cannot_read_metrics(): void
    {
        $this->actingAsDistributor($this->steady);
        $this->getJson('/api/admin/metrics/usage')->assertForbidden();

        $this->withToken('')->getJson('/api/admin/metrics/usage')->assertUnauthorized();
    }

    private function distributorIn(Region $region): Profile
    {
        return Distributor::factory()->create(['region_id' => $region->id])->profile;
    }

    private function customerOf(Profile $distributor, mixed $registeredAt): Customer
    {
        return Customer::factory()->create(['distributor_id' => $distributor->id, 'created_at' => $registeredAt]);
    }

    private function screen(Profile $distributor, mixed $startedAt, ?Customer $customer = null): Screening
    {
        $customer ??= $this->customerOf($distributor, $startedAt);

        return Screening::factory()->create(['customer_id' => $customer->id, 'started_at' => $startedAt, 'ended_at' => $startedAt]);
    }
}
