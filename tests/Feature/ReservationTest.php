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

    public function test_staff_can_approve_reservation(): void
    {
        $book = Book::factory()->create(['total_copies' => 1, 'available_copies' => 1]);
        $member = Member::factory()->create();
        $reservation = Reservation::factory()->create([
            'book_id'   => $book->id,
            'member_id' => $member->id,
            'status'    => Reservation::STATUS_PENDING,
        ]);

        $librarian = \App\Models\User::factory()->create(['role' => \App\Models\User::ROLE_LIBRARIAN]);

        $this->actingAs($librarian)
            ->post("/reservations/{$reservation->id}/approve")
            ->assertRedirect();

        // Reservation is fulfilled
        $this->assertEquals(Reservation::STATUS_FULFILLED, $reservation->fresh()->status);

        // A borrow record was created for the member
        $this->assertDatabaseHas('borrows', [
            'book_id'   => $book->id,
            'member_id' => $member->id,
            'status'    => Borrow::STATUS_ACTIVE,
        ]);

        // Available copies decremented
        $this->assertEquals(0, $book->fresh()->available_copies);

        // Member received a notification (borrow_issued from BorrowService)
        $this->assertCount(1, $member->user->notifications);
        $this->assertEquals('borrow_issued', $member->user->notifications->first()->data['type']);
    }

    public function test_staff_can_deny_reservation(): void
    {
        $book = Book::factory()->create(['total_copies' => 1, 'available_copies' => 0]);
        $member = Member::factory()->create();
        $reservation = Reservation::factory()->create([
            'book_id' => $book->id,
            'member_id' => $member->id,
            'status' => Reservation::STATUS_PENDING,
        ]);

        $librarian = \App\Models\User::factory()->create(['role' => \App\Models\User::ROLE_LIBRARIAN]);

        $this->actingAs($librarian)
            ->post("/reservations/{$reservation->id}/deny")
            ->assertRedirect();

        $this->assertEquals(Reservation::STATUS_CANCELLED, $reservation->fresh()->status);

        // Verify generic database notification
        $this->assertCount(1, $member->user->notifications);
        $this->assertStringContainsString('cancelled/denied', $member->user->notifications->first()->data['message']);
    }

    public function test_non_staff_cannot_approve_or_deny(): void
    {
        $book = Book::factory()->create(['total_copies' => 1, 'available_copies' => 0]);
        $member = Member::factory()->create();
        $reservation = Reservation::factory()->create([
            'book_id' => $book->id,
            'member_id' => $member->id,
            'status' => Reservation::STATUS_PENDING,
        ]);

        $anotherMember = Member::factory()->create();

        $this->actingAs($anotherMember->user)
            ->post("/reservations/{$reservation->id}/approve")
            ->assertStatus(403);

        $this->actingAs($anotherMember->user)
            ->post("/reservations/{$reservation->id}/deny")
            ->assertStatus(403);

        $this->assertEquals(Reservation::STATUS_PENDING, $reservation->fresh()->status);
    }
}
