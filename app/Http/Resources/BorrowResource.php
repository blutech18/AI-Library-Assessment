<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class BorrowResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'status' => $this->display_status,
            'stored_status' => $this->status,
            'borrowed_at' => optional($this->borrowed_at)->toDateTimeString(),
            'due_date' => optional($this->due_date)->toDateTimeString(),
            'returned_at' => optional($this->returned_at)->toDateTimeString(),
            'fine_amount' => (float) $this->live_fine_amount,
            'book' => new BookResource($this->whenLoaded('book')),
            'member' => new MemberResource($this->whenLoaded('member')),
        ];
    }
}
