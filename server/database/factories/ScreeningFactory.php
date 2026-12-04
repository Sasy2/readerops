<?php

namespace Database\Factories;

use App\Enums\ScreeningOutcome;
use App\Models\Customer;
use App\Models\ProtocolVersion;
use App\Models\Screening;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Screening>
 */
class ScreeningFactory extends Factory
{
    /**
     * A completed BUY screening under a published protocol, with no symbols; add those with
     * ScreeningSymbol::create.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'id' => fake()->uuid(),
            'idempotency_key' => fake()->uuid(),
            'customer_id' => Customer::factory(),
            'distributor_id' => fn (array $attributes) => Customer::find($attributes['customer_id'])->distributor_id,
            'protocol_version' => fn () => ProtocolVersion::factory()->published()->create()->version,
            'calibration' => ['pxPerMm' => 11.4, 'dpr' => 3],
            'started_at' => now()->subMinutes(2),
            'ended_at' => now(),
            'step_times' => [],
            'brightness_confirmed' => true,
            'ambient_lux' => 320,
            'distance_string_confirmed' => true,
            'near_string_confirmed' => true,
            'red_flag_answers' => [],
            'fit_attempts' => [['power' => 2.0, 'clarity' => 'at']],
            'recommended_power' => '2.00',
            'chosen_power' => '2.00',
            'provisional_outcome' => ScreeningOutcome::Buy,
            'provisional_reason' => 'fit_confirmed',
            'outcome' => ScreeningOutcome::Buy,
            'outcome_reason' => 'fit_confirmed',
            'fit_power' => '2.00',
        ];
    }

    /**
     * Scored REFER because the customer answered yes to a red-flag question.
     */
    public function refer(): static
    {
        return $this->state([
            'red_flag_answers' => ['sudden_vision_loss' => true],
            'fit_attempts' => [],
            'recommended_power' => null,
            'chosen_power' => null,
            'provisional_outcome' => ScreeningOutcome::Refer,
            'provisional_reason' => 'red_flag',
            'outcome' => ScreeningOutcome::Refer,
            'outcome_reason' => 'red_flag',
            'fit_power' => null,
        ]);
    }
}
