<?php

namespace App\Http\Controllers;

use App\Models\Court;
use App\Models\Schedule;
use App\Services\ScheduleGenerator;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ScheduleController extends Controller
{
    public function index(Request $request): View
    {
        $schedules = Schedule::visibleTo($request->user())->with('court.venue')
            // Tanpa pilihan tanggal, tampilkan mulai hari ini.
            ->when($request->date('date'), fn ($query, $date) => $query->where('date', $date->toDateString()),
                fn ($query) => $query->where('date', '>=', today()->toDateString()))
            ->when($request->court_id, fn ($query, $id) => $query->where('court_id', $id))
            ->when($request->status, fn ($query, $status) => $query->where('status', $status))
            ->orderBy('date')->orderBy('start_time')->orderBy('court_id')->paginate(15)->withQueryString();

        return view('schedules.index', ['schedules' => $schedules, 'courts' => $this->courtOptions($request)]);
    }

    public function create(Request $request): View
    {
        return view('schedules.create', ['courts' => $this->courtOptions($request)]);
    }

    public function store(Request $request, ScheduleGenerator $generator): RedirectResponse
    {
        $data = $request->validate([
            'court_id' => ['required', Rule::in($this->courtOptions($request)->keys())],
            'from' => ['required', 'date', 'after_or_equal:today'],
            'to' => ['required', 'date', 'after_or_equal:from'],
        ]);
        $from = $request->date('from');
        $to = $request->date('to');
        if ($from->diffInDays($to) > 30) {
            return back()->withInput()->withErrors(['to' => 'Rentang tanggal maksimal 31 hari.']);
        }
        $created = $generator->generate(Court::with('venue')->findOrFail($data['court_id']), $from, $to);

        return redirect()->route('schedules.index', ['court_id' => $data['court_id']])
            ->with('success', $created ? "$created slot jadwal dibuat." : 'Semua slot pada rentang itu sudah ada.');
    }

    public function edit(Schedule $schedule): View|RedirectResponse
    {
        Gate::authorize('manage', $schedule->court->venue);
        if ($schedule->status === 'booked') {
            return redirect()->route('schedules.index')->with('error', 'Slot yang sudah dipesan tidak bisa diubah.');
        }

        return view('schedules.edit', ['schedule' => $schedule->load('court.venue')]);
    }

    public function update(Request $request, Schedule $schedule): RedirectResponse
    {
        Gate::authorize('manage', $schedule->court->venue);
        $data = $request->validate([
            'price' => ['required', 'numeric', 'min:1000', 'max:9999999999'],
            'status' => ['required', Rule::in(['available', 'blocked'])],
        ]);
        // Syarat status ikut di query agar tidak menimpa booking yang baru saja masuk.
        $updated = Schedule::whereKey($schedule->id)->where('status', '!=', 'booked')->update($data);

        return redirect()->route('schedules.index', ['court_id' => $schedule->court_id])->with(...$updated
            ? ['success', 'Slot jadwal berhasil diperbarui.']
            : ['error', 'Slot yang sudah dipesan tidak bisa diubah.']);
    }

    public function destroy(Schedule $schedule): RedirectResponse
    {
        Gate::authorize('manage', $schedule->court->venue);
        if ($schedule->bookings()->exists()) {
            return back()->with('error', 'Slot ini punya riwayat booking. Blokir saja bila tidak dipakai.');
        }
        $schedule->delete();

        return back()->with('success', 'Slot jadwal berhasil dihapus.');
    }

    private function courtOptions(Request $request)
    {
        return Court::visibleTo($request->user())->with('venue')->orderBy('venue_id')->orderBy('name')->get()
            ->mapWithKeys(fn (Court $court) => [$court->id => $court->venue->name.' – '.$court->name]);
    }
}
