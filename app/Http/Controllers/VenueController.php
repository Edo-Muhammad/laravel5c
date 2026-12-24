<?php

namespace App\Http\Controllers;

use App\Models\Venue;
use Illuminate\Http\Request;
use Illuminate\View\View;

class VenueController extends Controller
{
    public function index(Request $request): View
    {
        $venues = Venue::with('owner')->withCount('courts')
            ->when($request->q, fn ($query, $q) => $query->whereAny(['name', 'address'], 'like', "%$q%"))
            ->when($request->city, fn ($query, $city) => $query->where('city', $city))
            ->when($request->status, fn ($query, $status) => $query->where('status', $status))
            ->orderBy('name')->paginate(10)->withQueryString();
        $cities = Venue::orderBy('city')->pluck('city', 'city');

        return view('venues.index', compact('venues', 'cities'));
    }

    public function show(Venue $venue): View
    {
        $venue->load(['owner', 'courts']);

        return view('venues.show', ['venue' => $venue, 'rating' => $venue->averageRating()]);
    }
}
