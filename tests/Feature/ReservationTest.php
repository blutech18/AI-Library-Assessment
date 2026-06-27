<?php

namespace Tests\Feature;

use App\Models\Book;
use App\Models\Borrow;
use App\Models\Member;
use App\Models\Reservation;
use App\Notifications\ReservationFulfilled;
use App\Services\BorrowService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class ReservationTest extends TestCase
{
    use RefreshDatabase;

    // TC-07
    public function test_returning_a_book_notifies_the_next_pending_reservation(): void
    {
        Notification::fake();

        $book = Book::factory()->create(['total_copies' => 1, 'available_copies' => 0]);

        $borrower = Member::factory()->create();
        $borrow = Borrow::factory()->create([
            'book_id' => $book->id,
            'member_id' => $borrower->id,
            'status' => Borrow::STATUS_ACTIVE,
        ]);

        $waiting = Member::factory()->create();
        Reservation::factory()->create([
            'book_id' => $book->id,
            'member_id' => $waiting->id,
            'status' => Reservation::STATUS_PENDING,
        ]);

        app(BorrowService::class)->return($borrow);

        Notification::assertSentTo($waiting->user, ReservationFulfilled::class);
    }

    // AC-52
    public function test_member_cannot_create_duplicate_reservation(): void
    {
        $book = Book::factory()->unavailable()->create();
        $member = Member::factory()->create();

        Reservation::factory()->create([
            'book_id' => $book->id,
            'member_id' => $member->id,
            'status' => Reservation::STATUS_PENDING,
        ]);

        $this->actingAs($member->user, 'sanctum')
            ->postJson('/api/v1/reservations', ['book_id' => $book->id])
            ->assertStatus(422);
    }
}
