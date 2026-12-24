<?php

namespace App\Http\Controllers;

use App\Models\Booking;
use App\Models\Payment;
use App\Models\Venue;
use App\Support\Pdf;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class ReportController extends Controller
{
    public function index(Request $request): View
    {
        return view('reports.index', [
            'venues' => Venue::visibleTo($request->user())->orderBy('name')->pluck('name', 'id'),
        ]);
    }

    public function bookings(Request $request): Response
    {
        [$from, $to, $venue] = $this->period($request);
        $bookings = Booking::visibleTo($request->user())->with(['user', 'court.venue', 'payment'])
            ->whereBetween('booking_date', [$from->toDateString(), $to->toDateString()])
            ->when($venue, fn ($query) => $query->whereHas('court', fn ($court) => $court->where('venue_id', $venue->id)))
            ->orderBy('booking_date')->orderBy('start_time')->get();

        return Pdf::inline('pdf.bookings', compact('bookings', 'from', 'to', 'venue'), 'laporan-booking.pdf', 'landscape');
    }

    public function revenue(Request $request): Response
    {
        [$from, $to, $venue] = $this->period($request);
        $rows = Payment::visibleTo($request->user())->with('booking.court.venue')
            ->received()->whereBetween('paid_at', [$from->startOfDay(), $to->endOfDay()])
            ->get()
            ->groupBy(fn (Payment $payment) => $payment->booking->court->venue->name)
            ->when($venue, fn ($groups) => $groups->only($venue->name))
            ->map(fn ($payments) => ['count' => $payments->count(), 'total' => $payments->sum(fn (Payment $payment) => $payment->netAmount())])
            ->sortByDesc('total');

        return Pdf::inline('pdf.revenue', compact('rows', 'from', 'to', 'venue'), 'laporan-pendapatan.pdf');
    }

    public function invoice(Booking $booking): Response
    {
        Gate::authorize('view', $booking);
        $booking->load(['user', 'court.venue', 'payment']);

        return Pdf::inline('pdf.invoice', compact('booking'), "nota-booking-$booking->id.pdf");
    }

    /** @return array{CarbonImmutable, CarbonImmutable, ?Venue} */
    private function period(Request $request): array
    {
        $request->validate([
            'from' => ['required', 'date'],
            'to' => ['required', 'date', 'after_or_equal:from'],
            'venue_id' => ['nullable', 'integer'],
        ]);
        $venue = $request->venue_id ? Venue::visibleTo($request->user())->findOrFail($request->venue_id) : null;

        return [$request->date('from')->toImmutable(), $request->date('to')->toImmutable(), $venue];
    }
}
