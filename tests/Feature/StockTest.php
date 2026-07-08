<?php

namespace Tests\Feature;

use App\Models\Book;
use App\Models\BookStock;
use App\Models\Member;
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

    public function test_receiving_stock_is_idempotent_for_already_received_batch(): void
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

    public function test_stock_resource_only_exposes_current_batch_fields(): void
    {
        $librarian = User::factory()->librarian()->create();
        $book = Book::factory()->create(['total_copies' => 0, 'available_copies' => 0]);

        BookStock::create([
            'book_id' => $book->id,
            'quantity' => 2,
            'expected_date' => now()->addDays(3),
            'notes' => 'Supplier delivery',
            'status' => BookStock::STATUS_PENDING,
        ]);

        $this->actingAs($librarian, 'sanctum')
            ->getJson("/api/v1/books/{$book->id}/stocks")
            ->assertOk()
            ->assertJsonPath('data.0.quantity', 2)
            ->assertJsonPath('data.0.notes', 'Supplier delivery')
            ->assertJsonMissingPath('data.0.accession_number')
            ->assertJsonMissingPath('data.0.barcode')
            ->assertJsonMissingPath('data.0.label')
            ->assertJsonMissingPath('data.0.shelf_id')
            ->assertJsonMissingPath('data.0.copy_id');
    }

    public function test_borrowing_still_fails_at_zero_copies_with_pending_stock(): void
    {
        $librarian = User::factory()->librarian()->create();
        $member = Member::factory()->create();
        $book = Book::factory()->create(['total_copies' => 0, 'available_copies' => 0]);

        BookStock::create([
            'book_id' => $book->id,
            'quantity' => 4,
            'expected_date' => now()->addDays(5),
            'status' => BookStock::STATUS_PENDING,
        ]);
        $book->refreshStockStatus();

        $this->actingAs($librarian, 'sanctum')
            ->postJson('/api/v1/borrows', [
                'book_id' => $book->id,
                'member_id' => $member->id,
            ])
            ->assertStatus(422);

        $book->refresh();
        $this->assertEquals(0, $book->total_copies);
        $this->assertEquals(0, $book->available_copies);
        $this->assertEquals(Book::STATUS_UPCOMING, $book->stock_status);
    }

    public function test_one_hundred_e2_stock_counter_scenarios_follow_current_schema(): void
    {
        $librarian = User::factory()->librarian()->create();

        foreach ($this->e2StockScenarios() as $scenario) {
            $book = Book::factory()->create([
                'title' => 'E2 Scenario ' . $scenario['case'],
                'total_copies' => $scenario['total'],
                'available_copies' => $scenario['available'],
                'stock_status' => Book::STATUS_AVAILABLE,
            ]);

            $stock = BookStock::create([
                'book_id' => $book->id,
                'quantity' => $scenario['quantity'],
                'expected_date' => now()->addDays($scenario['expected_offset']),
                'received_date' => $scenario['status'] === BookStock::STATUS_RECEIVED ? now()->subDays(1) : null,
                'notes' => 'E2 scenario ' . $scenario['case'],
                'status' => $scenario['status'],
            ]);

            if ($scenario['receive']) {
                $this->actingAs($librarian, 'sanctum')
                    ->putJson("/api/v1/stocks/{$stock->id}/receive")
                    ->assertOk();
            } else {
                $book->refreshStockStatus();
            }

            $book->refresh();
            $stock->refresh();

            $this->assertEquals(
                $scenario['expected_total'],
                $book->total_copies,
                'Scenario ' . $scenario['case'] . ' total_copies mismatch.'
            );
            $this->assertEquals(
                $scenario['expected_available'],
                $book->available_copies,
                'Scenario ' . $scenario['case'] . ' available_copies mismatch.'
            );
            $this->assertEquals(
                $scenario['expected_book_status'],
                $book->stock_status,
                'Scenario ' . $scenario['case'] . ' stock_status mismatch.'
            );
            $this->assertEquals(
                $scenario['expected_stock_status'],
                $stock->status,
                'Scenario ' . $scenario['case'] . ' batch status mismatch.'
            );

            if ($scenario['receive'] && $scenario['status'] !== BookStock::STATUS_RECEIVED) {
                $this->assertNotNull($stock->received_date, 'Scenario ' . $scenario['case'] . ' should record received_date.');
            }
        }
    }

    private function e2StockScenarios(): array
    {
        $scenarios = [];

        for ($i = 1; $i <= 100; $i++) {
            $total = ($i * 3) % 11;
            $available = $total === 0 ? 0 : ($i * 2) % ($total + 1);
            $quantity = ($i % 7) + 1;
            $status = match ($i % 5) {
                0 => BookStock::STATUS_RECEIVED,
                1, 2 => BookStock::STATUS_PENDING,
                default => BookStock::STATUS_OVERDUE,
            };
            $receive = $i % 4 !== 0;
            $expectedOffset = $i % 3 === 0 ? -2 : (($i % 3 === 1) ? 0 : 5);

            $willIncrement = $receive && in_array($status, [BookStock::STATUS_PENDING, BookStock::STATUS_OVERDUE], true);
            $expectedTotal = $total + ($willIncrement ? $quantity : 0);
            $expectedAvailable = $available + ($willIncrement ? $quantity : 0);
            $expectedStockStatus = $receive ? BookStock::STATUS_RECEIVED : $status;

            $hasFuturePendingStock = ! $receive
                && $status === BookStock::STATUS_PENDING
                && $expectedOffset >= 0;
            $hasRecentReceivedStock = $expectedStockStatus === BookStock::STATUS_RECEIVED;

            $expectedBookStatus = match (true) {
                $expectedAvailable <= 0 && $hasFuturePendingStock => Book::STATUS_UPCOMING,
                $expectedAvailable > 0 && $hasRecentReceivedStock => Book::STATUS_NEW,
                $expectedAvailable <= 0 => Book::STATUS_UNAVAILABLE,
                default => Book::STATUS_AVAILABLE,
            };

            $scenarios[] = [
                'case' => $i,
                'total' => $total,
                'available' => $available,
                'quantity' => $quantity,
                'status' => $status,
                'receive' => $receive,
                'expected_offset' => $expectedOffset,
                'expected_total' => $expectedTotal,
                'expected_available' => $expectedAvailable,
                'expected_stock_status' => $expectedStockStatus,
                'expected_book_status' => $expectedBookStatus,
            ];
        }

        return $scenarios;
    }
}
