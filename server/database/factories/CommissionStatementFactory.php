<?php

namespace Database\Factories;

use App\Models\CommissionStatement;
use App\Models\Profile;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<CommissionStatement>
 */
class CommissionStatementFactory extends Factory
{
    /**
     * Last month's statement for a new active distributor, with no lines attached.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'distributor_id' => Profile::factory()->distributor(),
            'month' => now()->subMonthNoOverflow()->format('Y-m'),
            'line_count' => 2,
            'total_pesewas' => 2000,
        ];
    }
}
