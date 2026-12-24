<?php

namespace App\Http\Controllers;

use App\Models\Booking;
use App\Models\Court;
use App\Models\Payment;
use App\Models\Venue;
use App\Support\Format;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(): View
    {
        $stats = [
            ['Venue aktif', Venue::where('status', 'active')->count(), 'bi-building', 'primary'],
            ['Lapangan tersedia', Court::where('status', 'available')->count(), 'bi-grid-1x2', 'info'],
            ['Menunggu verifikasi', Payment::where('status', 'pending')->count(), 'bi-hourglass-split', 'warning'],
            ['Pendapatan bulan ini', Format::rupiah(Payment::where('status', 'paid')->where('paid_at', '>=', now()->startOfMonth())->sum('amount')), 'bi-cash-stack', 'success'],
        ];

        $upcoming = Booking::with(['user', 'court.venue'])
            ->whereIn('status', ['pending', 'confirmed'])
            ->where('booking_date', '>=', today()->toDateString())
            ->orderBy('booking_date')->orderBy('start_time')
            ->limit(8)->get();

        return view('dashboard', compact('stats', 'upcoming'));
    }
}
