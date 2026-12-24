<?php

namespace App\Console\Commands;

use App\Models\Booking;
use App\Services\BookingService;
use Illuminate\Console\Command;

class SyncBookings extends Command
{
    /** Batas waktu mengunggah bukti bayar, dalam jam. */
    public const PAYMENT_HOURS = 2;

    protected $signature = 'courtside:sync-bookings';

    protected $description = 'Batalkan booking yang tidak dibayar dan selesaikan booking yang sudah dimainkan';

    public function handle(BookingService $service): int
    {
        $cancelled = $completed = 0;

        // Booking yang sudah mengirim bukti tidak pernah dibatalkan otomatis.
        foreach (Booking::with('payment')->where('status', 'pending')->get() as $booking) {
            $expired = $booking->payment?->method === 'cash'
                ? $booking->endsAt()->isPast()
                : $booking->payment?->proof === null && $booking->created_at->lte(now()->subHours(self::PAYMENT_HOURS));
            if ($expired) {
                $service->cancel($booking, reason: 'Batas waktu pembayaran habis');
                $cancelled++;
            }
        }

        $played = Booking::where('status', 'confirmed')->where('booking_date', '<=', today()->toDateString())->get();
        foreach ($played->filter(fn (Booking $booking) => $booking->endsAt()->isPast()) as $booking) {
            $service->complete($booking);
            $completed++;
        }

        $this->info("Dibatalkan: $cancelled, diselesaikan: $completed.");

        return self::SUCCESS;
    }
}
