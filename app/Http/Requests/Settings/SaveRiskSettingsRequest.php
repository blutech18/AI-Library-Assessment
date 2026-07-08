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
            'high_risk_rate_threshold' => ['required', 'numeric', 'min:0', 'max:1'],
            'medium_risk_rate_threshold' => ['required', 'numeric', 'min:0', 'max:1'],
            'overdue_count_high_trigger' => ['required', 'integer', 'min:1', 'max:100'],
            'max_books_high_risk' => ['nullable', 'integer', 'min:0', 'max:100'],
            'max_books_medium_risk' => ['nullable', 'integer', 'min:0', 'max:100'],
            'max_books_low_risk' => ['nullable', 'integer', 'min:0', 'max:100'],
            'max_overdue_fine_allowed' => ['required', 'numeric', 'min:0', 'max:100'],
        ];
    }

    public function withValidator($validator): void
    {
        $validator->after(function ($validator) {
            $highRate = (float) $this->input('high_risk_rate_threshold');
            $mediumRate = (float) $this->input('medium_risk_rate_threshold');

            if ($highRate <= $mediumRate) {
                $validator->errors()->add('high_risk_rate_threshold', 'High risk threshold must be greater than medium risk threshold.');
            }

            $highBooks = $this->input('max_books_high_risk');
            $mediumBooks = $this->input('max_books_medium_risk');
            $lowBooks = $this->input('max_books_low_risk');

            if ($highBooks !== null && $mediumBooks !== null && (int) $highBooks > (int) $mediumBooks) {
                $validator->errors()->add('max_books_high_risk', 'High risk book limit must be less than or equal to the medium risk limit.');
            }

            if ($mediumBooks !== null && $lowBooks !== null && (int) $mediumBooks > (int) $lowBooks) {
                $validator->errors()->add('max_books_medium_risk', 'Medium risk book limit must be less than or equal to the low risk limit.');
            }
        });
    }
}
