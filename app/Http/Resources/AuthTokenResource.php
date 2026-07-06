<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class AuthTokenResource extends JsonResource
{
    public static $wrap = null;

    public function toArray(Request $request): array
    {
        $data = [
            'user' => new UserResource($this->resource['user']),
            'token' => $this->resource['token'],
        ];

        if (isset($this->resource['redirect'])) {
            $data['redirect'] = $this->resource['redirect'];
        }

        return $data;
    }
}
