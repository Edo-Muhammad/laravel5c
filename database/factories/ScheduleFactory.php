<?php

namespace Database\Factories;

use App\Models\Schedule;
use App\Models\Court;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Schedule> */
class ScheduleFactory extends Factory
{
    public function definition(): array
    {
        return [
            'court_id' => Court::factory(),
            'date' => today()->addDay(),
            'start_time' => '10:00',
            'end_time' => '11:00',
            'price' => 150000,
            'status' => 'available',
        ];
    }
}
