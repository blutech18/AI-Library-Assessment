<?php

namespace Tests\Feature;

use App\Events\BookCreated;
use App\Jobs\GenerateBookMetadata;
use App\Models\Member;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Queue;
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

    // TC-11 (bonus)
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
            ]);
    }
}
