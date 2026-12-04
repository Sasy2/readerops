<?php

namespace Database\Factories;

use App\Models\DemandActivity;
use App\Models\Profile;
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
            'activity_date' => fake()->dateTimeBetween('-60 days', 'today')->format('Y-m-d'),
            'area' => fake()->city(),
            'people_reached' => fake()->numberBetween(5, 300),
            'logged_by' => Profile::factory()->admin(),
        ];
    }
}
