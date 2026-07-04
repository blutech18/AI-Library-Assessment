<?php

namespace App\Http\Requests\Borrow;

use Illuminate\Foundation\Http\FormRequest;

class ReturnBorrowRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('return', $this->route('borrow'));
    }

    public function rules(): array
    {
        return [
            'return_date' => ['nullable', 'date'],
        ];
    }
}
