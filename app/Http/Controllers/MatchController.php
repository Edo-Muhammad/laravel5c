<?php

namespace App\Http\Controllers;

use App\Models\Booking;
use App\Models\OpenMatch;
use App\Services\MatchService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class MatchController extends Controller
{
    public const LEVELS = ['beginner', 'intermediate', 'advanced'];

    public function __construct(private MatchService $service) {}

    public function index(Request $request): View
    {
        $user = $request->user();
        $matches = OpenMatch::upcoming()->with(['booking.user', 'booking.court.venue', 'players'])
            ->when($request->boolean('mine'),
                fn ($query) => $query->where(fn ($q) => $q->whereRelation('players', 'users.id', $user->id)->orWhereRelation('booking', 'user_id', $user->id)),
                fn ($query) => $query->where('status', 'open'))
            ->when($request->level, fn ($query, $level) => $query->where('level', $level))
            ->when($request->city, fn ($query, $city) => $query->whereRelation('booking.court.venue', 'city', $city))
            ->orderBy(Booking::select('booking_date')->whereColumn('bookings.id', 'open_matches.booking_id'))
            ->paginate(9)->withQueryString();
        $cities = OpenMatch::upcoming()->with('booking.court.venue')->get()->pluck('booking.court.venue.city')->unique()->sort();

        return view('matches.index', ['matches' => $matches, 'cities' => $cities->combine($cities)]);
    }

    public function show(Request $request, OpenMatch $match): View
    {
        $match->load(['booking.user', 'booking.court.venue', 'players']);
        $isHost = $match->booking->user_id === $request->user()->id;

        return view('matches.show', [
            'match' => $match,
            'isHost' => $isHost,
            'isPlayer' => $match->players->contains($request->user()),
        ]);
    }

    public function store(Request $request, Booking $booking): RedirectResponse
    {
        Gate::authorize('own', $booking);
        $match = $this->service->open($booking, $request->validate([
            'level' => ['required', Rule::in(self::LEVELS)],
            // Padel dimainkan empat orang, termasuk pemesan.
            'seats' => ['required', 'integer', 'between:1,3'],
            'note' => ['nullable', 'string', 'max:255'],
        ]));

        return redirect()->route('matches.show', $match)->with('success', 'Main bareng dibuka.');
    }

    public function join(Request $request, OpenMatch $match): RedirectResponse
    {
        $this->service->join($match, $request->user());

        return back()->with('success', 'Anda bergabung. Hubungi tuan rumah untuk berkoordinasi.');
    }

    public function leave(Request $request, OpenMatch $match): RedirectResponse
    {
        $this->service->leave($match, $request->user());

        return back()->with('success', 'Anda keluar dari main bareng ini.');
    }

    public function toggle(OpenMatch $match): RedirectResponse
    {
        Gate::authorize('own', $match->booking);
        $match->update(['status' => $match->status === 'open' ? 'closed' : 'open']);

        return back()->with('success', $match->status === 'open' ? 'Pendaftaran dibuka lagi.' : 'Pendaftaran ditutup.');
    }
}
