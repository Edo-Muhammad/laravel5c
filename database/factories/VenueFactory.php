<?php

namespace Database\Factories;

use App\Models\Venue;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Venue> */
class VenueFactory extends Factory
{
    public function definition(): array
    {
        return [
            'owner_id' => User::factory()->owner(),
            'name' => 'Padel '.fake()->unique()->lastName(),
            'address' => fake()->streetAddress(),
            'city' => fake()->randomElement(['Banjarbaru', 'Banjarmasin', 'Martapura']),
            'latitude' => fake()->latitude(-3.5, -3.2),
            'longitude' => fake()->longitude(114.5, 114.9),
            'open_time' => '08:00',
            'close_time' => '22:00',
            'status' => 'active',
        ];
    }
}
