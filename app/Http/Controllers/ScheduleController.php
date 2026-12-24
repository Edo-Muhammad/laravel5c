<?php

namespace App\Http\Controllers;

use App\Models\Court;
use App\Models\Schedule;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ScheduleController extends Controller
{
    public function index(Request $request): View
    {
        $schedules = Schedule::with('court.venue')
            // Tanpa pilihan tanggal, tampilkan mulai hari ini.
            ->when($request->date('date'), fn ($query, $date) => $query->where('date', $date->toDateString()),
                fn ($query) => $query->where('date', '>=', today()->toDateString()))
            ->when($request->court_id, fn ($query, $id) => $query->where('court_id', $id))
            ->when($request->status, fn ($query, $status) => $query->where('status', $status))
            ->orderBy('date')->orderBy('start_time')->orderBy('court_id')->paginate(15)->withQueryString();

        return view('schedules.index', ['schedules' => $schedules, 'courts' => $this->courtOptions()]);
    }

    private function courtOptions()
    {
        return Court::with('venue')->orderBy('venue_id')->orderBy('name')->get()
            ->mapWithKeys(fn (Court $court) => [$court->id => $court->venue->name.' – '.$court->name]);
    }
}
