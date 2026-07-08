<?php

namespace App\Http\Requests\Borrow;

use App\Models\Borrow;
use Illuminate\Foundation\Http\FormRequest;

class StoreBorrowRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('create', Borrow::class);
    }

    public function rules(): array
    {
        return [
            'book_id' => ['required', 'integer', 'exists:books,id'],
            'member_id' => ['required', 'integer', 'exists:members,id'],
            'due_date' => ['nullable', 'date', 'after_or_equal:today'],
        ];
    }
}
