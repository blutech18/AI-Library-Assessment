<?php

namespace Tests\Unit;

use App\Models\Book;
use App\Models\BookStock;
use App\Models\Category;
use App\Models\Member;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_seeder_creates_correct_counts(): void
    {
        $this->seed(DatabaseSeeder::class);

        // TestCase::setUp() creates an additional admin with groq_api_key,
        // so we check for the seeder-created admin (no groq_api_key).
        $this->assertEquals(1, User::where('role', User::ROLE_ADMIN)->whereNull('groq_api_key')->count(), 'Admin count from seeder');
        $this->assertEquals(1, User::where('role', User::ROLE_LIBRARIAN)->count(), 'Librarian count');
        $this->assertEquals(3, User::where('role', User::ROLE_MEMBER)->count(), 'Member user count');
        $this->assertEquals(3, Member::count(), 'Member records count');
        $this->assertEquals(20, Book::count(), 'Book count');
        $this->assertEquals(5, Category::count(), 'Category count');
    }
}
