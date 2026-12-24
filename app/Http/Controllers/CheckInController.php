<?php

namespace App\Http\Controllers;

use App\Models\Booking;
use App\Services\BookingService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\View\View;

class CheckInController extends Controller
{
    /** Dibuka manual atau dari hasil pindai QR (?code=...). */
    public function index(Request $request): View
    {
        $code = Str::upper(trim((string) $request->query('code')));
        // Tiket venue lain dianggap tidak ditemukan.
        $booking = $code === '' ? null : Booking::visibleTo($request->user())
            ->with(['user', 'court.venue', 'payment'])->firstWhere('code', $code);

        return view('checkin.index', compact('code', 'booking'));
    }

    public function store(Booking $booking, BookingService $service): RedirectResponse
    {
        Gate::authorize('manage', $booking);
        $service->checkIn($booking);

        return back()->with('success', 'Check-in berhasil. Selamat bermain!');
    }
}
