<?php

namespace App\Http\Requests\Ai;

use App\Models\Book;
use Illuminate\Foundation\Http\FormRequest;

class ConfirmImportRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('create', Book::class);
    }

    public function rules(): array
    {
        return [
            'books' => ['required', 'array', 'min:1'],
            'books.*.title' => ['required', 'string', 'max:255'],
            'books.*.author' => ['required', 'string', 'max:255'],
            'books.*.isbn' => ['nullable', 'string', 'max:20'],
            'books.*.genre' => ['nullable', 'string', 'max:120'],
            'books.*.description' => ['nullable', 'string'],
            'books.*.published_year' => ['nullable', 'integer', 'min:0', 'max:' . (date('Y') + 1)],
            'books.*.publisher' => ['nullable', 'string', 'max:255'],
            'books.*.publisher_name' => ['nullable', 'string', 'max:255'],
            'books.*.categories' => ['nullable', 'array'],
            'books.*.categories.*' => ['nullable', 'string', 'max:120'],
        ];
    }
}
