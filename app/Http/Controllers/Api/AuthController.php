<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use App\Http\Requests\Auth\LogoutRequest;
use App\Http\Requests\Auth\RegisterRequest;
use App\Http\Requests\Auth\UpdateProfileRequest;
use App\Http\Resources\ApiResponseResource;
use App\Http\Resources\AuthTokenResource;
use App\Http\Resources\UserResource;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    // AC-01
    public function register(RegisterRequest $request): JsonResponse
    {
        $user = \Illuminate\Support\Facades\DB::transaction(function () use ($request) {
            $user = User::create([
                'name' => $request->name,
                'email' => $request->email,
                'password' => $request->password, // hashed via cast (AC-05)
                'role' => User::ROLE_MEMBER,
            ]);

            \App\Models\Member::create([
                'user_id' => $user->id,
                'membership_expires_at' => now()->addYear(),
            ]);

            return $user;
        });

        $token = $user->createToken('api')->plainTextToken;

        return (new AuthTokenResource([
            'user' => $user,
            'token' => $token,
        ]))->response()->setStatusCode(201);
    }

    // AC-02
    public function login(LoginRequest $request): JsonResponse
    {
        $user = User::where('email', $request->email)->first();

        if (! $user || ! Hash::check($request->password, $user->password)) {
            throw ValidationException::withMessages([
                'email' => ['The provided credentials are incorrect.'],
            ]);
        }

        $token = $user->createToken('api')->plainTextToken;

        return (new AuthTokenResource([
            'user' => $user,
            'token' => $token,
            'redirect' => $user->dashboardRoute(),
        ]))->response();
    }

    // AC-03
    public function logout(LogoutRequest $request): JsonResponse
    {
        $request->user()->currentAccessToken()->delete();

        return (new ApiResponseResource(['message' => 'Logged out successfully.']))->response();
    }

    public function me(Request $request): UserResource
    {
        return new UserResource($request->user());
    }

    /**
     * Update authenticated user's profile information and optional picture.
     */
    public function updateProfile(UpdateProfileRequest $request): JsonResource
    {
        $user = $request->user();
        $updates = [];

        if ($request->filled('name')) {
            $updates['name'] = $request->name;
        }

        if ($request->filled('phone')) {
            $updates['phone'] = $request->phone;
        }

        if ($request->filled('department')) {
            $updates['department'] = $request->department;
        }

        // Handle profile picture upload
        if ($request->hasFile('profile_picture')) {
            // Delete old profile picture if it exists
            if ($user->profile_picture && Storage::exists($user->profile_picture)) {
                Storage::delete($user->profile_picture);
            }

            // Store new profile picture
            $path = $request->file('profile_picture')->store('profile-pictures', 'public');
            $updates['profile_picture'] = $path;
        }

        // Update user profile
        if (!empty($updates)) {
            $user->update($updates);
        }

        return new ApiResponseResource([
            'message' => 'Profile updated successfully.',
            'user' => new UserResource($user->fresh()),
        ]);
    }
}
