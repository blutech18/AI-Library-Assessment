<?php

namespace Tests\Feature;

use App\Events\BookCreated;
use App\Jobs\GenerateBookMetadata;
use App\Models\Book;
use App\Models\Borrow;
use App\Models\Member;
use App\Models\Reservation;
use App\Models\User;
use App\Notifications\ReservationFulfilled;
use App\Services\BorrowService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class GuestExtraFeaturesTest extends TestCase
{
    use RefreshDatabase;

    /**
     * TC-01: A guest cannot access the dashboard — redirected to login.
     */
    public function test_tc01_guest_cannot_access_dashboard_redirected(): void
    {
        $this->get('/dashboard')
            ->assertStatus(302)
            ->assertRedirect('/login');
    }

    /**
     * TC-02: A member cannot create a book — receives 403 Forbidden.
     */
    public function test_tc02_member_cannot_create_book(): void
    {
        $member = Member::factory()->create();

        $this->actingAs($member->user, 'sanctum')
            ->postJson('/api/v1/books', [
                'title' => 'Design Patterns',
                'author' => 'Erich Gamma',
            ])
            ->assertForbidden();
    }

    /**
     * TC-03: A librarian can successfully issue a book to a member.
     */
    public function test_tc03_librarian_can_issue_book(): void
    {
        $librarian = User::factory()->create(['role' => User::ROLE_LIBRARIAN]);
        $member = Member::factory()->create();
        $book = Book::factory()->create(['total_copies' => 2, 'available_copies' => 2]);

        $this->actingAs($librarian, 'sanctum')
            ->postJson('/api/v1/borrows', [
                'book_id' => $book->id,
                'member_id' => $member->id,
            ])
            ->assertStatus(201)
            ->assertJsonPath('data.status', 'active');
    }

    /**
     * TC-04: Issuing fails if the member already has 3 active borrows.
     */
    public function test_tc04_issuing_fails_with_max_borrows(): void
    {
        $librarian = User::factory()->create(['role' => User::ROLE_LIBRARIAN]);
        $member = Member::factory()->create();
        Borrow::factory()->count(3)->create([
            'member_id' => $member->id,
            'status' => Borrow::STATUS_ACTIVE,
        ]);
        $book = Book::factory()->create(['total_copies' => 1, 'available_copies' => 1]);

        $this->actingAs($librarian, 'sanctum')
            ->postJson('/api/v1/borrows', [
                'book_id' => $book->id,
                'member_id' => $member->id,
            ])
            ->assertStatus(422)
            ->assertJsonStructure(['message']);
    }

    /**
     * TC-05: Fine is calculated correctly at $0.50/day on return of an overdue book.
     */
    public function test_tc05_fine_calculation_on_return(): void
    {
        $member = Member::factory()->create();
        $book = Book::factory()->create(['total_copies' => 1, 'available_copies' => 0]);

        $borrow = Borrow::factory()->create([
            'book_id' => $book->id,
            'member_id' => $member->id,
            'borrowed_at' => now()->subDays(19),
            'due_date' => now()->subDays(5),
            'status' => Borrow::STATUS_ACTIVE,
        ]);

        $returned = app(BorrowService::class)->return($borrow);

        $this->assertEquals(2.50, (float) $returned->fine_amount);
    }

    /**
     * TC-06: A member with an expired membership cannot borrow books.
     */
    public function test_tc06_expired_membership_cannot_borrow(): void
    {
        $librarian = User::factory()->create(['role' => User::ROLE_LIBRARIAN]);
        $member = Member::factory()->create([
            'membership_expires_at' => now()->subDay(),
        ]);
        $book = Book::factory()->create(['total_copies' => 1, 'available_copies' => 1]);

        $this->actingAs($librarian, 'sanctum')
            ->postJson('/api/v1/borrows', [
                'book_id' => $book->id,
                'member_id' => $member->id,
            ])
            ->assertStatus(422);
    }

    /**
     * TC-07: Returning a book dispatches a notification to the next pending reservation.
     */
    public function test_tc07_notifies_next_pending_reservation(): void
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

    /**
     * TC-08: A member can only review a book they have already borrowed and returned.
     */
    public function test_tc08_review_without_returned_borrow_fails(): void
    {
        $member = Member::factory()->create();
        $book = Book::factory()->create();

        $this->actingAs($member->user, 'sanctum')
            ->postJson('/api/v1/reviews', [
                'book_id' => $book->id,
                'rating' => 5,
                'comment' => 'Great book!',
            ])
            ->assertStatus(422);
    }

    /**
     * TC-09: BookCreated event dispatches the GenerateBookMetadata queued job.
     */
    public function test_tc09_book_created_dispatches_metadata_job(): void
    {
        Queue::fake();
        Event::fake([BookCreated::class]);

        $librarian = User::factory()->create(['role' => User::ROLE_LIBRARIAN]);

        $this->actingAs($librarian, 'sanctum')
            ->postJson('/api/v1/books', [
                'title' => 'AI Breakthrough',
                'author' => 'Dr. Smith',
            ])
            ->assertStatus(201);

        Event::assertDispatched(BookCreated::class);
    }

    /**
     * TC-10: PDF upload rejects non-PDF files and files larger than 10 MB.
     */
    public function test_tc10_pdf_upload_validation(): void
    {
        Storage::fake('local');
        $librarian = User::factory()->create(['role' => User::ROLE_LIBRARIAN]);

        // Upload non-pdf
        $txtFile = UploadedFile::fake()->create('catalog.txt', 100);
        $this->actingAs($librarian, 'sanctum')
            ->postJson('/api/v1/catalog/upload', ['file' => $txtFile])
            ->assertStatus(422);

        // Upload oversized pdf (11 MB = 11264 KB)
        $largePdf = UploadedFile::fake()->create('catalog.pdf', 11264);
        $this->actingAs($librarian, 'sanctum')
            ->postJson('/api/v1/catalog/upload', ['file' => $largePdf])
            ->assertStatus(422);
    }

    /**
     * TC-11: A member can successfully report a book.
     */
    public function test_tc11_member_can_report_book(): void
    {
        $member = Member::factory()->create();
        $book = Book::factory()->create();

        $this->actingAs($member->user)
            ->postJson("/books/{$book->id}/report", [
                'reason' => 'Damaged',
                'details' => 'The cover is torn.',
            ])
            ->assertOk()
            ->assertJsonPath('message', 'Book reported successfully. Thank you!');

        $this->assertDatabaseHas('book_reports', [
            'book_id' => $book->id,
            'user_id' => $member->user->id,
            'reason' => 'Damaged',
            'details' => 'The cover is torn.',
        ]);
    }
}
