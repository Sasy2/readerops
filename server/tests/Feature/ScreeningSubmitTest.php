<?php

namespace Tests\Feature;

use App\Enums\QualityFlagType;
use App\Models\Customer;
use App\Models\Distributor;
use App\Models\Profile;
use App\Models\ProtocolVersion;
use App\Models\QualityFlag;
use App\Models\Referral;
use App\Models\Screening;
use App\Models\ScreeningSymbol;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

/**
 * S-93, S-106, S-69, A-13: POST /api/distributor/screenings validates the raw records, stores
 * them once, and never takes an outcome or a correctness value from the phone.
 */
class ScreeningSubmitTest extends TestCase
{
    use RefreshDatabase;

    private Profile $distributor;

    private Customer $customer;

    private ProtocolVersion $protocol;

    protected function setUp(): void
    {
        parent::setUp();

        $this->distributor = Distributor::factory()->trained()->create()->profile;
        $this->customer = Customer::factory()->create(['distributor_id' => $this->distributor->id]);
        $this->protocol = ProtocolVersion::factory()->published()->create();
        $this->actingAsDistributor($this->distributor);
    }

    public function test_a_screening_is_stored_with_its_symbols(): void
    {
        $body = $this->screening();

        $this->postJson('/api/distributor/screenings', $body)
            ->assertCreated()
            ->assertJsonPath('data.id', $body['id'])
            ->assertJsonPath('data.idempotency_key', $body['idempotency_key'])
            ->assertJsonPath('data.customer_id', $this->customer->id)
            ->assertJsonPath('data.protocol_version', $this->protocol->version)
            ->assertJsonPath('data.symbol_count', 2)
            // S-105: scored by the server. Only 1 of the 5 red-flag questions was answered.
            ->assertJsonPath('data.outcome', 'INCOMPLETE')
            ->assertJsonPath('data.outcome_reason', 'red_flags_unanswered');

        $screening = Screening::findOrFail($body['id']);
        $this->assertSame($this->distributor->id, $screening->distributor_id);
        $this->assertSame(320, $screening->ambient_lux);
        $this->assertSame(['px_per_mm' => 11.4, 'dpr' => 3, 'screen_width' => 412, 'screen_height' => 915, 'user_agent' => 'Chrome/120', 'calibrated_at' => '2026-12-06T09:00:00Z', 'smallest_drawable_index' => 13], $screening->calibration);
        // S-73: the phone's provisional result is kept to compare, not trusted.
        $this->assertSame('BUY', $screening->provisional_outcome->value);
        $this->assertSame('INCOMPLETE', $screening->outcome->value);

        $symbols = ScreeningSymbol::where('screening_id', $body['id'])->orderBy('sequence')->get();
        $this->assertSame(['up', null], $symbols->pluck('answered')->all());
        $this->assertSame('N8', $symbols[0]->n);
    }

    public function test_a_full_screening_is_scored_buy_by_the_server(): void
    {
        $body = $this->scorableScreening();

        $this->postJson('/api/distributor/screenings', $body)
            ->assertCreated()
            ->assertJsonPath('data.outcome', 'BUY')
            ->assertJsonPath('data.outcome_reason', 'fit_confirmed');
        $this->assertSame(0, Referral::count());
        $this->assertSame([null], ScreeningSymbol::where('phase', 'distance')->distinct()->pluck('level_index')->all());
    }

    public function test_the_servers_outcome_replaces_the_phones_and_a_refer_raises_a_referral(): void
    {
        // S-105, S-26: the phone said BUY, but the customer answered yes to a red flag.
        $body = $this->scorableScreening();
        $body['red_flag_answers'][2]['answer'] = true;

        $this->postJson('/api/distributor/screenings', $body)
            ->assertCreated()
            ->assertJsonPath('data.outcome', 'REFER')
            ->assertJsonPath('data.outcome_reason', 'red_flag');

        $this->assertDatabaseHas('referrals', ['screening_id' => $body['id'], 'customer_id' => $this->customer->id, 'status' => 'open']);
        $this->assertSame('BUY', Screening::findOrFail($body['id'])->provisional_outcome->value);
    }

    public function test_a_retried_refer_raises_one_referral(): void
    {
        $body = $this->scorableScreening();
        $body['red_flag_answers'][0]['answer'] = true;

        $this->postJson('/api/distributor/screenings', $body)->assertCreated();
        $this->postJson('/api/distributor/screenings', $body)->assertOk()->assertJsonPath('data.outcome', 'REFER');

        $this->assertSame(1, Referral::count());
    }

    public function test_the_customers_age_is_taken_from_their_date_of_birth(): void
    {
        $this->customer->forceFill(['date_of_birth' => '2010-01-01'])->save();

        $this->postJson('/api/distributor/screenings', $this->scorableScreening())
            ->assertCreated()
            ->assertJsonPath('data.outcome', 'BLOCKED')
            ->assertJsonPath('data.outcome_reason', 'under_18');
    }

    public function test_integrity_flags_are_raised_and_never_change_the_outcome(): void
    {
        // S-28: the near string was not confirmed. 50 on the day, so +1.50 is the age-table power.
        $this->customer->forceFill(['date_of_birth' => '1976-06-01'])->save();
        $body = [...$this->scorableScreening(), 'near_string_confirmed' => false];

        $this->postJson('/api/distributor/screenings', $body)
            ->assertCreated()
            ->assertJsonPath('data.outcome', 'BUY');

        $flag = QualityFlag::sole();
        $this->assertSame([$this->distributor->id, $body['id'], QualityFlagType::NoDistanceAid, ['checks' => ['near']]], [$flag->distributor_id, $flag->screening_id, $flag->type, $flag->detail]);
    }

    public function test_a_retry_raises_no_more_flags(): void
    {
        $body = [...$this->scorableScreening(), 'calibration' => null];

        $this->postJson('/api/distributor/screenings', $body)->assertCreated();
        $this->postJson('/api/distributor/screenings', $body)->assertOk();

        $this->assertSame(1, QualityFlag::where('type', QualityFlagType::Uncalibrated)->count());
    }

    public function test_the_same_idempotency_key_returns_the_original_and_stores_nothing(): void
    {
        $body = $this->screening();
        $this->postJson('/api/distributor/screenings', $body)->assertCreated();

        // S-106: a retry, even one that differs, gets the original back.
        $retry = [...$body, 'chosen_power' => 2.5];
        $this->postJson('/api/distributor/screenings', $retry)
            ->assertOk()
            ->assertJsonPath('data.id', $body['id'])
            ->assertJsonPath('data.symbol_count', 2);

        $this->assertSame(1, Screening::count());
        $this->assertSame(2, ScreeningSymbol::count());
        $this->assertSame('2.00', Screening::first()->chosen_power);
    }

    public function test_a_key_or_id_of_a_different_screening_is_a_conflict(): void
    {
        $body = $this->screening();
        $this->postJson('/api/distributor/screenings', $body)->assertCreated();

        $this->postJson('/api/distributor/screenings', [...$body, 'id' => (string) Str::uuid()])->assertConflict();
        $this->postJson('/api/distributor/screenings', [...$body, 'idempotency_key' => (string) Str::uuid()])->assertConflict();
        $this->assertSame(1, Screening::count());
    }

    public function test_another_distributor_cannot_reuse_a_key(): void
    {
        $body = $this->screening();
        $this->postJson('/api/distributor/screenings', $body)->assertCreated();

        $other = Distributor::factory()->trained()->create()->profile;
        $theirCustomer = Customer::factory()->create(['distributor_id' => $other->id]);
        $this->actingAsDistributor($other);

        // X-01: the original belongs to someone else, so it is never returned.
        $this->postJson('/api/distributor/screenings', [...$body, 'customer_id' => $theirCustomer->id])
            ->assertConflict()
            ->assertJsonMissingPath('data');
    }

    public function test_an_outcome_or_correctness_value_from_the_phone_is_refused(): void
    {
        $body = $this->screening();
        $body['outcome'] = 'BUY';
        $body['symbols'][0]['correct'] = true;

        $this->postJson('/api/distributor/screenings', $body)
            ->assertUnprocessable()
            ->assertJsonPath('error.details', [
                'outcome' => ['The server decides the outcome; do not send one.'],
                'symbols.0.correct' => ['The server works out correctness; send shown and answered only.'],
            ]);
        $this->assertSame(0, Screening::count());
    }

    public function test_an_invalid_payload_is_refused(): void
    {
        $body = $this->screening();
        $body['symbols'][0]['shown'] = 'sideways';
        $body['symbols'][1]['sequence'] = 1;
        $body['ended_at'] = '2026-12-06T08:00:00Z';
        unset($body['calibration']['px_per_mm']);

        $this->postJson('/api/distributor/screenings', $body)
            ->assertUnprocessable()
            ->assertJsonValidationErrorFor('symbols.0.shown', 'error.details')
            ->assertJsonValidationErrorFor('symbols.0.sequence', 'error.details')
            ->assertJsonValidationErrorFor('ended_at', 'error.details')
            ->assertJsonValidationErrorFor('calibration.px_per_mm', 'error.details');
    }

    public function test_a_level_is_required_for_near_symbols_and_refused_for_distance_ones(): void
    {
        $body = $this->screening();
        $body['symbols'][0]['level_index'] = null;
        $body['symbols'][1] = [...$body['symbols'][1], 'phase' => 'distance', 'level_index' => 0];

        $this->postJson('/api/distributor/screenings', $body)
            ->assertUnprocessable()
            ->assertJsonValidationErrorFor('symbols.0.level_index', 'error.details')
            ->assertJsonValidationErrorFor('symbols.1.level_index', 'error.details');
    }

    public function test_an_unknown_customer_and_a_draft_protocol_are_refused(): void
    {
        $draft = ProtocolVersion::factory()->create();

        $this->postJson('/api/distributor/screenings', [...$this->screening(), 'customer_id' => 999999, 'protocol_version' => $draft->version])
            ->assertUnprocessable()
            ->assertJsonPath('error.details', [
                'customer_id' => ['Register the customer first.'],
                'protocol_version' => ['Use a published protocol version.'],
            ]);
    }

    public function test_any_distributor_can_screen_a_returning_customer(): void
    {
        // D-40: registered by another distributor, screened by this one.
        $returning = Customer::factory()->create();

        $body = [...$this->screening(), 'customer_id' => $returning->id];
        $this->postJson('/api/distributor/screenings', $body)->assertCreated();

        $screening = Screening::findOrFail($body['id']);
        $this->assertSame($this->distributor->id, $screening->distributor_id);
        $this->assertNotSame($returning->distributor_id, $screening->distributor_id);
    }

    public function test_an_uncalibrated_screening_with_no_symbols_is_stored(): void
    {
        // A screening that stopped at the red-flag questions has no symbols and no calibration.
        $body = [...$this->screening(), 'calibration' => null, 'symbols' => [], 'ended_at' => null, 'ambient_lux' => null, 'ladder' => null, 'provisional' => null];

        $this->postJson('/api/distributor/screenings', $body)->assertCreated()->assertJsonPath('data.symbol_count', 0);
    }

    public function test_an_untrained_distributor_cannot_screen(): void
    {
        $untrained = Distributor::factory()->create()->profile;
        $customer = Customer::factory()->create(['distributor_id' => $untrained->id]);
        $this->actingAsDistributor($untrained);

        $this->postJson('/api/distributor/screenings', [...$this->screening(), 'customer_id' => $customer->id])->assertForbidden();
        $this->assertSame(0, Screening::count());
    }

    public function test_admins_cannot_submit_screenings(): void
    {
        $this->actingAsAdmin();

        $this->postJson('/api/distributor/screenings', $this->screening())->assertForbidden();
    }

    /**
     * A valid body as the phone sends it: one near symbol answered, one not seen.
     *
     * @return array<string, mixed>
     */
    private function screening(): array
    {
        return [
            'id' => (string) Str::uuid(),
            'idempotency_key' => (string) Str::uuid(),
            'customer_id' => $this->customer->id,
            'protocol_version' => $this->protocol->version,
            'calibration' => [
                'px_per_mm' => 11.4, 'dpr' => 3, 'screen_width' => 412, 'screen_height' => 915,
                'user_agent' => 'Chrome/120', 'calibrated_at' => '2026-12-06T09:00:00Z', 'smallest_drawable_index' => 13,
            ],
            'started_at' => '2026-12-06T10:00:00Z',
            'ended_at' => '2026-12-06T10:03:00Z',
            'step_times' => ['consent' => '2026-12-06T10:00:00Z', 'near' => '2026-12-06T10:01:30Z'],
            'brightness_confirmed' => true,
            'ambient_lux' => 319.6,
            'distance_string_confirmed' => true,
            'near_string_confirmed' => true,
            'red_flag_answers' => [['question' => 'sudden_vision_loss', 'answer' => false]],
            'symbols' => [
                $this->symbol(1, 'up'),
                $this->symbol(2, null),
            ],
            'fit_attempts' => [['power' => 2.0, 'clarity' => 'at']],
            'recommended_power' => 2.0,
            'chosen_power' => 2.0,
            'ladder' => ['smallest_passed_index' => 9, 'stop_reason' => 'failed_level'],
            'provisional' => ['outcome' => 'BUY', 'reason' => 'fit_confirmed'],
        ];
    }

    /**
     * A body the server scores BUY: all 5 red flags answered no, distance passed, near
     * passed down to N8 and failed at N6, and +1.50 read 5 of 5, clear at the string.
     *
     * @return array<string, mixed>
     */
    private function scorableScreening(): array
    {
        $sequence = 0;
        $run = function (string $phase, ?int $levelIndex, int $correct, ?float $power = null) use (&$sequence): array {
            $symbols = [];
            for ($i = 0; $i < 5; $i++) {
                $symbols[] = [...$this->symbol(++$sequence, $i < $correct ? 'up' : null), 'phase' => $phase, 'level_index' => $levelIndex, 'lens_power' => $power];
            }

            return $symbols;
        };

        // S-36, #210: the phone sends a distance symbol with no ladder level.
        $symbols = $run('distance', null, 5);
        foreach ([4, 5, 6, 7, 8, 9] as $level) {
            $symbols = [...$symbols, ...$run('near', $level, 5)];
        }

        return [
            ...$this->screening(),
            'red_flag_answers' => array_map(fn (int $i): array => ['question' => "Question $i", 'answer' => false], range(1, 5)),
            'symbols' => [...$symbols, ...$run('near', 10, 1), ...$run('fit', 8, 5, 1.5)],
            'fit_attempts' => [['power' => 1.5, 'clarity' => 'at']],
            'recommended_power' => 1.5,
            'chosen_power' => 1.5,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function symbol(int $sequence, ?string $answered): array
    {
        return [
            'sequence' => $sequence, 'phase' => 'near', 'level_index' => 10, 'n' => 'N8', 'logmar' => 0.4,
            'eye' => 'both', 'pinhole' => false, 'lens_power' => null, 'shown' => 'up', 'answered' => $answered,
            'response_ms' => 1840, 'stroke_device_px' => 9.2, 'shown_at' => '2026-12-06T10:01:40Z',
        ];
    }
}
