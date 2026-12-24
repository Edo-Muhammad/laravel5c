<?php

namespace App\Http\Controllers;

use App\Models\Venue;
use App\Models\VenuePhoto;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;

class VenuePhotoController extends Controller
{
    public const MAX_PHOTOS = 6;

    public function store(Request $request, Venue $venue): RedirectResponse
    {
        Gate::authorize('manage', $venue);
        $request->validate(['photo' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048']]);
        if ($venue->photos()->count() >= self::MAX_PHOTOS) {
            return back()->with('error', 'Satu venue maksimal '.self::MAX_PHOTOS.' foto.');
        }
        $venue->photos()->create([
            'path' => $request->file('photo')->store('venue-photos', 'public'),
            'is_cover' => ! $venue->photos()->exists(),
        ]);

        return back()->with('success', 'Foto ditambahkan.');
    }

    public function cover(VenuePhoto $photo): RedirectResponse
    {
        Gate::authorize('manage', $photo->venue);
        DB::transaction(function () use ($photo) {
            $photo->venue->photos()->update(['is_cover' => false]);
            $photo->update(['is_cover' => true]);
        });

        return back()->with('success', 'Foto sampul diganti.');
    }

    public function destroy(VenuePhoto $photo): RedirectResponse
    {
        Gate::authorize('manage', $photo->venue);
        $photo->delete();
        Storage::disk('public')->delete($photo->path);
        if ($photo->is_cover) {
            $photo->venue->photos()->first()?->update(['is_cover' => true]);
        }

        return back()->with('success', 'Foto dihapus.');
    }
}
