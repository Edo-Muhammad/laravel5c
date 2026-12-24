<?php

namespace Tests\Feature;

use App\Models\Court;
use App\Models\Payment;
use App\Models\Schedule;
use App\Models\User;
use App\Models\Venue;
use App\Services\DashboardStats;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PadelExploreTest extends TestCase
{
    use RefreshDatabase;

    public function test_public_search_without_login(): void
    {
        $indoor = Court::factory()->for(Venue::factory()->state(['name' => 'Padel Satu', 'city' => 'Banjarbaru']))->create(['type' => 'indoor']);
        Court::factory()->for(Venue::factory()->state(['name' => 'Padel Dua', 'city' => 'Martapura']))->create(['type' => 'outdoor']);
        Court::factory()->for(Venue::factory()->state(['name' => 'Padel Tutup', 'status' => 'pending']))->create();
        Schedule::factory()->for($indoor)->create();

        $this->get('/')->assertOk()->assertSee('Padel Satu')->assertSee('Padel Dua')->assertDontSee('Padel Tutup');
        $this->get('/?city=Martapura')->assertDontSee('Padel Satu');
        $this->get('/?type=indoor&date='.today()->addDay()->toDateString())->assertSee('1 slot kosong')->assertDontSee('Padel Dua');
        $this->get('/?date=bukan-tanggal')->assertOk();
    }

    public function test_calendar_shows_free_and_taken_slots(): void
    {
        $free = Schedule::factory()->create();
        Schedule::factory()->for($free->court)->create(['start_time' => '11:00', 'end_time' => '12:00', 'status' => 'booked']);
        $url = "/explore/{$free->court->venue_id}?date=".$free->date->toDateString();

        $this->get($url)->assertOk()->assertSee("schedule_id=$free->id", false)->assertSee('Terisi');
        $link = "/bookings/create?court_id=$free->court_id&date={$free->date->toDateString()}&schedule_id=$free->id";
        $this->get($link)->assertRedirect('/login');
        $this->actingAs(User::factory()->create())->get($link)->assertOk()->assertSee('checked', false);

        $free->court->venue->update(['status' => 'inactive']);
        $this->get($url)->assertNotFound();
    }

    public function test_started_slots_today_are_not_bookable(): void
    {
        $this->travelTo(today()->setTime(10, 30));
        $past = Schedule::factory()->create(['date' => today()]);
        $next = Schedule::factory()->for($past->court)->create(['date' => today(), 'start_time' => '11:00', 'end_time' => '12:00']);
        $this->assertSame([$next->id], Schedule::bookableOn(today())->pluck('id')->all());
        $this->assertFalse($past->isBookable());
    }

    public function test_chart_data_is_scoped_and_fills_empty_months(): void
    {
        $payment = Payment::factory()->create(['status' => 'paid', 'paid_at' => now(), 'amount' => 200000]);
        Payment::factory()->create(['status' => 'paid', 'paid_at' => now(), 'amount' => 999]);
        $owner = $payment->booking->court->venue->owner;
        $revenue = app(DashboardStats::class)->monthlyRevenue($owner);

        $this->assertCount(6, $revenue);
        $this->assertSame(200000.0, $revenue->last());
        $this->assertSame(200000.0, $revenue->sum());
    }

    public function test_dashboard_charts_only_for_managers(): void
    {
        $this->seed(DatabaseSeeder::class);
        $this->actingAs(User::firstWhere('role', 'owner'))->get('/dashboard')->assertSee('Pendapatan 6 bulan terakhir')->assertDontSee('Eunbining Padel');
        $this->actingAs(User::firstWhere('role', 'customer'))->get('/dashboard')->assertOk()->assertDontSee('Pendapatan 6 bulan terakhir');
    }
}
