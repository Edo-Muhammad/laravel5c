<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\Court;
use App\Models\Payment;
use App\Models\Review;
use App\Models\Schedule;
use App\Models\User;
use App\Models\Venue;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PadelCrudTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->actingAs($this->admin = User::factory()->admin()->create());
    }

    public function test_venue_crud_and_validation(): void
    {
        $owner = User::factory()->owner()->create();
        $data = [
            'owner_id' => $owner->id, 'name' => 'Padel Baru', 'address' => 'Jl. Mawar', 'city' => 'Banjarbaru',
            'open_time' => '08:00', 'close_time' => '20:00', 'status' => 'active',
        ];
        $this->get('/venues/create')->assertOk();
        $this->post('/venues', [...$data, 'close_time' => '07:00'])->assertSessionHasErrors('close_time');
        $this->post('/venues', [...$data, 'open_time' => '08:30'])->assertSessionHasErrors('open_time');
        $this->post('/venues', [...$data, 'owner_id' => User::factory()->create()->id])->assertSessionHasErrors('owner_id');

        $this->post('/venues', $data)->assertSessionHasNoErrors();
        $venue = Venue::sole();
        $this->get("/venues/$venue->id/edit")->assertOk()->assertSee('value="08:00"', false);
        $this->put("/venues/$venue->id", [...$data, 'name' => 'Padel Lama'])->assertRedirect("/venues/$venue->id");
        $this->assertSame('Padel Lama', $venue->fresh()->name);
        $this->delete("/venues/$venue->id")->assertRedirect('/venues');
        $this->assertModelMissing($venue);
    }

    public function test_court_name_is_unique_per_venue(): void
    {
        $court = Court::factory()->create(['name' => 'Court A']);
        $data = ['venue_id' => $court->venue_id, 'name' => 'Court A', 'type' => 'indoor', 'price_per_hour' => 100000, 'status' => 'available'];

        $this->get('/courts/create')->assertOk();
        $this->get("/courts/$court->id/edit")->assertOk();
        $this->post('/courts', $data)->assertSessionHasErrors('name');
        $this->put("/courts/$court->id", $data)->assertSessionHasNoErrors();
        $this->post('/courts', [...$data, 'venue_id' => Venue::factory()->create()->id])->assertSessionHasNoErrors();
        $this->assertSame(2, Court::count());
    }

    public function test_records_with_bookings_cannot_be_deleted(): void
    {
        $booking = Booking::factory()->create();
        $this->delete("/venues/{$booking->court->venue_id}")->assertSessionHas('error');
        $this->delete("/courts/$booking->court_id")->assertSessionHas('error');
        $this->delete("/schedules/$booking->schedule_id")->assertSessionHas('error');
        $this->assertModelExists($booking);
    }

    public function test_schedule_generation_and_edit(): void
    {
        $court = Court::factory()->create();
        $range = ['court_id' => $court->id, 'from' => today()->addDay()->toDateString()];
        $this->get('/schedules/create')->assertOk();
        $this->post('/schedules', [...$range, 'to' => today()->addDays(60)->toDateString()])->assertSessionHasErrors('to');
        $this->post('/schedules', [...$range, 'to' => today()->addDays(2)->toDateString()])->assertSessionHasNoErrors();
        $this->assertSame(28, Schedule::count());

        $slot = Schedule::first();
        $this->get("/schedules/$slot->id/edit")->assertOk();
        $this->put("/schedules/$slot->id", ['price' => 99000, 'status' => 'blocked'])->assertSessionHas('success');
        $this->assertSame('blocked', $slot->fresh()->status);

        $slot->update(['status' => 'booked']);
        $this->put("/schedules/$slot->id", ['price' => 1000, 'status' => 'available'])->assertSessionHas('error');
        $this->assertEquals(99000, $slot->fresh()->price);
    }

    public function test_booking_payment_and_review_flow(): void
    {
        Storage::fake('local');
        $slot = Schedule::factory()->create();
        $customer = User::factory()->create();
        $this->get("/bookings/create?court_id=$slot->court_id&date={$slot->date->toDateString()}")->assertOk()->assertSee('10:00–11:00');

        $data = ['user_id' => $customer->id, 'schedule_id' => $slot->id, 'method' => 'transfer'];
        $this->post('/bookings', $data)->assertSessionHasNoErrors();
        $this->post('/bookings', $data)->assertSessionHas('error', 'Slot ini sudah tidak tersedia.');
        $booking = Booking::sole();
        $payment = $booking->payment;

        $this->actingAs($customer);
        $this->post("/payments/$payment->id/proof", ['proof' => UploadedFile::fake()->create('virus.php', 5)])->assertSessionHasErrors('proof');
        $this->post("/payments/$payment->id/proof", ['proof' => UploadedFile::fake()->image('bukti.jpg')])->assertSessionHas('success');
        Storage::disk('local')->assertExists($payment->fresh()->proof);
        $this->get("/payments/$payment->id/proof")->assertOk();

        $this->actingAs($this->admin)->patch("/payments/$payment->id/confirm")->assertSessionHas('success');
        $this->assertSame('confirmed', $booking->fresh()->status);
        $this->actingAs($customer)->post("/bookings/$booking->id/review", ['rating' => 5])->assertSessionHas('error');
        $this->actingAs($this->admin)->patch("/bookings/$booking->id/complete")->assertSessionHas('error');

        $this->travelTo(today()->addDays(2));
        $this->patch("/bookings/$booking->id/complete")->assertSessionHas('success');
        $this->actingAs($customer);
        $this->post("/bookings/$booking->id/review", ['rating' => 6])->assertSessionHasErrors('rating');
        $this->post("/bookings/$booking->id/review", ['rating' => 5, 'comment' => 'Mantap'])->assertSessionHas('success');
        $this->post("/bookings/$booking->id/review", ['rating' => 1])->assertSessionHas('error');
        $this->assertSame(5, Review::sole()->rating);
        $this->get("/bookings/$booking->id")->assertSee('Mantap');
    }

    public function test_rejecting_payment_cancels_booking(): void
    {
        $payment = Payment::factory()->create();
        $this->patch("/payments/$payment->id/reject")->assertSessionHas('success');
        $this->assertSame('cancelled', $payment->booking->fresh()->status);
        $this->assertSame('failed', $payment->fresh()->status);
        $this->assertSame('available', $payment->booking->schedule->fresh()->status);
    }
}
