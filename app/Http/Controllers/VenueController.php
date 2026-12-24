<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Models\Venue;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class VenueController extends Controller
{
    public function index(Request $request): View
    {
        $venues = Venue::visibleTo($request->user())->with('owner')->withCount('courts')
            ->when($request->q, fn ($query, $q) => $query->whereAny(['name', 'address'], 'like', "%$q%"))
            ->when($request->city, fn ($query, $city) => $query->where('city', $city))
            ->when($request->status, fn ($query, $status) => $query->where('status', $status))
            ->orderBy('name')->paginate(10)->withQueryString();
        $cities = Venue::visibleTo($request->user())->orderBy('city')->pluck('city', 'city');

        return view('venues.index', compact('venues', 'cities'));
    }

    public function show(Venue $venue): View
    {
        Gate::authorize('view', $venue);
        $venue->load(['owner', 'courts']);

        return view('venues.show', ['venue' => $venue, 'rating' => $venue->averageRating()]);
    }

    public function create(): View
    {
        return view('venues.form', ['venue' => new Venue(['status' => 'pending']), 'owners' => $this->ownerOptions()]);
    }

    public function store(Request $request): RedirectResponse
    {
        $venue = Venue::create($this->validated($request, new Venue(['status' => 'pending'])));

        return redirect()->route('venues.show', $venue)->with('success', 'Venue berhasil ditambahkan.');
    }

    public function edit(Venue $venue): View
    {
        Gate::authorize('manage', $venue);

        return view('venues.form', ['venue' => $venue, 'owners' => $this->ownerOptions()]);
    }

    public function update(Request $request, Venue $venue): RedirectResponse
    {
        Gate::authorize('manage', $venue);
        $venue->update($this->validated($request, $venue));

        return redirect()->route('venues.show', $venue)->with('success', 'Venue berhasil diperbarui.');
    }

    public function destroy(Venue $venue): RedirectResponse
    {
        Gate::authorize('manage', $venue);
        if ($venue->bookings()->exists()) {
            return back()->with('error', 'Venue ini punya riwayat booking. Ubah statusnya menjadi Nonaktif saja.');
        }
        $venue->delete();

        return redirect()->route('venues.index')->with('success', 'Venue berhasil dihapus.');
    }

    private function validated(Request $request, Venue $venue): array
    {
        if ($request->user()->isOwner()) {
            $request->merge(['owner_id' => $request->user()->id]);
        }

        return $request->validate([
            'owner_id' => ['required', Rule::exists('users', 'id')->where('role', 'owner')],
            'name' => ['required', 'string', 'max:150'],
            'address' => ['required', 'string', 'max:500'],
            'city' => ['required', 'string', 'max:100'],
            'latitude' => ['nullable', 'numeric', 'between:-90,90'],
            'longitude' => ['nullable', 'numeric', 'between:-180,180'],
            // Slot dibuat per jam, jadi jam buka dan tutup harus jam penuh.
            'open_time' => ['required', 'regex:/^([01]\d|2[0-3]):00$/'],
            'close_time' => ['required', 'regex:/^([01]\d|2[0-3]):00$/', 'after:open_time'],
            'status' => ['required', Rule::in(self::statuses($request->user(), $venue))],
        ]);
    }

    /**
     * Venue baru dari owner menunggu verifikasi; hanya admin yang bisa mengaktifkannya.
     *
     * @return list<string>
     */
    public static function statuses(User $user, Venue $venue): array
    {
        return match (true) {
            $user->isAdmin() => ['pending', 'active', 'inactive'],
            $venue->status === 'pending' => ['pending'],
            default => ['active', 'inactive'],
        };
    }

    private function ownerOptions()
    {
        return User::where('role', 'owner')->orderBy('name')->pluck('name', 'id');
    }
}
