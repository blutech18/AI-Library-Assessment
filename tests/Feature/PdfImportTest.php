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
}
