<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\Payment;
use App\Models\Schedule;
use App\Models\User;
use App\Models\Venue;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PadelAuthTest extends TestCase
{
    use RefreshDatabase;

    public function test_login_logout_and_rate_limit(): void
    {
        $user = User::factory()->create();
        $this->get('/dashboard')->assertRedirect('/login');
        $this->get('/login')->assertOk();
        $this->post('/login', ['email' => $user->email, 'password' => 'password'])->assertRedirect('/dashboard');
        $this->assertAuthenticatedAs($user);
        $this->post('/logout')->assertRedirect('/login');
        $this->assertGuest();

        for ($i = 0; $i < 5; $i++) {
            $this->post('/login', ['email' => $user->email, 'password' => 'salah'])->assertSessionHasErrors('email');
        }
        $this->post('/login', ['email' => $user->email, 'password' => 'password'])->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_register_cannot_create_admin(): void
    {
        $data = ['name' => 'Budi', 'email' => 'budi@example.test', 'phone' => '081234567890', 'password' => 'rahasia123', 'password_confirmation' => 'rahasia123'];
        $this->get('/register')->assertOk();
        $this->post('/register', [...$data, 'role' => 'admin'])->assertSessionHasErrors('role');
        $this->post('/register', [...$data, 'role' => 'owner'])->assertRedirect('/dashboard');
        $this->assertSame('owner', User::sole()->role);
    }

    public function test_profile_and_password(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user)->get('/profile')->assertOk();
        $this->put('/profile', ['name' => 'Baru', 'email' => $user->email, 'phone' => '081234567890'])->assertSessionHas('success');
        $new = ['password' => 'passwordbaru', 'password_confirmation' => 'passwordbaru'];
        $this->put('/profile/password', ['current_password' => 'salah', ...$new])->assertSessionHasErrors('current_password');
        $this->put('/profile/password', ['current_password' => 'password', ...$new])->assertSessionHas('success');
        $this->assertSame('Baru', $user->fresh()->name);
    }

    public function test_role_routes(): void
    {
        $this->actingAs(User::factory()->create());
        foreach (['/courts', '/schedules', '/venues/create', '/reports', '/users'] as $url) {
            $this->get($url)->assertForbidden();
        }
        $this->actingAs(User::factory()->owner()->create());
        foreach (['/users', '/bookings/create'] as $url) {
            $this->get($url)->assertForbidden();
        }
        foreach (['/dashboard', '/courts', '/schedules', '/venues/create', '/reports'] as $url) {
            $this->get($url)->assertOk();
        }
    }

    public function test_owner_only_reaches_own_venue_data(): void
    {
        $payment = Payment::factory()->create();
        $booking = $payment->booking;
        $venue = $booking->court->venue;
        $other = User::factory()->owner()->create();
        $slot = Schedule::factory()->for($booking->court)->create(['start_time' => '15:00', 'end_time' => '16:00']);

        $this->actingAs($other);
        $this->get("/venues/$venue->id/edit")->assertForbidden();
        $this->delete("/venues/$venue->id")->assertForbidden();
        $this->get("/courts/$booking->court_id/edit")->assertForbidden();
        $this->put("/schedules/$slot->id", ['price' => 1000, 'status' => 'blocked'])->assertForbidden();
        $this->post('/schedules', ['court_id' => $booking->court_id, 'from' => today()->toDateString(), 'to' => today()->toDateString()])->assertSessionHasErrors('court_id');
        $this->post('/courts', ['venue_id' => $venue->id, 'name' => 'X', 'type' => 'indoor', 'price_per_hour' => 5000, 'status' => 'available'])->assertSessionHasErrors('venue_id');
        $this->get("/bookings/$booking->id")->assertForbidden();
        $this->get("/bookings/$booking->id/invoice")->assertForbidden();
        $this->patch("/payments/$payment->id/confirm")->assertForbidden();
        $this->get('/bookings')->assertViewHas('bookings', fn ($rows) => $rows->isEmpty());

        $this->actingAs($venue->owner);
        $this->get("/venues/$venue->id/edit")->assertOk();
        $this->patch("/payments/$payment->id/confirm")->assertSessionHas('success');
    }

    public function test_customer_only_reaches_own_bookings(): void
    {
        $payment = Payment::factory()->create();
        $booking = $payment->booking;
        $this->actingAs(User::factory()->create());
        $this->get("/bookings/$booking->id")->assertForbidden();
        $this->patch("/bookings/$booking->id/cancel")->assertForbidden();
        $this->get("/payments/$payment->id/proof")->assertForbidden();
        $this->post("/payments/$payment->id/proof")->assertForbidden();
        $this->get('/payments')->assertViewHas('payments', fn ($rows) => $rows->isEmpty());

        $this->actingAs($booking->user);
        $this->get("/bookings/$booking->id")->assertOk()->assertDontSee('Setujui');
        $this->patch("/payments/$payment->id/confirm")->assertForbidden();
        $this->patch("/bookings/$booking->id/cancel")->assertSessionHas('success');
    }

    public function test_customer_cannot_book_as_someone_else(): void
    {
        [$me, $other] = User::factory(2)->create();
        $slot = Schedule::factory()->create();
        $this->actingAs($me)->post('/bookings', ['user_id' => $other->id, 'schedule_id' => $slot->id, 'method' => 'qris']);
        $this->assertSame($me->id, Booking::sole()->user_id);
    }

    public function test_only_admin_activates_venue(): void
    {
        $owner = User::factory()->owner()->create();
        $data = ['name' => 'Padel X', 'address' => 'Jl. X', 'city' => 'Banjarbaru', 'open_time' => '08:00', 'close_time' => '20:00'];
        $this->actingAs($owner);
        $this->post('/venues', [...$data, 'status' => 'active'])->assertSessionHasErrors('status');
        $this->post('/venues', [...$data, 'status' => 'pending', 'owner_id' => 999])->assertSessionHasNoErrors();
        $venue = Venue::sole();
        $this->assertSame($owner->id, $venue->owner_id);
        $this->actingAs(User::factory()->create())->get("/venues/$venue->id")->assertForbidden();

        $this->actingAs(User::factory()->admin()->create())->put("/venues/$venue->id", [...$data, 'owner_id' => $owner->id, 'status' => 'active']);
        $this->assertSame('active', $venue->fresh()->status);
    }

    public function test_admin_manages_users_but_not_own_role(): void
    {
        $admin = User::factory()->admin()->create();
        $this->actingAs($admin);
        $this->get('/users')->assertOk();
        $this->get('/users/create')->assertOk();
        $data = ['name' => 'Baru', 'email' => 'baru@example.test', 'role' => 'customer', 'password' => 'rahasia123', 'password_confirmation' => 'rahasia123'];
        $this->post('/users', $data)->assertRedirect('/users');
        $user = User::firstWhere('email', 'baru@example.test');
        $hash = $user->password;
        $this->put("/users/$user->id", ['name' => 'Ganti', 'email' => $user->email, 'role' => 'owner'])->assertRedirect('/users');
        $this->assertSame([$hash, 'owner'], [$user->fresh()->password, $user->fresh()->role]);
        $this->put("/users/$admin->id", ['name' => 'A', 'email' => $admin->email, 'role' => 'customer'])->assertSessionHas('error');
        $this->delete("/users/$admin->id")->assertSessionHas('error');
        $this->delete("/users/$user->id")->assertSessionHas('success');
        $this->delete('/users/'.Booking::factory()->create()->user_id)->assertSessionHas('error');
    }
}
