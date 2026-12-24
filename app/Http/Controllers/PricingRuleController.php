<?php

namespace App\Http\Controllers;

use App\Models\PricingRule;
use App\Models\Venue;
use App\Services\ScheduleGenerator;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class PricingRuleController extends Controller
{
    public function index(Venue $venue): View
    {
        Gate::authorize('manage', $venue);

        return view('pricing.index', [
            'venue' => $venue,
            'rules' => $venue->pricingRules()->orderBy('start_time')->get(),
        ]);
    }

    public function store(Request $request, Venue $venue): RedirectResponse
    {
        Gate::authorize('manage', $venue);
        $venue->pricingRules()->create($request->validate([
            'name' => ['required', 'string', 'max:60'],
            'days' => ['required', Rule::in(['all', 'weekday', 'weekend'])],
            'start_time' => ['required', 'date_format:H:i'],
            'end_time' => ['required', 'date_format:H:i', 'after:start_time'],
            'percent' => ['required', 'integer', 'between:-50,200', Rule::notIn([0])],
        ]));

        return back()->with('success', 'Aturan harga disimpan. Slot baru memakai aturan ini; tekan "Terapkan ke slot kosong" untuk slot yang sudah ada.');
    }

    public function destroy(PricingRule $pricingRule): RedirectResponse
    {
        Gate::authorize('manage', $pricingRule->venue);
        $pricingRule->delete();

        return back()->with('success', 'Aturan harga dihapus.');
    }

    public function apply(Venue $venue, ScheduleGenerator $generator): RedirectResponse
    {
        Gate::authorize('manage', $venue);
        $changed = $venue->courts->sum(fn ($court) => $generator->reprice($court->setRelation('venue', $venue)));

        return back()->with('success', "Harga $changed slot kosong diperbarui.");
    }
}
