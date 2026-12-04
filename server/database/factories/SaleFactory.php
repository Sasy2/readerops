<?php

namespace Database\Factories;

use App\Enums\PaymentMethod;
use App\Enums\StockMovementType;
use App\Models\Sale;
use App\Models\Screening;
use App\Models\StockMovement;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Sale>
 */
class SaleFactory extends Factory
{
    /**
     * A cash sale of the power the screening's fit confirmed.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'idempotency_key' => fake()->uuid(),
            'screening_id' => Screening::factory(),
            'customer_id' => fn (array $attributes) => Screening::find($attributes['screening_id'])->customer_id,
            'distributor_id' => fn (array $attributes) => Screening::find($attributes['screening_id'])->distributor_id,
            'recommended_power' => fn (array $attributes) => Screening::find($attributes['screening_id'])->fit_power,
            'sold_power' => fn (array $attributes) => $attributes['recommended_power'],
            'payment_method' => PaymentMethod::Cash,
            'sold_at' => now(),
            'second_pair' => false,
            'stock_movement_id' => fn (array $attributes) => StockMovement::factory()->create([
                'type' => StockMovementType::Sold,
                'lens_power' => $attributes['sold_power'],
                'quantity' => -1,
                'distributor_id' => $attributes['distributor_id'],
            ])->id,
        ];
    }
}
