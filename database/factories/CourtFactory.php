<?php

namespace Database\Factories;

use App\Models\Court;
use App\Models\Venue;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Court> */
class CourtFactory extends Factory
{
    public function definition(): array
    {
        return [
            'venue_id' => Venue::factory(),
            'name' => 'Court '.fake()->unique()->numberBetween(1, 99999),
            'type' => fake()->randomElement(['indoor', 'outdoor']),
            'price_per_hour' => 150000,
            'status' => 'available',
        ];
    }
}
