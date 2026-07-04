<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\User\ChangeUserRoleRequest;
use App\Http\Resources\ApiResponseResource;
use App\Http\Resources\UserResource;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Resources\Json\JsonResource;

class UserController extends Controller
{
    /**
     * Get all users (admin only).
     */
    public function index(Request $request): AnonymousResourceCollection
    {
        $this->authorize('viewAny', User::class);

        $users = User::paginate(15);

        return UserResource::collection($users);
    }

    /**
     * Get a single user (admin only or self).
     */
    public function show(User $user): UserResource|JsonResponse
    {
        $this->authorize('view', $user);

        return new UserResource($user);
    }

    /**
     * Change user role (admin only).
     */
    public function changeRole(ChangeUserRoleRequest $request, User $user): JsonResource|JsonResponse
    {
        $validated = $request->validated();

        if (auth()->user()->cannot('changeRole', $user)) {
            return (new ApiResponseResource([
                'message' => 'Cannot change your own role.',
            ]))->response()->setStatusCode(422);
        }

        $user->update(['role' => $validated['role']]);

        $user->syncMemberProfileForRole($validated['role']);

        return new ApiResponseResource([
            'message' => 'User role updated successfully.',
            'user' => new UserResource($user->fresh()),
        ]);
    }
}
