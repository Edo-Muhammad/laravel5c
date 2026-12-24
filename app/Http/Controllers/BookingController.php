<?php

namespace App\Http\Controllers;

use App\Models\Booking;
use App\Models\Venue;
use Illuminate\Http\Request;
use Illuminate\View\View;

class BookingController extends Controller
{
    public function index(Request $request): View
    {
        $bookings = Booking::with(['user', 'court.venue', 'payment'])
            ->when($request->q, fn ($query, $q) => $query->whereHas('user', fn ($user) => $user->where('name', 'like', "%$q%")))
            ->when($request->venue_id, fn ($query, $id) => $query->whereHas('court', fn ($court) => $court->where('venue_id', $id)))
            ->when($request->status, fn ($query, $status) => $query->where('status', $status))
            ->orderByDesc('booking_date')->orderByDesc('start_time')->paginate(10)->withQueryString();
        $venues = Venue::orderBy('name')->pluck('name', 'id');

        return view('bookings.index', compact('bookings', 'venues'));
    }

    public function show(Booking $booking): View
    {
        return view('bookings.show', ['booking' => $booking->load(['user', 'court.venue', 'payment', 'review'])]);
    }
}
