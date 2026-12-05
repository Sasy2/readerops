<?php

namespace Tests\Feature;

use App\Enums\QualityFlagType;
use App\Models\Customer;
use App\Models\Profile;
use App\Models\QualityFlag;
use App\Models\Screening;
use App\Models\ScreeningSymbol;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

/**
 * A-36, A-44: admins inspect any screening, and list the quality flags filtered by
 * distributor, type and date.
 */
class AdminScreeningAndFlagsTest extends TestCase
{
    use RefreshDatabase;

    public function test_an_admin_sees_a_screening_in_full(): void
    {
        $distributor = Profile::factory()->distributor()->create(['full_name' => 'Kofi Asante']);
        $customer = Customer::factory()->create(['distributor_id' => $distributor->id, 'name' => 'Ama Mensah', 'date_of_birth' => '1976-06-01', 'sex' => 'female']);
        $screening = Screening::factory()->create([
            'customer_id' => $customer->id,
            'step_times' => ['consent' => '2026-12-06T10:00:00Z', 'near' => '2026-12-06T10:01:30Z'],
        ]);
        ScreeningSymbol::create([
            'screening_id' => $screening->id, 'sequence' => 1, 'phase' => 'near', 'level_index' => 9, 'n' => 'N8', 'logmar' => 0.4,
            'shown' => 'up', 'answered' => 'left', 'response_ms' => 1500, 'stroke_device_px' => 9.2, 'shown_at' => '2026-12-06T10:01:40Z',
        ]);
        QualityFlag::create(['distributor_id' => $distributor->id, 'screening_id' => $screening->id, 'type' => QualityFlagType::TooFast, 'detail' => ['duration_ms' => 15000]]);
        $this->actingAsAdmin();

        $this->getJson("/api/admin/screenings/{$screening->id}")
            ->assertOk()
            ->assertJsonPath('data.id', $screening->id)
            ->assertJsonPath('data.distributor', ['id' => $distributor->id, 'full_name' => 'Kofi Asante'])
            ->assertJsonPath('data.customer', ['id' => $customer->id, 'name' => 'Ama Mensah', 'date_of_birth' => '1976-06-01', 'sex' => 'female'])
            ->assertJsonPath('data.outcome', 'BUY')
            ->assertJsonPath('data.outcome_reason', 'fit_confirmed')
            ->assertJsonPath('data.provisional_outcome', 'BUY')
            ->assertJsonPath('data.step_times.near', '2026-12-06T10:01:30Z')
            ->assertJsonPath('data.symbols.0.shown', 'up')
            ->assertJsonPath('data.symbols.0.answered', 'left')
            ->assertJsonPath('data.quality_flags.0.type', 'too_fast')
            ->assertJsonPath('data.quality_flags.0.detail', ['duration_ms' => 15000])
            // X-14: never the phone number.
            ->assertJsonMissingPath('data.customer.phone');
    }

    public function test_an_unknown_screening_is_not_found(): void
    {
        $this->actingAsAdmin();

        $this->getJson('/api/admin/screenings/'.Str::uuid())->assertNotFound();
    }

    public function test_flags_are_listed_newest_first(): void
    {
        $this->travelTo('2026-12-06 12:00:00');
        $older = $this->flag(QualityFlagType::Uncalibrated, now()->subDay());
        $newer = $this->flag(QualityFlagType::TooFast, now());
        $this->actingAsAdmin();

        $this->getJson('/api/admin/quality-flags')
            ->assertOk()
            ->assertJsonPath('data.*.id', [$newer->id, $older->id])
            ->assertJsonPath('data.0.distributor.id', $newer->distributor_id)
            ->assertJsonPath('data.0.screening_id', $newer->screening_id)
            ->assertJsonPath('meta.total', 2);
    }

    public function test_flags_are_filtered_by_distributor_type_and_date(): void
    {
        $this->travelTo('2026-12-06 12:00:00');
        $mine = Profile::factory()->distributor()->create();
        $match = $this->flag(QualityFlagType::TooFast, now()->subDays(2), $mine);
        $this->flag(QualityFlagType::Uncalibrated, now()->subDays(2), $mine);
        $this->flag(QualityFlagType::TooFast, now()->subDays(10), $mine);
        $this->flag(QualityFlagType::TooFast, now()->subDays(2));
        $this->actingAsAdmin();

        $this->getJson("/api/admin/quality-flags?distributor_id={$mine->id}&type=too_fast&from=2026-12-01&to=2026-12-05")
            ->assertOk()
            ->assertJsonPath('data.*.id', [$match->id]);
        $this->getJson("/api/admin/quality-flags?distributor_id={$mine->id}")->assertJsonCount(3, 'data');
        $this->getJson('/api/admin/quality-flags?type=too_fast')->assertJsonCount(3, 'data');
        // `to` is the whole day.
        $this->getJson('/api/admin/quality-flags?from=2026-12-04&to=2026-12-04')->assertJsonCount(3, 'data');
    }

    public function test_a_distributor_flag_has_no_screening(): void
    {
        // A-39: about a pattern across the distributor's work, not one screening.
        $flag = QualityFlag::create(['distributor_id' => Profile::factory()->distributor()->create()->id, 'type' => QualityFlagType::TooManyRegistrations, 'detail' => ['registrations' => 11]]);
        $this->actingAsAdmin();

        $this->getJson('/api/admin/quality-flags')
            ->assertJsonPath('data.0.id', $flag->id)
            ->assertJsonPath('data.0.screening_id', null);
    }

    public function test_invalid_filters_are_refused(): void
    {
        $this->actingAsAdmin();

        foreach (['type=too_slow' => 'type', 'distributor_id=42' => 'distributor_id', 'from=06-12-2026' => 'from', 'from=2026-12-06&to=2026-12-01' => 'to'] as $query => $field) {
            $this->getJson("/api/admin/quality-flags?$query")
                ->assertUnprocessable()
                ->assertJsonValidationErrors([$field], 'error.details');
        }
    }

    public function test_distributors_and_signed_out_requests_cannot_see_them(): void
    {
        $screening = Screening::factory()->create();

        $this->actingAsDistributor($screening->distributor);
        $this->getJson("/api/admin/screenings/{$screening->id}")->assertForbidden();
        $this->getJson('/api/admin/quality-flags')->assertForbidden();

        $this->withToken('')->getJson('/api/admin/quality-flags')->assertUnauthorized();
    }

    private function flag(QualityFlagType $type, mixed $raisedAt, ?Profile $distributor = null): QualityFlag
    {
        $screening = Screening::factory()->create($distributor === null ? [] : ['customer_id' => Customer::factory()->create(['distributor_id' => $distributor->id])->id]);

        return QualityFlag::forceCreate([
            'distributor_id' => $screening->distributor_id,
            'screening_id' => $screening->id,
            'type' => $type,
            'detail' => null,
            'created_at' => $raisedAt,
        ]);
    }
}
