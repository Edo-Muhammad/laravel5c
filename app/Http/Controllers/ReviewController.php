<?php

namespace App\Http\Controllers;

use App\Models\Booking;
use App\Models\Review;
use App\Models\Venue;
use Illuminate\Http\RedirectResponse;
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

    public function store(Request $request, Booking $booking): RedirectResponse
    {
        $data = $request->validate([
            'rating' => ['required', 'integer', 'between:1,5'],
            'comment' => ['nullable', 'string', 'max:1000'],
        ]);
        if ($booking->status !== 'completed' || $booking->review()->exists()) {
            return back()->with('error', 'Ulasan hanya bisa diberikan satu kali setelah booking selesai.');
        }
        $booking->review()->create([...$data, 'user_id' => $booking->user_id]);

        return back()->with('success', 'Terima kasih atas ulasannya.');
    }

    public function destroy(Review $review): RedirectResponse
    {
        $review->delete();

        return back()->with('success', 'Ulasan dihapus.');
    }
}
