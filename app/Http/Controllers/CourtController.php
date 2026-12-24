<?php

namespace App\Http\Controllers;

use App\Models\Court;
use App\Models\Venue;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CourtController extends Controller
{
    public function index(Request $request): View
    {
        $courts = Court::with('venue')
            ->when($request->q, fn ($query, $q) => $query->where('name', 'like', "%$q%"))
            ->when($request->venue_id, fn ($query, $id) => $query->where('venue_id', $id))
            ->when($request->type, fn ($query, $type) => $query->where('type', $type))
            ->when($request->status, fn ($query, $status) => $query->where('status', $status))
            ->orderBy('venue_id')->orderBy('name')->paginate(10)->withQueryString();
        $venues = Venue::orderBy('name')->pluck('name', 'id');

        return view('courts.index', compact('courts', 'venues'));
    }
}
