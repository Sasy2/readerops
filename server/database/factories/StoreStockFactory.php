<?php

namespace Database\Factories;

use App\Models\StoreStock;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<StoreStock>
 */
class StoreStockFactory extends Factory
{
    /**
     * Some pairs of +2.00 and no low-stock threshold.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'lens_power' => '2.00',
            'quantity' => fake()->numberBetween(1, 100),
            'low_stock_threshold' => null,
        ];
    }
}
