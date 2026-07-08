<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Http\Requests\Subject\SaveSubjectPreferencesRequest;
use App\Models\Subject;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Log;
use Illuminate\View\View;

class SubjectOnboardingController extends Controller
{
    public function show(): View
    {
        $user = auth()->user();

        Log::channel('single')->info('[Onboarding] show() called', [
            'user_id'   => $user?->id,
            'user_role' => $user?->getAttributes()['role'] ?? null, // raw DB role, bypasses demo accessor
            'is_member' => $user?->isMember(),
        ]);

        $subjects = Subject::roots()
            ->with('children')
            ->orderBy('name')
            ->get();

        $selectedSubjectIds = $user
            ->subjectPreferences()
            ->pluck('subjects.id')
            ->all();

        return view('onboarding.subjects', compact('subjects', 'selectedSubjectIds'));
    }

    public function store(SaveSubjectPreferencesRequest $request): RedirectResponse
    {
        $user          = $request->user();
        $rawInput      = $request->all();
        $validated     = $request->validated();
        $subjectIds    = $validated['subject_ids'] ?? [];
        $dashboardRoute = $user->dashboardRoute();

        Log::channel('single')->info('[Onboarding] store() — raw request input', [
            'user_id'        => $user->id,
            'user_role_attr' => $user->role,                         // via accessor (may be demo-overridden)
            'user_role_raw'  => $user->getAttributes()['role'],      // raw DB value
            'is_member'      => $user->isMember(),
            'dashboard_route'=> $dashboardRoute,
            'raw_input_keys' => array_keys($rawInput),
            'subject_ids_in' => $rawInput['subject_ids'] ?? 'NOT PRESENT',
        ]);

        Log::channel('single')->info('[Onboarding] store() — validated payload', [
            'validated_subject_ids' => $subjectIds,
            'subject_count'         => count($subjectIds),
        ]);

        try {
            $user->subjectPreferences()->sync($subjectIds);
            Log::channel('single')->info('[Onboarding] store() — sync() succeeded');
        } catch (\Throwable $e) {
            Log::channel('single')->error('[Onboarding] store() — sync() threw an exception', [
                'exception' => $e->getMessage(),
                'trace'     => $e->getTraceAsString(),
            ]);
            throw $e;
        }

        Log::channel('single')->info('[Onboarding] store() — redirecting', [
            'target_route' => $dashboardRoute,
        ]);

        return redirect()
            ->route($dashboardRoute)
            ->with('success', 'Your reading preferences were saved.');
    }

    public function skip(): RedirectResponse
    {
        $user = auth()->user();

        Log::channel('single')->info('[Onboarding] skip() called', [
            'user_id'        => $user?->id,
            'user_role_raw'  => $user?->getAttributes()['role'] ?? null,
            'dashboard_route'=> $user?->dashboardRoute(),
        ]);

        return redirect()->route($user->dashboardRoute());
    }
}
