<?php

namespace App\Http\Requests\Settings;

use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;

class SaveRiskSettingsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('manageSystemSettings', User::class) ?? false;
    }

    public function rules(): array
    {
        return [
            'max_books_per_member' => ['nullable', 'integer', 'min:1', 'max:100'],
            'overdue_count_high_trigger' => ['required', 'integer', 'min:1', 'max:100'],
            'max_books_high_risk' => ['nullable', 'integer', 'min:0', 'max:100'],
        ];
    }
}
