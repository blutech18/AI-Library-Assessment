<?php

namespace Database\Factories;

use App\Models\Member;
use App\Models\Visit;
use Illuminate\Database\Eloquent\Factories\Factory;

class VisitFactory extends Factory
{
    protected $model = Visit::class;

    public function definition(): array
    {
        $checkedIn = now()->subMinutes(fake()->numberBetween(20, 180));

        return [
            'member_id' => Member::factory(),
            'checked_in_at' => $checkedIn,
            'checked_out_at' => $checkedIn->copy()->addMinutes(fake()->numberBetween(20, 180)),
            'purpose' => fake()->randomElement(['Study', 'Borrow / Return', 'Research', 'Computer Use']),
            'checkout_type' => Visit::CHECKOUT_MANUAL,
        ];
    }

    public function active(): static
    {
        return $this->state(fn () => [
            'checked_in_at' => now()->subMinutes(25),
            'checked_out_at' => null,
            'checkout_type' => null,
        ]);
    }
}
