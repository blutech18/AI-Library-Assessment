<?php

namespace Database\Factories;

use App\Models\Book;
use Illuminate\Database\Eloquent\Factories\Factory;

class BookFactory extends Factory
{
    protected $model = Book::class;

    public function definition(): array
    {
        $copies = $this->faker->numberBetween(1, 5);

        return [
            'title' => $this->faker->sentence(3),
            'author' => $this->faker->name(),
            'isbn' => $this->faker->unique()->isbn13(),
            'genre' => $this->faker->randomElement(['Fiction', 'Science', 'History', 'Fantasy']),
            'description' => $this->faker->paragraph(),
            'total_copies' => $copies,
            'available_copies' => $copies,
            'published_year' => $this->faker->numberBetween(1950, 2024),
            'stock_status' => Book::STATUS_AVAILABLE,
            'ai_status' => 'completed',
        ];
    }

    public function unavailable(): static
    {
        return $this->state(fn () => [
            'available_copies' => 0,
            'stock_status' => Book::STATUS_UNAVAILABLE,
        ]);
    }
}
