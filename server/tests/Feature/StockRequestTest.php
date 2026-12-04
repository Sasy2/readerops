<?php

namespace Tests\Feature;

use App\Models\Profile;
use App\Models\StockRequest;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * D-24: a distributor asks Eyecon for more stock of a lens power, and admins list the requests.
 * X-01: a distributor only ever sees their own requests.
 */
class StockRequestTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_distributor_requests_more_stock_of_a_lens_power(): void
    {
        $distributor = $this->actingAsDistributor();

        $this->postJson('/api/distributor/stock-requests', [
            'lens_power' => '2.25',
            'quantity' => 10,
            'note' => 'Market day on Friday',
        ])
            ->assertCreated()
            ->assertJsonPath('data.distributor.id', $distributor->id)
            ->assertJsonPath('data.distributor.full_name', $distributor->full_name)
            ->assertJsonPath('data.lens_power', 2.25)
            ->assertJsonPath('data.quantity', 10)
            ->assertJsonPath('data.note', 'Market day on Friday');

        $this->assertDatabaseHas('stock_requests', [
            'distributor_id' => $distributor->id,
            'quantity' => 10,
        ]);
    }

    public function test_a_request_does_not_move_any_stock(): void
    {
        $this->actingAsDistributor();

        $this->postJson('/api/distributor/stock-requests', ['lens_power' => 2, 'quantity' => 5])->assertCreated();

        $this->assertDatabaseCount('stock_movements', 0);
        $this->assertDatabaseCount('distributor_stock', 0);
    }

    public function test_the_owner_comes_from_the_token_not_the_body(): void
    {
        $distributor = $this->actingAsDistributor();
        $other = Profile::factory()->distributor()->create();

        $this->postJson('/api/distributor/stock-requests', [
            'lens_power' => 2,
            'quantity' => 5,
            'distributor_id' => $other->id,
        ])->assertCreated();

        $this->assertSame($distributor->id, StockRequest::sole()->distributor_id);
    }

    /**
     * @return array<string, array{0: array<string, mixed>, 1: string}>
     */
    public static function invalidRequests(): array
    {
        return [
            'no power' => [['quantity' => 5], 'lens_power'],
            'power outside the range' => [['lens_power' => 4, 'quantity' => 5], 'lens_power'],
            'power off the step' => [['lens_power' => 2.1, 'quantity' => 5], 'lens_power'],
            'no pairs' => [['lens_power' => 2, 'quantity' => 0], 'quantity'],
            'part of a pair' => [['lens_power' => 2, 'quantity' => 1.5], 'quantity'],
            'a typed extra zero' => [['lens_power' => 2, 'quantity' => 1001], 'quantity'],
        ];
    }

    /**
     * @param  array<string, mixed>  $body
     */
    #[DataProvider('invalidRequests')]
    public function test_an_invalid_request_is_not_saved(array $body, string $field): void
    {
        $this->actingAsDistributor();

        $this->postJson('/api/distributor/stock-requests', $body)
            ->assertUnprocessable()
            ->assertJsonPath('error.code', 'validation_failed')
            ->assertJsonValidationErrors([$field], 'error.details');

        $this->assertDatabaseCount('stock_requests', 0);
    }

    public function test_a_distributor_lists_only_their_own_requests_newest_first(): void
    {
        $distributor = $this->actingAsDistributor();
        $older = StockRequest::factory()->for($distributor, 'distributor')
            ->create(['created_at' => Carbon::parse('2026-12-01 09:00')]);
        $newer = StockRequest::factory()->for($distributor, 'distributor')
            ->create(['created_at' => Carbon::parse('2026-12-02 09:00')]);
        StockRequest::factory()->create();

        $this->getJson('/api/distributor/stock-requests')
            ->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('data.0.id', $newer->id)
            ->assertJsonPath('data.1.id', $older->id)
            ->assertJsonPath('meta.total', 2);
    }

    public function test_a_distributor_reads_their_own_request(): void
    {
        $distributor = $this->actingAsDistributor();
        $request = StockRequest::factory()->for($distributor, 'distributor')->create();

        $this->getJson("/api/distributor/stock-requests/{$request->id}")
            ->assertOk()
            ->assertJsonPath('data.id', $request->id);
    }

    public function test_distributor_a_cannot_see_distributor_bs_requests(): void
    {
        $distributorB = Profile::factory()->distributor()->create();
        $requestOfB = StockRequest::factory()->for($distributorB, 'distributor')->create();
        $this->actingAsDistributor();

        $this->getJson("/api/distributor/stock-requests/{$requestOfB->id}")
            ->assertForbidden()
            ->assertJsonPath('error.code', 'forbidden');

        $this->getJson('/api/distributor/stock-requests')
            ->assertOk()
            ->assertJsonCount(0, 'data');
    }

    public function test_an_admin_lists_every_distributors_requests_newest_first(): void
    {
        $this->actingAsAdmin();
        $kofi = Profile::factory()->distributor()->create(['full_name' => 'Kofi Asante']);
        $ama = Profile::factory()->distributor()->create(['full_name' => 'Ama Mensah']);
        StockRequest::factory()->for($kofi, 'distributor')
            ->create(['lens_power' => '1.50', 'quantity' => 8, 'created_at' => Carbon::parse('2026-12-01 09:00')]);
        StockRequest::factory()->for($ama, 'distributor')
            ->create(['lens_power' => '2.50', 'quantity' => 3, 'created_at' => Carbon::parse('2026-12-02 09:00')]);

        $this->getJson('/api/admin/stock-requests')
            ->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('data.0.distributor', ['id' => $ama->id, 'full_name' => 'Ama Mensah'])
            ->assertJsonPath('data.0.lens_power', 2.5)
            ->assertJsonPath('data.0.quantity', 3)
            ->assertJsonPath('data.1.distributor', ['id' => $kofi->id, 'full_name' => 'Kofi Asante'])
            ->assertJsonPath('meta.total', 2);
    }

    public function test_a_distributor_cannot_use_the_admin_list(): void
    {
        $this->actingAsDistributor();

        $this->getJson('/api/admin/stock-requests')->assertForbidden();
    }

    public function test_an_admin_cannot_request_stock_as_a_distributor(): void
    {
        $this->actingAsAdmin();

        $this->postJson('/api/distributor/stock-requests', ['lens_power' => 2, 'quantity' => 5])->assertForbidden();

        $this->assertDatabaseCount('stock_requests', 0);
    }

    /**
     * @return array<string, array{0: string, 1: string}>
     */
    public static function stockRequestRoutes(): array
    {
        return [
            'distributor list' => ['GET', '/api/distributor/stock-requests'],
            'create' => ['POST', '/api/distributor/stock-requests'],
            'show' => ['GET', '/api/distributor/stock-requests/1'],
            'admin list' => ['GET', '/api/admin/stock-requests'],
        ];
    }

    #[DataProvider('stockRequestRoutes')]
    public function test_a_signed_out_request_cannot_use_stock_requests(string $method, string $uri): void
    {
        $this->json($method, $uri)->assertUnauthorized();
    }
}
