<?php

namespace App\Http\Requests\Book;

use App\Models\Book;
use Illuminate\Foundation\Http\FormRequest;

class DeleteBookRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('delete', $this->route('book'));
    }

    public function rules(): array
    {
        return [
            'password' => ['required', 'string'],
        ];
    }
}
