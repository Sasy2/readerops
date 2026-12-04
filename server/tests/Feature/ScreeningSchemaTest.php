<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\Screening;
use App\Models\ScreeningSymbol;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * S-107, X-14, C-02: customers keep their phone encrypted, and screenings and their symbols
 * can never be changed or deleted, whatever query tries.
 */
class ScreeningSchemaTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_phone_is_encrypted_at_rest_and_found_by_any_written_form(): void
    {
        $customer = Customer::factory()->create(['phone' => '+233241234567']);

        $stored = DB::table('customers')->where('id', $customer->id)->first();
        $this->assertStringNotContainsString('241234567', $stored->phone);
        $this->assertSame('+233241234567', $customer->fresh()->phone);

        $this->assertTrue(Customer::withPhone('024 123 4567')->first()->is($customer));
        $this->assertTrue(Customer::withPhone('+233 24 123 4567')->first()->is($customer));
        $this->assertNull(Customer::withPhone('0201234567')->first());
    }

    public function test_one_customer_per_phone(): void
    {
        Customer::factory()->create(['phone' => '+233241234567']);

        $this->expectException(QueryException::class);
        Customer::factory()->create(['phone' => '0241234567']);
    }

    public function test_the_phone_never_appears_in_the_customers_array(): void
    {
        $customer = Customer::factory()->create(['phone' => '+233241234567']);

        $this->assertArrayNotHasKey('phone', $customer->toArray());
        $this->assertArrayNotHasKey('phone_hash', $customer->toArray());
    }

    public function test_name_and_phone_can_be_cleared_and_the_screenings_stay(): void
    {
        $screening = Screening::factory()->create();
        $customer = $screening->customer;

        // #29: personal data deletion clears these; the anonymous screening is kept.
        $customer->update(['phone' => null, 'name' => null]);

        $this->assertNull($customer->fresh()->phone_hash);
        $this->assertSame(1, $customer->screenings()->count());
    }

    public function test_an_update_on_screenings_fails(): void
    {
        $screening = Screening::factory()->create();

        $this->assertRefused(fn () => DB::table('screenings')->where('id', $screening->id)->update(['outcome' => 'REFER']));
        $this->assertRefused(fn () => $screening->update(['outcome_reason' => 'edited']));
        $this->assertSame('BUY', DB::table('screenings')->value('outcome'));
    }

    public function test_a_delete_on_screenings_fails(): void
    {
        $screening = Screening::factory()->create();

        $this->assertRefused(fn () => DB::table('screenings')->delete());
        $this->assertRefused(fn () => $screening->delete());
        $this->assertDatabaseCount('screenings', 1);
    }

    #[DataProvider('symbolChanges')]
    public function test_screening_symbols_can_be_added_but_never_changed(string $change): void
    {
        $screening = Screening::factory()->create();
        $symbol = ScreeningSymbol::create($this->symbol($screening->id, 1));

        $this->assertRefused(fn () => $change === 'update'
            ? DB::table('screening_symbols')->where('id', $symbol->id)->update(['answered' => 'up'])
            : DB::table('screening_symbols')->where('id', $symbol->id)->delete());

        $this->assertSame('left', DB::table('screening_symbols')->value('answered'));
    }

    /**
     * @return array<string, array{0: string}>
     */
    public static function symbolChanges(): array
    {
        return ['update' => ['update'], 'delete' => ['delete']];
    }

    public function test_a_retried_sync_cannot_store_the_same_screening_twice(): void
    {
        $screening = Screening::factory()->create();

        $this->expectException(QueryException::class);
        Screening::factory()->create([
            'idempotency_key' => $screening->idempotency_key,
            'customer_id' => $screening->customer_id,
            'protocol_version' => $screening->protocol_version,
        ]);
    }

    public function test_each_symbol_sequence_is_stored_once_per_screening(): void
    {
        $screening = Screening::factory()->create();
        ScreeningSymbol::create($this->symbol($screening->id, 1));

        $this->expectException(QueryException::class);
        ScreeningSymbol::create($this->symbol($screening->id, 1));
    }

    private function assertRefused(callable $change): void
    {
        try {
            $change();
        } catch (QueryException $refused) {
            $this->assertStringContainsString('append-only (S-107)', $refused->getMessage());

            return;
        }

        $this->fail('The database allowed a change to an append-only table.');
    }

    /**
     * @return array<string, mixed>
     */
    private function symbol(string $screeningId, int $sequence): array
    {
        return [
            'screening_id' => $screeningId,
            'sequence' => $sequence,
            'phase' => 'near',
            'level_index' => 8,
            'n' => 'N10',
            'logmar' => 0.49,
            'shown' => 'right',
            'answered' => 'left',
            'response_ms' => 1840,
            'stroke_device_px' => 9.2,
            'shown_at' => now(),
        ];
    }
}
