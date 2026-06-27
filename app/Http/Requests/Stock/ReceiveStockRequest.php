<?php

namespace App\Http\Requests\Stock;

use App\Models\Book;
use Illuminate\Foundation\Http\FormRequest;

class ReceiveStockRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('manageStock', Book::class);
    }

    public function rules(): array
    {
        return [];
    }
}
