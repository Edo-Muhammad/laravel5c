<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\Court;
use App\Models\Payment;
use App\Models\Payout;
use App\Models\Schedule;
use App\Models\User;
use App\Models\Venue;
use App\Services\BookingService;
use App\Services\OwnerFinance;
use App\Support\Csv;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PadelFinanceTest extends TestCase
{
    use RefreshDatabase;

    private const BANK = ['bank_name' => 'Bank Contoh', 'account_number' => '1234567890', 'account_name' => 'Pemilik'];

    private User $owner;

    protected function setUp(): void
    {
        parent::setUp();
        $this->owner = User::factory()->owner()->create();
    }

    private function payment(string $bookingStatus, array $state): Payment
    {
        $schedule = Schedule::factory()->for(Court::factory()->for(Venue::factory()->state(['owner_id' => $this->owner->id])));

        return Payment::factory()->for(Booking::factory()->for($schedule)->state(['status' => $bookingStatus]))
            ->create(['status' => 'paid', 'paid_at' => now(), 'commission_rate' => 10, ...$state]);
    }

    public function test_balance_counts_commission_cash_and_partial_refund(): void
    {
        $this->payment('completed', ['amount' => 200000]);                       // +180.000
        $this->payment('completed', ['amount' => 100000, 'method' => 'cash']);   // -10.000 (komisi saja)
        $this->payment('cancelled', ['amount' => 100000, 'refund_amount' => 50000, 'status' => 'refunded']); // +45.000
        $this->payment('confirmed', ['amount' => 999000]);                       // belum dimainkan
        Payment::factory()->create(['status' => 'paid', 'paid_at' => now()]);    // owner lain

        $summary = app(OwnerFinance::class)->summary($this->owner);
        $this->assertSame([350000.0, 35000.0, 100000.0, 215000.0], [$summary['income'], $summary['commission'], $summary['cash'], $summary['available']]);
    }

    public function test_payout_request_and_processing(): void
    {
        $this->payment('completed', ['amount' => 200000]);
        $admin = User::factory()->admin()->create();
        $this->actingAs($this->owner)->get('/finance')->assertOk()->assertSee('Rp 180.000');
        $this->post('/finance/payouts', ['amount' => 10000, ...self::BANK])->assertSessionHasErrors('amount');
        $this->post('/finance/payouts', ['amount' => 180001, ...self::BANK])->assertSessionHas('error');
        $this->post('/finance/payouts', ['amount' => 100000, ...self::BANK])->assertSessionHas('success');
        // Permintaan yang belum diproses sudah mengurangi saldo.
        $this->post('/finance/payouts', ['amount' => 100000, ...self::BANK])->assertSessionHas('error');

        $payout = Payout::sole();
        $this->patch("/finance/payouts/$payout->id", ['status' => 'transferred'])->assertForbidden();
        $this->actingAs($admin)->get('/finance')->assertOk()->assertSee($this->owner->name);
        $this->post('/finance/payouts', ['amount' => 100000, ...self::BANK])->assertForbidden();
        $this->patch("/finance/payouts/$payout->id", ['status' => 'rejected'])->assertSessionHasErrors('note');
        $this->patch("/finance/payouts/$payout->id", ['status' => 'rejected', 'note' => 'Rekening salah'])->assertSessionHas('success');
        $this->patch("/finance/payouts/$payout->id", ['status' => 'transferred'])->assertSessionHas('error');
        $this->assertSame(180000.0, app(OwnerFinance::class)->summary($this->owner)['available']);
    }

    public function test_commission_rate_is_fixed_when_booking_is_made(): void
    {
        config(['courtside.commission_percent' => 15]);
        $booking = app(BookingService::class)->create(User::factory()->create(), Schedule::factory()->create(['price' => 100000]), 'qris');
        config(['courtside.commission_percent' => 5]);
        $this->assertSame(15000.0, $booking->payment->fresh()->commission());
    }

    public function test_csv_export_is_scoped_and_safe(): void
    {
        $payment = $this->payment('completed', ['amount' => 150000]);
        $payment->booking->user->update(['name' => '=HYPERLINK("x")']);
        $other = Payment::factory()->create();
        $query = 'from='.today()->toDateString().'&to='.today()->addDays(3)->toDateString();

        $csv = $this->actingAs($this->owner)->get("/exports/bookings?$query")->assertOk()->streamedContent();
        $this->assertStringStartsWith("\xEF\xBB\xBFNo,Kode", $csv);
        $this->assertStringContainsString("'=HYPERLINK", $csv);
        $this->assertStringContainsString($payment->booking->code, $csv);
        $this->assertStringNotContainsString($other->booking->code, $csv);
        $this->get('/exports/payouts')->assertOk();
        $this->assertSame(-5, Csv::safe(-5));

        $this->actingAs($payment->booking->user)->get("/exports/bookings?$query")->assertForbidden();
        $this->get('/finance')->assertForbidden();
    }
}
