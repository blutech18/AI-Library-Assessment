<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class BookMetadataResource extends JsonResource
{
    public static $wrap = null;

    public function toArray(Request $request): array
    {
        return [
            'genre' => $this->resource['genre'] ?? null,
            'description' => $this->resource['description'] ?? null,
            'published_year' => $this->resource['published_year'] ?? null,
            'publisher_name' => $this->resource['publisher_name'] ?? null,
            'categories' => $this->resource['categories'] ?? [],
            'category_ids' => $this->resource['category_ids'] ?? [],
        ];
    }
}
