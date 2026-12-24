<?php

namespace App\Policies;

use App\Models\User;
use App\Models\Venue;

class VenuePolicy
{
    public function view(User $user, Venue $venue): bool
    {
        return $venue->status === 'active' || $this->manage($user, $venue);
    }

    public function manage(User $user, Venue $venue): bool
    {
        return $user->isAdmin() || ($user->isOwner() && $venue->owner_id === $user->id);
    }
}
