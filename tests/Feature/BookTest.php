<?php

namespace Tests\Feature;

use App\Events\BookCreated;
use App\Jobs\GenerateBookMetadata;
use App\Listeners\DispatchBookMetadataGeneration;
use App\Models\Book;
use App\Models\Category;
use App\Models\Borrow;
use App\Models\Member;
use App\Models\Reservation;
use App\Models\Review;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class BookTest extends TestCase
{
    use RefreshDatabase;

    // TC-02
    public function test_member_cannot_create_a_book(): void
    {
        $member = Member::factory()->create();

        $this->actingAs($member->user, 'sanctum')
            ->postJson('/api/v1/books', [
                'title' => 'Test',
                'author' => 'Author',
            ])
            ->assertForbidden();
    }

    public function test_librarian_can_create_a_book(): void
    {
        $librarian = User::factory()->librarian()->create();

        $this->actingAs($librarian, 'sanctum')
            ->postJson('/api/v1/books', [
                'title' => 'Clean Architecture',
                'author' => 'Robert C. Martin',
                'total_copies' => 4,
            ])
            ->assertCreated()
            ->assertJsonPath('data.available_copies', 4);

        $this->assertDatabaseHas('books', ['title' => 'Clean Architecture']);
    }

    public function test_admin_and_librarian_can_retrieve_paginated_books_fifteen_per_page(): void
    {
        Book::factory()->count(16)->create();

        foreach ([User::factory()->admin()->create(), User::factory()->librarian()->create()] as $user) {
            $this->actingAs($user, 'sanctum')
                ->getJson('/api/v1/books')
                ->assertOk()
                ->assertJsonCount(15, 'data')
                ->assertJsonPath('meta.per_page', 15)
                ->assertJsonPath('meta.total', 16);
        }
    }

    public function test_authenticated_user_can_retrieve_a_single_book_with_categories_and_average_rating(): void
    {
        $member = Member::factory()->create();
        $book = Book::factory()->create();
        $category = Category::factory()->create(['name' => 'Science Fiction']);
        $book->categories()->attach($category->id);

        Review::create([
            'book_id' => $book->id,
            'member_id' => $member->id,
            'rating' => 4,
            'comment' => 'Good read.',
        ]);

        Review::create([
            'book_id' => $book->id,
            'member_id' => Member::factory()->create()->id,
            'rating' => 2,
            'comment' => 'Not my favorite.',
        ]);

        $this->actingAs($member->user, 'sanctum')
            ->getJson("/api/v1/books/{$book->id}")
            ->assertOk()
            ->assertJsonPath('data.id', $book->id)
            ->assertJsonPath('data.categories.0.name', 'Science Fiction')
            ->assertJsonPath('data.avg_rating', 3);
    }

    public function test_cover_image_is_uploaded_to_public_disk_and_path_saved_to_book(): void
    {
        Storage::fake('public');

        $librarian = User::factory()->librarian()->create();
        $cover = UploadedFile::fake()->image('cover.jpg');

        $this->actingAs($librarian, 'sanctum')
            ->withHeader('Accept', 'application/json')
            ->post('/api/v1/books', [
                'title' => 'Cover Upload Book',
                'author' => 'Image Author',
                'genre' => 'Technology',
                'description' => 'A book with a cover upload.',
                'published_year' => 2026,
                'total_copies' => 1,
                'cover_image' => $cover,
            ])
            ->assertCreated();

        $book = Book::where('title', 'Cover Upload Book')->firstOrFail();

        $this->assertNotNull($book->cover_image);
        $this->assertStringStartsWith('covers/', $book->cover_image);
        Storage::disk('public')->assertExists($book->cover_image);
        $this->assertDatabaseHas('books', [
            'id' => $book->id,
            'cover_image' => $book->cover_image,
        ]);
    }

    public function test_admin_or_librarian_can_delete_book_and_related_borrows_and_reservations_cascade(): void
    {
        $librarian = User::factory()->librarian()->create([
            'password' => 'password123',
        ]);
        $member = Member::factory()->create();
        $book = Book::factory()->create();

        Borrow::factory()->create([
            'book_id' => $book->id,
            'member_id' => $member->id,
        ]);

        Reservation::factory()->create([
            'book_id' => $book->id,
            'member_id' => $member->id,
        ]);

        $this->actingAs($librarian, 'sanctum')
            ->deleteJson("/api/v1/books/{$book->id}", [
                'password' => 'password123',
            ])
            ->assertNoContent();

        $this->assertDatabaseMissing('books', ['id' => $book->id]);
        $this->assertDatabaseMissing('borrows', ['book_id' => $book->id]);
        $this->assertDatabaseMissing('reservations', ['book_id' => $book->id]);
    }

    // TC-11 (bonus)
    public function test_book_created_event_is_registered_to_metadata_generation_listener(): void
    {
        Event::fake();

        Event::assertListening(
            BookCreated::class,
            DispatchBookMetadataGeneration::class
        );
    }

    public function test_book_created_event_dispatches_metadata_job(): void
    {
        Queue::fake();
        Event::fake([BookCreated::class]);

        $librarian = User::factory()->librarian()->create();

        $this->actingAs($librarian, 'sanctum')
            ->postJson('/api/v1/books', [
                'title' => 'Only Title And Author',
                'author' => 'Some Author',
            ])
            ->assertCreated();

        Event::assertDispatched(BookCreated::class);
    }

    public function test_book_created_with_only_title_author_queues_the_job(): void
    {
        Queue::fake();

        $librarian = User::factory()->librarian()->create();

        $this->actingAs($librarian, 'sanctum')
            ->postJson('/api/v1/books', [
                'title' => 'Needs AI',
                'author' => 'AI Author',
            ])
            ->assertCreated();

        Queue::assertPushed(GenerateBookMetadata::class);
    }

    public function test_book_update_with_empty_metadata_queues_the_job(): void
    {
        Queue::fake();

        $librarian = User::factory()->librarian()->create();
        $book = \App\Models\Book::factory()->create([
            'genre' => 'Old Genre',
            'description' => 'Old Description',
            'published_year' => 2000,
        ]);

        $this->actingAs($librarian, 'sanctum')
            ->putJson("/api/v1/books/{$book->id}", [
                'title' => 'Clean Code',
                'author' => 'Robert C. Martin',
                'genre' => '',
                'description' => '',
                'published_year' => '',
            ])
            ->assertOk();

        Queue::assertPushed(GenerateBookMetadata::class);
    }

    public function test_can_retry_failed_ai_job(): void
    {
        Queue::fake();

        $librarian = User::factory()->librarian()->create();
        $book = \App\Models\Book::factory()->create(['ai_status' => 'failed']);

        $this->actingAs($librarian, 'sanctum')
            ->postJson("/api/v1/books/{$book->id}/ai-retry")
            ->assertOk();

        $this->assertDatabaseHas('books', [
            'id' => $book->id,
            'ai_status' => 'pending',
        ]);

        Queue::assertPushed(GenerateBookMetadata::class);
    }

    public function test_can_fetch_ai_stats(): void
    {
        $librarian = User::factory()->librarian()->create();

        $this->actingAs($librarian, 'sanctum')
            ->getJson('/api/v1/catalog/ai-stats')
            ->assertOk()
            ->assertJsonStructure([
                'metrics' => ['processing', 'completed', 'failed', 'latency'],
                'queue',
                'latest',
                'recently_processed',
                'selectable_books',
            ]);
    }

    public function test_staff_can_generate_tags_for_chosen_book(): void
    {
        Queue::fake();

        $librarian = User::factory()->librarian()->create();
        $book = \App\Models\Book::factory()->create([
            'ai_status' => 'completed',
            'title' => 'Design Patterns',
            'author' => 'Erich Gamma',
        ]);

        $this->actingAs($librarian, 'sanctum')
            ->postJson("/api/v1/books/{$book->id}/ai-retry")
            ->assertOk();

        $this->assertDatabaseHas('books', [
            'id' => $book->id,
            'ai_status' => 'pending',
        ]);

        Queue::assertPushed(GenerateBookMetadata::class);
    }
}
