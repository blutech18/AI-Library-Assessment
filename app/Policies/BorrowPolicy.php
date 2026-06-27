<?php

namespace App\Policies;

use App\Models\Borrow;
use App\Models\User;

class BorrowPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isStaff(); // AC-47
    }

    public function view(User $user, Borrow $borrow): bool
    {
        return $user->isStaff() || $borrow->member->user_id === $user->id;
    }

    public function create(User $user): bool
    {
        return $user->isStaff(); // issuing is staff-only (AC-39)
    }

    public function return(User $user, Borrow $borrow): bool
    {
        return $user->isStaff(); // AC-42
    }
}
