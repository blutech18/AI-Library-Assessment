<?php

namespace App\Http\Requests\Book;

use App\Models\Book;
use Illuminate\Foundation\Http\FormRequest;

class StoreBookRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('create', Book::class);
    }

    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:255'],
            'author' => ['required', 'string', 'max:255'],
            'author_ids' => ['nullable', 'array'],
            'author_ids.*' => ['integer', 'exists:authors,id'],
            'isbn' => ['nullable', 'string', 'max:20', 'unique:books,isbn'],
            'genre' => ['nullable', 'string', 'max:120'],
            'description' => ['nullable', 'string'],
            'cover_image' => ['nullable', 'image', 'max:4096'],
            'cover_url' => ['nullable', 'url', 'max:4096'],
            'total_copies' => ['nullable', 'integer', 'min:0'],
            'published_year' => ['nullable', 'integer', 'min:0', 'max:' . (date('Y') + 1)],
            'publisher_id' => ['nullable', 'integer', 'exists:publishers,id'],
            'publisher_name' => ['nullable', 'string', 'max:255'],
            'call_number' => ['nullable', 'string', 'max:255'],
            'shelf_section' => ['nullable', 'string', 'max:255'],
            'shelf_row' => ['nullable', 'string', 'max:255'],
            'categories' => ['nullable', 'array'],
            'categories.*' => ['integer', 'exists:categories,id'],
            'subjects' => ['nullable', 'array'],
            'subjects.*' => ['integer', 'exists:subjects,id'],
        ];
    }
}
