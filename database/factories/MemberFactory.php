<?php

namespace Database\Factories;

use App\Models\Member;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

class MemberFactory extends Factory
{
    protected $model = Member::class;

    public function definition(): array
    {
        return [
            'user_id' => User::factory()->member(),
            'membership_expires_at' => now()->addYear(),
            'fine_total' => 0,
        ];
    }

    public function expired(): static
    {
        return $this->state(fn () => [
            'membership_expires_at' => now()->subDay(),
        ]);
    }
}
