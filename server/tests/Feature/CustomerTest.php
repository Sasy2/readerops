<?php

namespace Tests\Feature;

use App\Enums\ScreeningOutcome;
use App\Models\Customer;
use App\Models\Profile;
use App\Models\Referral;
use App\Models\Screening;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Log;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * D-06 to D-09, D-40, C-02, X-15: a distributor finds a returning customer by phone, registers
 * a new one only with consent, and reads their customers' history (D-07).
 * X-01: a distributor never sees another distributor's customer's details.
 * X-14: the phone number is never returned or logged.
 */
class CustomerTest extends TestCase
{
    use RefreshDatabase;

    /**
     * A valid registration body, with some fields replaced.
     *
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function registration(array $overrides = []): array
    {
        return [
            'phone' => '024 123 4567',
            'name' => 'Akosua Boateng',
            'date_of_birth' => '1968-03-14',
            'sex' => 'female',
            'language' => 'tw',
            'consent' => true,
            ...$overrides,
        ];
    }

    public function test_a_distributor_registers_a_customer_with_consent(): void
    {
        Carbon::setTestNow('2026-12-04 10:00:00');
        $distributor = $this->actingAsDistributor();

        $response = $this->postJson('/api/distributor/customers', $this->registration())
            ->assertCreated()
            ->assertJsonPath('data.registered_by_me', true)
            ->assertJsonPath('data.name', 'Akosua Boateng')
            ->assertJsonPath('data.date_of_birth', '1968-03-14')
            ->assertJsonPath('data.sex', 'female')
            ->assertJsonPath('data.language', 'tw')
            ->assertJsonPath('data.consented_at', '2026-12-04T10:00:00.000000Z');

        $customer = Customer::sole();
        $this->assertSame($response->json('data.id'), $customer->id);
        $this->assertSame('+233241234567', $customer->phone);
        $this->assertSame($distributor->id, $customer->distributor_id);
        $this->assertTrue($customer->consented_at->equalTo(now()));
    }

    /**
     * @return array<string, array{0: array<string, mixed>}>
     */
    public static function withoutConsent(): array
    {
        return [
            'consent missing' => [['consent' => null]],
            'consent refused' => [['consent' => false]],
        ];
    }

    /**
     * @param  array<string, mixed>  $overrides
     */
    #[DataProvider('withoutConsent')]
    public function test_a_customer_is_not_registered_without_consent(array $overrides): void
    {
        $this->actingAsDistributor();

        $this->postJson('/api/distributor/customers', $this->registration($overrides))
            ->assertUnprocessable()
            ->assertJsonPath('error.code', 'validation_failed')
            ->assertJsonPath('error.details.consent.0', 'Ask the customer for consent before saving.');

        $this->assertDatabaseCount('customers', 0);
    }

    public function test_the_owner_and_consent_time_come_from_the_server_not_the_body(): void
    {
        $distributor = $this->actingAsDistributor();
        $other = Profile::factory()->distributor()->create();

        $this->postJson('/api/distributor/customers', $this->registration([
            'distributor_id' => $other->id,
            'consented_at' => '2020-01-01 00:00:00',
        ]))->assertCreated();

        $customer = Customer::sole();
        $this->assertSame($distributor->id, $customer->distributor_id);
        $this->assertTrue($customer->consented_at->isToday());
    }

    /**
     * @return array<string, array{0: array<string, mixed>, 1: string}>
     */
    public static function invalidRegistrations(): array
    {
        return [
            'no phone' => [['phone' => null], 'phone'],
            'not a Ghana phone' => [['phone' => '12345'], 'phone'],
            'no name' => [['name' => ''], 'name'],
            'name too long' => [['name' => str_repeat('a', 121)], 'name'],
            'no date of birth' => [['date_of_birth' => null], 'date_of_birth'],
            'date of birth in the future' => [['date_of_birth' => '2099-01-01'], 'date_of_birth'],
            'date of birth not a date' => [['date_of_birth' => '14/03/1968'], 'date_of_birth'],
            'unknown sex' => [['sex' => 'other'], 'sex'],
            'no language' => [['language' => null], 'language'],
        ];
    }

    /**
     * @param  array<string, mixed>  $overrides
     */
    #[DataProvider('invalidRegistrations')]
    public function test_an_invalid_registration_is_not_saved(array $overrides, string $field): void
    {
        $this->actingAsDistributor();

        $this->postJson('/api/distributor/customers', $this->registration($overrides))
            ->assertUnprocessable()
            ->assertJsonValidationErrors([$field], 'error.details');

        $this->assertDatabaseCount('customers', 0);
    }

    public function test_a_phone_already_registered_is_not_registered_again(): void
    {
        $distributor = $this->actingAsDistributor();
        Customer::factory()->for($distributor, 'distributor')->create(['phone' => '+233241234567']);

        $this->postJson('/api/distributor/customers', $this->registration(['phone' => '0241234567']))
            ->assertConflict()
            ->assertJsonPath('error.code', 'conflict');

        $this->assertDatabaseCount('customers', 1);
    }

    public function test_a_phone_another_distributor_registered_gets_a_conflict_without_their_details(): void
    {
        Customer::factory()->create(['phone' => '+233241234567', 'name' => 'Yaw Darko']);
        $this->actingAsDistributor();

        $response = $this->postJson('/api/distributor/customers', $this->registration())
            ->assertConflict()
            ->assertJsonPath('error.details', null);

        $this->assertStringNotContainsString('Yaw Darko', $response->getContent());
        $this->assertDatabaseCount('customers', 1);
    }

    /**
     * @return array<string, array{string}>
     */
    public static function writtenForms(): array
    {
        return [
            'local' => ['0241234567'],
            'spaced' => ['024 123 4567'],
            'international' => ['+233241234567'],
            'international spaced' => ['+233 24 123 4567'],
            'without the plus' => ['233241234567'],
        ];
    }

    #[DataProvider('writtenForms')]
    public function test_any_written_form_of_the_phone_finds_the_same_customer(string $phone): void
    {
        $distributor = $this->actingAsDistributor();
        $customer = Customer::factory()->for($distributor, 'distributor')
            ->create(['phone' => '+233241234567', 'name' => 'Akosua Boateng', 'date_of_birth' => '1968-03-14']);

        $this->postJson('/api/distributor/customers/lookup', ['phone' => $phone])
            ->assertOk()
            ->assertJsonPath('data.id', $customer->id)
            ->assertJsonPath('data.registered_by_me', true)
            ->assertJsonPath('data.name', 'Akosua Boateng')
            ->assertJsonPath('data.date_of_birth', '1968-03-14');
    }

    public function test_an_unknown_phone_is_not_found(): void
    {
        $this->actingAsDistributor();
        Customer::factory()->create(['phone' => '+233241234567']);

        $this->postJson('/api/distributor/customers/lookup', ['phone' => '0201234567'])
            ->assertNotFound()
            ->assertJsonPath('error.code', 'not_found');
    }

    public function test_a_lookup_needs_a_ghana_phone(): void
    {
        $this->actingAsDistributor();

        $this->postJson('/api/distributor/customers/lookup', ['phone' => 'not a phone'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['phone'], 'error.details');
    }

    public function test_the_phone_is_never_returned(): void
    {
        $distributor = $this->actingAsDistributor();
        Customer::factory()->for($distributor, 'distributor')->create(['phone' => '+233241234567']);

        $lookup = $this->postJson('/api/distributor/customers/lookup', ['phone' => '0241234567'])->assertOk();
        $registered = $this->postJson('/api/distributor/customers', $this->registration(['phone' => '0501234567']))
            ->assertCreated();

        foreach ([$lookup, $registered] as $response) {
            $this->assertArrayNotHasKey('phone', $response->json('data'));
            $this->assertArrayNotHasKey('phone_hash', $response->json('data'));
            $this->assertStringNotContainsString('241234567', $response->getContent());
            $this->assertStringNotContainsString('501234567', $response->getContent());
        }
    }

    public function test_registering_logs_ids_only(): void
    {
        Log::spy();
        $distributor = $this->actingAsDistributor();

        $this->postJson('/api/distributor/customers', $this->registration())->assertCreated();

        Log::shouldHaveReceived('info')->once()->with('Customer registered', [
            'customer_id' => Customer::sole()->id,
            'distributor_id' => $distributor->id,
        ]);
    }

    public function test_another_distributor_finds_a_returning_customer_without_their_name(): void
    {
        // D-40: B can serve A's customer, so B gets what screening needs. X-01: not the name.
        $distributorA = Profile::factory()->distributor()->create();
        $customerOfA = Customer::factory()->for($distributorA, 'distributor')
            ->create(['phone' => '+233241234567', 'name' => 'Akosua Boateng', 'date_of_birth' => '1968-03-14', 'sex' => 'female', 'language' => 'tw']);
        $this->actingAsDistributor();

        $response = $this->postJson('/api/distributor/customers/lookup', ['phone' => '024 123 4567'])
            ->assertOk()
            ->assertExactJson(['data' => [
                'id' => $customerOfA->id,
                'registered_by_me' => false,
                'date_of_birth' => '1968-03-14',
                'sex' => 'female',
                'language' => 'tw',
            ]]);

        $this->assertStringNotContainsString('Akosua', $response->getContent());
    }

    public function test_a_distributor_reads_their_customers_history_newest_first(): void
    {
        $distributor = $this->actingAsDistributor();
        $customer = Customer::factory()->for($distributor, 'distributor')->create();
        $older = Screening::factory()->for($customer)->create([
            'started_at' => Carbon::parse('2026-11-01 09:00'),
            'outcome' => ScreeningOutcome::Refer,
            'chosen_power' => null,
        ]);
        // D-40: a returning customer served by another distributor is still in the history.
        $newer = Screening::factory()->for($customer)->create([
            'distributor_id' => Profile::factory()->distributor(),
            'started_at' => Carbon::parse('2026-12-01 09:00'),
            'chosen_power' => '1.50',
        ]);
        Screening::factory()->create();

        $this->getJson("/api/distributor/customers/{$customer->id}/history")
            ->assertOk()
            ->assertJsonCount(2, 'data.screenings')
            ->assertJsonPath('data.screenings.0.id', $newer->id)
            ->assertJsonPath('data.screenings.0.outcome', 'BUY')
            ->assertJsonPath('data.screenings.0.chosen_power', 1.5)
            ->assertJsonPath('data.screenings.0.served_by_me', false)
            ->assertJsonPath('data.screenings.1.id', $older->id)
            ->assertJsonPath('data.screenings.1.outcome', 'REFER')
            ->assertJsonPath('data.screenings.1.chosen_power', null)
            ->assertJsonPath('data.screenings.1.served_by_me', true);
    }

    public function test_the_history_includes_the_customers_referrals(): void
    {
        // D-07: a REFER raised a referral; it shows with its status, never a diagnosis (S-75).
        $distributor = $this->actingAsDistributor();
        $customer = Customer::factory()->for($distributor, 'distributor')->create();
        $referral = Referral::factory()->create([
            'screening_id' => Screening::factory()->refer()->for($customer)->create(),
            'customer_id' => $customer->id,
        ]);

        $this->getJson("/api/distributor/customers/{$customer->id}/history")
            ->assertOk()
            ->assertJsonCount(1, 'data.referrals')
            ->assertJsonPath('data.referrals.0.id', $referral->id)
            ->assertJsonPath('data.referrals.0.screening_id', $referral->screening_id)
            ->assertJsonPath('data.referrals.0.status', 'open')
            ->assertJsonPath('data.referrals.0.closed_at', null);
    }

    public function test_a_customer_with_no_screenings_has_an_empty_history(): void
    {
        $distributor = $this->actingAsDistributor();
        $customer = Customer::factory()->for($distributor, 'distributor')->create();

        $this->getJson("/api/distributor/customers/{$customer->id}/history")
            ->assertOk()
            ->assertExactJson(['data' => ['screenings' => [], 'referrals' => []]]);
    }

    public function test_distributor_a_cannot_see_distributor_bs_customer_history(): void
    {
        $distributorB = Profile::factory()->distributor()->create();
        $customerOfB = Customer::factory()->for($distributorB, 'distributor')->create();
        Screening::factory()->for($customerOfB)->create();
        $this->actingAsDistributor();

        $this->getJson("/api/distributor/customers/{$customerOfB->id}/history")
            ->assertForbidden()
            ->assertJsonPath('error.code', 'forbidden');
    }

    public function test_a_distributor_lists_only_their_own_customers_newest_first(): void
    {
        $distributor = $this->actingAsDistributor();
        $older = Customer::factory()->for($distributor, 'distributor')
            ->create(['name' => 'Akosua Boateng', 'created_at' => Carbon::parse('2026-11-01')]);
        $newer = Customer::factory()->for($distributor, 'distributor')
            ->create(['name' => 'Kwame Mensah', 'created_at' => Carbon::parse('2026-12-01')]);
        Screening::factory()->for($older)->create(['started_at' => Carbon::parse('2026-11-20 09:00')]);
        Screening::factory()->for($older)->create(['started_at' => Carbon::parse('2026-11-02 09:00')]);
        // X-01: another distributor's customer is never listed.
        Customer::factory()->create(['name' => 'Ama Owusu']);

        $response = $this->getJson('/api/distributor/customers')
            ->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('data.0.id', $newer->id)
            ->assertJsonPath('data.0.last_screened_at', null)
            ->assertJsonPath('data.1.id', $older->id)
            ->assertJsonPath('data.1.name', 'Akosua Boateng')
            ->assertJsonPath('data.1.last_screened_at', '2026-11-20T09:00:00.000000Z')
            ->assertJsonPath('meta.total', 2);

        // X-14: never a phone number.
        $this->assertStringNotContainsString('+233', $response->getContent());
        $this->assertStringNotContainsString('Ama Owusu', $response->getContent());
    }

    public function test_a_distributor_searches_their_customers_by_part_of_the_name(): void
    {
        $distributor = $this->actingAsDistributor();
        $match = Customer::factory()->for($distributor, 'distributor')->create(['name' => 'Akosua Boateng']);
        Customer::factory()->for($distributor, 'distributor')->create(['name' => 'Kwame Mensah']);

        $this->getJson('/api/distributor/customers?search=boat')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $match->id);

        // A typed wildcard matches itself, not every name.
        $this->getJson('/api/distributor/customers?search='.urlencode('%'))
            ->assertOk()
            ->assertJsonCount(0, 'data');
    }

    public function test_a_search_over_120_characters_is_refused(): void
    {
        $this->actingAsDistributor();

        $this->getJson('/api/distributor/customers?search='.str_repeat('a', 121))
            ->assertUnprocessable()
            ->assertJsonPath('error.details.search.0', fn (string $message) => $message !== '');
    }

    public function test_a_distributor_opens_their_own_customer_by_id(): void
    {
        $distributor = $this->actingAsDistributor();
        $customer = Customer::factory()->for($distributor, 'distributor')
            ->create(['phone' => '+233241234567', 'name' => 'Akosua Boateng']);
        Screening::factory()->for($customer)->create(['started_at' => Carbon::parse('2026-12-01 09:00')]);

        $response = $this->getJson("/api/distributor/customers/{$customer->id}")
            ->assertOk()
            ->assertJsonPath('data.id', $customer->id)
            ->assertJsonPath('data.name', 'Akosua Boateng')
            ->assertJsonPath('data.last_screened_at', '2026-12-01T09:00:00.000000Z');

        // X-14: never the phone.
        $this->assertStringNotContainsString('+233', $response->getContent());
    }

    public function test_a_distributor_cannot_open_another_distributors_customer_by_id(): void
    {
        // X-01: an id alone must not reveal someone else's customer.
        $customerOfB = Customer::factory()->create();
        $this->actingAsDistributor();

        $this->getJson("/api/distributor/customers/{$customerOfB->id}")
            ->assertForbidden()
            ->assertJsonPath('error.code', 'forbidden');
        $this->getJson('/api/distributor/customers/999')->assertNotFound();
    }

    public function test_an_unknown_customers_history_is_not_found(): void
    {
        $this->actingAsDistributor();

        $this->getJson('/api/distributor/customers/999/history')->assertNotFound();
    }

    public function test_an_admin_cannot_use_the_distributor_customer_endpoints(): void
    {
        $this->actingAsAdmin();
        $customer = Customer::factory()->create(['phone' => '+233241234567']);

        $this->postJson('/api/distributor/customers', $this->registration(['phone' => '0501234567']))->assertForbidden();
        $this->postJson('/api/distributor/customers/lookup', ['phone' => '0241234567'])->assertForbidden();
        $this->getJson("/api/distributor/customers/{$customer->id}/history")->assertForbidden();
        $this->getJson('/api/distributor/customers')->assertForbidden();
        $this->getJson("/api/distributor/customers/{$customer->id}")->assertForbidden();

        $this->assertDatabaseCount('customers', 1);
    }

    /**
     * @return array<string, array{0: string, 1: string}>
     */
    public static function customerRoutes(): array
    {
        return [
            'list' => ['GET', '/api/distributor/customers'],
            'show' => ['GET', '/api/distributor/customers/1'],
            'lookup' => ['POST', '/api/distributor/customers/lookup'],
            'register' => ['POST', '/api/distributor/customers'],
            'history' => ['GET', '/api/distributor/customers/1/history'],
        ];
    }

    #[DataProvider('customerRoutes')]
    public function test_a_signed_out_request_cannot_use_customers(string $method, string $uri): void
    {
        $this->json($method, $uri)->assertUnauthorized();
    }
}
