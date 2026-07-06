<?php

namespace Tests\Feature;

use App\Models\Book;
use App\Models\Borrow;
use App\Models\Member;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ReviewTest extends TestCase
{
    use RefreshDatabase;

    // TC-08
    public function test_member_cannot_review_book_without_returned_borrow(): void
    {
        $book = Book::factory()->create();
        $member = Member::factory()->create();

        $this->actingAs($member->user, 'sanctum')
            ->postJson('/api/v1/reviews', [
                'book_id' => $book->id,
                'rating' => 5,
            ])
            ->assertStatus(422);
    }

    public function test_member_can_review_a_returned_book(): void
    {
        $book = Book::factory()->create();
        $member = Member::factory()->create();
        Borrow::factory()->returned()->create([
            'book_id' => $book->id,
            'member_id' => $member->id,
        ]);

        $this->actingAs($member->user, 'sanctum')
            ->postJson('/api/v1/reviews', [
                'book_id' => $book->id,
                'rating' => 4,
                'comment' => 'Great read.',
            ])
            ->assertCreated();
    }

    public function test_member_cannot_review_book_while_it_is_currently_borrowed(): void
    {
        $book = Book::factory()->create();
        $member = Member::factory()->create();

        Borrow::factory()->returned()->create([
            'book_id' => $book->id,
            'member_id' => $member->id,
        ]);

        Borrow::factory()->create([
            'book_id' => $book->id,
            'member_id' => $member->id,
            'status' => Borrow::STATUS_ACTIVE,
        ]);

        $this->actingAs($member->user, 'sanctum')
            ->postJson('/api/v1/reviews', [
                'book_id' => $book->id,
                'rating' => 4,
                'comment' => 'Should not be allowed.',
            ])
            ->assertStatus(422)
            ->assertJsonPath('message', 'You can only review a book after your current borrow has been returned.');
    }

    // AC-54
    public function test_rating_must_be_between_one_and_five(): void
    {
        $book = Book::factory()->create();
        $member = Member::factory()->create();
        Borrow::factory()->returned()->create([
            'book_id' => $book->id,
            'member_id' => $member->id,
        ]);

        $this->actingAs($member->user, 'sanctum')
            ->postJson('/api/v1/reviews', [
                'book_id' => $book->id,
                'rating' => 9,
            ])
            ->assertStatus(422);
    }
}
