<?php

namespace Database\Factories;

use App\Models\Book;
use App\Models\Member;
use App\Models\Reservation;
use Illuminate\Database\Eloquent\Factories\Factory;

class ReservationFactory extends Factory
{
    protected $model = Reservation::class;

    public function definition(): array
    {
        return [
            'book_id' => Book::factory(),
            'member_id' => Member::factory(),
            'status' => Reservation::STATUS_PENDING,
            'reserved_at' => now(),
        ];
    }
}
