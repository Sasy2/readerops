<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\Distributor;
use App\Models\Profile;
use App\Models\ProtocolVersion;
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
            // Not scored until #34: the phone keeps showing "pending check" (S-73).
            ->assertJsonPath('data.outcome', null)
            ->assertJsonPath('data.outcome_reason', null);

        $screening = Screening::findOrFail($body['id']);
        $this->assertSame($this->distributor->id, $screening->distributor_id);
        $this->assertSame(320, $screening->ambient_lux);
        $this->assertSame(['px_per_mm' => 11.4, 'dpr' => 3, 'screen_width' => 412, 'screen_height' => 915, 'user_agent' => 'Chrome/120', 'calibrated_at' => '2026-12-06T09:00:00Z', 'smallest_drawable_index' => 13], $screening->calibration);
        // S-73: the phone's provisional result is kept to compare, not trusted.
        $this->assertSame('BUY', $screening->provisional_outcome->value);
        $this->assertNull($screening->outcome);

        $symbols = ScreeningSymbol::where('screening_id', $body['id'])->orderBy('sequence')->get();
        $this->assertSame(['up', null], $symbols->pluck('answered')->all());
        $this->assertSame('N8', $symbols[0]->n);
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

    public function test_only_your_own_customer_and_a_published_protocol_are_accepted(): void
    {
        $someoneElses = Customer::factory()->create();
        $draft = ProtocolVersion::factory()->create();

        $this->postJson('/api/distributor/screenings', [...$this->screening(), 'customer_id' => $someoneElses->id, 'protocol_version' => $draft->version])
            ->assertUnprocessable()
            ->assertJsonPath('error.details', [
                'customer_id' => ['Choose one of your customers.'],
                'protocol_version' => ['Use a published protocol version.'],
            ]);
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
