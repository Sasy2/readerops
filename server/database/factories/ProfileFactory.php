<?php

namespace Database\Factories;

use App\Enums\ProfileRole;
use App\Enums\ProfileStatus;
use App\Models\Profile;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Profile>
 */
class ProfileFactory extends Factory
{
    /**
     * An active distributor; use the states for anything else.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'id' => fake()->uuid(),
            'role' => ProfileRole::Distributor,
            'full_name' => fake()->name(),
            // Ghana mobile format; fake data only, never a real customer.
            'phone' => '024'.fake()->numerify('#######'),
            'status' => ProfileStatus::Active,
        ];
    }

    public function admin(): static
    {
        return $this->state(['role' => ProfileRole::Admin, 'phone' => null]);
    }

    public function distributor(): static
    {
        return $this->state(['role' => ProfileRole::Distributor]);
    }

    public function deactivated(): static
    {
        return $this->state(['status' => ProfileStatus::Deactivated]);
    }
}
