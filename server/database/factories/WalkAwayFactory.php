<?php

namespace Database\Factories;

use App\Enums\ScreeningOutcome;
use App\Models\Screening;
use App\Models\WalkAway;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<WalkAway>
 */
class WalkAwayFactory extends Factory
{
    /**
     * A walk-away for +2.00, against a screening scored walk_away.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'idempotency_key' => fake()->uuid(),
            'screening_id' => fn () => Screening::factory()->create([
                'outcome' => ScreeningOutcome::Incomplete, 'outcome_reason' => 'walk_away', 'fit_power' => null,
            ])->id,
            'customer_id' => fn (array $attributes) => Screening::find($attributes['screening_id'])->customer_id,
            'distributor_id' => fn (array $attributes) => Screening::find($attributes['screening_id'])->distributor_id,
            'lens_power' => '2.00',
            'recorded_at' => now(),
        ];
    }
}
