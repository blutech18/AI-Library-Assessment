<?php

namespace App\Http\Requests\Settings;

use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;

class SaveAiModelRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('isStaff', User::class) ?? false;
    }

    public function rules(): array
    {
        return [
            'ai_model' => ['required', 'string', 'in:llama-3.3-70b-versatile,mixtral-8x7b-32768,gemma2-9b-it'],
        ];
    }
}
