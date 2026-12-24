<?php

namespace App\Services;

use App\Exceptions\BookingException;
use App\Models\Booking;
use App\Models\Payment;
use App\Models\Schedule;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * Satu-satunya tempat yang mengubah status booking, slot, dan pembayaran,
 * sehingga ketiganya selalu konsisten.
 */
class BookingService
{
    public function create(User $customer, Schedule $schedule, string $method): Booking
    {
        return DB::transaction(function () use ($customer, $schedule, $method) {
            // Kunci baris slot agar dua orang tidak memesan slot yang sama bersamaan.
            $slot = Schedule::with('court.venue')->lockForUpdate()->findOrFail($schedule->id);
            $this->ensureBookable($slot);

            $booking = Booking::create([
                'user_id' => $customer->id,
                'court_id' => $slot->court_id,
                'schedule_id' => $slot->id,
                'booking_date' => $slot->date,
                'start_time' => $slot->start_time,
                'end_time' => $slot->end_time,
                'total_price' => $slot->price,
            ]);
            $booking->payment()->create(['method' => $method, 'amount' => $slot->price]);
            $slot->update(['status' => 'booked']);

            return $booking;
        });
    }

    public function confirmPayment(Payment $payment): void
    {
        DB::transaction(function () use ($payment) {
            $payment = Payment::with('booking')->lockForUpdate()->findOrFail($payment->id);
            if ($payment->status !== 'pending' || $payment->booking->status !== 'pending') {
                throw new BookingException('Hanya pembayaran yang menunggu verifikasi yang bisa disetujui.');
            }
            $payment->update(['status' => 'paid', 'paid_at' => now()]);
            $payment->booking->update(['status' => 'confirmed']);
        });
    }

    /** Pembayaran ditolak: booking batal dan slot dibuka lagi. */
    public function rejectPayment(Payment $payment): void
    {
        DB::transaction(function () use ($payment) {
            $payment = Payment::with('booking')->lockForUpdate()->findOrFail($payment->id);
            if ($payment->status !== 'pending') {
                throw new BookingException('Hanya pembayaran yang menunggu verifikasi yang bisa ditolak.');
            }
            $this->cancel($payment->booking);
        });
    }

    public function cancel(Booking $booking): void
    {
        DB::transaction(function () use ($booking) {
            $booking = Booking::with(['payment', 'schedule'])->lockForUpdate()->findOrFail($booking->id);
            if (! in_array($booking->status, ['pending', 'confirmed'], true)) {
                throw new BookingException('Booking yang sudah selesai atau batal tidak bisa dibatalkan.');
            }
            $booking->update(['status' => 'cancelled']);
            $booking->payment?->update([
                'status' => $booking->payment->status === 'paid' ? 'refunded' : 'failed',
            ]);
            $booking->schedule->update(['status' => 'available']);
        });
    }

    public function complete(Booking $booking): void
    {
        if ($booking->status !== 'confirmed') {
            throw new BookingException('Hanya booking terkonfirmasi yang bisa diselesaikan.');
        }
        if ($booking->endsAt()->isFuture()) {
            throw new BookingException('Booking belum selesai dimainkan.');
        }
        $booking->update(['status' => 'completed']);
    }

    protected function ensureBookable(Schedule $slot): void
    {
        if ($slot->status !== 'available') {
            throw new BookingException('Slot ini sudah tidak tersedia.');
        }
        if ($slot->court->status !== 'available' || $slot->court->venue->status !== 'active') {
            throw new BookingException('Lapangan atau venue sedang tidak menerima pemesanan.');
        }
        if ($slot->startsAt()->isPast()) {
            throw new BookingException('Jam main slot ini sudah lewat.');
        }
    }
}
