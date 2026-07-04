<?php

namespace App\Services;

use App\Models\Book;
use App\Models\Category;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

class BookGenreService
{
    public function syncGenreCategory(Book $book): void
    {
        $genre = trim((string) $book->genre);

        if ($genre === '') {
            return;
        }

        $category = Category::firstOrCreate(
            ['slug' => Str::slug($genre)],
            ['name' => $genre]
        );

        $book->categories()->syncWithoutDetaching([$category->id]);
    }

    public function options(): Collection
    {
        $bookGenres = Book::query()
            ->whereNotNull('genre')
            ->where('genre', '<>', '')
            ->distinct()
            ->orderBy('genre')
            ->pluck('genre');

        $categoryNames = Category::query()
            ->orderBy('name')
            ->pluck('name');

        return $bookGenres
            ->merge($categoryNames)
            ->map(fn ($genre) => trim((string) $genre))
            ->filter()
            ->unique(fn ($genre) => Str::lower($genre))
            ->sort()
            ->values();
    }
}
