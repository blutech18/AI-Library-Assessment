<?php

namespace App\Http\Requests\User;

use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;

class UpdateMemberRoleRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('isAdmin', User::class) ?? false;
    }

    public function rules(): array
    {
        return [
            'role' => ['required', 'in:' . User::ROLE_LIBRARIAN . ',' . User::ROLE_MEMBER],
        ];
    }
}
