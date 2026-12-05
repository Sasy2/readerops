<?php

namespace Database\Factories;

use App\Enums\CommissionKind;
use App\Enums\CommissionStatus;
use App\Models\CommissionLine;
use App\Models\Sale;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<CommissionLine>
 */
class CommissionLineFactory extends Factory
{
    /**
     * A verified GHS 10 commission on a new sale, for the distributor who made it.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'sale_id' => Sale::factory(),
            'distributor_id' => fn (array $attributes) => Sale::find($attributes['sale_id'])->distributor_id,
            'kind' => CommissionKind::Sale,
            'amount_pesewas' => 1000,
            'status' => CommissionStatus::Verified,
            'verified_at' => now(),
        ];
    }

    /**
     * Waiting for a person to review a quality flag on the sale.
     */
    public function pending(): static
    {
        return $this->state(['status' => CommissionStatus::Pending, 'verified_at' => null]);
    }
}
