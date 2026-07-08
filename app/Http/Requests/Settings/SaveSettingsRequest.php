<?php

namespace App\Http\Requests\Settings;

use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;

class SaveSettingsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        $rules = [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users,email,' . $this->user()->id],
            'phone' => ['nullable', 'string', 'max:20'],
            'department' => ['nullable', 'string', 'max:255'],
        ];

        if ($this->user()->isAdmin()) {
            $rules['groq_api_key'] = ['required', 'string', 'max:255'];
        }

        if ($this->user()->can('manageSystemSettings', User::class)) {
            $rules['fine_per_day'] = ['nullable', 'numeric', 'min:0', 'max:100'];
        }

        if ($this->user()->isMember()) {
            $rules['subject_ids'] = ['nullable', 'array'];
            $rules['subject_ids.*'] = ['integer', 'exists:subjects,id'];
        }

        return $rules;
    }
}
