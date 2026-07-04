<?php

namespace App\Http\Requests\Reservation;

use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;

class ApproveReservationRequest extends FormRequest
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
