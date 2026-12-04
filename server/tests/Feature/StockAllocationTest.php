<?php

namespace Tests\Feature;

use App\Enums\AllocationStatus;
use App\Models\Allocation;
use App\Models\DistributorStock;
use App\Models\Profile;
use App\Models\StoreStock;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * A-19 to A-22, A-61: admins allocate stock to distributors. It stays pending, and nothing
 * moves, until the distributor confirms it (#39).
 */
class StockAllocationTest extends TestCase
{
    use RefreshDatabase;

    public function test_an_admin_allocates_stock_and_it_stays_pending(): void
    {
        $admin = $this->actingAsAdmin();
        $distributor = Profile::factory()->distributor()->create(['full_name' => 'Kofi Asante']);
        StoreStock::factory()->create(['lens_power' => '1.50', 'quantity' => 40]);
        StoreStock::factory()->create(['lens_power' => '2.25', 'quantity' => 12]);

        $this->postJson('/api/admin/allocations', [
            'distributor_id' => $distributor->id,
            'lines' => [
                ['lens_power' => 2.25, 'quantity' => 10],
                ['lens_power' => 1.5, 'quantity' => 20],
            ],
            'repayment_due_on' => now()->addMonth()->toDateString(),
            'note' => 'Answers request 7',
        ])
            ->assertCreated()
            ->assertJsonPath('data.distributor', ['id' => $distributor->id, 'full_name' => 'Kofi Asante'])
            ->assertJsonPath('data.status', 'pending')
            ->assertJsonPath('data.lines', [
                ['lens_power' => 1.5, 'quantity' => 20, 'received_quantity' => null],
                ['lens_power' => 2.25, 'quantity' => 10, 'received_quantity' => null],
            ])
            ->assertJsonPath('data.total_quantity', 30)
            ->assertJsonPath('data.repayment_due_on', now()->addMonth()->toDateString())
            ->assertJsonPath('data.created_by', $admin->id)
            ->assertJsonPath('data.confirmed_at', null);

        $this->assertDatabaseHas('audit_logs', ['entity_type' => 'allocations', 'action' => 'created', 'user_id' => $admin->id]);
    }

    public function test_allocating_moves_no_stock(): void
    {
        $this->actingAsAdmin();
        $distributor = Profile::factory()->distributor()->create();
        StoreStock::factory()->create(['lens_power' => '2.00', 'quantity' => 30]);

        $this->postJson('/api/admin/allocations', $this->body($distributor, [['lens_power' => 2.0, 'quantity' => 25]]))->assertCreated();

        // A-21: stock moves only when the distributor confirms, never on allocate.
        $this->assertSame(30, StoreStock::where('lens_power', '2.00')->value('quantity'));
        $this->assertDatabaseCount('distributor_stock', 0);
        $this->assertDatabaseCount('stock_movements', 0);
    }

    public function test_a_line_cannot_ask_for_more_than_the_store_has_free(): void
    {
        $this->actingAsAdmin();
        $kofi = Profile::factory()->distributor()->create();
        $abena = Profile::factory()->distributor()->create();
        StoreStock::factory()->create(['lens_power' => '2.00', 'quantity' => 30]);

        $this->postJson('/api/admin/allocations', $this->body($kofi, [['lens_power' => 2.0, 'quantity' => 25]]))->assertCreated();

        // 30 in store, 25 already promised to Kofi: 5 free.
        $this->postJson('/api/admin/allocations', $this->body($abena, [['lens_power' => 2.0, 'quantity' => 6]]))
            ->assertUnprocessable()
            ->assertJsonPath('error.details', ['lines.0.quantity' => ['Only 5 pairs of this power are free in the store.']]);
        $this->postJson('/api/admin/allocations', $this->body($abena, [['lens_power' => 2.0, 'quantity' => 5]]))->assertCreated();
    }

    public function test_a_confirmed_allocation_no_longer_holds_store_stock(): void
    {
        $this->actingAsAdmin();
        $distributor = Profile::factory()->distributor()->create();
        StoreStock::factory()->create(['lens_power' => '2.00', 'quantity' => 10]);
        $confirmed = Allocation::factory()->create(['distributor_id' => $distributor->id]);
        $confirmed->lines()->create(['lens_power' => '2.00', 'quantity' => 8]);
        // Once confirmed (#39) the pairs have left the store, so they are no longer promised.
        $confirmed->forceFill(['status' => AllocationStatus::Confirmed])->save();

        $this->postJson('/api/admin/allocations', $this->body($distributor, [['lens_power' => 2.0, 'quantity' => 10]]))->assertCreated();
    }

    public function test_a_power_not_in_the_store_cannot_be_allocated(): void
    {
        $this->actingAsAdmin();
        $distributor = Profile::factory()->distributor()->create();

        $this->postJson('/api/admin/allocations', $this->body($distributor, [['lens_power' => 2.0, 'quantity' => 1]]))
            ->assertUnprocessable()
            ->assertJsonPath('error.details', ['lines.0.quantity' => ['Only 0 pairs of this power are free in the store.']]);
        $this->assertDatabaseCount('allocations', 0);
    }

    public function test_an_allocation_needs_an_active_distributor_lines_and_a_due_date(): void
    {
        $this->actingAsAdmin();
        $deactivated = Profile::factory()->distributor()->deactivated()->create();
        $admin = Profile::factory()->admin()->create();

        $this->postJson('/api/admin/allocations', [])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['distributor_id', 'lines', 'repayment_due_on'], 'error.details');

        foreach ([$deactivated, $admin] as $notAllowed) {
            $this->postJson('/api/admin/allocations', $this->body($notAllowed, [['lens_power' => 2.0, 'quantity' => 1]]))
                ->assertUnprocessable()
                ->assertJsonPath('error.details.distributor_id.0', 'Choose an active distributor.');
        }
    }

    public function test_lines_must_be_stocked_powers_each_once_with_whole_quantities(): void
    {
        $this->actingAsAdmin();
        $distributor = Profile::factory()->distributor()->create();

        $this->postJson('/api/admin/allocations', $this->body($distributor, [
            ['lens_power' => 2.0, 'quantity' => 1],
            ['lens_power' => 2.0, 'quantity' => 2],
            ['lens_power' => 2.1, 'quantity' => 1],
            ['lens_power' => 1.5, 'quantity' => 0],
        ]))
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['lines.0.lens_power', 'lines.2.lens_power', 'lines.3.quantity'], 'error.details');
    }

    public function test_the_repayment_date_cannot_be_in_the_past(): void
    {
        $this->actingAsAdmin();
        $distributor = Profile::factory()->distributor()->create();
        StoreStock::factory()->create(['lens_power' => '2.00', 'quantity' => 5]);

        $this->postJson('/api/admin/allocations', [...$this->body($distributor, [['lens_power' => 2.0, 'quantity' => 1]]), 'repayment_due_on' => now()->subDay()->toDateString()])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['repayment_due_on'], 'error.details');
    }

    public function test_an_admin_lists_allocations_newest_first_and_filters_them(): void
    {
        $this->actingAsAdmin();
        $kofi = Profile::factory()->distributor()->create();
        $older = Allocation::factory()->create(['distributor_id' => $kofi->id, 'created_at' => now()->subDay()]);
        $newer = Allocation::factory()->create(['distributor_id' => $kofi->id]);
        $confirmed = Allocation::factory()->create();
        $confirmed->forceFill(['status' => AllocationStatus::Confirmed])->save();

        $this->getJson('/api/admin/allocations')
            ->assertOk()
            ->assertJsonCount(3, 'data')
            ->assertJsonPath('meta.per_page', 50);
        $this->getJson("/api/admin/allocations?distributor_id={$kofi->id}")
            ->assertOk()
            ->assertJsonPath('data.0.id', $newer->id)
            ->assertJsonPath('data.1.id', $older->id)
            ->assertJsonCount(2, 'data');
        $this->getJson('/api/admin/allocations?status=pending')->assertOk()->assertJsonCount(2, 'data');
        $this->getJson('/api/admin/allocations?status=lost')
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['status'], 'error.details');
    }

    public function test_an_admin_views_one_allocation(): void
    {
        $this->actingAsAdmin();
        $allocation = Allocation::factory()->create();
        $allocation->lines()->create(['lens_power' => '2.00', 'quantity' => 4]);

        $this->getJson("/api/admin/allocations/{$allocation->id}")
            ->assertOk()
            ->assertJsonPath('data.id', $allocation->id)
            ->assertJsonPath('data.total_quantity', 4);
        $this->getJson('/api/admin/allocations/999')->assertNotFound();
    }

    public function test_an_admin_sees_a_distributors_stock_by_power(): void
    {
        $this->actingAsAdmin();
        $distributor = Profile::factory()->distributor()->create();
        DistributorStock::factory()->create(['distributor_id' => $distributor->id, 'lens_power' => '2.50', 'quantity' => 3]);
        DistributorStock::factory()->create(['distributor_id' => $distributor->id, 'lens_power' => '1.50', 'quantity' => 0]);
        DistributorStock::factory()->create(['lens_power' => '2.00', 'quantity' => 9]);

        $this->getJson("/api/admin/distributors/{$distributor->id}/stock")
            ->assertOk()
            ->assertExactJson(['data' => [
                ['lens_power' => 1.5, 'quantity' => 0],
                ['lens_power' => 2.5, 'quantity' => 3],
            ]]);
        $this->getJson('/api/admin/distributors/'.Profile::factory()->admin()->create()->id.'/stock')->assertNotFound();
    }

    public function test_a_distributor_cannot_use_these_endpoints(): void
    {
        $distributor = $this->actingAsDistributor();

        $this->getJson('/api/admin/allocations')->assertForbidden();
        $this->postJson('/api/admin/allocations', [])->assertForbidden();
        $this->getJson("/api/admin/distributors/{$distributor->id}/stock")->assertForbidden();
    }

    /**
     * @param  list<array{lens_power: float, quantity: int}>  $lines
     * @return array<string, mixed>
     */
    private function body(Profile $distributor, array $lines): array
    {
        return [
            'distributor_id' => $distributor->id,
            'lines' => $lines,
            'repayment_due_on' => now()->addMonth()->toDateString(),
        ];
    }
}
