<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Exceptions\BusinessRuleException;
use App\Http\Requests\Member\StoreMemberRequest;
use App\Http\Requests\Member\RenewMembershipRequest;
use App\Http\Requests\Member\UpdateMemberRequest;
use App\Http\Resources\BorrowResource;
use App\Http\Resources\MemberResource;
use App\Models\Member;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class MemberController extends Controller
{
    public function index(): AnonymousResourceCollection
    {
        $this->authorize('viewAny', Member::class);

        $members = Member::with('user')
            ->withCount('activeBorrows')
            ->latest()
            ->paginate(15);

        return MemberResource::collection($members);
    }

    // AC-32: register a member linked to a new user account
    public function store(StoreMemberRequest $request): JsonResponse
    {
        $member = DB::transaction(function () use ($request) {
            $user = User::create([
                'name' => $request->name,
                'email' => $request->email,
                'password' => $request->password,
                'role' => User::ROLE_MEMBER,
            ]);

            return Member::create([
                'user_id' => $user->id,
                'membership_expires_at' => $request->membership_expires_at,
            ]);
        });

        return (new MemberResource($member->load('user')))
            ->response()
            ->setStatusCode(201);
    }

    // AC-38: profile with fine total
    public function show(Member $member): MemberResource
    {
        $this->authorize('view', $member);

        return new MemberResource(
            $member->load(['user', 'borrows.book'])->loadCount('activeBorrows')
        );
    }

    // AC-34: update membership expiry
    public function update(UpdateMemberRequest $request, Member $member): MemberResource
    {
        $member->update($request->validated());

        return new MemberResource($member->load('user'));
    }

    public function renew(RenewMembershipRequest $request, Member $member): MemberResource
    {
        if ($member->user->role !== User::ROLE_MEMBER) {
            throw new BusinessRuleException('Only member accounts can be renewed.');
        }

        $years = (int) $request->validated()['years'];

        $renewedMember = DB::transaction(function () use ($member, $years) {
            $renewedMember = Member::with('user')
                ->whereKey($member->id)
                ->lockForUpdate()
                ->firstOrFail();

            $expiresAt = $renewedMember->renewMembership($years);

            $renewedMember->user->notify(new \App\Notifications\GenericNotification(
                'Your membership has been renewed until ' . $expiresAt->format('M j, Y') . '.',
                null,
                url('/dashboard'),
                'membership_renewed',
            ));

            return $renewedMember;
        });

        return new MemberResource($renewedMember->load('user')->loadCount('activeBorrows'));
    }

    // AC-37
    public function destroy(Request $request, Member $member): JsonResponse|Response
    {
        $this->authorize('delete', $member);
        $request->validate(['password' => ['required', 'string']]);

        if (! Hash::check($request->input('password'), $request->user()->getAuthPassword())) {
            return response()->json([
                'message' => 'The password you entered is incorrect. Member deletion failed.',
            ], 422);
        }

        DB::transaction(function () use ($member) {
            $member->user()->delete(); // cascades member -> borrows/reservations/reviews via FKs
        });

        return response()->noContent();
    }

    // AC-35: borrow history + active borrows
    public function borrows(Member $member): AnonymousResourceCollection
    {
        $this->authorize('view', $member);

        return BorrowResource::collection(
            $member->borrows()->with('book')->latest()->get()
        );
    }
}
