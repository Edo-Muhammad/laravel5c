<?php

namespace App\Http\Controllers;

use App\Models\Booking;
use App\Models\Court;
use App\Models\Payment;
use App\Models\Venue;
use App\Services\DashboardStats;
use App\Support\Format;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(Request $request, DashboardStats $charts): View
    {
        $user = $request->user();
        $paidThisMonth = Payment::visibleTo($user)->received()->where('paid_at', '>=', now()->startOfMonth())
            ->get()->sum(fn (Payment $payment) => $payment->netAmount());
        $waiting = Payment::visibleTo($user)->where('status', 'pending')->count();

        $stats = $user->isCustomer() ? [
            ['Total booking', $user->bookings()->count(), 'bi-calendar-check', 'primary'],
            ['Sudah dimainkan', $user->bookings()->where('status', 'completed')->count(), 'bi-trophy', 'success'],
            ['Menunggu pembayaran', $waiting, 'bi-hourglass-split', 'warning'],
            ['Pengeluaran bulan ini', Format::rupiah($paidThisMonth), 'bi-wallet2', 'info'],
        ] : [
            ['Venue aktif', Venue::visibleTo($user)->where('status', 'active')->count(), 'bi-building', 'primary'],
            ['Lapangan tersedia', Court::visibleTo($user)->where('status', 'available')->count(), 'bi-grid-1x2', 'info'],
            ['Menunggu verifikasi', $waiting, 'bi-hourglass-split', 'warning'],
            ['Pendapatan bulan ini', Format::rupiah($paidThisMonth), 'bi-cash-stack', 'success'],
        ];

        $upcoming = Booking::visibleTo($user)->with(['user', 'court.venue'])
            ->whereIn('status', ['pending', 'confirmed'])
            ->where('booking_date', '>=', today()->toDateString())
            ->orderBy('booking_date')->orderBy('start_time')
            ->limit(8)->get();

        return view('dashboard', [
            'stats' => $stats,
            'upcoming' => $upcoming,
            'charts' => $user->isCustomer() ? null : [
                'revenue' => $charts->monthlyRevenue($user),
                'hours' => $charts->busiestHours($user),
                'courts' => $charts->topCourts($user),
            ],
        ]);
    }
}
