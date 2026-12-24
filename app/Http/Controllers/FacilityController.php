<?php

namespace App\Http\Controllers;

use App\Models\Facility;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class FacilityController extends Controller
{
    /** Ikon Bootstrap Icons yang bisa dipilih. */
    public const ICONS = [
        'bi-p-square' => 'Parkir', 'bi-droplet' => 'Shower', 'bi-cup-hot' => 'Kantin', 'bi-wifi' => 'Wi-Fi',
        'bi-moon-stars' => 'Mushola', 'bi-bag' => 'Toko/sewa alat', 'bi-snow' => 'AC', 'bi-check-circle' => 'Umum',
    ];

    public function index(): View
    {
        return view('facilities.index', ['facilities' => Facility::withCount('venues')->orderBy('name')->get()]);
    }

    public function store(Request $request): RedirectResponse
    {
        Facility::create($this->validated($request));

        return back()->with('success', 'Fasilitas ditambahkan.');
    }

    public function update(Request $request, Facility $facility): RedirectResponse
    {
        $facility->update($this->validated($request, $facility));

        return back()->with('success', 'Fasilitas diperbarui.');
    }

    public function destroy(Facility $facility): RedirectResponse
    {
        $facility->delete();

        return back()->with('success', 'Fasilitas dihapus.');
    }

    private function validated(Request $request, ?Facility $facility = null): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:60', Rule::unique('facilities')->ignore($facility)],
            'icon' => ['required', Rule::in(array_keys(self::ICONS))],
        ]);
    }
}
