<?php

namespace App\Http\Requests\Chat;

use App\Models\ChatThread;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreChatThreadRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->isMember() && (bool) $this->user()?->member;
    }

    public function rules(): array
    {
        return [
            'category' => ['required', 'string', Rule::in(array_keys(ChatThread::CATEGORIES))],
            'subject' => ['nullable', 'string', 'max:120'],
            'body' => ['required', 'string', 'max:4000'],
        ];
    }
}
