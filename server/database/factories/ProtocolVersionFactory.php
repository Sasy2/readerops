<?php

namespace Database\Factories;

use App\Enums\ProtocolStatus;
use App\Models\ProtocolVersion;
use Database\Seeders\ProtocolVersionSeeder;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ProtocolVersion>
 */
class ProtocolVersionFactory extends Factory
{
    /**
     * A draft with the v1.0.0 defaults under a unique version number; use published() for a
     * reviewed one.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            ...ProtocolVersionSeeder::DEFAULTS,
            'version' => fake()->unique()->numerify('1.#.#'),
        ];
    }

    public function published(): static
    {
        return $this->state(fn (): array => [
            'status' => ProtocolStatus::Published,
            'reviewer_name' => fake()->name(),
            'reviewed_on' => now()->subDay()->toDateString(),
            'published_at' => now(),
        ]);
    }
}
