<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Http\Requests\Staff\StoreStaffRequest;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

/**
 * Admin-only staff (admin/librarian) account management.
 * This area is exclusive to admins and is not available to librarians,
 * providing a clear capability boundary between the two staff roles.
 */
class StaffController extends Controller
{
    public function index(): View
    {
        $staff = User::whereIn('role', [User::ROLE_ADMIN, User::ROLE_LIBRARIAN])
            ->orderBy('role')
            ->orderBy('name')
            ->get();

        return view('staff.index', compact('staff'));
    }

    public function store(StoreStaffRequest $request): RedirectResponse
    {
        User::create([
            'name' => $request->name,
            'email' => $request->email,
            'password' => $request->password,
            'role' => $request->role,
        ]);

        return redirect()->route('admin.staff')->with('status', 'Staff account created.');
    }
}
