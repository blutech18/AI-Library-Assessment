<?php

namespace Tests\Feature;

use App\Jobs\ProcessPdfCatalog;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PdfImportTest extends TestCase
{
    use RefreshDatabase;

    // TC-12 (bonus)
    public function test_non_pdf_files_are_rejected(): void
    {
        $librarian = User::factory()->librarian()->create();

        $this->actingAs($librarian, 'sanctum')
            ->postJson('/api/v1/catalog/upload', [
                'catalog' => UploadedFile::fake()->create('notes.txt', 100, 'text/plain'),
            ])
            ->assertStatus(422);
    }

    public function test_oversized_pdf_is_rejected(): void
    {
        $librarian = User::factory()->librarian()->create();

        $this->actingAs($librarian, 'sanctum')
            ->postJson('/api/v1/catalog/upload', [
                'catalog' => UploadedFile::fake()->create('big.pdf', 11000, 'application/pdf'),
            ])
            ->assertStatus(422);
    }

    public function test_valid_pdf_upload_queues_processing_job(): void
    {
        Storage::fake('local');
        Queue::fake();

        $librarian = User::factory()->librarian()->create();

        $this->actingAs($librarian, 'sanctum')
            ->postJson('/api/v1/catalog/upload', [
                'catalog' => UploadedFile::fake()->create('catalog.pdf', 500, 'application/pdf'),
            ])
            ->assertStatus(202);

        Queue::assertPushed(ProcessPdfCatalog::class);
    }

    public function test_pdf_import_skips_books_with_duplicate_titles_or_isbns(): void
    {
        $librarian = User::factory()->librarian()->create();
        
        // Seed a book with title "Refactoring"
        \App\Models\Book::factory()->create([
            'title' => 'Refactoring',
            'isbn' => '9780201485677',
        ]);

        $this->actingAs($librarian, 'sanctum')
            ->postJson('/api/v1/catalog/confirm', [
                'books' => [
                    // 1. Same title as seeded book, different case (Should skip)
                    [
                        'title' => '  refactoring  ',
                        'author' => 'Martin Fowler',
                        'isbn' => '1234567890',
                    ],
                    // 2. Fresh book (Should import)
                    [
                        'title' => 'Clean Code',
                        'author' => 'Robert C. Martin',
                        'isbn' => '9780132350884',
                    ],
                    // 3. Same ISBN as Book 2 (Should skip)
                    [
                        'title' => 'Clean Architecture',
                        'author' => 'Robert C. Martin',
                        'isbn' => '9780132350884',
                    ],
                    // 4. Same title as Book 2 in same payload (Should skip)
                    [
                        'title' => 'Clean Code',
                        'author' => 'Robert C. Martin',
                        'isbn' => '1122334455',
                    ]
                ]
            ])
            ->assertStatus(200)
            ->assertJsonPath('imported', 1)
            ->assertJsonPath('skipped', 3);

        $this->assertDatabaseHas('books', ['title' => 'Clean Code']);
        $this->assertDatabaseMissing('books', ['title' => 'Clean Architecture']);
    }
}
