<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\Court;
use App\Models\Payment;
use App\Models\Schedule;
use App\Models\User;
use App\Services\BookingService;
use App\Services\DashboardStats;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PadelTicketTest extends TestCase
{
    use RefreshDatabase;

    /** Booking lunas untuk besok lusa jam 10.00, harga Rp 200.000. */
    private function paidBooking(): Booking
    {
        $service = app(BookingService::class);
        $slot = Schedule::factory()->create(['date' => today()->addDays(2), 'price' => 200000]);
        $booking = $service->create(User::factory()->create(), $slot, 'transfer');
        $service->confirmPayment($booking->payment);

        return $booking->fresh();
    }

    public function test_refund_follows_time_before_play(): void
    {
        foreach ([[24, 200000, 'refunded'], [23, 100000, 'refunded'], [6, 100000, 'refunded'], [5, 0, 'paid']] as [$hours, $refund, $status]) {
            $booking = $this->paidBooking();
            $this->travelTo($booking->startsAt()->subHours($hours));
            $this->actingAs($booking->user)->get("/bookings/$booking->id")->assertOk()->assertSee('Batalkan booking');
            $this->patch("/bookings/$booking->id/cancel", ['reason' => 'Hujan'])->assertSessionHas('success');
            $payment = $booking->payment->fresh();
            $this->assertEquals([$refund, $status], [(float) $payment->refund_amount, $payment->status], "$hours jam sebelum main");
            $this->assertSame('Hujan', $booking->fresh()->cancel_reason);
            $this->travelBack();
        }
    }

    public function test_customer_cannot_cancel_after_start_but_owner_refunds_in_full(): void
    {
        $booking = $this->paidBooking();
        $this->travelTo($booking->startsAt()->addMinutes(5));
        $this->actingAs($booking->user)->patch("/bookings/$booking->id/cancel")->assertSessionHas('error');
        $this->actingAs($booking->court->venue->owner)->patch("/bookings/$booking->id/cancel")->assertSessionHas('success');
        $this->assertEquals(200000, $booking->payment->fresh()->refund_amount);
    }

    public function test_partial_refund_keeps_remaining_revenue(): void
    {
        $payment = Payment::factory()->create(['amount' => 200000, 'refund_amount' => 100000, 'status' => 'refunded', 'paid_at' => now()]);
        Payment::factory()->for(Booking::factory()->for($payment->booking->user))->create(['amount' => 50000, 'refund_amount' => 50000, 'status' => 'refunded', 'paid_at' => now()]);
        $revenue = app(DashboardStats::class)->monthlyRevenue(User::factory()->admin()->create());
        $this->assertSame(100000.0, $revenue->last());
    }

    public function test_reschedule_moves_slot_once(): void
    {
        $booking = $this->paidBooking();
        $old = $booking->schedule;
        $slot = fn (array $state) => Schedule::factory()->for($booking->court)->create(['date' => today()->addDays(3), 'price' => 200000, ...$state]);
        $target = $slot(['start_time' => '14:00', 'end_time' => '15:00']);
        $pricier = $slot(['start_time' => '19:00', 'end_time' => '20:00', 'price' => 250000]);
        $elsewhere = Schedule::factory()->create(['date' => today()->addDays(3), 'price' => 200000]);

        $this->actingAs(User::factory()->create())->post("/bookings/$booking->id/reschedule", ['schedule_id' => $target->id])->assertForbidden();
        $this->actingAs($booking->user);
        $this->get("/bookings/$booking->id/reschedule?date={$target->date->toDateString()}")->assertOk()->assertSee('14:00')->assertDontSee('19:00');
        foreach ([$pricier, $elsewhere] as $wrong) {
            $this->post("/bookings/$booking->id/reschedule", ['schedule_id' => $wrong->id])->assertSessionHas('error');
        }
        $this->post("/bookings/$booking->id/reschedule", ['schedule_id' => $target->id])->assertSessionHas('success');

        $booking->refresh();
        $this->assertSame(['14:00', 'confirmed'], [$booking->start_time, $booking->status]);
        $this->assertSame(['available', 'booked'], [$old->fresh()->status, $target->fresh()->status]);
        $this->post("/bookings/$booking->id/reschedule", ['schedule_id' => $old->id])->assertSessionHas('error');
    }

    public function test_reschedule_closes_before_play(): void
    {
        $booking = $this->paidBooking();
        $this->travelTo($booking->startsAt()->subHours(11));
        $this->actingAs($booking->user)->get("/bookings/$booking->id/reschedule")->assertRedirect("/bookings/$booking->id");
    }

    public function test_ticket_and_check_in(): void
    {
        $booking = $this->paidBooking();
        $owner = $booking->court->venue->owner;
        $this->assertMatchesRegularExpression('/^[A-Z2-9]{8}$/', $booking->code);
        $this->actingAs($booking->user)->get("/bookings/$booking->id/ticket")->assertOk()->assertSee($booking->code)->assertSee('<svg', false);
        $this->get('/checkin')->assertForbidden();

        $this->actingAs(User::factory()->owner()->create())->get("/checkin?code=$booking->code")->assertSee('tidak ditemukan');
        $this->patch("/bookings/$booking->id/check-in")->assertForbidden();

        $this->actingAs($owner)->get('/checkin?code='.strtolower($booking->code))->assertSee($booking->user->name);
        $this->patch("/bookings/$booking->id/check-in")->assertSessionHas('error');
        $this->travelTo($booking->startsAt()->subMinutes(30));
        $this->patch("/bookings/$booking->id/check-in")->assertSessionHas('success');
        $this->assertNotNull($booking->fresh()->checked_in_at);
        $this->patch("/bookings/$booking->id/check-in")->assertSessionHas('error');
    }

    public function test_pending_booking_has_no_ticket(): void
    {
        $booking = app(BookingService::class)->create(User::factory()->create(), Schedule::factory()->for(Court::factory())->create(), 'qris');
        $this->actingAs($booking->user)->get("/bookings/$booking->id/ticket")->assertRedirect("/bookings/$booking->id");
    }
}
