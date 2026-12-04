<?php

namespace Tests\Feature;

use App\Models\DistributorStock;
use App\Models\Profile;
use App\Models\StoreStock;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * A-26, A-27: admins record stock a distributor returns to the store, and stock written off.
 */
class StockReturnsTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_return_moves_pairs_from_the_distributor_to_the_store(): void
    {
        $admin = $this->actingAsAdmin();
        $distributor = Profile::factory()->distributor()->create();
        DistributorStock::factory()->create(['distributor_id' => $distributor->id, 'lens_power' => '2.00', 'quantity' => 8]);
        StoreStock::factory()->create(['lens_power' => '2.00', 'quantity' => 10]);

        $this->postJson('/api/admin/stock/returns', [
            'distributor_id' => $distributor->id,
            'items' => [['lens_power' => 2.0, 'quantity' => 3]],
            'note' => 'Moving away',
        ])
            ->assertCreated()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('data.0.type', 'returned')
            ->assertJsonPath('data.0.distributor_id', $distributor->id)
            ->assertJsonPath('data.0.quantity', -3)
            ->assertJsonPath('data.1.type', 'returned')
            ->assertJsonPath('data.1.distributor_id', null)
            ->assertJsonPath('data.1.quantity', 3)
            ->assertJsonPath('data.1.user_id', $admin->id)
            ->assertJsonPath('data.1.note', 'Moving away');

        $this->assertSame(5, DistributorStock::where('distributor_id', $distributor->id)->value('quantity'));
        $this->assertSame(13, StoreStock::where('lens_power', '2.00')->value('quantity'));
    }

    public function test_a_deactivated_distributor_can_return_stock(): void
    {
        $this->actingAsAdmin();
        $distributor = Profile::factory()->distributor()->deactivated()->create();
        DistributorStock::factory()->create(['distributor_id' => $distributor->id, 'lens_power' => '1.50', 'quantity' => 4]);

        $this->postJson('/api/admin/stock/returns', ['distributor_id' => $distributor->id, 'items' => [['lens_power' => 1.5, 'quantity' => 4]]])
            ->assertCreated();

        // The store had no 1.50 row yet: the return creates it.
        $this->assertSame(0, DistributorStock::where('distributor_id', $distributor->id)->value('quantity'));
        $this->assertSame(4, StoreStock::where('lens_power', '1.50')->value('quantity'));
    }

    public function test_a_distributor_cannot_return_more_than_they_hold_and_nothing_changes(): void
    {
        $this->actingAsAdmin();
        $distributor = Profile::factory()->distributor()->create();
        DistributorStock::factory()->create(['distributor_id' => $distributor->id, 'lens_power' => '2.00', 'quantity' => 8]);

        $this->postJson('/api/admin/stock/returns', [
            'distributor_id' => $distributor->id,
            'items' => [['lens_power' => 2.0, 'quantity' => 2], ['lens_power' => 2.5, 'quantity' => 1]],
        ])
            ->assertUnprocessable()
            ->assertJsonPath('error.details', ['items.1.quantity' => ['The distributor holds only 0 pairs of this power.']]);

        $this->assertSame(8, DistributorStock::where('distributor_id', $distributor->id)->value('quantity'));
        $this->assertDatabaseCount('stock_movements', 0);
    }

    public function test_a_return_needs_a_distributor_and_lines(): void
    {
        $this->actingAsAdmin();

        $this->postJson('/api/admin/stock/returns', [])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['distributor_id', 'items'], 'error.details');
        $this->postJson('/api/admin/stock/returns', ['distributor_id' => Profile::factory()->admin()->create()->id, 'items' => [['lens_power' => 2.0, 'quantity' => 1]]])
            ->assertUnprocessable()
            ->assertJsonPath('error.details.distributor_id.0', 'Choose a distributor.');
    }

    public function test_a_write_off_removes_a_distributors_pairs_with_the_reason(): void
    {
        $this->actingAsAdmin();
        $distributor = Profile::factory()->distributor()->create();
        DistributorStock::factory()->create(['distributor_id' => $distributor->id, 'lens_power' => '2.00', 'quantity' => 8]);
        StoreStock::factory()->create(['lens_power' => '2.00', 'quantity' => 10]);

        $this->postJson('/api/admin/stock/write-offs', [
            'distributor_id' => $distributor->id,
            'items' => [['lens_power' => 2.0, 'quantity' => 2]],
            'reason' => 'Broken in transport',
        ])
            ->assertCreated()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.type', 'written_off')
            ->assertJsonPath('data.0.quantity', -2)
            ->assertJsonPath('data.0.distributor_id', $distributor->id)
            ->assertJsonPath('data.0.note', 'Broken in transport');

        $this->assertSame(6, DistributorStock::where('distributor_id', $distributor->id)->value('quantity'));
        $this->assertSame(10, StoreStock::where('lens_power', '2.00')->value('quantity'));
    }

    public function test_a_write_off_without_a_distributor_comes_from_the_store(): void
    {
        $this->actingAsAdmin();
        StoreStock::factory()->create(['lens_power' => '2.00', 'quantity' => 10]);

        $this->postJson('/api/admin/stock/write-offs', ['items' => [['lens_power' => 2.0, 'quantity' => 4]], 'reason' => 'Water damage'])
            ->assertCreated()
            ->assertJsonPath('data.0.distributor_id', null);

        $this->assertSame(6, StoreStock::where('lens_power', '2.00')->value('quantity'));
        $this->postJson('/api/admin/stock/write-offs', ['items' => [['lens_power' => 2.0, 'quantity' => 7]], 'reason' => 'Water damage'])
            ->assertUnprocessable()
            ->assertJsonPath('error.details', ['items.0.quantity' => ['The store holds only 6 pairs of this power.']]);
    }

    public function test_a_write_off_needs_a_reason(): void
    {
        $this->actingAsAdmin();
        StoreStock::factory()->create(['lens_power' => '2.00', 'quantity' => 10]);

        $this->postJson('/api/admin/stock/write-offs', ['items' => [['lens_power' => 2.0, 'quantity' => 1]]])
            ->assertUnprocessable()
            ->assertJsonPath('error.details.reason.0', 'Say why this stock is written off.');

        $this->assertSame(10, StoreStock::where('lens_power', '2.00')->value('quantity'));
    }

    public function test_a_distributor_cannot_record_returns_or_write_offs(): void
    {
        $this->actingAsDistributor();

        $this->postJson('/api/admin/stock/returns', [])->assertForbidden();
        $this->postJson('/api/admin/stock/write-offs', [])->assertForbidden();
    }
}
