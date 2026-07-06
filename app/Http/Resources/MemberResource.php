<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class MemberResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'member_code' => $this->member_code,
            'membership_expires_at' => optional($this->membership_expires_at)->toDateString(),
            'fine_total' => (float) $this->fine_total,
            'fine_paid_total' => (float) $this->fine_paid_total,
            'outstanding_fine' => (float) $this->live_fine_total,
            'risk_level' => $this->risk_level,
            'risk_reason' => $this->risk_reason,
            'active_borrows_count' => $this->whenCounted('activeBorrows'),
            'user' => new UserResource($this->whenLoaded('user')),
            'borrows' => BorrowResource::collection($this->whenLoaded('borrows')),
        ];
    }
}
