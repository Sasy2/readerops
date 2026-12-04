<?php

namespace Tests\Feature;

use App\Enums\ScreeningOutcome;
use App\Models\Customer;
use App\Models\Profile;
use App\Models\Screening;
use App\Models\WalkAway;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

/**
 * D-31, S-88, A-28, X-06: POST /api/distributor/walk-aways records the power a customer needed
 * that was out of stock, only against the distributor's own screening the server scored a
 * walk-away, exactly once.
 */
class WalkAwayTest extends TestCase
{
    use RefreshDatabase;

    private Profile $distributor;

    private Screening $screening;

    protected function setUp(): void
    {
        parent::setUp();

        $this->distributor = $this->actingAsDistributor();
        $this->screening = $this->walkAwayScreeningBy($this->distributor);
    }

    public function test_a_walk_away_is_stored(): void
    {
        $response = $this->postJson('/api/distributor/walk-aways', $this->walkAway())->assertCreated();

        $walkAway = WalkAway::sole();
        $response->assertJsonPath('data.id', $walkAway->id)
            ->assertJsonPath('data.screening_id', $this->screening->id)
            ->assertJsonPath('data.customer_id', $this->screening->customer_id)
            ->assertJsonPath('data.lens_power', '2.25');
        $this->assertSame($this->distributor->id, $walkAway->distributor_id);
    }

    public function test_a_retry_returns_the_walk_away_and_stores_nothing_more(): void
    {
        $body = $this->walkAway();
        $first = $this->postJson('/api/distributor/walk-aways', $body)->assertCreated()->json('data.id');

        $this->postJson('/api/distributor/walk-aways', $body)->assertOk()->assertJsonPath('data.id', $first);

        $this->assertSame(1, WalkAway::count());
    }

    public function test_a_screening_has_one_walk_away(): void
    {
        $this->postJson('/api/distributor/walk-aways', $this->walkAway())->assertCreated();

        $this->postJson('/api/distributor/walk-aways', $this->walkAway())->assertConflict();
    }

    public function test_a_key_used_for_another_walk_away_is_refused(): void
    {
        $other = WalkAway::factory()->create();

        $this->postJson('/api/distributor/walk-aways', $this->walkAway(['idempotency_key' => $other->idempotency_key]))->assertConflict();

        $this->assertSame(1, WalkAway::count());
    }

    public function test_another_distributors_screening_is_refused(): void
    {
        $theirs = $this->walkAwayScreeningBy(Profile::factory()->distributor()->create());

        $this->refused(['screening_id' => $theirs->id], 'screening_id');
    }

    public function test_a_screening_not_scored_a_walk_away_is_refused(): void
    {
        // S-88: the server decides it was a walk-away, never the phone. A BUY was fitted.
        $customer = Customer::factory()->create(['distributor_id' => $this->distributor->id]);
        $buy = Screening::factory()->create(['customer_id' => $customer->id]);

        $this->refused(['screening_id' => $buy->id], 'screening_id');
    }

    public function test_invalid_input_is_refused(): void
    {
        $this->postJson('/api/distributor/walk-aways', [])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['idempotency_key', 'screening_id', 'lens_power', 'recorded_at'], 'error.details');
        // Not a step of 0.25.
        $this->refused(['lens_power' => 2.1], 'lens_power');
        $this->refused(['screening_id' => (string) Str::uuid()], 'screening_id');
    }

    public function test_admins_and_signed_out_requests_cannot_record_walk_aways(): void
    {
        $this->actingAsAdmin();
        $this->postJson('/api/distributor/walk-aways', $this->walkAway())->assertForbidden();

        $this->withToken('')->postJson('/api/distributor/walk-aways', $this->walkAway())->assertUnauthorized();
    }

    /**
     * @param  array<string, mixed>  $changes
     */
    private function refused(array $changes, string $field): void
    {
        $this->postJson('/api/distributor/walk-aways', $this->walkAway($changes))
            ->assertUnprocessable()
            ->assertJsonValidationErrors([$field], 'error.details');

        $this->assertSame(0, WalkAway::count());
    }

    /**
     * @param  array<string, mixed>  $changes
     * @return array<string, mixed>
     */
    private function walkAway(array $changes = []): array
    {
        return [
            'idempotency_key' => (string) Str::uuid(),
            'screening_id' => $this->screening->id,
            'lens_power' => 2.25,
            'recorded_at' => now()->toIso8601String(),
            ...$changes,
        ];
    }

    private function walkAwayScreeningBy(Profile $distributor): Screening
    {
        $customer = Customer::factory()->create(['distributor_id' => $distributor->id]);

        return Screening::factory()->create([
            'customer_id' => $customer->id,
            'outcome' => ScreeningOutcome::Incomplete,
            'outcome_reason' => 'walk_away',
            'fit_power' => null,
        ]);
    }
}
