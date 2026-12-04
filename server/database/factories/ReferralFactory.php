<?php

namespace Database\Factories;

use App\Models\Referral;
use App\Models\Screening;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Referral>
 */
class ReferralFactory extends Factory
{
    /**
     * An open, unassigned referral for a REFER screening.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'screening_id' => Screening::factory()->refer(),
            'customer_id' => fn (array $attributes) => Screening::find($attributes['screening_id'])->customer_id,
        ];
    }
}
