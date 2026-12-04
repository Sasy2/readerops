<?php

namespace Database\Factories;

use App\Models\Region;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Region>
 */
class RegionFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            // Unique: region names are unique in the table.
            'name' => fake()->unique()->city(),
            'description' => fake()->optional()->sentence(),
        ];
    }
}
