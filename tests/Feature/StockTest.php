<?php

namespace Tests\Feature;

use App\Models\Book;
use App\Models\BookStock;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StockTest extends TestCase
{
    use RefreshDatabase;

    // TC-09
    public function test_stock_status_becomes_upcoming_with_pending_stock_and_no_copies(): void
    {
        $book = Book::factory()->create(['total_copies' => 0, 'available_copies' => 0]);

        BookStock::create([
            'book_id' => $book->id,
            'quantity' => 5,
            'expected_date' => now()->addDays(10),
            'status' => BookStock::STATUS_PENDING,
        ]);

        $book->refreshStockStatus();

        $this->assertEquals(Book::STATUS_UPCOMING, $book->fresh()->stock_status);
    }

    // TC-10
    public function test_receiving_stock_increments_copies(): void
    {
        $librarian = User::factory()->librarian()->create();
        $book = Book::factory()->create(['total_copies' => 2, 'available_copies' => 2]);

        $stock = BookStock::create([
            'book_id' => $book->id,
            'quantity' => 3,
            'expected_date' => now()->addDays(2),
            'status' => BookStock::STATUS_PENDING,
        ]);

        $this->actingAs($librarian, 'sanctum')
            ->putJson("/api/v1/stocks/{$stock->id}/receive")
            ->assertOk();

        $book->refresh();
        $this->assertEquals(5, $book->total_copies);
        $this->assertEquals(5, $book->available_copies);
    }

    public function test_upcoming_book_is_filterable_via_api(): void
    {
        $librarian = User::factory()->librarian()->create();
        $book = Book::factory()->create(['total_copies' => 0, 'available_copies' => 0]);
        BookStock::create([
            'book_id' => $book->id,
            'quantity' => 5,
            'expected_date' => now()->addDays(10),
            'status' => BookStock::STATUS_PENDING,
        ]);
        $book->refreshStockStatus();

        $this->actingAs($librarian, 'sanctum')
            ->getJson('/api/v1/books?stock_status=upcoming')
            ->assertOk()
            ->assertJsonPath('data.0.id', $book->id);
    }
}
