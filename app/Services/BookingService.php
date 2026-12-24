<?php

namespace App\Services;

use App\Exceptions\BookingException;
use App\Models\Booking;
use App\Models\Payment;
use App\Models\Schedule;
use App\Models\User;
use App\Notifications\CourtsideNotice;
use App\Support\Format;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;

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
            $booking->payment()->create([
                'method' => $method,
                'amount' => $slot->price,
                'commission_rate' => config('courtside.commission_percent'),
            ]);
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
            $payment->booking->user->notify(new CourtsideNotice("Pembayaran booking #$payment->booking_id disetujui. E-ticket sudah siap.", "/bookings/$payment->booking_id"));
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
            $this->cancel($payment->booking, reason: 'Pembayaran ditolak');
        });
    }

    /**
     * Pembatalan oleh customer mengikuti kebijakan refund; oleh pengelola atau sistem dikembalikan penuh.
     */
    public function cancel(Booking $booking, ?User $by = null, ?string $reason = null): void
    {
        DB::transaction(function () use ($booking, $by, $reason) {
            $booking = Booking::with(['payment', 'schedule'])->lockForUpdate()->findOrFail($booking->id);
            if (! in_array($booking->status, ['pending', 'confirmed'], true)) {
                throw new BookingException('Booking yang sudah selesai atau batal tidak bisa dibatalkan.');
            }
            $byCustomer = $by?->isCustomer() ?? false;
            if ($byCustomer && $booking->startsAt()->isPast()) {
                throw new BookingException('Booking yang sudah dimulai tidak bisa dibatalkan.');
            }
            $booking->update(['status' => 'cancelled', 'cancelled_at' => now(), 'cancel_reason' => $reason]);
            if ($booking->payment?->status === 'paid') {
                $refund = $byCustomer ? $this->refundAmount($booking) : (float) $booking->payment->amount;
                $booking->payment->update(['refund_amount' => $refund, 'status' => $refund > 0 ? 'refunded' : 'paid']);
            } else {
                $booking->payment?->update(['status' => 'failed']);
            }
            if ($by?->id !== $booking->user_id) {
                $booking->user->notify(new CourtsideNotice("Booking #$booking->id dibatalkan".($reason ? ": $reason." : '.'), "/bookings/$booking->id"));
            }
            $this->notifyPlayers($booking, 'dibatalkan karena booking lapangannya batal');
            $this->releaseSlot($booking->schedule);
        });
    }

    /** Persentase refund bila customer membatalkan sekarang. */
    public function refundPercent(Booking $booking): int
    {
        foreach (config('courtside.refund_policy') as $hours => $percent) {
            if (now()->addHours($hours)->lte($booking->startsAt())) {
                return $percent;
            }
        }

        return 0;
    }

    public function refundAmount(Booking $booking): float
    {
        return $booking->payment?->status === 'paid'
            ? round((float) $booking->payment->amount * $this->refundPercent($booking) / 100)
            : 0;
    }

    public function canReschedule(Booking $booking): bool
    {
        return in_array($booking->status, ['pending', 'confirmed'], true)
            && $booking->rescheduled_at === null
            && now()->addHours(config('courtside.reschedule_hours'))->lte($booking->startsAt());
    }

    public function reschedule(Booking $booking, Schedule $target): void
    {
        DB::transaction(function () use ($booking, $target) {
            $booking = Booking::with(['court', 'schedule'])->lockForUpdate()->findOrFail($booking->id);
            $slot = Schedule::with('court.venue')->lockForUpdate()->findOrFail($target->id);
            if (! $this->canReschedule($booking)) {
                throw new BookingException('Booking ini tidak bisa dipindah jadwalnya.');
            }
            if ($slot->court->venue_id !== $booking->court->venue_id || (float) $slot->price !== (float) $booking->total_price) {
                throw new BookingException('Pilih slot dengan harga yang sama di venue yang sama.');
            }
            $this->ensureBookable($slot);

            $old = $booking->schedule;
            $slot->update(['status' => 'booked']);
            $booking->update([
                'schedule_id' => $slot->id,
                'court_id' => $slot->court_id,
                'booking_date' => $slot->date,
                'start_time' => $slot->start_time,
                'end_time' => $slot->end_time,
                'rescheduled_at' => now(),
            ]);
            $this->notifyPlayers($booking, 'pindah ke '.Format::date($booking->booking_date, 'd M Y').' '.$booking->start_time);
            $this->releaseSlot($old);
        });
    }

    public function checkIn(Booking $booking): void
    {
        if ($booking->status !== 'confirmed' || $booking->checked_in_at) {
            throw new BookingException('Tiket ini belum terkonfirmasi atau sudah dipakai.');
        }
        $opens = $booking->startsAt()->subMinutes(config('courtside.checkin_minutes'));
        if (now()->lt($opens) || $booking->endsAt()->isPast()) {
            throw new BookingException('Check-in hanya bisa mulai '.$opens->format('d-m-Y H:i').' sampai jam main selesai.');
        }
        $booking->update(['checked_in_at' => now()]);
    }

    private function notifyPlayers(Booking $booking, string $change): void
    {
        if ($match = $booking->openMatch) {
            Notification::send($match->players, new CourtsideNotice("Main bareng yang Anda ikuti $change.", "/matches/$match->id"));
        }
    }

    private function releaseSlot(Schedule $slot): void
    {
        $slot->update(['status' => 'available']);
        if ($slot->startsAt()->isPast()) {
            return;
        }
        // Siapa cepat dia dapat: semua yang menunggu diberi tahu, lalu daftarnya dikosongkan.
        $venue = $slot->court->venue;
        $when = Format::date($slot->date, 'd M Y').' '.$slot->start_time;
        Notification::send($slot->waitingUsers, new CourtsideNotice(
            "Slot $venue->name {$slot->court->name}, $when kosong lagi.",
            "/explore/$venue->id?date=".$slot->date->toDateString(),
        ));
        $slot->waitingUsers()->detach();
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
