<?php

namespace Tests\Feature;

use App\Http\Resources\BorrowResource;
use App\Jobs\GenerateRecommendations;
use App\Models\Book;
use App\Models\Borrow;
use App\Models\Member;
use App\Models\Review;
use App\Models\User;
use App\Services\GroqService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class RequestedImprovementsTest extends TestCase
{
    use RefreshDatabase;

    public function test_member_catalog_still_shows_returned_books_and_recommendations_show_high_rated_preferences(): void
    {
        $member = Member::factory()->create();

        $returnedBook = Book::factory()->create([
            'title' => 'Returned Fantasy',
            'genre' => 'Fantasy',
        ]);
        $preferredBook = Book::factory()->create([
            'title' => 'Highly Rated Fantasy',
            'genre' => 'Fantasy',
        ]);

        Borrow::factory()->returned()->create([
            'member_id' => $member->id,
            'book_id' => $returnedBook->id,
        ]);
        Review::create([
            'member_id' => $member->id,
            'book_id' => $returnedBook->id,
            'rating' => 5,
            'comment' => 'Loved this genre.',
        ]);
        Review::create([
            'member_id' => Member::factory()->create()->id,
            'book_id' => $preferredBook->id,
            'rating' => 5,
            'comment' => 'Excellent.',
        ]);

        $this->actingAs($member->user)
            ->get('/catalog')
            ->assertOk()
            ->assertSee('Returned Fantasy')
            ->assertDontSee('Highly Rated For You');

        $this->actingAs($member->user)
            ->get('/recommendations')
            ->assertOk()
            ->assertSee('Highly Rated For You')
            ->assertSee('Highly Rated Fantasy');
    }

    public function test_active_borrow_past_due_displays_as_overdue_with_live_fine(): void
    {
        $member = Member::factory()->create();
        $book = Book::factory()->create();
        $borrow = Borrow::factory()->create([
            'member_id' => $member->id,
            'book_id' => $book->id,
            'status' => Borrow::STATUS_ACTIVE,
            'due_date' => now()->subDays(3),
            'fine_amount' => 0,
        ]);

        $resource = (new BorrowResource($borrow->fresh(['book', 'member'])))->resolve();

        $this->assertSame(Borrow::STATUS_OVERDUE, $resource['status']);
        $this->assertSame(Borrow::STATUS_ACTIVE, $resource['stored_status']);
        $this->assertEquals(1.50, $resource['fine_amount']);
        $this->assertEquals(1.50, $member->fresh()->live_fine_total);
    }

    public function test_recommendations_use_borrowed_and_reviewed_genres_and_skip_borrowed_books(): void
    {
        $member = Member::factory()->create();
        $borrowed = Book::factory()->create(['title' => 'Borrowed History', 'genre' => 'History']);
        $recommended = Book::factory()->create(['title' => 'Recommended History', 'genre' => 'History']);
        $unrelated = Book::factory()->create(['title' => 'Unrelated Romance', 'genre' => 'Romance']);

        Borrow::factory()->returned()->create([
            'member_id' => $member->id,
            'book_id' => $borrowed->id,
        ]);
        Review::create([
            'member_id' => $member->id,
            'book_id' => $borrowed->id,
            'rating' => 5,
            'comment' => 'More like this.',
        ]);
        Review::create([
            'member_id' => Member::factory()->create()->id,
            'book_id' => $recommended->id,
            'rating' => 5,
            'comment' => 'Strong pick.',
        ]);
        Review::create([
            'member_id' => Member::factory()->create()->id,
            'book_id' => $unrelated->id,
            'rating' => 5,
            'comment' => 'Good but unrelated.',
        ]);

        (new GenerateRecommendations($member->id))->handle(app(GroqService::class));

        $ids = Cache::get(GenerateRecommendations::cacheKey($member->id));

        $this->assertContains($recommended->id, $ids);
        $this->assertNotContains($borrowed->id, $ids);
    }

    public function test_pdf_upload_accepts_file_alias_and_queues_processing(): void
    {
        Storage::fake('local');
        Queue::fake();

        $librarian = User::factory()->librarian()->create();

        $this->actingAs($librarian, 'sanctum')
            ->postJson('/api/v1/catalog/upload', [
                'file' => UploadedFile::fake()->create('catalog.pdf', 2048, 'application/pdf'),
            ])
            ->assertStatus(202);

        Queue::assertPushed(\App\Jobs\ProcessPdfCatalog::class);
    }
}
