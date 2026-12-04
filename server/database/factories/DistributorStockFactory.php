<?php

namespace Database\Factories;

use App\Models\DistributorStock;
use App\Models\Profile;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<DistributorStock>
 */
class DistributorStockFactory extends Factory
{
    /**
     * Some pairs of +2.00 held by a new active distributor.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'distributor_id' => Profile::factory()->distributor(),
            'lens_power' => '2.00',
            'quantity' => fake()->numberBetween(1, 40),
        ];
    }
}
