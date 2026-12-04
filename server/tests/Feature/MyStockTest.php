<?php

namespace Tests\Feature;

use App\Models\DistributorStock;
use App\Models\Profile;
use App\Models\StoreStock;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * D-22: a distributor sees the pairs they hold by lens power, only their own (X-01). D-25:
 * each power says whether it is below Eyecon's low-stock threshold (A-24).
 */
class MyStockTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_distributor_sees_only_their_own_stock_by_power_with_the_low_stock_warning(): void
    {
        $distributor = $this->actingAsDistributor();
        StoreStock::factory()->create(['lens_power' => '1.50', 'quantity' => 10, 'low_stock_threshold' => 5]);
        StoreStock::factory()->create(['lens_power' => '2.00', 'quantity' => 10, 'low_stock_threshold' => 3]);
        DistributorStock::factory()->create(['distributor_id' => $distributor->id, 'lens_power' => '2.50', 'quantity' => 0]);
        DistributorStock::factory()->create(['distributor_id' => $distributor->id, 'lens_power' => '2.00', 'quantity' => 3]);
        DistributorStock::factory()->create(['distributor_id' => $distributor->id, 'lens_power' => '1.50', 'quantity' => 4]);
        DistributorStock::factory()->create(['lens_power' => '1.50', 'quantity' => 9]);

        $this->getJson('/api/distributor/stock')
            ->assertOk()
            ->assertExactJson(['data' => [
                ['lens_power' => 1.5, 'quantity' => 4, 'low_stock_threshold' => 5, 'low_stock' => true],
                // Holding exactly the threshold is not low, as in the admin alert (A-25).
                ['lens_power' => 2.0, 'quantity' => 3, 'low_stock_threshold' => 3, 'low_stock' => false],
                ['lens_power' => 2.5, 'quantity' => 0, 'low_stock_threshold' => null, 'low_stock' => false],
            ]]);
    }

    public function test_a_distributor_with_no_stock_sees_an_empty_list(): void
    {
        $this->actingAsDistributor();
        DistributorStock::factory()->create();

        $this->getJson('/api/distributor/stock')->assertOk()->assertExactJson(['data' => []]);
    }

    public function test_a_pending_allocation_is_not_in_my_stock_until_confirmed(): void
    {
        $distributor = $this->actingAsDistributor();
        StoreStock::factory()->create(['lens_power' => '2.00', 'quantity' => 10]);
        $this->actingAsAdmin();
        $this->postJson('/api/admin/allocations', [
            'distributor_id' => $distributor->id,
            'lines' => [['lens_power' => 2.0, 'quantity' => 5]],
            'repayment_due_on' => now()->addMonth()->toDateString(),
        ])->assertCreated();

        $this->actingAsDistributor($distributor);
        $this->getJson('/api/distributor/stock')->assertOk()->assertExactJson(['data' => []]);
    }

    public function test_an_admin_and_a_signed_out_request_cannot_use_my_stock(): void
    {
        $this->getJson('/api/distributor/stock')->assertUnauthorized();

        $this->actingAsAdmin();
        $this->getJson('/api/distributor/stock')->assertForbidden();
    }

    public function test_another_distributors_id_in_the_query_is_ignored(): void
    {
        $this->actingAsDistributor();
        $other = Profile::factory()->distributor()->create();
        DistributorStock::factory()->create(['distributor_id' => $other->id, 'quantity' => 7]);

        $this->getJson("/api/distributor/stock?distributor_id={$other->id}")->assertOk()->assertExactJson(['data' => []]);
    }
}
