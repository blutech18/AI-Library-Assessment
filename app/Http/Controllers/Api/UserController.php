<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class UserController extends Controller
{
    /**
     * Get all users (admin only).
     */
    public function index(Request $request): JsonResponse
    {
        $this->authorize('viewAny', User::class);

        $users = User::paginate(15);

        return response()->json([
            'data' => $users->items(),
            'pagination' => [
                'total' => $users->total(),
                'per_page' => $users->perPage(),
                'current_page' => $users->currentPage(),
                'last_page' => $users->lastPage(),
            ],
        ]);
    }

    /**
     * Get a single user (admin only or self).
     */
    public function show(User $user): JsonResponse
    {
        if (auth()->id() !== $user->id && !auth()->user()->isAdmin()) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        return response()->json([
            'id' => $user->id,
            'name' => $user->name,
            'email' => $user->email,
            'role' => $user->role,
            'phone' => $user->phone,
            'department' => $user->department,
            'profile_picture' => $user->profile_picture ? asset('storage/' . $user->profile_picture) : null,
            'created_at' => $user->created_at,
        ]);
    }

    /**
     * Change user role (admin only).
     */
    public function changeRole(Request $request, User $user): JsonResponse
    {
        $this->authorize('isAdmin');

        $validated = $request->validate([
            'role' => ['required', 'string', Rule::in([
                User::ROLE_ADMIN,
                User::ROLE_LIBRARIAN,
                User::ROLE_MEMBER,
            ])],
        ]);

        // Prevent changing own role
        if (auth()->id() === $user->id) {
            return response()->json([
                'message' => 'Cannot change your own role.',
            ], 422);
        }

        $user->update(['role' => $validated['role']]);

        return response()->json([
            'message' => 'User role updated successfully.',
            'user' => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'role' => $user->role,
            ],
        ]);
    }
}
