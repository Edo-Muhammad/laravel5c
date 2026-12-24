<?php

namespace App\Services;

use App\Exceptions\BookingException;
use App\Models\Booking;
use App\Models\OpenMatch;
use App\Models\User;
use App\Notifications\CourtsideNotice;
use Illuminate\Support\Facades\DB;

class MatchService
{
    /** @param array{level: string, seats: int, note?: ?string} $data */
    public function open(Booking $booking, array $data): OpenMatch
    {
        if ($booking->status !== 'confirmed' || $booking->startsAt()->isPast()) {
            throw new BookingException('Main bareng hanya bisa dibuka untuk booking terkonfirmasi yang belum dimulai.');
        }
        if ($booking->openMatch()->exists()) {
            throw new BookingException('Booking ini sudah punya main bareng.');
        }

        return $booking->openMatch()->create($data);
    }

    public function join(OpenMatch $match, User $player): void
    {
        DB::transaction(function () use ($match, $player) {
            // Kunci baris match agar kursi terakhir tidak diambil dua orang.
            $match = OpenMatch::with(['booking', 'players'])->lockForUpdate()->findOrFail($match->id);
            $booking = $match->booking;
            if ($booking->user_id === $player->id || $match->players->contains($player)) {
                throw new BookingException('Anda sudah ikut main bareng ini.');
            }
            if ($match->status !== 'open' || $booking->status !== 'confirmed' || $booking->startsAt()->isPast() || $match->seatsLeft() === 0) {
                throw new BookingException('Main bareng ini sudah penuh atau ditutup.');
            }
            $match->players()->attach($player);
            $booking->user->notify(new CourtsideNotice("$player->name bergabung ke main bareng Anda.", "/matches/$match->id"));
        });
    }

    public function leave(OpenMatch $match, User $player): void
    {
        if ($match->booking->startsAt()->isPast()) {
            throw new BookingException('Main bareng ini sudah dimulai.');
        }
        if ($match->players()->detach($player)) {
            $match->booking->user->notify(new CourtsideNotice("$player->name keluar dari main bareng Anda.", "/matches/$match->id"));
        }
    }
}
