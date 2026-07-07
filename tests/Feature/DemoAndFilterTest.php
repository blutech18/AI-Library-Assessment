<?php

namespace Tests\Feature;

use App\Models\Book;
use App\Models\BookStock;
use App\Models\Category;
use App\Models\User;
use App\Models\Member;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DemoAndFilterTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_switch_roles_in_session(): void
    {
        $admin = User::factory()->admin()->create();
        // Create a member so switching to member finds one
        $member = Member::create([
            'user_id' => User::factory()->create()->id,
            'member_code' => 'MB-99999',
            'membership_status' => 'active',
            'membership_expires_at' => now()->addYear(),
        ]);

        // 1. Switch to librarian
        $response = $this->actingAs($admin)
            ->post('/demo/switch-role', ['role' => 'librarian']);

        $response->assertRedirect(route('librarian.dashboard'));
        $this->assertEquals('librarian', session('demo_role'));

        // 2. Switch to member
        $response = $this->actingAs($admin)
            ->post('/demo/switch-role', ['role' => 'member']);

        $response->assertRedirect(route('member.dashboard'));
        $this->assertEquals('member', session('demo_role'));
        $this->assertEquals($member->id, session('demo_member_id'));
        $this->assertEquals($member->id, session('demo_member_id'));
    }

    public function test_non_admin_cannot_switch_roles_in_session(): void
    {
        $librarian = User::factory()->librarian()->create();

        $response = $this->actingAs($librarian)
            ->post('/demo/switch-role', ['role' => 'member']);

        $response->assertForbidden(); // non-admins are not allowed to switch demo role
        $this->assertNull(session('demo_role'));
    }

    public function test_admin_can_trigger_circulation_checks(): void
    {
        $admin = User::factory()->admin()->create();

        $response = $this->actingAs($admin)
            ->postJson('/demo/run-maintenance');

        $response->assertOk()
            ->assertJson(['success' => true]);
    }

    public function test_books_manage_page_filters(): void
    {
        $librarian = User::factory()->librarian()->create();

        // Create books with different status and publish years
        $book1 = Book::factory()->create([
            'title' => 'Book One',
            'ai_status' => 'processing',
            'published_year' => now()->year,
            'available_copies' => 2,
            'total_copies' => 2,
        ]);
        $book2 = Book::factory()->create([
            'title' => 'Book Two',
            'ai_status' => 'completed',
            'published_year' => now()->subYears(10)->year,
            'available_copies' => 0,
            'total_copies' => 2,
        ]);

        // Filter by AI status
        $response = $this->actingAs($librarian)
            ->get('/books?ai_status=processing');
        $response->assertOk();
        $response->assertViewHas('books', function($books) {
            return $books->contains('title', 'Book One') && !$books->contains('title', 'Book Two');
        });

        // Filter by availability
        $response = $this->actingAs($librarian)
            ->get('/books?available=1');
        $response->assertOk();
        $response->assertViewHas('books', function($books) {
            return $books->contains('title', 'Book One') && !$books->contains('title', 'Book Two');
        });

        // Filter by date filter (this year)
        $response = $this->actingAs($librarian)
            ->get('/books?date_filter=this_year');
        $response->assertOk();
        $response->assertViewHas('books', function($books) {
            return $books->contains('title', 'Book One') && !$books->contains('title', 'Book Two');
        });
    }

    public function test_catalog_page_filters_by_category_and_available_copies(): void
    {
        $librarian = User::factory()->librarian()->create();
        $category = Category::factory()->create(['name' => 'History']);

        $availableBook = Book::factory()->create([
            'title' => 'Available History',
            'available_copies' => 2,
            'total_copies' => 2,
        ]);
        $availableBook->categories()->attach($category->id);

        $unavailableBook = Book::factory()->create([
            'title' => 'Unavailable History',
            'available_copies' => 0,
            'total_copies' => 2,
        ]);
        $unavailableBook->categories()->attach($category->id);

        $otherCategoryBook = Book::factory()->create([
            'title' => 'Available Science',
            'available_copies' => 3,
            'total_copies' => 3,
        ]);

        $response = $this->actingAs($librarian)
            ->get('/catalog?category=' . $category->slug . '&available=1');

        $response->assertOk();
        $response->assertSee('Available History');
        $response->assertDontSee('Unavailable History');
        $response->assertDontSee('Available Science');
    }

    public function test_catalog_book_card_shows_processing_badge_for_ai_jobs(): void
    {
        $member = Member::factory()->create();

        Book::factory()->create([
            'title' => 'Queued Metadata Book',
            'ai_status' => 'processing',
            'stock_status' => Book::STATUS_AVAILABLE,
            'available_copies' => 1,
            'total_copies' => 1,
        ]);

        $this->actingAs($member->user)
            ->get(route('books.index'))
            ->assertOk()
            ->assertSee('Queued Metadata Book')
            ->assertSee('Processing...');
    }

    public function test_stock_management_page_filters(): void
    {
        $librarian = User::factory()->librarian()->create();

        // Create books & stock history
        $book1 = Book::factory()->create([
            'title' => 'Stock Alpha',
            'stock_status' => 'available',
        ]);
        $book2 = Book::factory()->create([
            'title' => 'Stock Beta',
            'stock_status' => 'upcoming',
        ]);

        BookStock::create([
            'book_id' => $book1->id,
            'quantity' => 10,
            'status' => 'received',
            'received_date' => now(),
        ]);

        BookStock::create([
            'book_id' => $book2->id,
            'quantity' => 5,
            'status' => 'pending',
            'expected_date' => now(),
        ]);

        // Filter by stock status
        $response = $this->actingAs($librarian)
            ->get('/stock?stock_status=available');
        $response->assertOk();
        $response->assertViewHas('books', function($books) {
            return $books->contains('title', 'Stock Alpha') && !$books->contains('title', 'Stock Beta');
        });

        // Filter by Action: Mark received (Pending)
        $response = $this->actingAs($librarian)
            ->get('/stock?action=pending');
        $response->assertOk();
        $response->assertViewHas('books', function($books) {
            return $books->contains('title', 'Stock Beta') && !$books->contains('title', 'Stock Alpha');
        });
    }
}
