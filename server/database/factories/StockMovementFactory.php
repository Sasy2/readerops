<?php

namespace Database\Factories;

use App\Enums\StockMovementType;
use App\Models\StockMovement;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<StockMovement>
 */
class StockMovementFactory extends Factory
{
    /**
     * Pairs of +2.00 received into Eyecon's store by the system.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'type' => StockMovementType::Received,
            'lens_power' => '2.00',
            'quantity' => fake()->numberBetween(1, 100),
            'distributor_id' => null,
            'user_id' => null,
            'note' => null,
        ];
    }
}
