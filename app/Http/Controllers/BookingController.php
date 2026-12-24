<?php

namespace App\Http\Controllers;

use App\Models\Booking;
use App\Models\Court;
use App\Models\Schedule;
use App\Models\User;
use App\Models\Venue;
use App\Services\BookingService;
use App\Support\Format;
use App\Support\QrCode;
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

        return view('bookings.show', [
            'booking' => $booking->load(['user', 'court.venue', 'payment', 'review']),
            'canReschedule' => $this->service->canReschedule($booking),
            'refundPercent' => $this->service->refundPercent($booking),
        ]);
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
            ? $court->schedules()->bookableOn($date)->orderBy('start_time')->get()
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

    public function ticket(Booking $booking): View|RedirectResponse
    {
        Gate::authorize('view', $booking);
        if ($booking->status !== 'confirmed') {
            return redirect()->route('bookings.show', $booking)->with('error', 'E-ticket tersedia setelah pembayaran disetujui.');
        }

        return view('bookings.ticket', [
            'booking' => $booking->load(['user', 'court.venue']),
            'qr' => QrCode::svg(route('checkin.index', ['code' => $booking->code])),
        ]);
    }

    public function editSchedule(Request $request, Booking $booking): View|RedirectResponse
    {
        Gate::authorize('view', $booking);
        if (! $this->service->canReschedule($booking)) {
            return redirect()->route('bookings.show', $booking)->with('error', 'Booking ini tidak bisa dipindah jadwalnya.');
        }
        $request->validate(['date' => ['nullable', 'date']]);
        $date = $request->date('date') ?? $booking->booking_date;
        $slots = Schedule::with('court')->bookableOn($date)->where('price', $booking->total_price)
            ->whereHas('court', fn ($court) => $court->where('venue_id', $booking->court->venue_id)->where('status', 'available'))
            ->orderBy('start_time')->get();

        return view('bookings.reschedule', compact('booking', 'date', 'slots'));
    }

    public function reschedule(Request $request, Booking $booking): RedirectResponse
    {
        Gate::authorize('view', $booking);
        $data = $request->validate(['schedule_id' => ['required', Rule::exists('schedules', 'id')]]);
        $this->service->reschedule($booking, Schedule::findOrFail($data['schedule_id']));

        return redirect()->route('bookings.show', $booking)->with('success', 'Jadwal berhasil dipindah.');
    }

    public function cancel(Request $request, Booking $booking): RedirectResponse
    {
        Gate::authorize('view', $booking);
        $data = $request->validate(['reason' => ['nullable', 'string', 'max:255']]);
        $this->service->cancel($booking, $request->user(), $data['reason'] ?? null);
        $refund = (float) $booking->payment?->fresh()->refund_amount;

        return back()->with('success', 'Booking dibatalkan.'.($refund > 0 ? ' Refund: '.Format::rupiah($refund).'.' : ''));
    }

    public function complete(Booking $booking): RedirectResponse
    {
        Gate::authorize('manage', $booking);
        $this->service->complete($booking);

        return back()->with('success', 'Booking ditandai selesai.');
    }
}
