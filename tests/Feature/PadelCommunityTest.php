<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\OpenMatch;
use App\Models\Schedule;
use App\Models\User;
use App\Services\BookingService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PadelCommunityTest extends TestCase
{
    use RefreshDatabase;

    private function confirmedBooking(): Booking
    {
        $service = app(BookingService::class);
        $booking = $service->create(User::factory()->create(['name' => 'Tuan Rumah', 'phone' => '081111111111']),
            Schedule::factory()->create(['date' => today()->addDays(3), 'price' => 200000]), 'qris');
        $service->confirmPayment($booking->payment);

        return $booking->fresh();
    }

    private function message(User $user): ?string
    {
        return $user->notifications()->latest()->first()?->data['message'];
    }

    public function test_open_match_join_limits_and_privacy(): void
    {
        $booking = $this->confirmedBooking();
        [$one, $two, $three] = User::factory(3)->create();
        $data = ['level' => 'beginner', 'seats' => 2];

        $this->actingAs($one)->post("/bookings/$booking->id/match", $data)->assertForbidden();
        $this->actingAs($booking->user)->post("/bookings/$booking->id/match", [...$data, 'seats' => 4])->assertSessionHasErrors('seats');
        $this->post("/bookings/$booking->id/match", $data)->assertSessionHas('success');
        $this->post("/bookings/$booking->id/match", $data)->assertSessionHas('error');
        $match = OpenMatch::sole();
        $this->post("/matches/$match->id/join")->assertSessionHas('error');

        $this->actingAs($one)->get('/matches')->assertOk()->assertSee('2 tempat lagi');
        $this->get("/matches/$match->id")->assertOk()->assertDontSee('081111111111');
        $this->post("/matches/$match->id/join")->assertSessionHas('success');
        $this->post("/matches/$match->id/join")->assertSessionHas('error');
        $this->get("/matches/$match->id")->assertSee('081111111111');
        $this->assertStringContainsString('bergabung', $this->message($booking->user));

        $this->actingAs($two)->post("/matches/$match->id/join")->assertSessionHas('success');
        $this->get("/matches/$match->id")->assertDontSee($one->phone);
        $this->actingAs($three)->post("/matches/$match->id/join")->assertSessionHas('error');
        $this->patch("/matches/$match->id/toggle")->assertForbidden();
        $this->actingAs($two)->delete("/matches/$match->id/leave")->assertSessionHas('success');
        $this->actingAs($booking->user)->patch("/matches/$match->id/toggle")->assertSessionHas('success');
        $this->actingAs($three)->post("/matches/$match->id/join")->assertSessionHas('error');
        $this->assertSame(1, $match->players()->count());
    }

    public function test_players_hear_about_cancellation_and_match_disappears(): void
    {
        $booking = $this->confirmedBooking();
        $match = $booking->openMatch()->create(['level' => 'advanced', 'seats' => 3]);
        $player = User::factory()->create();
        $match->players()->attach($player);

        app(BookingService::class)->cancel($booking, $booking->user);
        $this->assertStringContainsString('dibatalkan', $this->message($player));
        $this->actingAs($player)->get('/matches')->assertViewHas('matches', fn ($rows) => $rows->isEmpty());
        $this->get("/matches/$match->id")->assertOk()->assertSee('Berakhir atau dibatalkan');
    }

    public function test_waitlist_is_notified_once_when_slot_reopens(): void
    {
        $booking = $this->confirmedBooking();
        $slot = $booking->schedule;
        $free = Schedule::factory()->create();
        $waiter = User::factory()->create();

        $this->actingAs($booking->user)->post("/schedules/$slot->id/waitlist")->assertSessionHas('error');
        $this->actingAs($waiter)->post("/schedules/$free->id/waitlist")->assertSessionHas('error');
        $url = "/explore/{$booking->court->venue_id}?date=".$slot->date->toDateString();
        $this->get($url)->assertSee('Kabari bila kosong');
        $this->post("/schedules/$slot->id/waitlist")->assertSessionHas('success');
        $this->get($url)->assertSee('Batal menunggu');

        app(BookingService::class)->cancel($booking);
        $this->assertStringContainsString('kosong lagi', $this->message($waiter));
        $this->assertSame(0, $slot->waitingUsers()->count());
    }

    public function test_favorites_filter(): void
    {
        $venue = Schedule::factory()->create()->court->venue;
        $other = Schedule::factory()->create()->court->venue;
        $this->get('/?favorite=1')->assertOk();
        $this->actingAs(User::factory()->create());
        $this->post("/venues/$venue->id/favorite")->assertSessionHas('success', 'Venue disimpan ke favorit.');
        $this->get('/?favorite=1')->assertSee($venue->name)->assertDontSee($other->name);
        $this->post("/venues/$venue->id/favorite")->assertSessionHas('success', 'Venue dihapus dari favorit.');
        $this->actingAs($venue->owner)->post("/venues/$venue->id/favorite")->assertForbidden();
    }

    public function test_notifications_belong_to_their_user(): void
    {
        $booking = $this->confirmedBooking();
        $notice = $booking->user->notifications()->sole();
        $this->actingAs(User::factory()->create())->get("/notifications/$notice->id")->assertNotFound();
        $this->actingAs($booking->user)->get('/notifications')->assertOk()->assertSee('E-ticket sudah siap');
        $this->get("/notifications/$notice->id")->assertRedirect("/bookings/$booking->id");
        $this->assertSame(0, $booking->user->unreadNotifications()->count());
        $this->patch('/notifications')->assertSessionHas('success');
    }
}
