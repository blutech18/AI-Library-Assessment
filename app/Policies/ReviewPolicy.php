<?php

namespace App\Policies;

use App\Models\User;

class ReviewPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isStaff();
    }

    public function create(User $user): bool
    {
        return $user->isMember(); // AC-53: members review (further gated in request)
    }
}
