<?php

namespace App\Policies;

use App\Models\Member;
use App\Models\User;

class MemberPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isStaff();
    }

    public function view(User $user, Member $member): bool
    {
        // Staff can view anyone; a member can view their own profile.
        return $user->isStaff() || $member->user_id === $user->id;
    }

    public function create(User $user): bool
    {
        return $user->isStaff();
    }

    public function update(User $user, Member $member): bool
    {
        return $user->isStaff();
    }

    public function delete(User $user, Member $member): bool
    {
        return $user->isStaff();
    }

    public function deleteFromMembersPage(User $user, Member $member): bool
    {
        return $user->isStaff() && $member->user?->isMember();
    }
}
