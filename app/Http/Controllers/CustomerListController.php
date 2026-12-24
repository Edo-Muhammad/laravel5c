<?php

namespace App\Http\Controllers;

use App\Models\Schedule;
use App\Models\Venue;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/** Venue favorit dan daftar tunggu slot milik customer. */
class CustomerListController extends Controller
{
    public function favorite(Request $request, Venue $venue): RedirectResponse
    {
        abort_unless($venue->status === 'active', 404);
        $added = $request->user()->favorites()->toggle($venue)['attached'] !== [];

        return back()->with('success', $added ? 'Venue disimpan ke favorit.' : 'Venue dihapus dari favorit.');
    }

    public function waitlist(Request $request, Schedule $schedule): RedirectResponse
    {
        if ($schedule->status !== 'booked' || $schedule->startsAt()->isPast()) {
            return back()->with('error', 'Daftar tunggu hanya untuk slot yang sedang terisi.');
        }
        if ($schedule->activeBooking?->user_id === $request->user()->id) {
            return back()->with('error', 'Slot ini sudah Anda pesan.');
        }
        $added = $schedule->waitingUsers()->toggle($request->user())['attached'] !== [];

        return back()->with('success', $added ? 'Kami akan memberi tahu bila slot ini kosong.' : 'Anda keluar dari daftar tunggu.');
    }
}
