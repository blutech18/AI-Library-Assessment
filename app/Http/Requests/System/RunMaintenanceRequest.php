<?php

namespace App\Http\Requests\System;

use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;

class RunMaintenanceRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('isStaff', User::class) ?? false;
    }

    public function rules(): array
    {
        return [];
    }
}
