<?php

namespace Tests\Feature;

use App\Http\Resources\BorrowResource;
use App\Jobs\GenerateRecommendations;
use App\Models\Book;
use App\Models\Borrow;
use App\Models\BorrowIssueReport;
use App\Models\FineAdjustment;
use App\Models\Member;
use App\Models\Review;
use App\Models\User;
use App\Services\GroqService;
use App\Services\LibrarySettings;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class RequestedImprovementsTest extends TestCase
{
    use RefreshDatabase;

    public function test_member_catalog_still_shows_returned_books_and_recommendations_show_high_rated_preferences(): void
    {
        $member = Member::factory()->create();

        $returnedBook = Book::factory()->create([
            'title' => 'Returned Fantasy',
            'genre' => 'Fantasy',
        ]);
        $preferredBook = Book::factory()->create([
            'title' => 'Highly Rated Fantasy',
            'genre' => 'Fantasy',
        ]);
        $lowRatedBook = Book::factory()->create([
            'title' => 'Low Rated Fantasy',
            'genre' => 'Fantasy',
        ]);

        Borrow::factory()->returned()->create([
            'member_id' => $member->id,
            'book_id' => $returnedBook->id,
        ]);
        Review::create([
            'member_id' => $member->id,
            'book_id' => $returnedBook->id,
            'rating' => 5,
            'comment' => 'Loved this genre.',
        ]);
        Review::create([
            'member_id' => Member::factory()->create()->id,
            'book_id' => $preferredBook->id,
            'rating' => 5,
            'comment' => 'Excellent.',
        ]);
        Review::create([
            'member_id' => Member::factory()->create()->id,
            'book_id' => $preferredBook->id,
            'rating' => 4,
            'comment' => 'Popular and strong.',
        ]);
        Review::create([
            'member_id' => Member::factory()->create()->id,
            'book_id' => $lowRatedBook->id,
            'rating' => 3,
            'comment' => 'Not quite.',
        ]);

        $this->actingAs($member->user)
            ->get('/catalog')
            ->assertOk()
            ->assertSee('Returned Fantasy')
            ->assertSee('Highly Rated For You')
            ->assertSee('Highly Rated Fantasy')
            ->assertSee('2 ratings');

        $this->actingAs($member->user)
            ->get('/recommendations')
            ->assertOk()
            ->assertSee('Highly Rated For You')
            ->assertSee('Highly Rated Fantasy')
            ->assertDontSee('Low Rated Fantasy');
    }

    public function test_member_dashboard_shows_status_banner_for_fines_due_soon_and_risk(): void
    {
        $member = Member::factory()->create(['risk_level' => 'high']);
        $bookDueSoon = Book::factory()->create(['title' => 'Due Soon Book']);
        $bookWithFine = Book::factory()->create(['title' => 'Fine Book']);

        Borrow::factory()->create([
            'member_id' => $member->id,
            'book_id' => $bookDueSoon->id,
            'status' => Borrow::STATUS_ACTIVE,
            'due_date' => now()->addDay(),
            'fine_amount' => 0,
        ]);
        Borrow::factory()->returned()->create([
            'member_id' => $member->id,
            'book_id' => $bookWithFine->id,
            'fine_amount' => 39.00,
        ]);

        $this->actingAs($member->user)
            ->get(route('member.dashboard'))
            ->assertOk()
            ->assertSee('Currently Borrowed Book')
            ->assertSee('Due Soon Book')
            ->assertSee('Total Fine')
            ->assertSee('₱39.00')
            ->assertSee('Current Risk')
            ->assertSee('High Risk')
            ->assertSee('bg-amber-200');
    }

    public function test_member_dashboard_hides_status_banner_when_no_alerts_apply(): void
    {
        $member = Member::factory()->create(['risk_level' => 'low']);

        $this->actingAs($member->user)
            ->get(route('member.dashboard'))
            ->assertOk()
            ->assertDontSee('limited borrowing privileges')
            ->assertDontSee('unpaid fines')
            ->assertDontSee('due tomorrow');
    }

    public function test_active_borrow_past_due_displays_as_overdue_with_live_fine(): void
    {
        $member = Member::factory()->create();
        $book = Book::factory()->create();
        $borrow = Borrow::factory()->create([
            'member_id' => $member->id,
            'book_id' => $book->id,
            'status' => Borrow::STATUS_ACTIVE,
            'due_date' => now()->subDays(3),
            'fine_amount' => 0,
        ]);

        $resource = (new BorrowResource($borrow->fresh(['book', 'member'])))->resolve();

        $this->assertSame(Borrow::STATUS_OVERDUE, $resource['status']);
        $this->assertSame(Borrow::STATUS_ACTIVE, $resource['stored_status']);
        $this->assertEquals(1.50, $resource['fine_amount']);
        $this->assertEquals(1.50, $member->fresh()->live_fine_total);
    }

    public function test_returned_late_borrow_displays_overdue_with_calculated_fine(): void
    {
        $member = Member::factory()->create();
        $book = Book::factory()->create();
        $borrow = Borrow::factory()->create([
            'member_id' => $member->id,
            'book_id' => $book->id,
            'status' => Borrow::STATUS_RETURNED,
            'due_date' => now()->subDays(5),
            'returned_at' => now(),
            'fine_amount' => 2.50,
        ]);

        $resource = (new BorrowResource($borrow->fresh(['book', 'member'])))->resolve();

        $this->assertSame(Borrow::STATUS_LATE_RETURN, $resource['status']);
        $this->assertSame(Borrow::STATUS_RETURNED, $resource['stored_status']);
        $this->assertEquals(2.50, $resource['fine_amount']);
    }

    public function test_dashboard_stats_show_live_overdue_and_accumulated_fines(): void
    {
        $librarian = User::factory()->librarian()->create();
        $member = Member::factory()->create();
        $secondMember = Member::factory()->create();

        Borrow::factory()->create([
            'member_id' => $member->id,
            'book_id' => Book::factory()->create()->id,
            'status' => Borrow::STATUS_ACTIVE,
            'due_date' => now()->subDays(4),
            'fine_amount' => 0,
        ]);
        Borrow::factory()->returned()->create([
            'member_id' => $member->id,
            'book_id' => Book::factory()->create()->id,
            'fine_amount' => 3.00,
        ]);
        Borrow::factory()->returned()->create([
            'member_id' => $secondMember->id,
            'book_id' => Book::factory()->create()->id,
            'fine_amount' => 2.00,
        ]);
        $member->finePayments()->create([
            'amount' => 1.25,
            'paid_at' => now(),
        ]);

        $this->actingAs($librarian, 'sanctum')
            ->getJson('/api/v1/dashboard/stats')
            ->assertOk()
            ->assertJsonPath('overdue_count', 1)
            ->assertJsonPath('fines.overdue', 2)
            ->assertJsonPath('fines.assessed', 5)
            ->assertJsonPath('fines.paid', 1.25)
            ->assertJsonPath('fines.outstanding', 5.75)
            ->assertJsonPath('fines.members_with_balance', 2);
    }

    public function test_staff_dashboard_and_member_table_show_live_fine_totals(): void
    {
        $librarian = User::factory()->librarian()->create();
        $member = Member::factory()->create(['fine_total' => 0]);
        $book = Book::factory()->create(['title' => 'Overdue Fine Book']);

        Borrow::factory()->create([
            'member_id' => $member->id,
            'book_id' => $book->id,
            'status' => Borrow::STATUS_ACTIVE,
            'due_date' => now()->subDays(4),
            'fine_amount' => 0,
        ]);
        $member->finePayments()->create([
            'amount' => 0.50,
            'paid_at' => now(),
        ]);

        $this->actingAs($librarian)
            ->get(route('librarian.dashboard'))
            ->assertOk()
            ->assertSee('Fines Due')
            ->assertSee('₱1.50');

        $this->actingAs($librarian)
            ->get(route('stock.global', ['tab' => 'overdue']))
            ->assertOk()
            ->assertSee('Fine Summary')
            ->assertSee('Overdue fines')
            ->assertSee('₱2.00')
            ->assertSee('₱1.50');

        $this->actingAs($librarian)
            ->get(route('members.index'))
            ->assertOk()
            ->assertSee($member->member_code)
            ->assertSee('₱1.50')
            ->assertSee('₱0.50 paid');
    }

    public function test_staff_can_record_fine_adjustment_and_change_the_balance(): void
    {
        $librarian = User::factory()->librarian()->create();
        $member = Member::factory()->create();
        $book = Book::factory()->create(['title' => 'Adjustment Book']);

        Borrow::factory()->returned()->create([
            'book_id' => $book->id,
            'member_id' => $member->id,
            'fine_amount' => 4.00,
        ]);

        $this->actingAs($librarian)
            ->post(route('members.fine-adjustments.store', $member), [
                'type' => FineAdjustment::TYPE_CHARGE,
                'amount' => 2.50,
                'reason' => 'Lost card fee',
                'notes' => 'Manual charge at desk',
            ])
            ->assertRedirect(route('members.show', $member));

        $this->assertDatabaseHas('fine_adjustments', [
            'member_id' => $member->id,
            'recorded_by_user_id' => $librarian->id,
            'type' => FineAdjustment::TYPE_CHARGE,
            'reason' => 'Lost card fee',
        ]);

        $this->assertEquals(6.50, $member->fresh()->live_fine_total);
    }

    public function test_member_detail_page_is_history_only_and_excludes_issue_book_actions(): void
    {
        $librarian = User::factory()->librarian()->create();
        $member = Member::factory()->create();

        $this->actingAs($librarian)
            ->get(route('members.show', $member))
            ->assertOk()
            ->assertSee('Borrow History')
            ->assertDontSee('Issue Book to Member')
            ->assertDontSee('Record Payment Entry')
            ->assertDontSee('Record Fine Adjustment');
    }

    public function test_member_detail_page_shows_late_returned_borrow_badge(): void
    {
        $librarian = User::factory()->librarian()->create();
        $member = Member::factory()->create();
        $book = Book::factory()->create(['title' => 'Late Return Badge']);

        Borrow::factory()->create([
            'member_id' => $member->id,
            'book_id' => $book->id,
            'status' => Borrow::STATUS_RETURNED,
            'due_date' => now()->subDays(4),
            'returned_at' => now(),
            'fine_amount' => 2.00,
        ]);

        $this->actingAs($librarian)
            ->get(route('members.show', $member))
            ->assertOk()
            ->assertSee('Late Returned')
            ->assertSee('bg-yellow-100');
    }

    public function test_staff_can_open_a_member_fine_ledger_with_management_controls(): void
    {
        $librarian = User::factory()->librarian()->create();
        $member = Member::factory()->create();

        $this->actingAs($librarian)
            ->get(route('members.ledger', $member))
            ->assertOk()
            ->assertSee('Fine Ledger')
            ->assertSee('Record Payment Entry')
            ->assertSee('Record Fine Adjustment');
    }

    public function test_waiving_when_balance_is_zero_redirects_back_with_an_error(): void
    {
        $librarian = User::factory()->librarian()->create();
        $member = Member::factory()->create();

        $this->from(route('members.show', $member))
            ->actingAs($librarian)
            ->post(route('members.fine-adjustments.store', $member), [
                'type' => FineAdjustment::TYPE_WAIVE,
                'amount' => 1.00,
                'reason' => 'Courtesy waiver',
                'notes' => 'Should not be allowed when balance is zero.',
            ])
            ->assertRedirect(route('members.show', $member))
            ->assertSessionHasErrors(['message']);

        $this->assertDatabaseMissing('fine_adjustments', [
            'member_id' => $member->id,
            'reason' => 'Courtesy waiver',
        ]);
    }

    public function test_transaction_settings_can_store_lost_and_damaged_fees(): void
    {
        $librarian = User::factory()->librarian()->create();

        $this->actingAs($librarian)
            ->post(route('system.settings.transaction'), [
                'fine_per_day' => 0.75,
                'lost_item_fee' => 18.50,
                'damaged_item_fee' => 9.25,
                'default_borrow_duration' => 21,
                'grace_period_days' => 2,
            ])
            ->assertRedirect();

        $settings = app(LibrarySettings::class);

        $this->assertEquals(18.50, $settings->lostItemFee());
        $this->assertEquals(9.25, $settings->damagedItemFee());
    }

    public function test_borrow_page_displays_staff_history_summary(): void
    {
        $staff = User::factory()->librarian()->create();

        $this->actingAs($staff)
            ->get('/borrow')
            ->assertOk()
            ->assertSee('Borrow Request')
            ->assertSee('Borrow Requests')
            ->assertSee('New Borrow Transaction')
            ->assertSee('Checkout Receipt Preview')
            ->assertSee('Total Records')
            ->assertSee('Cancelled Holds');
    }

    public function test_lost_books_queue_hides_new_borrow_transaction_panel(): void
    {
        $staff = User::factory()->librarian()->create();

        $this->actingAs($staff)
            ->get(route('borrows.lost'))
            ->assertOk()
            ->assertSee('Lost Books')
            ->assertDontSee('New Borrow Transaction')
            ->assertDontSee('Checkout Receipt Preview');
    }

    public function test_lost_books_queue_shows_approved_lost_item_fee(): void
    {
        $staff = User::factory()->librarian()->create();
        $member = Member::factory()->create();
        $book = Book::factory()->create(['title' => 'Lost Fee Visibility']);
        $borrow = Borrow::factory()->create([
            'book_id' => $book->id,
            'member_id' => $member->id,
            'status' => Borrow::STATUS_LOST,
            'due_date' => now()->addDays(7),
            'returned_at' => null,
            'fine_amount' => 0,
        ]);

        $report = BorrowIssueReport::create([
            'borrow_id' => $borrow->id,
            'member_id' => $member->id,
            'issue_type' => BorrowIssueReport::ISSUE_LOST,
            'details' => 'The member confirmed the item was lost.',
            'status' => BorrowIssueReport::STATUS_APPROVED,
            'reviewed_by_user_id' => $staff->id,
            'reviewed_notes' => 'Approved lost item fee.',
            'reviewed_at' => now(),
        ]);

        app(LibrarySettings::class)->setLostItemFee(12.50);

        $member->fineAdjustments()->create([
            'borrow_id' => $borrow->id,
            'borrow_issue_report_id' => $report->id,
            'recorded_by_user_id' => $staff->id,
            'type' => FineAdjustment::TYPE_CHARGE,
            'amount' => 12.50,
            'reason' => 'Lost item fee',
            'adjusted_at' => now(),
        ]);

        $this->actingAs($staff)
            ->get(route('borrows.lost'))
            ->assertOk()
            ->assertSee('Lost Fee Visibility')
            ->assertSee('₱12.50');
    }

    public function test_lost_item_fee_appears_in_admin_and_member_history_views(): void
    {
        $staff = User::factory()->librarian()->create();
        $member = Member::factory()->create();
        $book = Book::factory()->create(['title' => 'Lost Item Charge']);
        $borrow = Borrow::factory()->create([
            'book_id' => $book->id,
            'member_id' => $member->id,
            'status' => Borrow::STATUS_ACTIVE,
            'due_date' => now()->subDays(10),
            'fine_amount' => 0,
        ]);

        $report = BorrowIssueReport::create([
            'borrow_id' => $borrow->id,
            'member_id' => $member->id,
            'issue_type' => BorrowIssueReport::ISSUE_LOST,
            'details' => 'The book was reported lost.',
            'status' => BorrowIssueReport::STATUS_PENDING,
        ]);

        app(LibrarySettings::class)->setLostItemFee(18.50);

        $this->actingAs($staff)
            ->post(route('borrow-issues.review', $report), [
                'status' => BorrowIssueReport::STATUS_APPROVED,
                'reviewed_notes' => 'Apply the configured lost item fee.',
            ])
            ->assertRedirect();

        $this->actingAs($member->user)
            ->get(route('member.history'))
            ->assertOk()
            ->assertSee('Lost Item Charge')
            ->assertSee('₱18.50');

        $this->actingAs($staff)
            ->get(route('members.show', $member))
            ->assertOk()
            ->assertSee('Lost Item Charge')
            ->assertSee('₱18.50');
    }

    public function test_member_history_hides_appeal_button_when_issue_report_exists(): void
    {
        $member = Member::factory()->create();
        $borrow = Borrow::factory()->create([
            'member_id' => $member->id,
            'status' => Borrow::STATUS_LOST,
            'due_date' => now()->subDays(5),
            'returned_at' => null,
        ]);

        BorrowIssueReport::create([
            'borrow_id' => $borrow->id,
            'member_id' => $member->id,
            'issue_type' => BorrowIssueReport::ISSUE_LOST,
            'details' => 'The item was reported as lost.',
            'status' => BorrowIssueReport::STATUS_APPROVED,
            'reviewed_at' => now(),
        ]);

        $this->actingAs($member->user)
            ->get(route('member.history'))
            ->assertOk()
            ->assertDontSee('Submit Appeal');
    }

    public function test_pdf_import_review_modal_exposes_editable_ai_suggested_fields(): void
    {
        $staff = User::factory()->librarian()->create();

        $this->actingAs($staff)
            ->get('/pdf-import')
            ->assertOk()
            ->assertSee('Review selected')
            ->assertSee('Review AI-suggested values')
            ->assertSee('Title')
            ->assertSee('Author')
            ->assertSee('ISBN')
            ->assertSee('Description')
            ->assertSee('Published Year')
            ->assertSee('Accept & Import', false);
    }

    public function test_staff_data_tables_use_shared_alignment_styles(): void
    {
        $staff = User::factory()->librarian()->create();
        $book = Book::factory()->create();

        $this->actingAs($staff)
            ->get(route('members.index'))
            ->assertOk()
            ->assertSee('library-data-table', false)
            ->assertSee('library-table-wrap', false);

        $this->actingAs($staff)
            ->get(route('borrows.index'))
            ->assertOk()
            ->assertSee('library-data-table', false)
            ->assertSee('table-actions', false);

        $this->actingAs($staff)
            ->get(route('stock.global'))
            ->assertOk()
            ->assertSee('library-data-table', false);

        $this->actingAs($staff)
            ->get(route('stock.index', $book))
            ->assertOk()
            ->assertSee('library-data-table', false);

        $this->actingAs($staff)
            ->get(route('catalog.import'))
            ->assertOk()
            ->assertSee('library-data-table', false);
    }

    public function test_recommendations_use_borrowed_and_reviewed_genres_and_skip_borrowed_books(): void
    {
        $member = Member::factory()->create();
        $borrowed = Book::factory()->create(['title' => 'Borrowed History', 'genre' => 'History']);
        $recommended = Book::factory()->create(['title' => 'Recommended History', 'genre' => 'History']);
        $reviewedOnly = Book::factory()->create(['title' => 'Reviewed Space Opera', 'genre' => 'Science Fiction']);
        $reviewGenreRecommendation = Book::factory()->create(['title' => 'Recommended Space Opera', 'genre' => 'Science Fiction']);
        $unrelated = Book::factory()->create(['title' => 'Unrelated Romance', 'genre' => 'Romance']);

        Borrow::factory()->returned()->create([
            'member_id' => $member->id,
            'book_id' => $borrowed->id,
        ]);
        Review::create([
            'member_id' => $member->id,
            'book_id' => $borrowed->id,
            'rating' => 5,
            'comment' => 'More like this.',
        ]);
        Review::create([
            'member_id' => $member->id,
            'book_id' => $reviewedOnly->id,
            'rating' => 5,
            'comment' => 'Recommend this genre too.',
        ]);
        Review::create([
            'member_id' => Member::factory()->create()->id,
            'book_id' => $recommended->id,
            'rating' => 5,
            'comment' => 'Strong pick.',
        ]);
        Review::create([
            'member_id' => Member::factory()->create()->id,
            'book_id' => $reviewGenreRecommendation->id,
            'rating' => 5,
            'comment' => 'Strong reviewed-genre pick.',
        ]);
        Review::create([
            'member_id' => Member::factory()->create()->id,
            'book_id' => $unrelated->id,
            'rating' => 5,
            'comment' => 'Good but unrelated.',
        ]);

        (new GenerateRecommendations($member->id))->handle(app(GroqService::class));

        $ids = Cache::get(GenerateRecommendations::cacheKey($member->id));

        $this->assertContains($recommended->id, $ids);
        $this->assertContains($reviewGenreRecommendation->id, $ids);
        $this->assertNotContains($borrowed->id, $ids);
    }

    public function test_pdf_upload_accepts_file_alias_and_queues_processing(): void
    {
        Storage::fake('local');
        Queue::fake();

        $librarian = User::factory()->librarian()->create();

        $this->actingAs($librarian, 'sanctum')
            ->postJson('/api/v1/catalog/upload', [
                'file' => UploadedFile::fake()->create('catalog.pdf', 2048, 'application/pdf'),
            ])
            ->assertStatus(202);

        Queue::assertPushed(\App\Jobs\ProcessPdfCatalog::class);
    }
}

