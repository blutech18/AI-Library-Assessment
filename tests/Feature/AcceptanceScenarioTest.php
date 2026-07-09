<?php

namespace Tests\Feature;

use App\Jobs\PredictOverdueRisk;
use App\Models\Book;
use App\Models\Borrow;
use App\Models\BorrowAppeal;
use App\Models\BorrowIssueReport;
use App\Models\FineAdjustment;
use App\Models\Member;
use App\Models\Reservation;
use App\Models\User;
use App\Notifications\GenericNotification;
use App\Notifications\OverdueReminder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Queue;
use App\Services\LibrarySettings;
use Tests\TestCase;

class AcceptanceScenarioTest extends TestCase
{
    use RefreshDatabase;

    public function test_daily_maintenance_cancels_expired_reservations(): void
    {
        $pending = Reservation::factory()->create([
            'status' => Reservation::STATUS_PENDING,
            'expires_at' => now()->subMinute(),
        ]);
        $fulfilled = Reservation::factory()->create([
            'status' => Reservation::STATUS_BORROWED,
            'expires_at' => now()->subMinute(),
        ]);
        $fresh = Reservation::factory()->create([
            'status' => Reservation::STATUS_PENDING,
            'expires_at' => now()->addHour(),
        ]);

        $this->artisan('library:daily --no-ai')->assertExitCode(0);

        $this->assertEquals(Reservation::STATUS_CANCELLED, $pending->fresh()->status);
        $this->assertEquals(Reservation::STATUS_CANCELLED, $fulfilled->fresh()->status);
        $this->assertEquals(Reservation::STATUS_PENDING, $fresh->fresh()->status);
    }

    public function test_daily_maintenance_marks_overdue_borrows_and_recalculates_fines(): void
    {
        Notification::fake();

        $member = Member::factory()->create();
        $active = Borrow::factory()->create([
            'status' => Borrow::STATUS_ACTIVE,
            'due_date' => now()->subDays(3),
            'fine_amount' => 0,
            'member_id' => $member->id,
        ]);
        $notDue = Borrow::factory()->create([
            'status' => Borrow::STATUS_ACTIVE,
            'due_date' => now()->addDays(5),
            'fine_amount' => 0,
            'member_id' => $member->id,
        ]);

        $this->artisan('library:daily --no-ai')->assertExitCode(0);

        $this->assertEquals(Borrow::STATUS_OVERDUE, $active->fresh()->status);
        $this->assertGreaterThan(0, (float) $active->fresh()->fine_amount);
        $this->assertEquals(Borrow::STATUS_ACTIVE, $notDue->fresh()->status);
        $this->assertEquals(0, (int) $notDue->fresh()->fine_amount);

        Notification::assertSentTo($member->user, OverdueReminder::class);
    }

    public function test_daily_maintenance_marks_overdues_after_fifteen_days_as_unreturned(): void
    {
        $member = Member::factory()->create();
        $book = Book::factory()->create();
        $borrow = Borrow::factory()->create([
            'status' => Borrow::STATUS_ACTIVE,
            'due_date' => now()->subDays(16),
            'fine_amount' => 0,
            'member_id' => $member->id,
            'book_id' => $book->id,
        ]);

        $this->artisan('library:daily --no-ai')->assertExitCode(0);

        $this->assertSame(Borrow::STATUS_UNRETURNED, $borrow->fresh()->status);
    }

    public function test_daily_maintenance_marks_unreturned_items_after_thirty_days_as_lost(): void
    {
        $member = Member::factory()->create();
        $book = Book::factory()->create();
        $borrow = Borrow::factory()->create([
            'status' => Borrow::STATUS_ACTIVE,
            'due_date' => now()->subDays(30),
            'fine_amount' => 0,
            'member_id' => $member->id,
            'book_id' => $book->id,
        ]);

        $this->artisan('library:daily --no-ai')->assertExitCode(0);

        $this->assertSame(Borrow::STATUS_LOST, $borrow->fresh()->status);
    }

    public function test_daily_maintenance_dispatches_ai_risk_jobs(): void
    {
        Queue::fake();

        Member::factory()->count(3)->create();

        $this->artisan('library:daily')->assertExitCode(0);

        Queue::assertPushed(PredictOverdueRisk::class, 3);
    }

    public function test_daily_maintenance_skips_ai_risk_when_flag_provided(): void
    {
        Queue::fake();

        Member::factory()->count(3)->create();

        $this->artisan('library:daily --no-ai')->assertExitCode(0);

        Queue::assertNotPushed(PredictOverdueRisk::class);
    }

    public function test_predict_overdue_risk_flags_member_high_for_repeated_late_returns(): void
    {
        $member = Member::factory()->create();
        $bookOne = Book::factory()->create();
        $bookTwo = Book::factory()->create();
        $bookThree = Book::factory()->create();

        Borrow::factory()->returned()->create([
            'member_id' => $member->id,
            'book_id' => $bookOne->id,
            'due_date' => now()->subDays(7),
            'returned_at' => now()->subDays(2),
        ]);
        Borrow::factory()->returned()->create([
            'member_id' => $member->id,
            'book_id' => $bookTwo->id,
            'due_date' => now()->subDays(5),
            'returned_at' => now()->subDay(),
        ]);
        Borrow::factory()->returned()->create([
            'member_id' => $member->id,
            'book_id' => $bookThree->id,
            'due_date' => now()->subDays(4),
            'returned_at' => now(),
        ]);

        app(PredictOverdueRisk::class, ['memberId' => $member->id])->handle();

        $member->refresh();

        $this->assertSame('high', $member->risk_level);
        $this->assertStringContainsString('late returns', $member->risk_reason);
    }

    public function test_predict_overdue_risk_recovers_after_three_on_time_returns(): void
    {
        $member = Member::factory()->create();
        $lateBook = Book::factory()->create();
        $onTimeOne = Book::factory()->create();
        $onTimeTwo = Book::factory()->create();
        $onTimeThree = Book::factory()->create();

        Borrow::factory()->returned()->create([
            'member_id' => $member->id,
            'book_id' => $lateBook->id,
            'due_date' => now()->subDays(10),
            'returned_at' => now()->subDays(8),
        ]);
        Borrow::factory()->returned()->create([
            'member_id' => $member->id,
            'book_id' => $onTimeOne->id,
            'due_date' => now()->subDays(6),
            'returned_at' => now()->subDays(6),
        ]);
        Borrow::factory()->returned()->create([
            'member_id' => $member->id,
            'book_id' => $onTimeTwo->id,
            'due_date' => now()->subDays(4),
            'returned_at' => now()->subDays(4),
        ]);
        Borrow::factory()->returned()->create([
            'member_id' => $member->id,
            'book_id' => $onTimeThree->id,
            'due_date' => now()->subDays(2),
            'returned_at' => now()->subDays(2),
        ]);

        app(PredictOverdueRisk::class, ['memberId' => $member->id])->handle();

        $member->refresh();

        $this->assertSame('low', $member->risk_level);
        $this->assertStringContainsString('on-time returns', $member->risk_reason);
    }

    public function test_member_can_submit_overdue_appeal_and_staff_can_override_risk(): void
    {
        $member = Member::factory()->create();
        $memberUser = $member->user;
        $librarian = User::factory()->librarian()->create();

        $bookOne = Book::factory()->create();
        $bookTwo = Book::factory()->create();
        $bookThree = Book::factory()->create();

        $borrowOne = Borrow::factory()->returned()->create([
            'member_id' => $member->id,
            'book_id' => $bookOne->id,
            'due_date' => now()->subDays(7),
            'returned_at' => now()->subDays(2),
        ]);
        Borrow::factory()->returned()->create([
            'member_id' => $member->id,
            'book_id' => $bookTwo->id,
            'due_date' => now()->subDays(6),
            'returned_at' => now()->subDays(3),
        ]);
        Borrow::factory()->returned()->create([
            'member_id' => $member->id,
            'book_id' => $bookThree->id,
            'due_date' => now()->subDays(5),
            'returned_at' => now()->subDay(),
        ]);

        app(PredictOverdueRisk::class, ['memberId' => $member->id])->handle();
        $member->refresh();
        $this->assertSame('high', $member->risk_level);

        $this->actingAs($memberUser)
            ->post(route('member.appeals.store', $borrowOne), [
                'reason' => 'The book was returned late because of a family emergency and limited access to transport.',
            ])
            ->assertRedirect();

        $appeal = BorrowAppeal::firstOrFail();
        $this->assertSame(BorrowAppeal::STATUS_PENDING, $appeal->status);

        $this->actingAs($librarian)
            ->post(route('appeals.review', $appeal), [
                'status' => BorrowAppeal::STATUS_APPROVED,
                'reviewed_notes' => 'Valid circumstance. Exclude from risk scoring.',
            ])
            ->assertRedirect();

        $member->refresh();
        $this->assertSame('low', $member->risk_level);
        $this->assertSame(BorrowAppeal::STATUS_APPROVED, $appeal->fresh()->status);
    }

    public function test_member_can_submit_a_borrow_issue_report(): void
    {
        $member = Member::factory()->create();
        $book = Book::factory()->create(['title' => 'Lost Copy']);
        $borrow = Borrow::factory()->create([
            'book_id' => $book->id,
            'member_id' => $member->id,
            'status' => Borrow::STATUS_ACTIVE,
        ]);

        $this->actingAs($member->user)
            ->post(route('member.issue-reports.store', $borrow), [
                'issue_type' => BorrowIssueReport::ISSUE_LOST,
                'details' => 'The book was misplaced after moving houses and I cannot locate it now.',
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('borrow_issue_reports', [
            'borrow_id' => $borrow->id,
            'member_id' => $member->id,
            'issue_type' => BorrowIssueReport::ISSUE_LOST,
            'status' => BorrowIssueReport::STATUS_PENDING,
        ]);
    }

    public function test_staff_can_approve_lost_issue_report_and_mark_borrow_lost(): void
    {
        $staff = User::factory()->librarian()->create();
        $member = Member::factory()->create();
        $book = Book::factory()->create(['title' => 'Lost Approval']);
        $borrow = Borrow::factory()->create([
            'book_id' => $book->id,
            'member_id' => $member->id,
            'status' => Borrow::STATUS_ACTIVE,
        ]);

        $report = BorrowIssueReport::create([
            'borrow_id' => $borrow->id,
            'member_id' => $member->id,
            'issue_type' => BorrowIssueReport::ISSUE_LOST,
            'details' => 'The member reported the item as lost after repeated search attempts.',
            'status' => BorrowIssueReport::STATUS_PENDING,
        ]);

        app(LibrarySettings::class)->setLostItemFee(12.50);

        $this->actingAs($staff)
            ->post(route('borrow-issues.review', $report), [
                'status' => BorrowIssueReport::STATUS_APPROVED,
                'reviewed_notes' => 'Valid report. Mark the borrow as lost.',
            ])
            ->assertRedirect();

        $this->assertSame(Borrow::STATUS_LOST, $borrow->fresh()->status);
        $this->assertSame(BorrowIssueReport::STATUS_APPROVED, $report->fresh()->status);
        $this->assertDatabaseHas('fine_adjustments', [
            'member_id' => $member->id,
            'borrow_issue_report_id' => $report->id,
            'type' => FineAdjustment::TYPE_CHARGE,
            'reason' => 'Lost item fee',
        ]);
        $this->assertEquals(12.50, $member->fresh()->live_fine_total);
    }

    public function test_staff_can_approve_damaged_issue_report_and_charge_the_configured_fee(): void
    {
        $staff = User::factory()->librarian()->create();
        $member = Member::factory()->create();
        $book = Book::factory()->create(['title' => 'Damaged Approval']);
        $borrow = Borrow::factory()->create([
            'book_id' => $book->id,
            'member_id' => $member->id,
            'status' => Borrow::STATUS_ACTIVE,
        ]);

        $report = BorrowIssueReport::create([
            'borrow_id' => $borrow->id,
            'member_id' => $member->id,
            'issue_type' => BorrowIssueReport::ISSUE_DAMAGED,
            'details' => 'The book cover was torn and several pages were folded.',
            'status' => BorrowIssueReport::STATUS_PENDING,
        ]);

        app(LibrarySettings::class)->setDamagedItemFee(6.75);

        $this->actingAs($staff)
            ->post(route('borrow-issues.review', $report), [
                'status' => BorrowIssueReport::STATUS_APPROVED,
                'reviewed_notes' => 'Charge the configured damaged-item fee.',
            ])
            ->assertRedirect();

        $this->assertSame(BorrowIssueReport::STATUS_APPROVED, $report->fresh()->status);
        $this->assertDatabaseHas('fine_adjustments', [
            'member_id' => $member->id,
            'borrow_issue_report_id' => $report->id,
            'type' => FineAdjustment::TYPE_CHARGE,
            'reason' => 'Damaged item fee',
        ]);
        $this->assertEquals(6.75, $member->fresh()->live_fine_total);
    }

    public function test_predict_overdue_risk_does_not_flag_member_high_for_balance_alone(): void
    {
        $member = Member::factory()->create([
            'fine_total' => 19.00,
        ]);

        app(PredictOverdueRisk::class, ['memberId' => $member->id])->handle();

        $member->refresh();

        $this->assertSame('low', $member->risk_level);
    }

    public function test_returning_book_fulfills_oldest_pending_reservation_first(): void
    {
        Notification::fake();

        $book = Book::factory()->create(['total_copies' => 1, 'available_copies' => 0]);
        $borrower = Member::factory()->create();
        $borrow = Borrow::factory()->create([
            'book_id' => $book->id,
            'member_id' => $borrower->id,
            'status' => Borrow::STATUS_ACTIVE,
        ]);

        $oldest = Reservation::factory()->create([
            'book_id' => $book->id,
            'status' => Reservation::STATUS_PENDING,
            'created_at' => now()->subMinutes(10),
        ]);
        $newest = Reservation::factory()->create([
            'book_id' => $book->id,
            'status' => Reservation::STATUS_PENDING,
            'created_at' => now()->subMinute(),
        ]);

        app(\App\Services\BorrowService::class)->return($borrow);

        $this->assertEquals(Reservation::STATUS_BORROWED, $oldest->fresh()->status);
        $this->assertNotNull($oldest->fresh()->expires_at);
        $this->assertEquals(Reservation::STATUS_PENDING, $newest->fresh()->status);
    }

    public function test_member_can_cancel_only_their_own_pending_reservation(): void
    {
        $owner = Member::factory()->create();
        $other = Member::factory()->create();
        $reservation = Reservation::factory()->create([
            'member_id' => $owner->id,
            'status' => Reservation::STATUS_PENDING,
        ]);

        $this->actingAs($other->user, 'sanctum')
            ->deleteJson("/api/v1/reservations/{$reservation->id}")
            ->assertForbidden();

        $this->actingAs($owner->user, 'sanctum')
            ->deleteJson("/api/v1/reservations/{$reservation->id}")
            ->assertOk();

        $this->assertEquals(Reservation::STATUS_CANCELLED, $reservation->fresh()->status);
    }

    public function test_member_cannot_cancel_their_own_fulfilled_reservation(): void
    {
        $member = Member::factory()->create();
        $reservation = Reservation::factory()->create([
            'member_id' => $member->id,
            'status' => Reservation::STATUS_BORROWED,
            'expires_at' => now()->addHours(Reservation::HOLD_HOURS),
        ]);

        $this->actingAs($member->user, 'sanctum')
            ->deleteJson("/api/v1/reservations/{$reservation->id}")
            ->assertStatus(422)
            ->assertJsonPath('message', 'Only pending reservations can be cancelled.');

        $this->assertEquals(Reservation::STATUS_BORROWED, $reservation->fresh()->status);
    }

    public function test_returning_already_returned_borrow_does_not_increment_copies_twice(): void
    {
        Notification::fake();

        $librarian = User::factory()->librarian()->create();
        $member = Member::factory()->create();
        $book = Book::factory()->create(['total_copies' => 1, 'available_copies' => 0]);
        $borrow = Borrow::factory()->create([
            'book_id' => $book->id,
            'member_id' => $member->id,
            'status' => Borrow::STATUS_ACTIVE,
        ]);

        $this->actingAs($librarian, 'sanctum')
            ->putJson("/api/v1/borrows/{$borrow->id}/return")
            ->assertOk();

        $this->assertEquals(1, $book->fresh()->available_copies);

        $this->actingAs($librarian, 'sanctum')
            ->putJson("/api/v1/borrows/{$borrow->id}/return")
            ->assertStatus(422)
            ->assertJsonPath('message', 'This book has already been returned.');

        $this->assertEquals(1, $book->fresh()->available_copies);
    }

    public function test_member_with_outstanding_fine_over_threshold_cannot_borrow(): void
    {
        $librarian = User::factory()->librarian()->create();
        $member = Member::factory()->create(['fine_total' => 5.01]);
        $book = Book::factory()->create(['total_copies' => 1, 'available_copies' => 1]);

        $this->actingAs($librarian, 'sanctum')
            ->postJson('/api/v1/borrows', [
                'member_id' => $member->id,
                'book_id' => $book->id,
            ])
            ->assertStatus(422)
            ->assertJsonPath('message', 'Member has an outstanding fine over ₱5.00. Please settle before borrowing.');

        $this->assertEquals(1, $book->fresh()->available_copies);
    }

    public function test_staff_can_delete_a_member_and_member_borrows_cascade_delete(): void
    {
        $librarian = User::factory()->librarian()->create();
        $member = Member::factory()->create();
        $borrow = Borrow::factory()->create([
            'member_id' => $member->id,
        ]);

        $this->actingAs($librarian, 'sanctum')
            ->deleteJson("/api/v1/members/{$member->id}", [
                'password' => 'password',
            ])
            ->assertNoContent();

        $this->assertDatabaseMissing('users', ['id' => $member->user_id]);
        $this->assertDatabaseMissing('members', ['id' => $member->id]);
        $this->assertDatabaseMissing('borrows', ['id' => $borrow->id]);
    }

    public function test_staff_can_filter_member_borrow_history_by_status(): void
    {
        $librarian = User::factory()->librarian()->create();
        $member = Member::factory()->create();
        $activeBook = Book::factory()->create(['title' => 'Alpha Checkout']);
        $returnedBook = Book::factory()->create(['title' => 'Omega Return']);

        Borrow::factory()->create([
            'book_id' => $activeBook->id,
            'member_id' => $member->id,
            'status' => Borrow::STATUS_ACTIVE,
        ]);

        Borrow::factory()->returned()->create([
            'book_id' => $returnedBook->id,
            'member_id' => $member->id,
        ]);

        $this->actingAs($librarian)
            ->get(route('members.show', ['member' => $member, 'status' => 'active']))
            ->assertOk()
            ->assertSee('Alpha Checkout')
            ->assertDontSee('Omega Return');

        $this->actingAs($librarian)
            ->get(route('members.show', ['member' => $member, 'status' => 'returned']))
            ->assertOk()
            ->assertSee('Omega Return');

        $this->actingAs($librarian)
            ->get(route('members.show', ['member' => $member, 'status' => 'all']))
            ->assertOk()
            ->assertSee('Latest Issue Receipt')
            ->assertSee('Alpha Checkout')
            ->assertSee('Omega Return');
    }

    public function test_member_can_access_separate_borrow_history_page(): void
    {
        $member = Member::factory()->create();
        $activeBook = Book::factory()->create(['title' => 'Alpha Checkout']);
        $returnedBook = Book::factory()->create(['title' => 'Omega Return']);

        Borrow::factory()->create([
            'book_id' => $activeBook->id,
            'member_id' => $member->id,
            'status' => Borrow::STATUS_ACTIVE,
        ]);

        Borrow::factory()->returned()->create([
            'book_id' => $returnedBook->id,
            'member_id' => $member->id,
        ]);

        $this->actingAs($member->user)
            ->get(route('member.history'))
            ->assertOk()
            ->assertSee('Transaction History')
            ->assertSee('Alpha Checkout')
            ->assertSee('Omega Return');

        $this->actingAs($member->user)
            ->get(route('member.history', ['status' => 'returned']))
            ->assertOk()
            ->assertSee('Omega Return')
            ->assertDontSee('Alpha Checkout');
    }

    public function test_member_can_access_separate_payment_history_page(): void
    {
        $member = Member::factory()->create();
        $book = Book::factory()->create(['title' => 'Paid Borrow']);

        Borrow::factory()->returned()->create([
            'book_id' => $book->id,
            'member_id' => $member->id,
            'fine_amount' => 3.25,
        ]);

        $member->finePayments()->create([
            'amount' => 1.25,
            'notes' => 'Partial settlement',
            'paid_at' => now()->subDay(),
        ]);

        $this->actingAs($member->user)
            ->get(route('member.payments.history'))
            ->assertOk()
            ->assertSee('Fine Ledger')
            ->assertSee('₱1.25')
            ->assertSee('Partial settlement');
    }

    public function test_member_cannot_see_review_form_until_current_borrow_is_returned(): void
    {
        $member = Member::factory()->create();
        $book = Book::factory()->create(['title' => 'Review Gate']);

        Borrow::factory()->returned()->create([
            'book_id' => $book->id,
            'member_id' => $member->id,
        ]);

        Borrow::factory()->create([
            'book_id' => $book->id,
            'member_id' => $member->id,
            'status' => Borrow::STATUS_ACTIVE,
        ]);

        $this->actingAs($member->user)
            ->get(route('books.show', $book))
            ->assertOk()
            ->assertSee('Review after returning')
            ->assertDontSee('Write a Review');
    }

    public function test_staff_can_record_a_fine_payment_and_reduce_the_balance(): void
    {
        $librarian = User::factory()->librarian()->create();
        $member = Member::factory()->create();
        $book = Book::factory()->create(['title' => 'Paid Borrow']);

        Borrow::factory()->returned()->create([
            'book_id' => $book->id,
            'member_id' => $member->id,
            'fine_amount' => 4.00,
        ]);

        $this->actingAs($librarian)
            ->post(route('members.payments.store', $member), [
                'amount' => 1.50,
                'notes' => 'Cash payment at front desk',
            ])
            ->assertRedirect(route('members.show', $member));

        $this->assertDatabaseHas('fine_payments', [
            'member_id' => $member->id,
            'recorded_by_user_id' => $librarian->id,
            'amount' => 1.50,
            'notes' => 'Cash payment at front desk',
        ]);

        $this->assertEquals(2.50, $member->fresh()->live_fine_total);
    }

    public function test_book_index_paginates_fifteen_per_page(): void
    {
        $member = Member::factory()->create();
        Book::factory()->count(16)->create();

        $this->actingAs($member->user, 'sanctum')
            ->getJson('/api/v1/books')
            ->assertOk()
            ->assertJsonCount(15, 'data')
            ->assertJsonPath('meta.per_page', 15)
            ->assertJsonPath('meta.total', 16);
    }

    public function test_book_search_matches_title_author_and_isbn(): void
    {
        $member = Member::factory()->create();
        Book::factory()->create([
            'title' => 'Needle Title',
            'author' => 'Writer One',
            'isbn' => '9780000000001',
        ]);
        Book::factory()->create([
            'title' => 'Plain Book',
            'author' => 'Needle Author',
            'isbn' => '9780000000002',
        ]);
        Book::factory()->create([
            'title' => 'Another Plain Book',
            'author' => 'Writer Three',
            'isbn' => 'NEEDLE-ISBN',
        ]);

        $this->actingAs($member->user, 'sanctum');

        $titleResults = collect($this->getJson('/api/v1/books?search=Needle%20Title')->json('data'));
        $authorResults = collect($this->getJson('/api/v1/books?search=Needle%20Author')->json('data'));
        $isbnResults = collect($this->getJson('/api/v1/books?search=NEEDLE-ISBN')->json('data'));

        $this->assertTrue($titleResults->contains('title', 'Needle Title'));
        $this->assertTrue($authorResults->contains('author', 'Needle Author'));
        $this->assertTrue($isbnResults->contains('isbn', 'NEEDLE-ISBN'));
    }

    public function test_staff_only_web_pages_reject_member_and_librarian_admin_boundary(): void
    {
        $member = Member::factory()->create();
        $librarian = User::factory()->librarian()->create();

        foreach (['/members', '/borrow', '/stock', '/pdf-import'] as $path) {
            $this->actingAs($member->user)
                ->get($path)
                ->assertForbidden();
        }

        $this->actingAs($librarian)
            ->get('/admin/staff')
            ->assertForbidden();
    }

    public function test_promoting_member_to_librarian_clears_membership_expiry(): void
    {
        $admin = User::factory()->admin()->create();
        $member = Member::factory()->create([
            'membership_expires_at' => now()->addYear(),
        ]);

        $this->actingAs($admin)
            ->post(route('members.role.update', $member->user), [
                'role' => User::ROLE_LIBRARIAN,
            ])
            ->assertRedirect();

        $member->refresh();

        $this->assertEquals(User::ROLE_LIBRARIAN, $member->user->fresh()->role);
        $this->assertNull($member->membership_expires_at);
    }

    public function test_staff_can_renew_a_membership_from_the_current_expiry(): void
    {
        Notification::fake();

        $librarian = User::factory()->librarian()->create();
        $member = Member::factory()->create([
            'membership_expires_at' => now()->addMonths(3),
        ]);

        $expectedExpiry = $member->membership_expires_at->copy()->addYears(3)->toDateString();

        $this->actingAs($librarian)
            ->post(route('members.renew', $member), [
                'years' => 3,
            ])
            ->assertRedirect(route('members.show', $member));

        $member->refresh();

        $this->assertSame($expectedExpiry, $member->membership_expires_at->toDateString());
        Notification::assertSentTo($member->user, GenericNotification::class);
    }

    public function test_staff_can_renew_an_expired_membership_from_today(): void
    {
        Notification::fake();

        $librarian = User::factory()->librarian()->create();
        $member = Member::factory()->create([
            'membership_expires_at' => now()->subDay(),
        ]);

        $expectedExpiry = now()->addYears(2)->toDateString();

        $this->actingAs($librarian)
            ->post(route('members.renew', $member), [
                'years' => 2,
            ])
            ->assertRedirect(route('members.show', $member));

        $member->refresh();

        $this->assertSame($expectedExpiry, $member->membership_expires_at->toDateString());
        Notification::assertSentTo($member->user, GenericNotification::class);
    }
}
