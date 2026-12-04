<?php

namespace Database\Factories;

use App\Models\Profile;
use App\Models\StockRequest;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<StockRequest>
 */
class StockRequestFactory extends Factory
{
    /**
     * A request for some pairs of +2.00 from a new active distributor.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'distributor_id' => Profile::factory()->distributor(),
            'lens_power' => '2.00',
            'quantity' => fake()->numberBetween(1, 40),
            'note' => null,
        ];
    }
}
