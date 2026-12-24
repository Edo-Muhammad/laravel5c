<?php

namespace App\Services;

use App\Models\Booking;
use App\Models\Payment;
use App\Models\User;
use App\Support\Format;
use Illuminate\Support\Collection;

/** Data grafik dashboard. Dikelompokkan di PHP agar sama di SQLite dan MySQL. */
class DashboardStats
{
    /** @return Collection<string, float> pendapatan enam bulan terakhir, bulan kosong bernilai 0 */
    public function monthlyRevenue(User $user): Collection
    {
        $start = now()->startOfMonth()->subMonths(5);
        $totals = Payment::visibleTo($user)->received()->where('paid_at', '>=', $start)
            ->get()->groupBy(fn (Payment $payment) => $payment->paid_at->format('Y-m'))
            ->map(fn ($payments) => (float) $payments->sum(fn (Payment $payment) => $payment->netAmount()));

        return collect(range(0, 5))->mapWithKeys(function (int $i) use ($start, $totals) {
            $month = $start->copy()->addMonths($i);

            return [Format::date($month, 'M Y') => $totals->get($month->format('Y-m'), 0.0)];
        });
    }

    /** @return Collection<string, int> jumlah booking per jam mulai */
    public function busiestHours(User $user): Collection
    {
        return $this->playedBookings($user)->countBy('start_time')->sortKeys();
    }

    /** @return Collection<string, int> lima lapangan dengan booking terbanyak */
    public function topCourts(User $user): Collection
    {
        return $this->playedBookings($user)
            ->countBy(fn (Booking $booking) => $booking->court->venue->name.' – '.$booking->court->name)
            ->sortDesc()->take(5);
    }

    private function playedBookings(User $user): Collection
    {
        return $this->cache ??= Booking::visibleTo($user)->with('court.venue')
            ->whereIn('status', ['confirmed', 'completed'])
            ->where('booking_date', '>=', now()->startOfMonth()->subMonths(5)->toDateString())->get();
    }

    private ?Collection $cache = null;
}
