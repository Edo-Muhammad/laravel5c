<?php

namespace Database\Seeders;

use App\Models\Booking;
use App\Models\Court;
use App\Models\Facility;
use App\Models\Payout;
use App\Models\Schedule;
use App\Models\User;
use App\Models\Venue;
use App\Services\BookingService;
use App\Services\MatchService;
use App\Services\ScheduleGenerator;
use Illuminate\Database\Seeder;

/** Data awal sesuai bagian 6 dokumen P01, ditambah riwayat enam bulan. */
class PadelSeeder extends Seeder
{
    public function run(ScheduleGenerator $generator, BookingService $bookings, MatchService $matches): void
    {
        $user = fn (string $name, string $email, string $role, string $phone) => User::factory()->create([
            'name' => $name, 'email' => $email.'@padelcourtside.test', 'role' => $role, 'phone' => $phone,
        ]);

        $user('Admin Courtside', 'admin', 'admin', '081200000001');
        $yeori = $user('Owner Padel Yeori', 'yeori', 'owner', '081200000002');
        $eunbining = $user('Owner Eunbining', 'eunbining', 'owner', '081200000003');
        $customers = collect([
            $user('Customer Contoh', 'customer', 'customer', '081200000004'),
            $user('Raka Pratama', 'raka', 'customer', '081200000005'),
            $user('Sinta Lestari', 'sinta', 'customer', '081200000006'),
        ]);

        $venue1 = Venue::create([
            'owner_id' => $yeori->id, 'name' => 'Padel Yeori', 'address' => 'Jl. Panglima Batur No. 10',
            'city' => 'Banjarbaru', 'latitude' => -3.4425, 'longitude' => 114.8325,
            'open_time' => '08:00', 'close_time' => '22:00', 'status' => 'active',
        ]);
        $venue2 = Venue::create([
            'owner_id' => $eunbining->id, 'name' => 'Eunbining Padel', 'address' => 'Jl. A. Yani Km. 7',
            'city' => 'Banjarmasin', 'latitude' => -3.3470, 'longitude' => 114.6230,
            'open_time' => '07:00', 'close_time' => '21:00', 'status' => 'active',
        ]);

        $courts = collect([
            $venue1->courts()->create(['name' => 'Court A', 'type' => 'indoor', 'price_per_hour' => 180000, 'status' => 'available']),
            $venue1->courts()->create(['name' => 'Court B', 'type' => 'indoor', 'price_per_hour' => 160000, 'status' => 'available']),
            $venue2->courts()->create(['name' => 'Court 1', 'type' => 'outdoor', 'price_per_hour' => 120000, 'status' => 'available']),
        ]);

        $facility = fn (string $name, string $icon) => Facility::create(compact('name', 'icon'))->id;
        $parking = $facility('Parkir luas', 'bi-p-square');
        $shower = $facility('Shower', 'bi-droplet');
        $canteen = $facility('Kantin', 'bi-cup-hot');
        $rental = $facility('Sewa raket', 'bi-bag');
        $prayer = $facility('Mushola', 'bi-moon-stars');
        $venue1->facilities()->attach([$parking, $shower, $canteen, $rental]);
        $venue2->facilities()->attach([$parking, $canteen, $prayer]);
        $venue1->pricingRules()->create(['name' => 'Jam sibuk malam', 'days' => 'weekday', 'start_time' => '18:00', 'end_time' => '22:00', 'percent' => 25]);
        $venue1->pricingRules()->create(['name' => 'Akhir pekan', 'days' => 'weekend', 'start_time' => '08:00', 'end_time' => '22:00', 'percent' => 20]);
        $venue2->pricingRules()->create(['name' => 'Diskon siang', 'days' => 'weekday', 'start_time' => '11:00', 'end_time' => '15:00', 'percent' => -20]);

        $this->seedHistory($courts, $customers);

        Payout::create([
            'owner_id' => $yeori->id, 'amount' => 500000, 'bank_name' => 'Bank Contoh', 'account_number' => '0000000001',
            'account_name' => 'Owner Padel Yeori', 'status' => 'transferred', 'processed_at' => now()->subDays(10),
        ]);

        foreach ($courts as $court) {
            $generator->generate($court, today(), today()->addDays(7));
        }

        // Dua booking mendatang: satu menunggu verifikasi, satu terkonfirmasi.
        $slot = fn (Court $court, int $days, string $time) => $court->schedules()
            ->where('date', today()->addDays($days)->toDateString())->where('start_time', $time)->first();
        $bookings->create($customers[0], $slot($courts[0], 1, '19:00:00'), 'transfer');
        $confirmed = $bookings->create($customers[1], $slot($courts[2], 2, '16:00:00'), 'qris');
        $bookings->confirmPayment($confirmed->payment);
        $matches->open($confirmed->fresh(), ['level' => 'beginner', 'seats' => 3, 'note' => 'Santai saja, raket bisa pinjam.']);
        $customers[0]->favorites()->attach($venue1);
    }

    private function seedHistory($courts, $customers): void
    {
        $comments = ['Lapangannya bersih dan pencahayaan bagus.', 'Pelayanan ramah, pasti main lagi.', 'Lantai agak licin setelah hujan.', 'Parkir luas dan mudah dicari.'];
        $n = 0;
        for ($month = 5; $month >= 0; $month--) {
            for ($i = 0; $i < 8 - $month; $i++, $n++) {
                $date = today()->startOfMonth()->subMonths($month)->addDays($i * 3);
                if ($date->gte(today())) {
                    continue;
                }
                $court = $courts[$n % 3];
                $hour = 16 + $n % 4;
                $slot = Schedule::create([
                    'court_id' => $court->id, 'date' => $date, 'start_time' => "$hour:00", 'end_time' => ($hour + 1).':00',
                    'price' => $court->price_per_hour, 'status' => 'booked',
                ]);
                $booking = Booking::create([
                    'user_id' => $customers[$n % $customers->count()]->id, 'court_id' => $court->id, 'schedule_id' => $slot->id,
                    'booking_date' => $date, 'start_time' => $slot->start_time, 'end_time' => $slot->end_time,
                    'total_price' => $slot->price, 'status' => 'completed',
                ]);
                $booking->payment()->create([
                    'method' => ['transfer', 'qris', 'e_wallet', 'cash'][$n % 4], 'amount' => $slot->price,
                    'status' => 'paid', 'paid_at' => $date->setTime(9, 0),
                ]);
                if ($n % 4 !== 3) {
                    $booking->review()->create([
                        'user_id' => $booking->user_id, 'rating' => [5, 4, 5, 3, 4][$n % 5], 'comment' => $comments[$n % 4],
                    ]);
                }
            }
        }
    }
}
