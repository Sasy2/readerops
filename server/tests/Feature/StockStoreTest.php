<?php

namespace Tests\Feature;

use App\Enums\StockMovementType;
use App\Models\AuditLog;
use App\Models\DistributorStock;
use App\Models\Profile;
use App\Models\StockMovement;
use App\Models\StoreStock;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * A-18, A-23, A-24, A-25: admins receive stock by lens power, see the totals, set low-stock
 * thresholds and see which distributors are below them. Every stock change writes a movement.
 */
class StockStoreTest extends TestCase
{
    use RefreshDatabase;

    public function test_receiving_stock_adds_it_to_the_store_with_one_movement_per_power(): void
    {
        $admin = $this->actingAsAdmin();

        $this->postJson('/api/admin/stock/receipts', [
            'items' => [
                ['lens_power' => 1.5, 'quantity' => 40],
                ['lens_power' => '2.25', 'quantity' => 12],
            ],
            'note' => 'Delivery 0042',
        ])
            ->assertCreated()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('data.0.type', 'received')
            ->assertJsonPath('data.0.lens_power', 1.5)
            ->assertJsonPath('data.0.quantity', 40)
            ->assertJsonPath('data.0.distributor_id', null)
            ->assertJsonPath('data.0.user_id', $admin->id)
            ->assertJsonPath('data.1.note', 'Delivery 0042');

        $this->assertSame(40, StoreStock::where('lens_power', 1.5)->sole()->quantity);
        $this->assertSame(12, StoreStock::where('lens_power', 2.25)->sole()->quantity);
        $this->assertSame(2, StockMovement::where('type', StockMovementType::Received)->count());
    }

    public function test_receiving_a_power_already_in_store_adds_to_its_count(): void
    {
        $this->actingAsAdmin();
        StoreStock::factory()->create(['lens_power' => '2.00', 'quantity' => 5]);

        $this->postJson('/api/admin/stock/receipts', ['items' => [['lens_power' => 2, 'quantity' => 10]]])
            ->assertCreated();

        $this->assertSame(15, StoreStock::sole()->quantity);
        $this->assertSame(10, StockMovement::sole()->quantity);
    }

    public function test_every_store_change_is_in_the_audit_log(): void
    {
        $admin = $this->actingAsAdmin();

        $this->postJson('/api/admin/stock/receipts', ['items' => [['lens_power' => 2, 'quantity' => 10]]]);
        $this->postJson('/api/admin/stock/receipts', ['items' => [['lens_power' => 2, 'quantity' => 4]]]);

        $update = AuditLog::where('entity_type', 'store_stock')->where('action', 'updated')->sole();
        $this->assertSame($admin->id, $update->user_id);
        $this->assertSame(['quantity' => 10], $update->old_values);
        $this->assertSame(['quantity' => 14], $update->new_values);
    }

    /**
     * @return array<string, array{0: array<string, mixed>, 1: string}>
     */
    public static function invalidReceipts(): array
    {
        return [
            'no items' => [['items' => []], 'items'],
            'power outside the range' => [['items' => [['lens_power' => 4, 'quantity' => 1]]], 'items.0.lens_power'],
            'power off the step' => [['items' => [['lens_power' => 2.1, 'quantity' => 1]]], 'items.0.lens_power'],
            'same power twice' => [['items' => [['lens_power' => 2, 'quantity' => 1], ['lens_power' => 2, 'quantity' => 1]]], 'items.1.lens_power'],
            'no pairs' => [['items' => [['lens_power' => 2, 'quantity' => 0]]], 'items.0.quantity'],
            'part of a pair' => [['items' => [['lens_power' => 2, 'quantity' => 1.5]]], 'items.0.quantity'],
        ];
    }

    /**
     * @param  array<string, mixed>  $body
     */
    #[DataProvider('invalidReceipts')]
    public function test_an_invalid_receipt_changes_nothing(array $body, string $field): void
    {
        $this->actingAsAdmin();

        $this->postJson('/api/admin/stock/receipts', $body)
            ->assertUnprocessable()
            ->assertJsonPath('error.code', 'validation_failed')
            ->assertJsonValidationErrors([$field], 'error.details');

        $this->assertDatabaseCount('store_stock', 0);
        $this->assertDatabaseCount('stock_movements', 0);
    }

    public function test_totals_add_the_store_and_all_distributors_by_power(): void
    {
        $this->actingAsAdmin();
        StoreStock::factory()->create(['lens_power' => '2.00', 'quantity' => 30, 'low_stock_threshold' => 5]);
        StoreStock::factory()->create(['lens_power' => '1.50', 'quantity' => 10]);
        DistributorStock::factory()->create(['lens_power' => '2.00', 'quantity' => 4]);
        DistributorStock::factory()->create(['lens_power' => '2.00', 'quantity' => 6]);
        // Held by a distributor but none left in the store.
        DistributorStock::factory()->create(['lens_power' => '2.50', 'quantity' => 3]);

        $this->getJson('/api/admin/stock')
            ->assertOk()
            ->assertExactJson([
                'data' => [
                    ['lens_power' => 1.5, 'store' => 10, 'distributors' => 0, 'total' => 10, 'low_stock_threshold' => null],
                    ['lens_power' => 2.0, 'store' => 30, 'distributors' => 10, 'total' => 40, 'low_stock_threshold' => 5],
                    ['lens_power' => 2.5, 'store' => 0, 'distributors' => 3, 'total' => 3, 'low_stock_threshold' => null],
                ],
                'totals' => ['store' => 40, 'distributors' => 13, 'total' => 53],
            ]);
    }

    public function test_totals_are_empty_before_any_stock(): void
    {
        $this->actingAsAdmin();

        $this->getJson('/api/admin/stock')
            ->assertOk()
            ->assertExactJson(['data' => [], 'totals' => ['store' => 0, 'distributors' => 0, 'total' => 0]]);
    }

    public function test_an_admin_sets_a_threshold_without_changing_the_stock(): void
    {
        $admin = $this->actingAsAdmin();
        StoreStock::factory()->create(['lens_power' => '2.00', 'quantity' => 30]);

        $this->putJson('/api/admin/stock/thresholds', ['lens_power' => 2, 'low_stock_threshold' => 5])
            ->assertOk()
            ->assertExactJson(['data' => ['lens_power' => 2.0, 'quantity' => 30, 'low_stock_threshold' => 5]]);

        $this->assertDatabaseCount('stock_movements', 0);
        $log = AuditLog::where('action', 'updated')->sole();
        $this->assertSame($admin->id, $log->user_id);
        $this->assertSame(['low_stock_threshold' => 5], $log->new_values);
    }

    public function test_a_threshold_can_be_set_for_a_power_not_yet_in_stock(): void
    {
        $this->actingAsAdmin();

        $this->putJson('/api/admin/stock/thresholds', ['lens_power' => 3, 'low_stock_threshold' => 2])
            ->assertOk()
            ->assertJsonPath('data.quantity', 0);

        $this->assertSame(2, StoreStock::where('lens_power', 3)->sole()->low_stock_threshold);
    }

    public function test_a_null_threshold_turns_the_alert_off(): void
    {
        $this->actingAsAdmin();
        StoreStock::factory()->create(['lens_power' => '2.00', 'low_stock_threshold' => 5]);

        $this->putJson('/api/admin/stock/thresholds', ['lens_power' => 2, 'low_stock_threshold' => null])
            ->assertOk()
            ->assertJsonPath('data.low_stock_threshold', null);
    }

    public function test_an_invalid_threshold_is_a_validation_error(): void
    {
        $this->actingAsAdmin();

        $this->putJson('/api/admin/stock/thresholds', ['lens_power' => 5, 'low_stock_threshold' => -1])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['lens_power', 'low_stock_threshold'], 'error.details');

        $this->putJson('/api/admin/stock/thresholds', ['lens_power' => 2])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['low_stock_threshold'], 'error.details');
    }

    public function test_distributors_below_a_threshold_are_listed_fewest_pairs_first(): void
    {
        $this->actingAsAdmin();
        StoreStock::factory()->create(['lens_power' => '2.00', 'low_stock_threshold' => 5]);
        StoreStock::factory()->create(['lens_power' => '2.50', 'low_stock_threshold' => null]);
        $kofi = Profile::factory()->distributor()->create(['full_name' => 'Kofi Asante']);
        $ama = Profile::factory()->distributor()->create(['full_name' => 'Ama Mensah']);
        DistributorStock::factory()->for($kofi, 'distributor')->create(['lens_power' => '2.00', 'quantity' => 4]);
        DistributorStock::factory()->for($ama, 'distributor')->create(['lens_power' => '2.00', 'quantity' => 0]);
        // At the threshold is not below it.
        DistributorStock::factory()->create(['lens_power' => '2.00', 'quantity' => 5]);
        // No threshold for this power, so no alert however few.
        DistributorStock::factory()->for($kofi, 'distributor')->create(['lens_power' => '2.50', 'quantity' => 0]);
        // A deactivated distributor is no longer selling.
        DistributorStock::factory()
            ->for(Profile::factory()->distributor()->deactivated(), 'distributor')
            ->create(['lens_power' => '2.00', 'quantity' => 1]);

        $this->getJson('/api/admin/stock/low')
            ->assertOk()
            ->assertExactJson(['data' => [
                [
                    'distributor' => ['id' => $ama->id, 'full_name' => 'Ama Mensah'],
                    'lens_power' => 2.0, 'quantity' => 0, 'low_stock_threshold' => 5,
                ],
                [
                    'distributor' => ['id' => $kofi->id, 'full_name' => 'Kofi Asante'],
                    'lens_power' => 2.0, 'quantity' => 4, 'low_stock_threshold' => 5,
                ],
            ]]);
    }

    /**
     * @return array<string, array{0: string, 1: string}>
     */
    public static function stockRoutes(): array
    {
        return [
            'totals' => ['GET', '/api/admin/stock'],
            'receive' => ['POST', '/api/admin/stock/receipts'],
            'threshold' => ['PUT', '/api/admin/stock/thresholds'],
            'low' => ['GET', '/api/admin/stock/low'],
        ];
    }

    #[DataProvider('stockRoutes')]
    public function test_a_distributor_cannot_use_the_stock_store(string $method, string $uri): void
    {
        $this->actingAsDistributor();

        $this->json($method, $uri)->assertForbidden();
    }

    #[DataProvider('stockRoutes')]
    public function test_a_signed_out_request_cannot_use_the_stock_store(string $method, string $uri): void
    {
        $this->json($method, $uri)->assertUnauthorized();
    }
}
