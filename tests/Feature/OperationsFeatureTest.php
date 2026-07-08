<?php

namespace Tests\Feature;

use App\Models\Book;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class OperationsFeatureTest extends TestCase
{
    use RefreshDatabase;

    public function test_staff_can_view_csv_import_page(): void
    {
        $librarian = User::factory()->librarian()->create();

        $this->actingAs($librarian)
            ->get('/operations/import')
            ->assertOk()
            ->assertSee('CSV Import');
    }

    public function test_staff_can_import_books_from_csv(): void
    {
        $librarian = User::factory()->librarian()->create();

        $csv = "title,author,isbn,genre,description,total_copies\n";
        $csv .= "The Hobbit,J.R.R. Tolkien,9780547928227,Fantasy,Classic adventure,3\n";

        $tempFile = tempnam(sys_get_temp_dir(), 'csv');
        file_put_contents($tempFile, $csv);

        $this->actingAs($librarian)
            ->post('/operations/import-csv', [
                'csv_file' => new \Illuminate\Http\UploadedFile(
                    $tempFile,
                    'books.csv',
                    'text/csv',
                    null,
                    true
                ),
            ])
            ->assertRedirect(route('operations.import'));

        @unlink($tempFile);

        $this->assertDatabaseHas('books', [
            'title' => 'The Hobbit',
            'author' => 'J.R.R. Tolkien',
        ]);

        $book = Book::where('title', 'The Hobbit')->first();
        $this->assertEquals(3, $book->total_copies);
        $this->assertEquals(3, $book->available_copies);
    }
}
