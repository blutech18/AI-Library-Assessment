<?php

namespace App\Policies;

use App\Models\Reservation;
use App\Models\User;

class ReservationPolicy
{
    public function create(User $user): bool
    {
        return $user->isMember(); // AC-48: members reserve
    }

    public function delete(User $user, Reservation $reservation): bool
    {
        // A member may cancel only their own reservation (AC-51).
        return $reservation->member->user_id === $user->id;
    }
}
