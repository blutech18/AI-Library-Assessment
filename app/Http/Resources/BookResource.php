<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class BookResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'title' => $this->title,
            'author' => $this->author,
            'authors' => $this->whenLoaded('authors', function () {
                return $this->authors->map(fn ($author) => [
                    'id' => $author->id,
                    'name' => $author->name,
                    'slug' => $author->slug,
                ])->values();
            }),
            'isbn' => $this->isbn,
            'genre' => $this->genre,
            'description' => $this->description,
            'cover_image' => $this->cover_image ? asset('storage/' . $this->cover_image) : null,
            'total_copies' => $this->total_copies,
            'available_copies' => $this->available_copies,
            'published_year' => $this->published_year,
            'publisher' => $this->whenLoaded('publisher', function () {
                return $this->publisher ? [
                    'id' => $this->publisher->id,
                    'name' => $this->publisher->name,
                    'slug' => $this->publisher->slug,
                    'website' => $this->publisher->website,
                ] : null;
            }),
            'call_number' => $this->call_number,
            'shelf_section' => $this->shelf_section,
            'shelf_row' => $this->shelf_row,
            'stock_status' => $this->stock_status,
            'ai_status' => $this->ai_status,
            'avg_rating' => $this->avg_rating,
            'review_count' => $this->review_count,
            'categories' => CategoryResource::collection($this->whenLoaded('categories')),
            'subjects' => SubjectResource::collection($this->whenLoaded('subjects')),
            'reviews' => ReviewResource::collection($this->whenLoaded('reviews')),
            'created_at' => $this->created_at,
        ];
    }
}
