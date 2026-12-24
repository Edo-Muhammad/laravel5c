<?php

namespace App\Policies;

use App\Models\Booking;
use App\Models\User;

class BookingPolicy
{
    /** Customer pemesan, owner venue-nya, atau admin. */
    public function view(User $user, Booking $booking): bool
    {
        return $this->own($user, $booking) || $this->manage($user, $booking);
    }

    /** Verifikasi pembayaran dan penyelesaian booking. */
    public function manage(User $user, Booking $booking): bool
    {
        return $user->can('manage', $booking->court->venue);
    }

    /** Tindakan milik customer: unggah bukti dan memberi ulasan. */
    public function own(User $user, Booking $booking): bool
    {
        return $booking->user_id === $user->id;
    }
}
