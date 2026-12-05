<?php

namespace Database\Factories;

use App\Models\DemandActivity;
use App\Models\Region;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<DemandActivity>
 */
class DemandActivityFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'held_on' => now()->subDays(fake()->numberBetween(0, 60))->toDateString(),
            'region_id' => Region::factory(),
            'area' => fake()->city().' market',
            'people_reached' => fake()->numberBetween(10, 300),
            'description' => null,
            'recorded_by' => null,
        ];
    }
}
