<?php

namespace App\Http\Requests\User;

use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ChangeUserRoleRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('isAdmin', User::class) ?? false;
    }

    public function rules(): array
    {
        return [
            'role' => ['required', 'string', Rule::in([
                User::ROLE_ADMIN,
                User::ROLE_LIBRARIAN,
                User::ROLE_MEMBER,
            ])],
        ];
    }
}
