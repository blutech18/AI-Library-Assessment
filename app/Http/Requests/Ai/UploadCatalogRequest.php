<?php

namespace App\Http\Requests\Ai;

use App\Models\Book;
use Illuminate\Foundation\Http\FormRequest;

class UploadCatalogRequest extends FormRequest
{
    public function authorize(): bool
    {
        // Librarian/admin only (AC-61).
        return $this->user()->can('create', Book::class);
    }

    public function rules(): array
    {
        return [
            // AC-61: PDF only, max 10 MB (10240 KB).
            'catalog' => ['required', 'file', 'mimes:pdf', 'max:10240'],
        ];
    }
}
