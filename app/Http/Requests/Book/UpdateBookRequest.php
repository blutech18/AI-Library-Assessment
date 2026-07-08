<?php

namespace App\Http\Requests\Book;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateBookRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('update', $this->route('book'));
    }

    public function rules(): array
    {
        $bookId = $this->route('book')->id;

        return [
            'title' => ['sometimes', 'required', 'string', 'max:255'],
            'author' => ['sometimes', 'required', 'string', 'max:255'],
            'author_ids' => ['nullable', 'array'],
            'author_ids.*' => ['integer', 'exists:authors,id'],
            'isbn' => ['nullable', 'string', 'max:20', Rule::unique('books', 'isbn')->ignore($bookId)],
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
