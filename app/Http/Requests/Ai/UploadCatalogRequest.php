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
            'catalog' => ['required_without:file', 'file', 'mimes:pdf', 'max:10240'],
            'file' => ['required_without:catalog', 'file', 'mimes:pdf', 'max:10240'],
        ];
    }

    public function messages(): array
    {
        return [
            'catalog.max' => 'PDF files can be up to 10 MB. If a smaller file fails, check PHP upload_max_filesize and post_max_size.',
            'file.max' => 'PDF files can be up to 10 MB. If a smaller file fails, check PHP upload_max_filesize and post_max_size.',
        ];
    }
}
