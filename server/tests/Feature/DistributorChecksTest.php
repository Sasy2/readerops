<?php

namespace Tests\Feature;

use App\Enums\QualityFlagType;
use App\Enums\ScreeningOutcome;
use App\Models\Customer;
use App\Models\Profile;
use App\Models\QualityFlag;
use App\Models\Screening;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * A-39, A-40, A-42: `php artisan integrity:check-distributors` flags patterns across a
 * distributor's records, at most once a day each.
 */
class DistributorChecksTest extends TestCase
{
    use RefreshDatabase;

    public function test_too_many_registrations_in_an_hour_are_flagged(): void
    {
        // A-39: 11 in the past hour is over the limit of 10; 10 is not.
        $busy = Profile::factory()->distributor()->create();
        $steady = Profile::factory()->distributor()->create();
        Customer::factory()->count(11)->create(['distributor_id' => $busy->id, 'created_at' => now()->subMinutes(30)]);
        Customer::factory()->count(10)->create(['distributor_id' => $steady->id, 'created_at' => now()->subMinutes(30)]);
        Customer::factory()->count(5)->create(['distributor_id' => $steady->id, 'created_at' => now()->subHours(2)]);

        $this->artisan('integrity:check-distributors')->expectsOutput('Raised 1 flags.')->assertSuccessful();

        $flag = QualityFlag::sole();
        $this->assertSame([$busy->id, QualityFlagType::TooManyRegistrations, null], [$flag->distributor_id, $flag->type, $flag->screening_id]);
        $this->assertSame(11, $flag->detail['registrations']);
        $this->assertSame(10, $flag->detail['max_per_hour']);
    }

    public function test_one_phone_screening_for_several_distributors_is_flagged(): void
    {
        // A-40: the same saved calibration under two distributors; a third has its own phone.
        $phone = ['px_per_mm' => 3.78, 'dpr' => 3, 'screen_width' => 412, 'screen_height' => 915, 'user_agent' => 'Chrome/120', 'calibrated_at' => '2026-12-01T09:00:00Z', 'smallest_drawable_index' => 9];
        $first = Screening::factory()->create(['calibration' => $phone]);
        $second = Screening::factory()->create(['calibration' => $phone]);
        // Same model, calibrated at another time: a different phone.
        Screening::factory()->create(['calibration' => [...$phone, 'calibrated_at' => '2026-12-02T09:00:00Z']]);

        $this->artisan('integrity:check-distributors')->expectsOutput('Raised 2 flags.')->assertSuccessful();

        $flags = QualityFlag::where('type', QualityFlagType::SharedDevice)->get()->keyBy('distributor_id');
        $this->assertEqualsCanonicalizing([$first->distributor_id, $second->distributor_id], $flags->keys()->all());
        $this->assertSame([$second->distributor_id], $flags[$first->distributor_id]->detail['other_distributor_ids']);
    }

    public function test_a_high_abandon_rate_is_flagged(): void
    {
        // A-42: 4 of 10 INCOMPLETE is over 30%. 3 of 10 is not; 9 screenings are too few to judge.
        [$abandons, $fine, $new] = Profile::factory()->distributor()->count(3)->create();
        $this->screenings($abandons, incomplete: 4, total: 10);
        $this->screenings($fine, incomplete: 3, total: 10);
        $this->screenings($new, incomplete: 9, total: 9);

        $this->artisan('integrity:check-distributors')->expectsOutput('Raised 1 flags.')->assertSuccessful();

        $flag = QualityFlag::sole();
        $this->assertSame([$abandons->id, QualityFlagType::HighAbandonRate], [$flag->distributor_id, $flag->type]);
        $this->assertSame(['screenings' => 10, 'incomplete' => 4, 'rate' => 0.4, 'max_rate' => 0.3, 'days' => 30], $flag->detail);
    }

    public function test_screenings_older_than_the_window_do_not_count(): void
    {
        $distributor = Profile::factory()->distributor()->create();
        $this->travel(-31)->days();
        $this->screenings($distributor, incomplete: 10, total: 10);
        $this->travelBack();

        $this->artisan('integrity:check-distributors')->expectsOutput('Raised 0 flags.');
    }

    public function test_a_flag_is_raised_once_a_day(): void
    {
        $distributor = Profile::factory()->distributor()->create();
        Customer::factory()->count(11)->create(['distributor_id' => $distributor->id, 'created_at' => now()->subMinutes(5)]);

        $this->artisan('integrity:check-distributors')->expectsOutput('Raised 1 flags.');
        $this->artisan('integrity:check-distributors')->expectsOutput('Raised 0 flags.');

        $this->assertSame(1, QualityFlag::count());
    }

    private function screenings(Profile $distributor, int $incomplete, int $total): void
    {
        $customer = Customer::factory()->create(['distributor_id' => $distributor->id]);
        Screening::factory()->count($incomplete)->create(['customer_id' => $customer->id, 'outcome' => ScreeningOutcome::Incomplete, 'outcome_reason' => 'incomplete_level']);
        Screening::factory()->count($total - $incomplete)->create(['customer_id' => $customer->id]);
    }
}
