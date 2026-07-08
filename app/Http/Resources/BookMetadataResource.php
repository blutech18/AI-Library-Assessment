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
            'title' => $this->resource['title'] ?? null,
            'author' => $this->resource['author'] ?? null,
            'isbn' => $this->resource['isbn'] ?? null,
            'genre' => $this->resource['genre'] ?? null,
            'description' => $this->resource['description'] ?? null,
            'published_year' => $this->resource['published_year'] ?? null,
            'publisher_name' => $this->resource['publisher_name'] ?? null,
            'categories' => $this->resource['categories'] ?? [],
            'category_ids' => $this->resource['category_ids'] ?? [],
            'cover_url' => $this->resource['cover_url'] ?? null,
            'cover_source' => $this->resource['cover_source'] ?? null,
            'source' => $this->resource['source'] ?? null,
            'source_url' => $this->resource['source_url'] ?? null,
            'wikipedia_url' => $this->resource['wikipedia_url'] ?? null,
        ];
    }
}
