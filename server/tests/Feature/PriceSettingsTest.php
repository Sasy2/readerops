<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\PriceSetting;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * A-15, A-16, A-17, A-59: admins set the retail price, commissions and unit cost, in whole
 * pesewas; the audit log keeps every change (X-07).
 */
class PriceSettingsTest extends TestCase
{
    use RefreshDatabase;

    private const VALUES = [
        'retail_price_pesewas' => 5000,
        'sale_commission_pesewas' => 1000,
        'second_pair_commission_pesewas' => 500,
        'unit_cost_pesewas' => 2500,
    ];

    public function test_every_value_is_null_until_an_admin_sets_it(): void
    {
        $this->actingAsAdmin();

        $this->getJson('/api/admin/price-settings')
            ->assertOk()
            ->assertExactJson(['data' => [
                'retail_price_pesewas' => null,
                'sale_commission_pesewas' => null,
                'second_pair_commission_pesewas' => null,
                'unit_cost_pesewas' => null,
                'updated_at' => null,
            ]]);
        $this->assertDatabaseCount('price_settings', 0);
    }

    public function test_an_admin_sets_the_values_and_reads_them_back(): void
    {
        $this->actingAsAdmin();

        $this->putJson('/api/admin/price-settings', self::VALUES)
            ->assertOk()
            ->assertJson(['data' => self::VALUES]);

        $this->getJson('/api/admin/price-settings')
            ->assertOk()
            ->assertJson(['data' => self::VALUES])
            ->assertJsonPath('data.updated_at', fn (?string $updatedAt): bool => $updatedAt !== null);
    }

    public function test_changing_the_values_keeps_a_single_row(): void
    {
        $this->actingAsAdmin();

        $this->putJson('/api/admin/price-settings', self::VALUES)->assertOk();
        $this->putJson('/api/admin/price-settings', [...self::VALUES, 'retail_price_pesewas' => 6000])->assertOk();

        $this->assertDatabaseCount('price_settings', 1);
        $this->assertSame(6000, PriceSetting::current()->retail_price_pesewas);
    }

    public function test_the_first_setting_is_logged_with_the_admin_who_made_it(): void
    {
        $admin = $this->actingAsAdmin();

        $this->putJson('/api/admin/price-settings', self::VALUES)->assertOk();

        $log = AuditLog::sole();
        $this->assertSame($admin->id, $log->user_id);
        $this->assertSame('created', $log->action);
        $this->assertSame('price_settings', $log->entity_type);
        $this->assertNull($log->old_values);
        $this->assertEquals(['id' => 1, ...self::VALUES], $log->new_values);
    }

    public function test_a_change_logs_the_old_and_new_values_of_what_changed(): void
    {
        $this->actingAsAdmin();
        $this->putJson('/api/admin/price-settings', self::VALUES)->assertOk();

        $this->putJson('/api/admin/price-settings', [...self::VALUES, 'unit_cost_pesewas' => 3000])->assertOk();

        $log = AuditLog::where('action', 'updated')->sole();
        $this->assertEquals(['unit_cost_pesewas' => 2500], $log->old_values);
        $this->assertEquals(['unit_cost_pesewas' => 3000], $log->new_values);
    }

    public function test_the_history_is_searchable_in_the_audit_log(): void
    {
        $this->actingAsAdmin();
        $this->putJson('/api/admin/price-settings', self::VALUES)->assertOk();
        $this->putJson('/api/admin/price-settings', [...self::VALUES, 'retail_price_pesewas' => 6000])->assertOk();

        $this->getJson('/api/admin/audit-logs')
            ->assertOk()
            ->assertJsonPath('data.0.entity_type', 'price_settings')
            ->assertJsonPath('data.0.old_values', ['retail_price_pesewas' => 5000])
            ->assertJsonPath('data.0.new_values', ['retail_price_pesewas' => 6000])
            ->assertJsonPath('data.1.action', 'created');
    }

    public function test_saving_the_same_values_again_logs_nothing(): void
    {
        $this->actingAsAdmin();
        $this->putJson('/api/admin/price-settings', self::VALUES)->assertOk();

        $this->putJson('/api/admin/price-settings', self::VALUES)->assertOk();

        $this->assertSame(1, AuditLog::count());
    }

    public function test_every_value_is_required(): void
    {
        $this->actingAsAdmin();

        $this->putJson('/api/admin/price-settings', [])
            ->assertUnprocessable()
            ->assertJsonPath('error.code', 'validation_failed')
            ->assertJsonValidationErrors(array_keys(self::VALUES), 'error.details');
    }

    public function test_amounts_must_be_whole_non_negative_pesewas(): void
    {
        $this->actingAsAdmin();

        $this->putJson('/api/admin/price-settings', [
            'retail_price_pesewas' => 50.5,
            'sale_commission_pesewas' => -1,
            'second_pair_commission_pesewas' => 'five',
            'unit_cost_pesewas' => 2147483648,
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(array_keys(self::VALUES), 'error.details');
        $this->assertDatabaseCount('price_settings', 0);
    }

    public function test_zero_is_allowed(): void
    {
        $this->actingAsAdmin();

        $this->putJson('/api/admin/price-settings', [...self::VALUES, 'second_pair_commission_pesewas' => 0])
            ->assertOk()
            ->assertJsonPath('data.second_pair_commission_pesewas', 0);
    }

    public function test_a_distributor_cannot_read_or_change_the_settings(): void
    {
        $this->actingAsDistributor();

        $this->getJson('/api/admin/price-settings')->assertForbidden();
        $this->putJson('/api/admin/price-settings', self::VALUES)->assertForbidden();
        $this->assertDatabaseCount('price_settings', 0);
    }

    public function test_a_signed_out_request_cannot_read_or_change_the_settings(): void
    {
        $this->getJson('/api/admin/price-settings')->assertUnauthorized();
        $this->putJson('/api/admin/price-settings', self::VALUES)->assertUnauthorized();
    }
}
