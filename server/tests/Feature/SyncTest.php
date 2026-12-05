<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\Distributor;
use App\Models\DistributorStock;
use App\Models\PriceSetting;
use App\Models\Profile;
use App\Models\ProtocolVersion;
use App\Models\Sale;
use App\Models\Screening;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Illuminate\Testing\TestResponse;
use Tests\Feature\Concerns\ScreeningPayloads;
use Tests\TestCase;

/**
 * D-37, D-39, X-03, X-06: POST /api/distributor/sync stores the offline queue in order, with a
 * result per record, and a retried sync stores nothing twice.
 */
class SyncTest extends TestCase
{
    use RefreshDatabase;
    use ScreeningPayloads;

    private Profile $distributor;

    private Customer $customer;

    private ProtocolVersion $protocol;

    /** @var array<string, string> record name → key */
    private array $keys = [];

    protected function setUp(): void
    {
        parent::setUp();

        // The screening payloads are from 10:00 to 10:03 that morning.
        $this->travelTo('2026-12-06 12:00:00');
        $this->distributor = Distributor::factory()->trained()->create()->profile;
        $this->customer = Customer::factory()->create(['distributor_id' => $this->distributor->id]);
        $this->protocol = ProtocolVersion::factory()->published()->create();
        DistributorStock::factory()->create(['distributor_id' => $this->distributor->id, 'lens_power' => '1.50', 'quantity' => 4]);
        PriceSetting::current()->fill(['sale_commission_pesewas' => 1000, 'second_pair_commission_pesewas' => 500])->save();
        $this->actingAsDistributor($this->distributor);
    }

    public function test_an_offline_customer_screening_and_sale_are_stored_in_one_sync(): void
    {
        $screening = $this->offlineScreening('c1');

        $response = $this->sync([
            $this->record('customer', 'c1', $this->newCustomer()),
            $this->record('screening', 's1', $screening),
            $this->record('sale', 'p1', $this->sale($screening['id'])),
        ])->assertOk();

        $customer = Customer::where('distributor_id', $this->distributor->id)->latest('id')->firstOrFail();
        $response->assertJsonPath('data.0.key', $this->key('c1'))
            ->assertJsonPath('data.0.type', 'customer')
            ->assertJsonPath('data.0.status', 'accepted')
            ->assertJsonPath('data.0.record.id', $customer->id)
            ->assertJsonPath('data.0.error', null)
            ->assertJsonPath('data.1.status', 'accepted')
            ->assertJsonPath('data.1.record.customer_id', $customer->id)
            // S-105: the server's outcome, as the screening endpoint returns it.
            ->assertJsonPath('data.1.record.outcome', 'BUY')
            ->assertJsonPath('data.1.record.fit_power', '1.50')
            ->assertJsonPath('data.2.status', 'accepted')
            ->assertJsonPath('data.2.record.sold_power', '1.50');
        $this->assertSame(3, $this->stockOf('1.50'));
    }

    public function test_a_walk_away_is_stored_with_its_screening(): void
    {
        // S-88: the distributor didn't have the power, so no fit was tried.
        $screening = $this->scorableScreening();
        $screening = [
            ...$screening,
            'symbols' => array_values(array_filter($screening['symbols'], fn (array $symbol): bool => $symbol['phase'] !== 'fit')),
            'fit_attempts' => [],
            'chosen_power' => null,
        ];

        $this->sync([
            $this->record('screening', 's1', $screening),
            $this->record('walk_away', 'w1', [
                'idempotency_key' => (string) Str::uuid(), 'screening_id' => $screening['id'],
                'lens_power' => 1.5, 'recorded_at' => '2026-12-06T10:03:00Z',
            ]),
        ])->assertOk()
            ->assertJsonPath('data.*.status', ['accepted', 'accepted'])
            ->assertJsonPath('data.0.record.outcome_reason', 'walk_away')
            ->assertJsonPath('data.1.type', 'walk_away')
            ->assertJsonPath('data.1.record.lens_power', '1.50');
    }

    public function test_a_retried_sync_stores_nothing_twice(): void
    {
        // X-06: the answer to the first sync was lost, so the phone sends the same queue again.
        $screening = $this->offlineScreening('c1');
        $records = [
            $this->record('customer', 'c1', $this->newCustomer()),
            $this->record('screening', 's1', $screening),
            $this->record('sale', 'p1', $this->sale($screening['id'])),
        ];
        $first = $this->sync($records)->assertOk()->json('data');

        $second = $this->sync($records)->assertOk();

        $second->assertJsonPath('data.*.status', ['duplicate', 'duplicate', 'duplicate']);
        $this->assertSame(array_column(array_column($first, 'record'), 'id'), array_column(array_column($second->json('data'), 'record'), 'id'));
        $this->assertSame([2, 1, 1], [Customer::count(), Screening::count(), Sale::count()]);
        $this->assertSame(3, $this->stockOf('1.50'));
    }

    public function test_a_mixed_batch_stores_what_it_can_and_says_why_the_rest_was_rejected(): void
    {
        $orphan = $this->offlineScreening('c1');
        $known = $this->scorableScreening();
        $refer = Screening::factory()->refer()->create(['customer_id' => $this->customer->id, 'started_at' => now()->subHour()]);

        $response = $this->sync([
            // D-09: no consent, so not stored, and the screening that needs it can't be either.
            $this->record('customer', 'c1', [...$this->newCustomer(), 'consent' => false]),
            $this->record('screening', 's1', $orphan),
            $this->record('screening', 's2', $known),
            $this->record('sale', 'p1', $this->sale($refer->id)),
            $this->record('sale', 'p2', $this->sale($known['id'])),
        ])->assertOk();

        $response->assertJsonPath('data.*.status', ['rejected', 'rejected', 'accepted', 'rejected', 'accepted'])
            ->assertJsonPath('data.0.record', null)
            ->assertJsonPath('data.0.error.code', 'validation_failed')
            ->assertJsonPath('data.0.error.details.consent.0', 'Ask the customer for consent before saving.')
            ->assertJsonPath('data.1.error.details.customer_key.0', 'This customer was not saved in this sync. Send the customer again.')
            ->assertJsonPath('data.3.error.details.screening_id.0', 'A sale needs a screening scored BUY with a confirmed fit.');
        $this->assertSame([1, 2, 1], [Customer::count(), Screening::count(), Sale::count()]);
    }

    public function test_a_phone_already_registered_is_a_duplicate_and_its_screening_attaches_to_that_customer(): void
    {
        // D-40: registered by another distributor; offline, this phone couldn't look them up.
        $returning = Customer::factory()->create(['phone' => '+233241234567']);

        $response = $this->sync([
            $this->record('customer', 'c1', [...$this->newCustomer(), 'phone' => '024 123 4567']),
            $this->record('screening', 's1', $this->offlineScreening('c1')),
        ])->assertOk();

        $response->assertJsonPath('data.0.status', 'duplicate')
            ->assertJsonPath('data.0.record.id', $returning->id)
            // X-01: another distributor's customer is returned without their name.
            ->assertJsonMissingPath('data.0.record.name')
            ->assertJsonPath('data.1.status', 'accepted')
            ->assertJsonPath('data.1.record.customer_id', $returning->id);
        $this->assertSame(2, Customer::count());
    }

    public function test_an_untrained_distributor_cannot_sync_a_screening(): void
    {
        // A-04: the same rule as the screening endpoint; the customer is still stored.
        $this->distributor->distributor->update(['trained_on' => null]);

        $this->sync([
            $this->record('customer', 'c1', $this->newCustomer()),
            $this->record('screening', 's1', $this->offlineScreening('c1')),
        ])->assertOk()
            ->assertJsonPath('data.*.status', ['accepted', 'rejected'])
            ->assertJsonPath('data.1.error.code', 'forbidden');

        $this->assertSame(0, Screening::count());
    }

    public function test_a_conflict_is_rejected_on_its_own(): void
    {
        // A second sale of an already sold screening, under a new key.
        $screening = $this->scorableScreening();
        $this->sync([$this->record('screening', 's1', $screening), $this->record('sale', 'p1', $this->sale($screening['id']))]);

        $this->sync([$this->record('sale', 'p2', $this->sale($screening['id']))])
            ->assertOk()
            ->assertJsonPath('data.0.status', 'rejected')
            ->assertJsonPath('data.0.error.code', 'conflict')
            ->assertJsonPath('data.0.error.details', null);
        $this->assertSame(3, $this->stockOf('1.50'));
    }

    public function test_an_invalid_envelope_is_refused_whole(): void
    {
        $valid = $this->record('screening', 's1', $this->scorableScreening());
        $cases = [
            ['records', []],
            ['records', array_map(fn (int $i): array => $this->record('customer', "c$i", $this->newCustomer()), range(0, 50))],
            ['records.0.type', [[...$valid, 'type' => 'referral']]],
            ['records.1.key', [$valid, $valid]],
            ['records.0.data', [[...$valid, 'data' => null]]],
        ];

        foreach ($cases as [$field, $records]) {
            $this->sync($records)->assertUnprocessable()->assertJsonValidationErrors([$field], 'error.details');
        }
        $this->assertSame(0, Screening::count());
    }

    public function test_admins_and_signed_out_requests_cannot_sync(): void
    {
        $records = [$this->record('screening', 's1', $this->scorableScreening())];

        $this->actingAsAdmin();
        $this->sync($records)->assertForbidden();

        $this->withToken('')->postJson('/api/distributor/sync', ['records' => $records])->assertUnauthorized();
    }

    /**
     * @param  list<array<string, mixed>>  $records
     */
    private function sync(array $records): TestResponse
    {
        return $this->postJson('/api/distributor/sync', ['records' => $records]);
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array{type: string, key: string, data: array<string, mixed>}
     */
    private function record(string $type, string $name, array $data): array
    {
        return ['type' => $type, 'key' => $this->key($name), 'data' => $data];
    }

    /**
     * A stable key per name in a test, so a record can name another (customer_key).
     */
    private function key(string $name): string
    {
        return $this->keys[$name] ??= (string) Str::uuid();
    }

    /**
     * A BUY screening of a customer registered offline, named by their record's key.
     *
     * @return array<string, mixed>
     */
    private function offlineScreening(string $customerName): array
    {
        $screening = $this->scorableScreening();
        unset($screening['customer_id']);

        return [...$screening, 'customer_key' => $this->key($customerName)];
    }

    /**
     * @return array<string, mixed>
     */
    private function newCustomer(): array
    {
        return [
            'phone' => '0201234567', 'name' => 'Ama Mensah', 'date_of_birth' => '1976-06-01',
            'sex' => 'female', 'language' => 'en', 'consent' => true,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function sale(string $screeningId): array
    {
        return [
            'idempotency_key' => (string) Str::uuid(),
            'screening_id' => $screeningId,
            'sold_power' => 1.5,
            'payment_method' => 'cash',
            'sold_at' => '2026-12-06T10:05:00Z',
        ];
    }

    private function stockOf(string $lensPower): int
    {
        return (int) DistributorStock::where('distributor_id', $this->distributor->id)->where('lens_power', $lensPower)->value('quantity');
    }
}
