<?php

namespace Tests\Feature;

use App\Exceptions\BookingException;
use App\Models\Booking;
use App\Models\Court;
use App\Models\Review;
use App\Models\Schedule;
use App\Models\User;
use App\Models\Venue;
use App\Services\BookingService;
use App\Services\ScheduleGenerator;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PadelRelationshipTest extends TestCase
{
    use RefreshDatabase;

    public function test_all_designed_relationships_work(): void
    {
        $review = Review::factory()->create();
        $booking = $review->booking;
        $court = $booking->court;
        $venue = $court->venue;

        $this->assertTrue($venue->owner->venues->contains($venue));
        $this->assertTrue($venue->owner->courts->contains($court));
        $this->assertTrue($venue->bookings->contains($booking));
        $this->assertTrue($court->schedules->contains($booking->schedule));
        $this->assertTrue($booking->user->bookings->contains($booking));
        $this->assertTrue($booking->user->reviews->contains($review));
        $this->assertTrue($booking->schedule->activeBooking->is($booking));
        $this->assertSame((float) $review->rating, $venue->averageRating());
    }

    public function test_booking_copies_slot_and_blocks_double_booking(): void
    {
        $slot = Schedule::factory()->create(['price' => 175000]);
        $service = app(BookingService::class);
        $booking = $service->create(User::factory()->create(), $slot, 'qris');

        $this->assertSame('booked', $slot->fresh()->status);
        $this->assertEquals(175000, $booking->total_price);
        $this->assertSame('10:00', $booking->start_time);
        $this->assertSame('pending', $booking->payment->status);

        $this->expectException(BookingException::class);
        $service->create(User::factory()->create(), $slot, 'qris');
    }

    public function test_cancelling_reopens_slot_and_refunds_paid_booking(): void
    {
        $slot = Schedule::factory()->create();
        $service = app(BookingService::class);
        $booking = $service->create(User::factory()->create(), $slot, 'transfer');
        $service->confirmPayment($booking->payment);
        $this->assertSame('confirmed', $booking->fresh()->status);

        $service->cancel($booking);
        $this->assertSame('available', $slot->fresh()->status);
        $this->assertSame('refunded', $booking->payment->fresh()->status);

        // Slot yang dibuka lagi bisa dipesan orang lain.
        $service->create(User::factory()->create(), $slot, 'transfer');
        $this->assertSame(2, $slot->bookings()->count());
    }

    public function test_past_slot_and_inactive_venue_cannot_be_booked(): void
    {
        $service = app(BookingService::class);
        $past = Schedule::factory()->create(['date' => today()->subDay()]);
        $inactive = Schedule::factory()->for(Court::factory()->for(Venue::factory()->state(['status' => 'inactive'])))->create();

        foreach ([$past, $inactive] as $slot) {
            try {
                $service->create(User::factory()->create(), $slot, 'cash');
                $this->fail('Seharusnya ditolak.');
            } catch (BookingException) {
                $this->assertSame('available', $slot->fresh()->status);
            }
        }
    }

    public function test_generator_is_repeatable_and_follows_opening_hours(): void
    {
        $court = Court::factory()->create();
        $generator = app(ScheduleGenerator::class);

        $this->assertSame(28, $generator->generate($court, today(), today()->addDay()));
        $this->assertSame(0, $generator->generate($court, today(), today()->addDay()));
        $this->assertSame('08:00', $court->schedules()->orderBy('start_time')->first()->start_time);
    }

    public function test_cascade_and_restrict_rules(): void
    {
        $free = Schedule::factory()->create();
        $free->court->venue->delete();
        $this->assertModelMissing($free);

        $booking = Booking::factory()->create();
        $payment = $booking->payment()->create(['method' => 'cash', 'amount' => 1]);
        try {
            $booking->court->delete();
            $this->fail('Lapangan dengan booking tidak boleh terhapus.');
        } catch (QueryException) {
            $this->assertModelExists($booking);
        }
        $booking->delete();
        $this->assertModelMissing($payment);
    }

    public function test_seeder_matches_design_document(): void
    {
        $this->seed(DatabaseSeeder::class);

        $this->assertDatabaseHas('users', ['email' => 'yeori@padelcourtside.test', 'role' => 'owner']);
        $this->assertSame(['Court A', 'Court B'], Venue::firstWhere('name', 'Padel Yeori')->courts->pluck('name')->all());
        $this->assertSame(1, Booking::where('status', 'pending')->count());
        $this->assertGreaterThan(20, Booking::where('status', 'completed')->count());
    }
}
