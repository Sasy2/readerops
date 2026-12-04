<?php

namespace Database\Factories;

use App\Models\Customer;
use App\Models\Profile;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Customer>
 */
class CustomerFactory extends Factory
{
    /**
     * A consenting customer aged 40 to 70. Fake data only, never a real person.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'phone' => '+23324'.fake()->unique()->numerify('#######'),
            'name' => fake()->name(),
            'date_of_birth' => fake()->dateTimeBetween('-70 years', '-40 years')->format('Y-m-d'),
            'sex' => fake()->randomElement(['female', 'male']),
            'language' => 'en',
            'consented_at' => now(),
            'distributor_id' => Profile::factory()->distributor(),
        ];
    }
}
