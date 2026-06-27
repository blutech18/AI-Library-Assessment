<?php

namespace App\Http\Requests\Stock;

use App\Models\Book;
use Illuminate\Foundation\Http\FormRequest;

class StoreBookStockRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('manageStock', Book::class);
    }

    public function rules(): array
    {
        return [
            'quantity' => ['required', 'integer', 'min:1'],
            'expected_date' => ['required', 'date', 'after_or_equal:today'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ];
    }
}
