<?php

namespace App\Http\Controllers;

use App\Models\Review;
use App\Models\Venue;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ReviewController extends Controller
{
    public function index(Request $request): View
    {
        $reviews = Review::with(['user', 'booking.court.venue'])
            ->when($request->q, fn ($query, $q) => $query->where('comment', 'like', "%$q%"))
            ->when($request->venue_id, fn ($query, $id) => $query->whereHas('booking.court', fn ($court) => $court->where('venue_id', $id)))
            ->when($request->rating, fn ($query, $rating) => $query->where('rating', $rating))
            ->latest('id')->paginate(10)->withQueryString();
        $venues = Venue::orderBy('name')->pluck('name', 'id');

        return view('reviews.index', compact('reviews', 'venues'));
    }
}
