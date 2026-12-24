<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\Court;
use App\Models\Payment;
use App\Models\Schedule;
use App\Models\User;
use App\Services\BookingService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PadelReportSchedulerTest extends TestCase
{
    use RefreshDatabase;

    public function test_pdf_reports_and_invoice(): void
    {
        $payment = Payment::factory()->create(['status' => 'paid', 'paid_at' => now()]);
        $owner = $payment->booking->court->venue->owner;
        $query = http_build_query(['from' => today()->toDateString(), 'to' => today()->addDays(7)->toDateString()]);

        $this->actingAs($owner);
        foreach (["/reports/bookings?$query", "/reports/revenue?$query", "/bookings/$payment->booking_id/invoice"] as $url) {
            $response = $this->get($url)->assertOk()->assertHeader('Content-Type', 'application/pdf');
            $this->assertStringStartsWith('%PDF-', $response->getContent());
        }
        $this->get('/reports/bookings')->assertSessionHasErrors('from');

        // Owner lain tidak bisa meminta laporan venue ini.
        $venueId = $payment->booking->court->venue_id;
        $this->actingAs(User::factory()->owner()->create())->get("/reports/revenue?$query&venue_id=$venueId")->assertNotFound();
    }

    public function test_sync_cancels_unpaid_and_completes_played(): void
    {
        $service = app(BookingService::class);
        $book = fn (string $method, int $days = 1) => $service->create(User::factory()->create(),
            Schedule::factory()->create(['date' => today()->addDays($days)]), $method);

        $unpaid = $book('transfer', 5);
        $withProof = $book('transfer', 5);
        $withProof->payment->update(['proof' => 'payment-proofs/x.jpg']);
        $cash = $book('cash', 5);
        $played = $book('qris');
        $service->confirmPayment($played->payment);

        $this->artisan('courtside:sync-bookings')->assertSuccessful();
        $this->assertSame('pending', $unpaid->fresh()->status);

        $this->travelTo(today()->addDays(2));
        $this->artisan('courtside:sync-bookings')->expectsOutput('Dibatalkan: 1, diselesaikan: 1.');
        $this->assertSame('cancelled', $unpaid->fresh()->status);
        $this->assertSame('available', $unpaid->schedule->fresh()->status);
        $this->assertSame('pending', $withProof->fresh()->status);
        $this->assertSame('pending', $cash->fresh()->status);
        $this->assertSame('completed', $played->fresh()->status);
    }

    public function test_daily_generation_skips_inactive_courts(): void
    {
        $court = Court::factory()->create();
        Court::factory()->create(['status' => 'maintenance']);
        $this->artisan('courtside:generate-schedules', ['--days' => 1])->expectsOutput('Slot baru: 28.');
        $this->assertSame(28, $court->schedules()->count());
        $this->assertSame(0, Booking::count());
    }
}
