<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\User;
use App\Models\Venue;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PadelUiTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
        $this->actingAs(User::firstWhere('role', 'admin'));
    }

    public function test_every_page_renders(): void
    {
        $this->get('/')->assertRedirect('/dashboard');
        foreach (['dashboard', 'venues', 'courts', 'schedules', 'bookings', 'payments', 'reviews'] as $page) {
            $this->get("/$page")->assertOk()->assertSee('Padel Courtside');
        }
        $this->get(route('venues.show', Venue::first()))->assertOk()->assertSee('Court A');
        $this->get(route('bookings.show', Booking::first()))->assertOk()->assertSee('Lunas');
    }

    public function test_filters_narrow_results(): void
    {
        $this->get('/venues?q=Yeori')->assertSee('Panglima Batur')->assertDontSee('A. Yani');
        $this->get('/courts?type=outdoor')->assertSee('Court 1')->assertDontSee('Court A');
        $this->get('/bookings?status=pending')->assertViewHas('bookings', fn ($rows) => $rows->total() === 1);
        $this->get('/reviews?rating=3')->assertViewHas('reviews', fn ($rows) => $rows->every(fn ($r) => $r->rating === 3));
        $this->get('/schedules?date='.today()->addDay()->toDateString())
            ->assertViewHas('schedules', fn ($rows) => $rows->total() === 42);
        $this->get('/venues?q=tidak-ada')->assertSee('Belum ada data yang cocok.');
    }
}
