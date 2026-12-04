<?php

namespace Tests\Feature;

use App\Enums\AllocationStatus;
use App\Models\Allocation;
use App\Models\PriceSetting;
use App\Models\Profile;
use App\Models\StoreStock;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * D-23: a distributor confirms the pairs that arrived. In one transaction the received pairs
 * move from the store to the distributor (A-21) and are charged to their balance (A-60); fewer
 * than were sent is flagged (A-41). Confirming again changes nothing (X-06), and a
 * distributor only ever sees and confirms their own allocations (X-01).
 */
class AllocationConfirmationTest extends TestCase
{
    use RefreshDatabase;

    private Profile $distributor;

    protected function setUp(): void
    {
        parent::setUp();

        $this->distributor = $this->actingAsDistributor();
        PriceSetting::current()->fill([
            'retail_price_pesewas' => 5000,
            'sale_commission_pesewas' => 1000,
            'second_pair_commission_pesewas' => 500,
            'unit_cost_pesewas' => 2500,
        ])->save();
        StoreStock::factory()->create(['lens_power' => '1.50', 'quantity' => 40]);
        StoreStock::factory()->create(['lens_power' => '2.25', 'quantity' => 12]);
    }

    public function test_confirming_moves_the_received_pairs_and_charges_them(): void
    {
        $allocation = $this->allocation(['1.50' => 20, '2.25' => 10], '2027-01-10');

        $this->confirm($allocation, ['1.50' => 20, '2.25' => 10])
            ->assertOk()
            ->assertJsonPath('data.status', 'confirmed')
            ->assertJsonPath('data.lines', [
                ['lens_power' => 1.5, 'quantity' => 20, 'received_quantity' => 20],
                ['lens_power' => 2.25, 'quantity' => 10, 'received_quantity' => 10],
            ])
            ->assertJsonPath('data.mismatch', false);

        $this->assertNotNull($allocation->fresh()->confirmed_at);
        $this->assertSame(20, StoreStock::where('lens_power', '1.50')->value('quantity'));
        $this->assertSame(2, StoreStock::where('lens_power', '2.25')->value('quantity'));
        $this->assertDatabaseHas('distributor_stock', ['distributor_id' => $this->distributor->id, 'lens_power' => '1.50', 'quantity' => 20]);
        $this->assertDatabaseHas('distributor_stock', ['distributor_id' => $this->distributor->id, 'lens_power' => '2.25', 'quantity' => 10]);
        // A-21: two movements per power, the store's and the distributor's.
        $this->assertDatabaseCount('stock_movements', 4);
        $this->assertDatabaseHas('stock_movements', ['type' => 'allocated', 'lens_power' => '1.50', 'quantity' => -20, 'distributor_id' => null, 'user_id' => $this->distributor->id]);
        $this->assertDatabaseHas('stock_movements', ['type' => 'allocated', 'lens_power' => '1.50', 'quantity' => 20, 'distributor_id' => $this->distributor->id]);
        // A-60: 30 pairs × 2500, due on the allocation's repayment date (A-61).
        $this->assertDatabaseHas('credit_entries', [
            'distributor_id' => $this->distributor->id,
            'type' => 'charge',
            'allocation_id' => $allocation->id,
            'quantity' => 30,
            'amount_pesewas' => 75000,
        ]);
    }

    public function test_fewer_pairs_than_sent_is_flagged_and_only_the_received_pairs_move_and_are_charged(): void
    {
        $allocation = $this->allocation(['1.50' => 20, '2.25' => 10]);

        $this->confirm($allocation, ['1.50' => 18, '2.25' => 0])
            ->assertOk()
            ->assertJsonPath('data.lines.0.received_quantity', 18)
            ->assertJsonPath('data.lines.1.received_quantity', 0)
            ->assertJsonPath('data.mismatch', true);

        // The pairs that didn't arrive stay counted in the store (see the PR's open question).
        $this->assertSame(22, StoreStock::where('lens_power', '1.50')->value('quantity'));
        $this->assertSame(12, StoreStock::where('lens_power', '2.25')->value('quantity'));
        $this->assertDatabaseMissing('distributor_stock', ['lens_power' => '2.25']);
        $this->assertDatabaseCount('stock_movements', 2);
        $this->assertDatabaseHas('credit_entries', ['allocation_id' => $allocation->id, 'quantity' => 18, 'amount_pesewas' => 45000]);

        // A-41: admins see the flag too.
        $this->actingAsAdmin();
        $this->getJson("/api/admin/allocations/{$allocation->id}")->assertOk()->assertJsonPath('data.mismatch', true);
    }

    public function test_confirming_again_with_the_same_quantities_changes_nothing(): void
    {
        $allocation = $this->allocation(['1.50' => 20]);

        $first = $this->confirm($allocation, ['1.50' => 19])->assertOk()->json('data');
        $second = $this->confirm($allocation, ['1.50' => 19])->assertOk()->json('data');

        $this->assertSame($first, $second);
        $this->assertSame(21, StoreStock::where('lens_power', '1.50')->value('quantity'));
        $this->assertDatabaseHas('distributor_stock', ['lens_power' => '1.50', 'quantity' => 19]);
        $this->assertDatabaseCount('stock_movements', 2);
        $this->assertDatabaseCount('credit_entries', 1);
    }

    public function test_confirming_again_with_other_quantities_is_a_conflict(): void
    {
        $allocation = $this->allocation(['1.50' => 20]);
        $this->confirm($allocation, ['1.50' => 19])->assertOk();

        $this->confirm($allocation, ['1.50' => 20])
            ->assertConflict()
            ->assertJsonPath('error.code', 'conflict');

        $this->assertSame(19, $allocation->lines()->value('received_quantity'));
        $this->assertDatabaseCount('stock_movements', 2);
        $this->assertDatabaseCount('credit_entries', 1);
    }

    public function test_without_a_unit_cost_nothing_is_confirmed_moved_or_charged(): void
    {
        PriceSetting::current()->forceFill(['unit_cost_pesewas' => null])->save();
        $allocation = $this->allocation(['1.50' => 20]);

        $this->confirm($allocation, ['1.50' => 20])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['unit_cost_pesewas'], 'error.details');

        $this->assertNothingConfirmed($allocation);
    }

    public function test_more_pairs_than_were_sent_is_refused(): void
    {
        $allocation = $this->allocation(['1.50' => 20]);

        $this->confirm($allocation, ['1.50' => 21])
            ->assertUnprocessable()
            ->assertJsonPath('error.details', ['lines.0.received_quantity' => ['Only 20 pairs of this power were sent.']]);

        $this->assertNothingConfirmed($allocation);
    }

    public function test_every_power_of_the_allocation_must_be_confirmed_and_no_other(): void
    {
        $allocation = $this->allocation(['1.50' => 20, '2.25' => 10]);

        $this->confirm($allocation, ['1.50' => 20])
            ->assertUnprocessable()
            ->assertJsonPath('error.details', ['lines' => ['Say how many pairs arrived of every lens power: 2.25.']]);
        $this->confirm($allocation, ['1.50' => 20, '2.25' => 10, '2.00' => 1])
            ->assertUnprocessable()
            ->assertJsonPath('error.details', ['lines.2.lens_power' => ['This lens power is not in the allocation.']]);

        $this->assertNothingConfirmed($allocation);
    }

    /**
     * @return array<string, array{0: array<string, mixed>, 1: string}>
     */
    public static function invalidBodies(): array
    {
        return [
            'no lines' => [['lines' => []], 'lines'],
            'negative pairs' => [['lines' => [['lens_power' => 1.5, 'received_quantity' => -1]]], 'lines.0.received_quantity'],
            'part of a pair' => [['lines' => [['lens_power' => 1.5, 'received_quantity' => 1.5]]], 'lines.0.received_quantity'],
            'no power' => [['lines' => [['received_quantity' => 1]]], 'lines.0.lens_power'],
            'a power twice' => [['lines' => [['lens_power' => 1.5, 'received_quantity' => 1], ['lens_power' => 1.5, 'received_quantity' => 1]]], 'lines.1.lens_power'],
        ];
    }

    /**
     * @param  array<string, mixed>  $body
     */
    #[DataProvider('invalidBodies')]
    public function test_an_invalid_confirmation_is_refused(array $body, string $field): void
    {
        $allocation = $this->allocation(['1.50' => 20]);

        $this->postJson("/api/distributor/allocations/{$allocation->id}/confirm", $body)
            ->assertUnprocessable()
            ->assertJsonValidationErrors([$field], 'error.details');

        $this->assertNothingConfirmed($allocation);
    }

    public function test_the_store_running_short_since_allocating_refuses_the_whole_confirmation(): void
    {
        $allocation = $this->allocation(['1.50' => 20, '2.25' => 10]);
        StoreStock::where('lens_power', '2.25')->update(['quantity' => 4]);

        $this->confirm($allocation, ['1.50' => 20, '2.25' => 10])
            ->assertUnprocessable()
            ->assertJsonPath('error.details', ['lines.1.received_quantity' => ['The store holds only 4 pairs of this power.']]);

        $this->assertNothingConfirmed($allocation);
        $this->assertSame(40, StoreStock::where('lens_power', '1.50')->value('quantity'));
    }

    public function test_a_distributor_lists_and_reads_only_their_own_allocations(): void
    {
        $older = $this->allocation(['1.50' => 2]);
        $newer = $this->allocation(['2.25' => 2]);
        $newer->forceFill(['status' => AllocationStatus::Confirmed])->save();
        $ofB = $this->allocation(['1.50' => 3], distributor: Profile::factory()->distributor()->create());

        $this->getJson('/api/distributor/allocations')
            ->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('data.0.id', $newer->id)
            ->assertJsonPath('data.1.id', $older->id)
            ->assertJsonPath('meta.total', 2);
        $this->getJson('/api/distributor/allocations?status=pending')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $older->id);
        $this->getJson("/api/distributor/allocations/{$older->id}")->assertOk()->assertJsonPath('data.total_quantity', 2);

        $this->getJson("/api/distributor/allocations/{$ofB->id}")
            ->assertForbidden()
            ->assertJsonPath('error.code', 'forbidden');
        $this->getJson('/api/distributor/allocations/999')->assertNotFound();
    }

    public function test_distributor_a_cannot_confirm_distributor_bs_allocation(): void
    {
        $ofB = $this->allocation(['1.50' => 20], distributor: Profile::factory()->distributor()->create());

        $this->confirm($ofB, ['1.50' => 20])
            ->assertForbidden()
            ->assertJsonPath('error.code', 'forbidden');
        $this->postJson('/api/distributor/allocations/999/confirm', ['lines' => [['lens_power' => 1.5, 'received_quantity' => 1]]])
            ->assertNotFound();

        $this->assertNothingConfirmed($ofB);
    }

    public function test_an_admin_cannot_confirm_for_a_distributor(): void
    {
        $allocation = $this->allocation(['1.50' => 20]);
        $this->actingAsAdmin();

        $this->confirm($allocation, ['1.50' => 20])->assertForbidden();

        $this->assertNothingConfirmed($allocation);
    }

    /**
     * @return array<string, array{0: string, 1: string}>
     */
    public static function allocationRoutes(): array
    {
        return [
            'list' => ['GET', '/api/distributor/allocations'],
            'show' => ['GET', '/api/distributor/allocations/1'],
            'confirm' => ['POST', '/api/distributor/allocations/1/confirm'],
        ];
    }

    #[DataProvider('allocationRoutes')]
    public function test_a_signed_out_request_cannot_use_allocations(string $method, string $uri): void
    {
        $this->withoutToken()->json($method, $uri)->assertUnauthorized();
    }

    /**
     * A pending allocation, one line per lens power ("1.50" => pairs sent).
     *
     * @param  array<string, int>  $lines
     */
    private function allocation(array $lines, ?string $repaymentDueOn = null, ?Profile $distributor = null): Allocation
    {
        $allocation = Allocation::factory()->create([
            'distributor_id' => ($distributor ?? $this->distributor)->id,
            'repayment_due_on' => $repaymentDueOn ?? now()->addMonth()->toDateString(),
        ]);
        foreach ($lines as $lensPower => $quantity) {
            $allocation->lines()->create(['lens_power' => $lensPower, 'quantity' => $quantity]);
        }

        return $allocation;
    }

    /**
     * @param  array<string, int>  $received  pairs that arrived, keyed by lens power
     */
    private function confirm(Allocation $allocation, array $received): TestResponse
    {
        $lines = [];
        foreach ($received as $lensPower => $quantity) {
            $lines[] = ['lens_power' => (float) $lensPower, 'received_quantity' => $quantity];
        }

        return $this->postJson("/api/distributor/allocations/{$allocation->id}/confirm", ['lines' => $lines]);
    }

    private function assertNothingConfirmed(Allocation $allocation): void
    {
        $allocation->refresh();
        $this->assertSame(AllocationStatus::Pending, $allocation->status);
        $this->assertNull($allocation->confirmed_at);
        $this->assertSame(0, $allocation->lines()->whereNotNull('received_quantity')->count());
        $this->assertDatabaseCount('stock_movements', 0);
        $this->assertDatabaseCount('distributor_stock', 0);
        $this->assertDatabaseCount('credit_entries', 0);
    }
}
