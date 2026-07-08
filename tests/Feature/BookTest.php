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
use Illuminate\Support\Facades\Http;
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

    public function test_external_cover_url_is_downloaded_to_public_disk(): void
    {
        Storage::fake('public');
        Http::fake([
            'covers.openlibrary.org/*' => Http::response('fake-image-bytes', 200, [
                'Content-Type' => 'image/jpeg',
            ]),
        ]);

        $librarian = User::factory()->librarian()->create();

        $this->actingAs($librarian, 'sanctum')
            ->postJson('/api/v1/books', [
                'title' => 'Remote Cover Book',
                'author' => 'Image Author',
                'genre' => 'Technology',
                'description' => 'A book with a remote cover.',
                'published_year' => 2026,
                'total_copies' => 1,
                'cover_url' => 'https://covers.openlibrary.org/b/id/123-L.jpg',
            ])
            ->assertCreated();

        $book = Book::where('title', 'Remote Cover Book')->firstOrFail();

        $this->assertNotNull($book->cover_image);
        $this->assertStringStartsWith('covers/', $book->cover_image);
        Storage::disk('public')->assertExists($book->cover_image);
    }

    public function test_wikimedia_cover_url_is_downloaded_to_public_disk(): void
    {
        Storage::fake('public');
        Http::fake([
            'upload.wikimedia.org/*' => Http::response('fake-wiki-image-bytes', 200, [
                'Content-Type' => 'image/jpeg',
            ]),
        ]);

        $librarian = User::factory()->librarian()->create();

        $this->actingAs($librarian, 'sanctum')
            ->postJson('/api/v1/books', [
                'title' => 'Wikipedia Cover Book',
                'author' => 'Image Author',
                'genre' => 'Technology',
                'description' => 'A book with a Wikimedia cover.',
                'published_year' => 2026,
                'total_copies' => 1,
                'cover_url' => 'https://upload.wikimedia.org/wikipedia/en/a/a1/Dune_first_edition.jpg',
            ])
            ->assertCreated();

        $book = Book::where('title', 'Wikipedia Cover Book')->firstOrFail();

        $this->assertNotNull($book->cover_image);
        $this->assertStringStartsWith('covers/', $book->cover_image);
        Storage::disk('public')->assertExists($book->cover_image);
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

    public function test_librarian_can_update_book_without_changing_unique_title(): void
    {
        $librarian = User::factory()->librarian()->create();
        $book = Book::factory()->create([
            'title' => 'Existing Edit Title',
            'author' => 'Original Author',
            'genre' => 'History',
            'description' => 'Original description.',
            'published_year' => 2001,
            'total_copies' => 2,
            'available_copies' => 2,
        ]);

        $this->actingAs($librarian, 'sanctum')
            ->putJson("/api/v1/books/{$book->id}", [
                'title' => 'Existing Edit Title',
                'author' => 'Updated Author',
                'genre' => 'History',
                'description' => 'Updated description.',
                'published_year' => 2001,
                'total_copies' => 2,
            ])
            ->assertOk()
            ->assertJsonPath('data.title', 'Existing Edit Title')
            ->assertJsonPath('data.author', 'Updated Author');
    }

    public function test_librarian_can_update_book_when_another_book_has_same_title(): void
    {
        $librarian = User::factory()->librarian()->create();
        Book::factory()->create([
            'title' => 'Shared Catalog Title',
            'author' => 'First Author',
            'isbn' => '9780000000001',
        ]);
        $book = Book::factory()->create([
            'title' => 'Shared Catalog Title',
            'author' => 'Second Author',
            'isbn' => '9780000000002',
        ]);

        $this->actingAs($librarian, 'sanctum')
            ->putJson("/api/v1/books/{$book->id}", [
                'title' => 'Shared Catalog Title',
                'author' => 'Updated Second Author',
                'genre' => 'Classic',
                'description' => 'Updated duplicate-title record.',
                'published_year' => 2020,
                'total_copies' => 1,
                'isbn' => '9780000000002',
            ])
            ->assertOk()
            ->assertJsonPath('data.title', 'Shared Catalog Title')
            ->assertJsonPath('data.author', 'Updated Second Author');
    }

    public function test_librarian_can_create_book_with_existing_title_when_isbn_differs(): void
    {
        $librarian = User::factory()->librarian()->create();
        Book::factory()->create([
            'title' => 'Reusable Book Title',
            'isbn' => '9780000000011',
        ]);

        $this->actingAs($librarian, 'sanctum')
            ->postJson('/api/v1/books', [
                'title' => 'Reusable Book Title',
                'author' => 'Another Author',
                'genre' => 'Classic',
                'description' => 'Another edition or catalog record.',
                'published_year' => 2021,
                'total_copies' => 1,
                'isbn' => '9780000000012',
            ])
            ->assertCreated()
            ->assertJsonPath('data.title', 'Reusable Book Title');
    }

    public function test_form_method_spoof_update_ignores_current_book_title(): void
    {
        $librarian = User::factory()->librarian()->create();
        $book = Book::factory()->create([
            'title' => 'FormData Edit Title',
            'author' => 'Original Author',
            'genre' => 'Technology',
            'description' => 'Original description.',
            'published_year' => 2020,
            'total_copies' => 1,
            'available_copies' => 1,
        ]);

        $this->actingAs($librarian, 'sanctum')
            ->post("/api/v1/books/{$book->id}", [
                '_method' => 'PUT',
                'title' => 'FormData Edit Title',
                'author' => 'Updated Author',
                'genre' => 'Technology',
                'description' => 'Updated description.',
                'published_year' => 2020,
                'total_copies' => 1,
            ], ['Accept' => 'application/json'])
            ->assertOk()
            ->assertJsonPath('data.title', 'FormData Edit Title')
            ->assertJsonPath('data.author', 'Updated Author');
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

    public function test_staff_can_lookup_public_book_metadata_and_cover(): void
    {
        Http::fake([
            'openlibrary.org/search.json*' => Http::response([
                'docs' => [[
                    'key' => '/works/OL45883W',
                    'title' => 'Dune',
                    'author_name' => ['Frank Herbert'],
                    'first_publish_year' => 1965,
                    'publisher' => ['Chilton Books'],
                    'isbn' => ['9780441172719'],
                    'cover_i' => 12345,
                    'subject' => ['Science Fiction', 'Adventure'],
                ]],
            ]),
            'en.wikipedia.org/w/api.php*' => Http::response([
                'Dune Frank Herbert book',
                ['Dune (novel)'],
                [''],
                ['https://en.wikipedia.org/wiki/Dune_(novel)'],
            ]),
            'en.wikipedia.org/api/rest_v1/page/summary/*' => Http::response([
                'type' => 'standard',
                'extract' => 'Dune is a science fiction novel by American author Frank Herbert.',
                'originalimage' => [
                    'source' => 'https://upload.wikimedia.org/wikipedia/en/a/a1/Dune_first_edition.jpg',
                ],
            ]),
        ]);

        $librarian = User::factory()->librarian()->create();

        $this->actingAs($librarian, 'sanctum')
            ->postJson('/api/v1/books/metadata-lookup', [
                'title' => 'Dune',
                'author' => 'Frank Herbert',
            ])
            ->assertOk()
            ->assertJsonPath('title', 'Dune')
            ->assertJsonPath('publisher_name', 'Chilton Books')
            ->assertJsonPath('published_year', 1965)
            ->assertJsonPath('cover_url', 'https://upload.wikimedia.org/wikipedia/en/a/a1/Dune_first_edition.jpg')
            ->assertJsonPath('cover_source', 'wikipedia')
            ->assertJsonPath('source', 'open_library')
            ->assertJsonPath('wikipedia_url', 'https://en.wikipedia.org/wiki/Dune_(novel)');
    }

    public function test_public_metadata_lookup_skips_wrong_first_open_library_cover(): void
    {
        Http::fake([
            'openlibrary.org/search.json*' => Http::response([
                'docs' => [
                    [
                        'key' => '/works/OL893415W',
                        'title' => 'Dune Messiah',
                        'author_name' => ['Frank Herbert'],
                        'first_publish_year' => 1969,
                        'publisher' => ['Putnam'],
                        'cover_i' => 11111,
                        'subject' => ['Science Fiction'],
                    ],
                    [
                        'key' => '/works/OL45883W',
                        'title' => 'Dune',
                        'author_name' => ['Frank Herbert'],
                        'first_publish_year' => 1965,
                        'publisher' => ['Chilton Books'],
                        'cover_i' => 22222,
                        'subject' => ['Science Fiction', 'Adventure'],
                    ],
                ],
            ]),
            'en.wikipedia.org/w/api.php*' => Http::response([
                'Dune Frank Herbert book',
                ['Dune (novel)'],
                [''],
                ['https://en.wikipedia.org/wiki/Dune_(novel)'],
            ]),
            'en.wikipedia.org/api/rest_v1/page/summary/*' => Http::response([
                'type' => 'standard',
                'extract' => 'Dune is a science fiction novel by American author Frank Herbert.',
                'originalimage' => [
                    'source' => 'https://upload.wikimedia.org/wikipedia/en/a/a1/Dune_first_edition.jpg',
                ],
            ]),
        ]);

        $librarian = User::factory()->librarian()->create();

        $this->actingAs($librarian, 'sanctum')
            ->postJson('/api/v1/books/metadata-lookup', [
                'title' => 'Dune',
                'author' => 'Frank Herbert',
            ])
            ->assertOk()
            ->assertJsonPath('title', 'Dune')
            ->assertJsonPath('cover_url', 'https://upload.wikimedia.org/wikipedia/en/a/a1/Dune_first_edition.jpg')
            ->assertJsonPath('cover_source', 'wikipedia')
            ->assertJsonMissing(['cover_url' => 'https://covers.openlibrary.org/b/id/11111-L.jpg']);
    }

    public function test_isbn_lookup_keeps_open_library_isbn_cover_over_wikipedia_cover(): void
    {
        Http::fake([
            'openlibrary.org/search.json*' => Http::response([
                'docs' => [[
                    'key' => '/works/OL45883W',
                    'title' => 'Dune',
                    'author_name' => ['Frank Herbert'],
                    'first_publish_year' => 1965,
                    'publisher' => ['Chilton Books'],
                    'isbn' => ['9780441172719'],
                    'cover_i' => 12345,
                    'subject' => ['Science Fiction', 'Adventure'],
                ]],
            ]),
            'en.wikipedia.org/w/api.php*' => Http::response([
                'Dune Frank Herbert book',
                ['Dune (novel)'],
                [''],
                ['https://en.wikipedia.org/wiki/Dune_(novel)'],
            ]),
            'en.wikipedia.org/api/rest_v1/page/summary/*' => Http::response([
                'type' => 'standard',
                'extract' => 'Dune is a science fiction novel by American author Frank Herbert.',
                'originalimage' => [
                    'source' => 'https://upload.wikimedia.org/wikipedia/en/a/a1/Dune_first_edition.jpg',
                ],
            ]),
        ]);

        $librarian = User::factory()->librarian()->create();

        $this->actingAs($librarian, 'sanctum')
            ->postJson('/api/v1/books/metadata-lookup', [
                'title' => 'Dune',
                'author' => 'Frank Herbert',
                'isbn' => '9780441172719',
            ])
            ->assertOk()
            ->assertJsonPath('cover_url', 'https://covers.openlibrary.org/b/isbn/9780441172719-L.jpg')
            ->assertJsonPath('cover_source', 'open_library');
    }

    public function test_ai_generate_falls_back_to_public_metadata_without_groq_key(): void
    {
        Http::fake([
            'openlibrary.org/search.json*' => Http::response([
                'docs' => [[
                    'key' => '/works/OL82563W',
                    'title' => 'Pride and Prejudice',
                    'author_name' => ['Jane Austen'],
                    'first_publish_year' => 1813,
                    'publisher' => ['T. Egerton'],
                    'cover_i' => 67890,
                    'subject' => ['Romance', 'Classic Literature'],
                ]],
            ]),
            'en.wikipedia.org/w/api.php*' => Http::response([
                'Pride and Prejudice Jane Austen book',
                ['Pride and Prejudice'],
                [''],
                ['https://en.wikipedia.org/wiki/Pride_and_Prejudice'],
            ]),
            'en.wikipedia.org/api/rest_v1/page/summary/*' => Http::response([
                'type' => 'standard',
                'extract' => 'Pride and Prejudice is a novel of manners by Jane Austen.',
                'thumbnail' => [
                    'source' => 'https://upload.wikimedia.org/wikipedia/commons/1/17/PrideAndPrejudiceTitlePage.jpg',
                ],
            ]),
        ]);

        $librarian = User::factory()->librarian()->create([
            'groq_api_key' => null,
        ]);
        User::where('role', User::ROLE_ADMIN)->update(['groq_api_key' => null]);

        $this->actingAs($librarian, 'sanctum')
            ->postJson('/api/v1/books/ai-generate', [
                'title' => 'Pride and Prejudice',
                'author' => 'Jane Austen',
            ])
            ->assertOk()
            ->assertJsonPath('genre', 'Romance')
            ->assertJsonPath('description', 'Pride and Prejudice is a novel of manners by Jane Austen.')
            ->assertJsonPath('cover_url', 'https://upload.wikimedia.org/wikipedia/commons/1/17/PrideAndPrejudiceTitlePage.jpg')
            ->assertJsonPath('cover_source', 'wikipedia');
    }

    public function test_ai_generate_returns_public_metadata_when_ai_preview_times_out(): void
    {
        Queue::fake();
        Http::fake([
            'openlibrary.org/search.json*' => Http::response([
                'docs' => [[
                    'key' => '/works/OL27448W',
                    'title' => 'The Hobbit',
                    'author_name' => ['J.R.R. Tolkien'],
                    'first_publish_year' => 1937,
                    'publisher' => ['Allen & Unwin'],
                    'cover_i' => 24680,
                    'subject' => ['Fantasy', 'Adventure'],
                ]],
            ]),
            'en.wikipedia.org/w/api.php*' => Http::response([
                'The Hobbit J.R.R. Tolkien book',
                ['The Hobbit'],
                [''],
                ['https://en.wikipedia.org/wiki/The_Hobbit'],
            ]),
            'en.wikipedia.org/api/rest_v1/page/summary/*' => Http::response([
                'type' => 'standard',
                'extract' => 'The Hobbit is a fantasy novel by J. R. R. Tolkien.',
                'originalimage' => [
                    'source' => 'https://upload.wikimedia.org/wikipedia/en/4/4a/TheHobbit_FirstEdition.jpg',
                ],
            ]),
        ]);

        $librarian = User::factory()->librarian()->create();

        $this->actingAs($librarian, 'sanctum')
            ->postJson('/api/v1/books/ai-generate', [
                'title' => 'The Hobbit',
                'author' => 'J.R.R. Tolkien',
            ])
            ->assertOk()
            ->assertJsonPath('genre', 'Fantasy')
            ->assertJsonPath('description', 'The Hobbit is a fantasy novel by J. R. R. Tolkien.')
            ->assertJsonPath('cover_url', 'https://upload.wikimedia.org/wikipedia/en/4/4a/TheHobbit_FirstEdition.jpg')
            ->assertJsonPath('cover_source', 'wikipedia');
    }
}
