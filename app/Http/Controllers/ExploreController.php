<?php

namespace App\Http\Controllers;

use App\Models\Facility;
use App\Models\Review;
use App\Models\Venue;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

/** Halaman publik: bisa dibuka tanpa login. */
class ExploreController extends Controller
{
    public function index(Request $request): View
    {
        $date = $this->date($request);
        $free = fn ($query) => $query->bookableOn($date);
        $type = in_array($request->type, ['indoor', 'outdoor'], true) ? $request->type : null;
        $courts = fn ($query) => $query->where('status', 'available')->when($type, fn ($q) => $q->where('type', $type));

        $venues = Venue::where('status', 'active')
            ->when($request->q, fn ($query, $q) => $query->whereAny(['name', 'address'], 'like', "%$q%"))
            ->when($request->city, fn ($query, $city) => $query->where('city', $city))
            ->when($request->boolean('favorite') && $request->user(), fn ($query) => $query->whereIn('id', $request->user()->favorites()->select('venues.id')))
            ->when((int) $request->facility, fn ($query, $id) => $query->whereHas('facilities', fn ($q) => $q->where('facilities.id', $id)))
            ->whereHas('courts', $courts)
            ->with(['facilities', 'photos'])
            ->with(['courts' => fn ($query) => $courts($query)->withCount(['schedules as free_count' => $free])])
            ->orderBy('name')->paginate(9)->withQueryString();

        return view('explore.index', [
            'venues' => $venues,
            'favorites' => $request->user()?->favorites()->pluck('venues.id') ?? collect(),
            'date' => $date,
            'facilities' => Facility::orderBy('name')->pluck('name', 'id'),
            'cities' => Venue::where('status', 'active')->orderBy('city')->pluck('city', 'city'),
        ]);
    }

    public function show(Request $request, Venue $venue): View
    {
        abort_unless($venue->status === 'active', 404);
        $date = $this->date($request);
        $courts = $venue->courts()->where('status', 'available')->orderBy('name')
            ->with(['schedules' => fn ($query) => $query->where('date', $date->toDateString())->orderBy('start_time')])->get();

        return view('explore.show', [
            'venue' => $venue->load(['facilities', 'photos']),
            'date' => $date,
            'courts' => $courts,
            'isFavorite' => (bool) $request->user()?->favorites()->whereKey($venue->id)->exists(),
            'waiting' => $request->user() ? DB::table('waitlists')->where('user_id', $request->user()->id)->pluck('schedule_id') : collect(),
            'hours' => $courts->flatMap->schedules->pluck('start_time')->unique()->sort()->values(),
            'rating' => $venue->averageRating(),
            'reviews' => Review::with('user')->whereHas('booking.court', fn ($q) => $q->where('venue_id', $venue->id))->latest('id')->limit(5)->get(),
        ]);
    }

    /** Tanggal lampau atau tidak valid diganti hari ini. */
    private function date(Request $request): CarbonImmutable
    {
        $date = rescue(fn () => $request->date('date')?->toImmutable()->startOfDay(), report: false);

        return $date && $date->gte(today()) ? $date : CarbonImmutable::today();
    }
}
