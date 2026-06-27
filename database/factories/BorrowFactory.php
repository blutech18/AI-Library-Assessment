<?php

namespace Database\Factories;

use App\Models\Book;
use App\Models\Borrow;
use App\Models\Member;
use Illuminate\Database\Eloquent\Factories\Factory;

class BorrowFactory extends Factory
{
    protected $model = Borrow::class;

    public function definition(): array
    {
        return [
            'book_id' => Book::factory(),
            'member_id' => Member::factory(),
            'borrowed_at' => now()->subDays(7),
            'due_date' => now()->addDays(7),
            'status' => Borrow::STATUS_ACTIVE,
            'fine_amount' => 0,
        ];
    }

    public function returned(): static
    {
        return $this->state(fn () => [
            'returned_at' => now(),
            'status' => Borrow::STATUS_RETURNED,
        ]);
    }
}
