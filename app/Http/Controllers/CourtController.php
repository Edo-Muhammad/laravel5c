<?php

namespace App\Http\Controllers;

use App\Models\Court;
use App\Models\Venue;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class CourtController extends Controller
{
    public function index(Request $request): View
    {
        $courts = Court::visibleTo($request->user())->with('venue')
            ->when($request->q, fn ($query, $q) => $query->where('name', 'like', "%$q%"))
            ->when($request->venue_id, fn ($query, $id) => $query->where('venue_id', $id))
            ->when($request->type, fn ($query, $type) => $query->where('type', $type))
            ->when($request->status, fn ($query, $status) => $query->where('status', $status))
            ->orderBy('venue_id')->orderBy('name')->paginate(10)->withQueryString();

        return view('courts.index', ['courts' => $courts, 'venues' => $this->venueOptions($request)]);
    }

    public function create(Request $request): View
    {
        $court = new Court(['venue_id' => $request->venue_id, 'status' => 'available']);

        return view('courts.form', ['court' => $court, 'venues' => $this->venueOptions($request)]);
    }

    public function store(Request $request): RedirectResponse
    {
        $court = Court::create($this->validated($request));

        return redirect()->route('venues.show', $court->venue_id)->with('success', 'Lapangan berhasil ditambahkan.');
    }

    public function edit(Request $request, Court $court): View
    {
        Gate::authorize('manage', $court->venue);

        return view('courts.form', ['court' => $court, 'venues' => $this->venueOptions($request)]);
    }

    public function update(Request $request, Court $court): RedirectResponse
    {
        Gate::authorize('manage', $court->venue);
        $court->update($this->validated($request, $court));

        return redirect()->route('venues.show', $court->venue_id)->with('success', 'Lapangan berhasil diperbarui.');
    }

    public function destroy(Court $court): RedirectResponse
    {
        Gate::authorize('manage', $court->venue);
        if ($court->bookings()->exists()) {
            return back()->with('error', 'Lapangan ini punya riwayat booking. Ubah statusnya menjadi Nonaktif saja.');
        }
        $court->delete();

        return redirect()->route('courts.index')->with('success', 'Lapangan berhasil dihapus.');
    }

    private function validated(Request $request, ?Court $court = null): array
    {
        return $request->validate([
            'venue_id' => ['required', Rule::in($this->venueOptions($request)->keys())],
            'name' => ['required', 'string', 'max:100', Rule::unique('courts')->where('venue_id', $request->venue_id)->ignore($court)],
            'type' => ['required', Rule::in(['indoor', 'outdoor'])],
            'price_per_hour' => ['required', 'numeric', 'min:1000', 'max:9999999999'],
            'status' => ['required', Rule::in(['available', 'maintenance', 'inactive'])],
        ]);
    }

    private function venueOptions(Request $request)
    {
        return Venue::visibleTo($request->user())->orderBy('name')->pluck('name', 'id');
    }
}
