<?php

namespace Tests\Feature;

use App\Enums\ReferralStatus;
use App\Enums\ScreeningOutcome;
use App\Enums\SmsRecipientType;
use App\Enums\SmsStatus;
use App\Enums\SmsTemplateKey;
use App\Models\Customer;
use App\Models\DemandActivity;
use App\Models\Distributor;
use App\Models\Profile;
use App\Models\Referral;
use App\Models\Region;
use App\Models\Sale;
use App\Models\Screening;
use App\Models\SmsMessage;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * A-34: GET /api/admin/metrics/dprize counts the D-Prize metric set from seeded data.
 *
 * Today is 2026-12-06, the default period 2026-11-07 to 2026-12-06, and hub attrition judges
 * distributors trained by 2026-11-06 (30 days, config/metrics.php). Distributors:
 * - north `$steady`: trained 1 Sep, screens in the period. Judged, not stopped.
 * - north `$quit`: trained 1 Sep, last screened 45 days ago. Judged, stopped.
 * - north `$deactivated`: trained 1 Aug, screened 5 days ago, account deactivated. Judged, stopped.
 * - north `$newcomer`: trained 1 Dec, never screened. Too new to judge (the edge case).
 * - north, untrained: not a delivery point, not trained.
 * - south `$southern`: trained 1 Oct, screens in the period. Judged, not stopped.
 *
 * People screened in the period: X twice (REFER then BUY), Y twice (BUY, BUY: a first pair
 * then a second pair), Z once (NO_CORRECTION_NEEDED on the server, BUY on the phone), W in
 * the south (REFER, referral completed), V once with no server outcome.
 */
class DPrizeMetricsTest extends TestCase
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
        $this->steady = $this->distributorIn($this->north, '2026-09-01');
        $quit = $this->distributorIn($this->north, '2026-09-01');
        $deactivated = $this->distributorIn($this->north, '2026-08-01', Profile::factory()->distributor()->deactivated()->create());
        $this->distributorIn($this->north, '2026-12-01');
        $this->distributorIn($this->north, null);
        $southern = $this->distributorIn($this->south, '2026-10-01');

        $personX = $this->customerOf($this->steady);
        $xReferred = $this->screen($personX, now()->subDays(10), Screening::factory()->refer());
        $xBought = $this->screen($personX, now()->subHours(2));
        $personY = $this->customerOf($this->steady);
        $yFirstPair = $this->screen($personY, now()->subDays(3));
        $ySecondPair = $this->screen($personY, now()->subDay());
        $this->screen($this->customerOf($deactivated), now()->subDays(5), Screening::factory()->state([
            'outcome' => ScreeningOutcome::NoCorrectionNeeded,
            'outcome_reason' => 'reads_n8',
            'provisional_outcome' => ScreeningOutcome::Buy,
        ]));
        $personW = $this->customerOf($southern);
        $wReferred = $this->screen($personW, now()->subDays(2), Screening::factory()->refer());
        $this->screen($this->customerOf($this->steady), now()->subDays(4), Screening::factory()->state(['outcome' => null, 'outcome_reason' => null]));
        $oldReferral = $this->screen($this->customerOf($quit), now()->subDays(45), Screening::factory()->refer());

        // Two first pairs and Y's second pair in the period, all sold by $steady.
        Sale::factory()->create(['screening_id' => $xBought->id, 'sold_at' => now()->subHours(2)]);
        Sale::factory()->create(['screening_id' => $yFirstPair->id, 'sold_at' => now()->subDays(3)]);
        Sale::factory()->create(['screening_id' => $ySecondPair->id, 'sold_at' => now()->subDay(), 'second_pair' => true]);

        Referral::factory()->create(['screening_id' => $xReferred->id, 'created_at' => now()->subDays(10)]);
        Referral::factory()->create(['screening_id' => $wReferred->id, 'created_at' => now()->subDays(2), 'status' => ReferralStatus::Completed]);
        Referral::factory()->create(['screening_id' => $oldReferral->id, 'created_at' => now()->subDays(45), 'status' => ReferralStatus::Completed]);

        DemandActivity::factory()->create(['region_id' => $this->north->id, 'held_on' => '2026-11-20', 'people_reached' => 100]);
        DemandActivity::factory()->create(['region_id' => $this->south->id, 'held_on' => '2026-12-01', 'people_reached' => 50]);
        DemandActivity::factory()->create(['region_id' => null, 'held_on' => '2026-11-15', 'people_reached' => 20]);
        DemandActivity::factory()->create(['region_id' => $this->north->id, 'held_on' => '2026-10-01', 'people_reached' => 999]);

        // Counted: three second-pair offers sent to X (twice) and W. Not counted: a failed
        // offer, a receipt, and an offer before the period.
        $this->sms($personX, SmsTemplateKey::SecondPairOffer, SmsStatus::Sent, now());
        $this->sms($personX, SmsTemplateKey::SecondPairOffer, SmsStatus::Sent, now()->subDays(2));
        $this->sms($personW, SmsTemplateKey::SecondPairOffer, SmsStatus::Sent, now()->subDays(2));
        $this->sms($personY, SmsTemplateKey::SecondPairOffer, SmsStatus::Failed, null);
        $this->sms($personY, SmsTemplateKey::Receipt, SmsStatus::Sent, now()->subDays(3));
        $this->sms($personY, SmsTemplateKey::SecondPairOffer, SmsStatus::Sent, now()->subDays(40));

        $this->actingAsAdmin();
    }

    public function test_the_last_30_days_are_counted(): void
    {
        $this->getJson('/api/admin/metrics/dprize')
            ->assertOk()
            ->assertJsonPath('data.period', ['from' => '2026-11-07', 'to' => '2026-12-06', 'region_id' => null])
            // Active and trained: $steady, $quit, $newcomer, $southern. Only $steady sold.
            ->assertJsonPath('data.delivery_points', ['open' => 4, 'selling' => 1])
            ->assertJsonPath('data.distributors_trained', ['in_period' => 1, 'to_date' => 5])
            // $newcomer is too new to judge; $quit went quiet and $deactivated was deactivated.
            ->assertJsonPath('data.hub_attrition', ['trained' => 4, 'stopped' => 2, 'rate' => 0.5, 'stopped_after_days' => 30])
            // The outreach without a region counts here; the October one is outside the period.
            ->assertJsonPath('data.demand_building', ['activities' => 3, 'activity_people_reached' => 170, 'sms_sent' => 3, 'sms_people_reached' => 2])
            // Seven screenings of five people, each once by their latest server outcome.
            ->assertJsonPath('data.screenings', [
                'total' => 7,
                'people' => 5,
                'people_by_outcome' => ['buy' => 2, 'refer' => 1, 'blocked' => 0, 'no_correction_needed' => 1, 'incomplete' => 0, 'not_scored' => 1],
            ])
            // Y bought twice but is one person.
            ->assertJsonPath('data.sales', ['people' => 2, 'first_pair' => 2, 'second_pair' => 1])
            ->assertJsonPath('data.referrals', ['made' => 2, 'completed' => 1]);
    }

    public function test_one_region_is_counted_alone(): void
    {
        $this->getJson("/api/admin/metrics/dprize?region_id={$this->south->id}")
            ->assertOk()
            ->assertJsonPath('data.period.region_id', $this->south->id)
            ->assertJsonPath('data.delivery_points', ['open' => 1, 'selling' => 0])
            ->assertJsonPath('data.distributors_trained', ['in_period' => 0, 'to_date' => 1])
            ->assertJsonPath('data.hub_attrition', ['trained' => 1, 'stopped' => 0, 'rate' => 0, 'stopped_after_days' => 30])
            ->assertJsonPath('data.demand_building', ['activities' => 1, 'activity_people_reached' => 50, 'sms_sent' => 1, 'sms_people_reached' => 1])
            ->assertJsonPath('data.screenings.people_by_outcome.refer', 1)
            ->assertJsonPath('data.screenings.people', 1)
            ->assertJsonPath('data.sales', ['people' => 0, 'first_pair' => 0, 'second_pair' => 0])
            ->assertJsonPath('data.referrals', ['made' => 1, 'completed' => 1]);
    }

    public function test_the_stopped_threshold_comes_from_config(): void
    {
        // With 60 days, $quit's screening 45 days ago still counts, so only $deactivated has
        // stopped; those trained by 7 October are judged, which still leaves out $newcomer.
        config(['metrics.dprize.stopped_after_days' => 60]);

        $this->getJson('/api/admin/metrics/dprize')
            ->assertOk()
            ->assertJsonPath('data.hub_attrition', ['trained' => 4, 'stopped' => 1, 'rate' => 0.25, 'stopped_after_days' => 60]);
    }

    public function test_with_nothing_recorded_the_rate_is_null(): void
    {
        $this->getJson('/api/admin/metrics/dprize?from=2025-01-01&to=2025-01-31')
            ->assertOk()
            ->assertJsonPath('data.hub_attrition', ['trained' => 0, 'stopped' => 0, 'rate' => null, 'stopped_after_days' => 30])
            ->assertJsonPath('data.screenings.people', 0)
            ->assertJsonPath('data.referrals', ['made' => 0, 'completed' => 0]);
    }

    public function test_no_personal_data_is_returned(): void
    {
        $body = $this->getJson('/api/admin/metrics/dprize')->assertOk()->getContent();

        foreach (Customer::all() as $customer) {
            $this->assertStringNotContainsString($customer->name, $body);
            $this->assertStringNotContainsString($customer->phone, $body);
        }
        $this->assertStringNotContainsString($this->steady->full_name, $body);
    }

    public function test_the_metrics_download_as_csv(): void
    {
        $response = $this->get('/api/admin/metrics/dprize?format=csv')->assertOk();

        $response->assertDownload('dprize-metrics-2026-11-07-to-2026-12-06.csv');
        $rows = array_map(str_getcsv(...), explode("\n", trim($response->getContent())));
        $values = array_column(array_slice($rows, 1), 1, 0);
        $this->assertSame('0.5', $values['hub_attrition.rate']);
        $this->assertSame('1', $values['screenings.people_by_outcome.not_scored']);
        $this->assertSame('1', $values['sales.second_pair']);
    }

    public function test_an_invalid_period_or_region_is_refused(): void
    {
        $cases = [
            'to' => 'to=2026-12-07',
            'from' => 'from=2025-12-05&to=2026-12-06',
            'region_id' => 'region_id=999',
            'format' => 'format=xlsx',
        ];
        foreach ($cases as $field => $query) {
            $this->getJson("/api/admin/metrics/dprize?$query")
                ->assertUnprocessable()
                ->assertJsonValidationErrors([$field], 'error.details');
        }
    }

    public function test_distributors_and_signed_out_requests_cannot_read_metrics(): void
    {
        $this->actingAsDistributor($this->steady);
        $this->getJson('/api/admin/metrics/dprize')->assertForbidden();

        $this->withToken('')->getJson('/api/admin/metrics/dprize')->assertUnauthorized();
    }

    private function distributorIn(Region $region, ?string $trainedOn, ?Profile $profile = null): Profile
    {
        return Distributor::factory()->create([
            'profile_id' => $profile ?? Profile::factory()->distributor(),
            'region_id' => $region->id,
            'trained_on' => $trainedOn,
        ])->profile;
    }

    private function customerOf(Profile $distributor): Customer
    {
        return Customer::factory()->create(['distributor_id' => $distributor->id, 'created_at' => now()->subDays(60)]);
    }

    private function screen(Customer $customer, mixed $startedAt, mixed $factory = null): Screening
    {
        return ($factory ?? Screening::factory())->create(['customer_id' => $customer->id, 'started_at' => $startedAt, 'ended_at' => $startedAt]);
    }

    private function sms(Customer $customer, SmsTemplateKey $template, SmsStatus $status, mixed $sentAt): void
    {
        SmsMessage::create([
            'template' => $template,
            'recipient_type' => SmsRecipientType::Customer,
            'recipient_id' => (string) $customer->id,
            'status' => $status,
            'driver' => 'log',
            'sent_at' => $sentAt,
        ]);
    }
}
