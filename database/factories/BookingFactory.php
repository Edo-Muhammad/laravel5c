<?php

namespace Database\Factories;

use App\Models\Booking;
use App\Models\Schedule;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Booking> */
class BookingFactory extends Factory
{
    public function definition(): array
    {
        // Data slot disalin dari jadwalnya, sama seperti BookingService.
        $slot = fn (array $attributes) => Schedule::findOrFail($attributes['schedule_id']);
        
        return [
            'user_id' => User::factory(),
            'schedule_id' => Schedule::factory()->state(['status' => 'booked']),
            'court_id' => fn (array $a) => $slot($a)->court_id,
            'booking_date' => fn (array $a) => $slot($a)->date,
            'start_time' => fn (array $a) => $slot($a)->start_time,
            'end_time' => fn (array $a) => $slot($a)->end_time,
            'total_price' => fn (array $a) => $slot($a)->price,
            'status' => 'pending',
        ];
    }
}
