<?php

namespace App\Http\Requests\Subject;

use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;

class SaveSubjectPreferencesRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user      = $this->user();
        $isMember  = $user?->isMember() === true;
        $rawRole   = $user?->getAttributes()['role'] ?? null;

        Log::channel('single')->info('[Onboarding] SaveSubjectPreferencesRequest::authorize()', [
            'user_id'      => $user?->id,
            'user_role'    => $user?->role,
            'user_role_raw'=> $rawRole,
            'is_member'    => $isMember,
            'authorized'   => $isMember,
        ]);

        if (! $isMember) {
            Log::channel('single')->warning('[Onboarding] Authorization FAILED — user is not a member', [
                'user_id'       => $user?->id,
                'role_via_attr' => $user?->role,
                'role_raw_db'   => $rawRole,
            ]);
        }

        return $isMember;
    }

    public function rules(): array
    {
        return [
            'subject_ids'   => ['nullable', 'array'],
            'subject_ids.*' => ['integer', 'exists:subjects,id'],
        ];
    }

    /**
     * Log exactly which fields failed and why before redirecting back.
     */
    protected function failedValidation(Validator $validator): void
    {
        Log::channel('single')->error('[Onboarding] Validation FAILED — will redirect back to onboarding', [
            'errors'    => $validator->errors()->toArray(),
            'all_input' => $this->except([]),   // full raw POST payload
        ]);

        throw (new ValidationException($validator))
            ->errorBag($this->errorBag)
            ->redirectTo($this->getRedirectUrl());
    }
}
