<?php

namespace Database\Factories;

use App\Models\Distributor;
use App\Models\Profile;
use App\Models\Region;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Distributor>
 */
class DistributorFactory extends Factory
{
    /**
     * A distributor profile in a region, not trained yet.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'profile_id' => Profile::factory()->distributor(),
            'region_id' => Region::factory(),
            'community' => fake()->city(),
            'trained_on' => null,
        ];
    }

    /**
     * Trained, so they may screen (A-04).
     */
    public function trained(): static
    {
        return $this->state(['trained_on' => now()->subMonth()->toDateString()]);
    }
}
