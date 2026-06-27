<?php

namespace App\Policies;

use App\Models\Book;
use App\Models\User;

class BookPolicy
{
    public function viewAny(User $user): bool
    {
        return true; // any authenticated user
    }

    public function view(User $user, Book $book): bool
    {
        return true; // AC-12: any authenticated user
    }

    public function create(User $user): bool
    {
        return $user->isStaff(); // admin or librarian (AC-08)
    }

    public function update(User $user, Book $book): bool
    {
        return $user->isStaff();
    }

    public function delete(User $user, Book $book): bool
    {
        return $user->isStaff();
    }

    public function manageStock(User $user): bool
    {
        return $user->isStaff(); // AC-21, AC-26
    }
}
