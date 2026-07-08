<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Member;
use App\Models\Visit;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class VisitController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $this->ensureStaff($request);

        $activeVisits = Visit::active()
            ->with('member.user')
            ->oldest('checked_in_at')
            ->get();

        $todayVisits = Visit::today()
            ->with('member.user')
            ->latest('checked_in_at')
            ->limit(50)
            ->get();

        return response()->json([
            'active_count' => $activeVisits->count(),
            'today_count' => Visit::today()->count(),
            'average_minutes_today' => $this->averageMinutesToday(),
            'active' => $activeVisits->map(fn (Visit $visit) => $this->visitPayload($visit))->values(),
            'today' => $todayVisits->map(fn (Visit $visit) => $this->visitPayload($visit))->values(),
        ]);
    }

    public function checkIn(Request $request): JsonResponse
    {
        $this->ensureStaff($request);

        $validated = $request->validate([
            'identifier' => ['required', 'string', 'max:255'],
            'purpose' => ['nullable', 'string', 'max:80'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $member = $this->findMember($validated['identifier']);

        $visit = DB::transaction(function () use ($member, $validated, $request) {
            $active = Visit::where('member_id', $member->id)->active()->lockForUpdate()->first();
            if ($active) {
                throw ValidationException::withMessages([
                    'identifier' => ['This member is already checked in.'],
                ]);
            }

            return Visit::create([
                'member_id' => $member->id,
                'checked_in_at' => now(),
                'purpose' => $validated['purpose'] ?? null,
                'notes' => $validated['notes'] ?? null,
                'checked_in_by' => $request->user()->id,
            ]);
        });

        return response()->json([
            'message' => 'Checked in successfully.',
            'visit' => $this->visitPayload($visit->load('member.user')),
        ], 201);
    }

    public function checkOut(Request $request): JsonResponse
    {
        $this->ensureStaff($request);

        $validated = $request->validate([
            'identifier' => ['required_without:visit_id', 'nullable', 'string', 'max:255'],
            'visit_id' => ['required_without:identifier', 'nullable', 'integer', 'exists:visits,id'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $visit = DB::transaction(function () use ($validated, $request) {
            $query = Visit::active()->lockForUpdate();

            if (! empty($validated['visit_id'])) {
                $visit = $query->whereKey($validated['visit_id'])->first();
            } else {
                $member = $this->findMember((string) $validated['identifier']);
                $visit = $query->where('member_id', $member->id)->first();
            }

            if (! $visit) {
                throw ValidationException::withMessages([
                    'identifier' => ['No active visit was found for this member.'],
                ]);
            }

            $visit->update([
                'checked_out_at' => now(),
                'checkout_type' => Visit::CHECKOUT_MANUAL,
                'checked_out_by' => $request->user()->id,
                'notes' => $validated['notes'] ?? $visit->notes,
            ]);

            return $visit;
        });

        return response()->json([
            'message' => 'Checked out successfully.',
            'visit' => $this->visitPayload($visit->load('member.user')),
        ]);
    }

    private function findMember(string $identifier): Member
    {
        $identifier = trim($identifier);

        $query = Member::query()
            ->with('user')
            ->where('member_code', $identifier)
            ->orWhereHas('user', function ($userQuery) use ($identifier) {
                $userQuery->where('email', $identifier)
                    ->orWhere('name', $identifier);
            });

        $member = $query->first();
        if ($member) {
            return $member;
        }

        $matches = Member::query()
            ->with('user')
            ->where('member_code', 'like', "%{$identifier}%")
            ->orWhereHas('user', fn ($userQuery) => $userQuery->where('name', 'like', "%{$identifier}%"))
            ->limit(2)
            ->get();

        if ($matches->count() === 1) {
            return $matches->first();
        }

        throw ValidationException::withMessages([
            'identifier' => [$matches->count() > 1 ? 'Multiple members matched. Use the member code.' : 'No member found.'],
        ]);
    }

    private function visitPayload(Visit $visit): array
    {
        return [
            'id' => $visit->id,
            'member_id' => $visit->member_id,
            'member_code' => $visit->member?->member_code,
            'member_name' => $visit->member?->user?->name,
            'purpose' => $visit->purpose,
            'checked_in_at' => $visit->checked_in_at?->toIso8601String(),
            'checked_out_at' => $visit->checked_out_at?->toIso8601String(),
            'duration_minutes' => $visit->duration_minutes,
            'duration_label' => $visit->duration_label,
            'checkout_type' => $visit->checkout_type,
        ];
    }

    private function averageMinutesToday(): int
    {
        $visits = Visit::today()->get();

        if ($visits->isEmpty()) {
            return 0;
        }

        return (int) round($visits->avg(fn (Visit $visit) => $visit->duration_minutes));
    }

    private function ensureStaff(Request $request): void
    {
        abort_unless($request->user()?->isStaff(), 403);
    }
}
