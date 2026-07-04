<?php

namespace App\Policies;

use App\Models\User;

class UserPolicy
{
    /**
     * Determine if the user can view any users.
     */
    public function viewAny(User $user): bool
    {
        return $user->isAdmin();
    }

    /**
     * Determine if the user can view a user.
     */
    public function view(User $user, User $model): bool
    {
        return $user->isAdmin() || $user->id === $model->id;
    }

    /**
     * Determine if the user is admin.
     */
    public function isAdmin(User $user): bool
    {
        return $user->isAdmin();
    }

    public function isStaff(User $user): bool
    {
        return $user->isStaff();
    }

    public function manageSystemSettings(User $user): bool
    {
        return $user->isStaff();
    }

    public function reassignFromMembersPage(User $user, User $target): bool
    {
        return $user->isAdmin()
            && $user->id !== $target->id
            && ! $target->isAdmin();
    }

    public function changeRole(User $user, User $target): bool
    {
        return $user->isAdmin() && $user->id !== $target->id;
    }

    public function switchDemoRole(User $user): bool
    {
        return $user->getRawOriginal('role') === User::ROLE_ADMIN;
    }
}
