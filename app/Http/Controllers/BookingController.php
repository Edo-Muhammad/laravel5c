<?php

namespace App\Http\Controllers;

use App\Models\Booking;
use App\Models\Court;
use App\Models\Schedule;
use App\Models\User;
use App\Models\Venue;
use App\Services\BookingService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class BookingController extends Controller
{
    public function __construct(private BookingService $service) {}

    public function index(Request $request): View
    {
        $bookings = Booking::visibleTo($request->user())->with(['user', 'court.venue', 'payment'])
            ->when($request->q, fn ($query, $q) => $query->whereHas('user', fn ($user) => $user->where('name', 'like', "%$q%")))
            ->when($request->venue_id, fn ($query, $id) => $query->whereHas('court', fn ($court) => $court->where('venue_id', $id)))
            ->when($request->status, fn ($query, $status) => $query->where('status', $status))
            ->orderByDesc('booking_date')->orderByDesc('start_time')->paginate(10)->withQueryString();
        $venues = Venue::visibleTo($request->user())->orderBy('name')->pluck('name', 'id');

        return view('bookings.index', compact('bookings', 'venues'));
    }

    public function show(Booking $booking): View
    {
        Gate::authorize('view', $booking);

        return view('bookings.show', ['booking' => $booking->load(['user', 'court.venue', 'payment', 'review'])]);
    }

    public function create(Request $request): View
    {
        $request->validate(['court_id' => ['nullable', 'integer'], 'date' => ['nullable', 'date']]);
        $courts = Court::with('venue')->where('status', 'available')
            ->whereHas('venue', fn ($venue) => $venue->where('status', 'active'))
            ->orderBy('venue_id')->orderBy('name')->get();
        $court = $courts->firstWhere('id', (int) $request->court_id);
        $date = $request->date('date') ?? today();
        $slots = $court
            ? $court->schedules()->where('date', $date->toDateString())->where('status', 'available')
                ->orderBy('start_time')->get()->reject(fn (Schedule $slot) => $slot->startsAt()->isPast())
            : collect();

        return view('bookings.create', [
            'courts' => $courts->mapWithKeys(fn ($c) => [$c->id => $c->venue->name.' – '.$c->name]),
            'court' => $court,
            'date' => $date,
            'slots' => $slots,
            'customers' => $request->user()->isCustomer() ? null : User::where('role', 'customer')->orderBy('name')->pluck('name', 'id'),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        // Customer selalu memesan untuk dirinya sendiri.
        if ($request->user()->isCustomer()) {
            $request->merge(['user_id' => $request->user()->id]);
        }
        $data = $request->validate([
            'user_id' => ['required', Rule::exists('users', 'id')->where('role', 'customer')],
            'schedule_id' => ['required', Rule::exists('schedules', 'id')],
            'method' => ['required', Rule::in(['transfer', 'e_wallet', 'qris', 'cash'])],
        ]);
        $booking = $this->service->create(User::findOrFail($data['user_id']), Schedule::findOrFail($data['schedule_id']), $data['method']);

        return redirect()->route('bookings.show', $booking)->with('success', 'Booking dibuat. Lanjutkan dengan pembayaran.');
    }

    public function cancel(Booking $booking): RedirectResponse
    {
        Gate::authorize('view', $booking);
        $this->service->cancel($booking);

        return back()->with('success', 'Booking dibatalkan dan slot dibuka kembali.');
    }

    public function complete(Booking $booking): RedirectResponse
    {
        Gate::authorize('manage', $booking);
        $this->service->complete($booking);

        return back()->with('success', 'Booking ditandai selesai.');
    }
}
