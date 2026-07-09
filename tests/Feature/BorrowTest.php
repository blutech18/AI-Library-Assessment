<?php

namespace Tests\Feature;

use App\Models\Book;
use App\Models\Borrow;
use App\Models\Member;
use App\Models\RiskSetting;
use App\Models\User;
use App\Services\BorrowService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BorrowTest extends TestCase
{
    use RefreshDatabase;

    // TC-03
    public function test_librarian_can_issue_a_book_to_a_member(): void
    {
        $librarian = User::factory()->librarian()->create();
        $member = Member::factory()->create();
        $book = Book::factory()->create(['total_copies' => 2, 'available_copies' => 2]);

        $this->actingAs($librarian, 'sanctum')
            ->postJson('/api/v1/borrows', [
                'book_id' => $book->id,
                'member_id' => $member->id,
            ])
            ->assertCreated()
            ->assertJsonPath('data.status', 'active');

        $this->assertEquals(1, $book->fresh()->available_copies);
    }

    public function test_librarian_can_set_custom_due_date_when_issuing_book(): void
    {
        $librarian = User::factory()->librarian()->create();
        $member = Member::factory()->create();
        $book = Book::factory()->create(['total_copies' => 2, 'available_copies' => 2]);
        $dueDate = now()->addDays(21)->toDateString();

        $this->actingAs($librarian, 'sanctum')
            ->postJson('/api/v1/borrows', [
                'book_id' => $book->id,
                'member_id' => $member->id,
                'due_date' => $dueDate,
            ])
            ->assertCreated()
            ->assertJsonPath('data.status', 'active');

        $this->assertSame($dueDate, Borrow::first()->due_date->toDateString());
    }

    // TC-04
    public function test_issuing_fails_when_member_has_three_active_borrows(): void
    {
        $librarian = User::factory()->librarian()->create();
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
            ->assertStatus(422);
    }

    public function test_member_cannot_borrow_the_same_book_twice_while_it_is_active(): void
    {
        $librarian = User::factory()->librarian()->create();
        $member = Member::factory()->create();
        $book = Book::factory()->create(['total_copies' => 2, 'available_copies' => 2]);

        Borrow::factory()->create([
            'member_id' => $member->id,
            'book_id' => $book->id,
            'status' => Borrow::STATUS_ACTIVE,
        ]);

        $this->actingAs($librarian, 'sanctum')
            ->postJson('/api/v1/borrows', [
                'book_id' => $book->id,
                'member_id' => $member->id,
            ])
            ->assertStatus(422)
            ->assertJsonPath('message', 'Member already has this book checked out.');
    }

    public function test_high_risk_member_is_limited_by_risk_settings(): void
    {
        $librarian = User::factory()->librarian()->create();
        $member = Member::factory()->create(['risk_level' => 'high']);
        $book = Book::factory()->create(['total_copies' => 1, 'available_copies' => 1]);

        RiskSetting::current()->update([
            'max_books_high_risk' => 1,
        ]);

        Borrow::factory()->create([
            'member_id' => $member->id,
            'status' => Borrow::STATUS_ACTIVE,
        ]);

        $this->actingAs($librarian, 'sanctum')
            ->postJson('/api/v1/borrows', [
                'book_id' => $book->id,
                'member_id' => $member->id,
            ])
            ->assertStatus(422)
            ->assertJsonPath('message', 'Member already has the maximum of 1 active borrows.');
    }

    // TC-06
    public function test_member_with_expired_membership_cannot_borrow(): void
    {
        $librarian = User::factory()->librarian()->create();
        $member = Member::factory()->expired()->create();
        $book = Book::factory()->create(['total_copies' => 1, 'available_copies' => 1]);

        $this->actingAs($librarian, 'sanctum')
            ->postJson('/api/v1/borrows', [
                'book_id' => $book->id,
                'member_id' => $member->id,
            ])
            ->assertStatus(422);
    }

    // AC-18
    public function test_cannot_issue_book_with_no_available_copies(): void
    {
        $librarian = User::factory()->librarian()->create();
        $member = Member::factory()->create();
        $book = Book::factory()->unavailable()->create();

        $this->actingAs($librarian, 'sanctum')
            ->postJson('/api/v1/borrows', [
                'book_id' => $book->id,
                'member_id' => $member->id,
            ])
            ->assertStatus(422);
    }

    // TC-05
    public function test_fine_is_calculated_at_fifty_cents_per_day(): void
    {
        $member = Member::factory()->create();
        $book = Book::factory()->create(['total_copies' => 1, 'available_copies' => 0]);

        $borrow = Borrow::factory()->create([
            'book_id' => $book->id,
            'member_id' => $member->id,
            'borrowed_at' => now()->subDays(19),
            'due_date' => now()->subDays(5), // 5 days overdue
            'status' => Borrow::STATUS_ACTIVE,
        ]);

        $service = app(BorrowService::class);
        $returned = $service->return($borrow);

        $this->assertEquals(2.50, (float) $returned->fine_amount);
    }

    public function test_returning_with_a_future_return_date_records_overdue_fine_and_status(): void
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

        $returned = app(BorrowService::class)->return($borrow, now()->addDays(2)->toDateString());

        $this->assertEquals(Borrow::STATUS_RETURNED, $returned->fresh()->status);
        $this->assertEquals(3.50, (float) $returned->fresh()->fine_amount);
        $this->assertEquals(Borrow::STATUS_LATE_RETURN, $returned->fresh()->display_status);
    }
}
