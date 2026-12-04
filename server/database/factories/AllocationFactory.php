<?php

namespace Database\Factories;

use App\Models\Allocation;
use App\Models\Profile;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Allocation>
 */
class AllocationFactory extends Factory
{
    /**
     * A pending allocation with no lines; add lines with AllocationLine::create.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'distributor_id' => Profile::factory()->distributor(),
            'repayment_due_on' => now()->addMonth()->toDateString(),
            'note' => null,
        ];
    }
}
