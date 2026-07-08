<?php

namespace Tests\Feature;

use App\Jobs\GenerateRecommendations;
use App\Models\Book;
use App\Models\Borrow;
use App\Models\Member;
use App\Models\Review;
use App\Models\Subject;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Tests\TestCase;

class SubjectPreferenceTest extends TestCase
{
    use RefreshDatabase;

    public function test_registration_redirects_member_to_subject_onboarding(): void
    {
        $this->post('/register', [
            'name' => 'New Reader',
            'email' => 'reader@example.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ])->assertRedirect(route('onboarding.subjects'));
    }

    public function test_member_can_save_subject_preferences(): void
    {
        $member = Member::factory()->create();
        $subject = Subject::factory()->create();

        $this->actingAs($member->user)
            ->post(route('onboarding.subjects.store'), [
                'subject_ids' => [$subject->id],
            ])
            ->assertRedirect(route('member.dashboard'));

        $this->assertDatabaseHas('member_subject_preferences', [
            'user_id' => $member->user_id,
            'subject_id' => $subject->id,
        ]);
    }

    public function test_member_can_skip_subject_onboarding(): void
    {
        $member = Member::factory()->create();

        $this->actingAs($member->user)
            ->post(route('onboarding.subjects.skip'))
            ->assertRedirect(route('member.dashboard'));
    }

    public function test_staff_cannot_access_member_subject_onboarding(): void
    {
        $librarian = User::factory()->librarian()->create();

        $this->actingAs($librarian)
            ->get(route('onboarding.subjects'))
            ->assertForbidden();
    }

    public function test_staff_can_create_and_update_book_subjects(): void
    {
        $librarian = User::factory()->librarian()->create();
        $firstSubject = Subject::factory()->create();
        $secondSubject = Subject::factory()->create();

        $response = $this->actingAs($librarian, 'sanctum')
            ->postJson('/api/v1/books', [
                'title' => 'Subject Tagged Book',
                'author' => 'Cataloger',
                'total_copies' => 1,
                'subjects' => [$firstSubject->id],
            ])
            ->assertCreated()
            ->assertJsonPath('data.subjects.0.id', $firstSubject->id);

        $bookId = $response->json('data.id');

        $this->actingAs($librarian, 'sanctum')
            ->putJson("/api/v1/books/{$bookId}", [
                'title' => 'Subject Tagged Book',
                'author' => 'Cataloger',
                'subjects' => [$secondSubject->id],
            ])
            ->assertOk()
            ->assertJsonPath('data.subjects.0.id', $secondSubject->id);

        $this->assertDatabaseMissing('book_subject', [
            'book_id' => $bookId,
            'subject_id' => $firstSubject->id,
        ]);
    }

    public function test_catalog_filters_by_parent_subject_and_includes_child_books(): void
    {
        $parent = Subject::factory()->create(['name' => 'Technology']);
        $child = Subject::factory()->create(['name' => 'Programming', 'parent_id' => $parent->id]);
        $matchingBook = Book::factory()->create(['title' => 'Programming Patterns']);
        $otherBook = Book::factory()->create(['title' => 'Unrelated Title']);

        $matchingBook->subjects()->attach($child);

        $this->get(route('books.index', ['subject' => $parent->slug]))
            ->assertOk()
            ->assertSee('Programming Patterns')
            ->assertDontSee('Unrelated Title');
    }

    public function test_recommendations_use_subject_preferences_before_genre_fallback(): void
    {
        $member = Member::factory()->create();
        $subject = Subject::factory()->create();
        $preferredBook = Book::factory()->create(['title' => 'Preferred Subject Book', 'genre' => 'Technology']);
        $knownBook = Book::factory()->create(['title' => 'Already Read Book', 'genre' => 'Technology']);

        $preferredBook->subjects()->attach($subject);
        $knownBook->subjects()->attach($subject);
        $member->user->subjectPreferences()->attach($subject);

        Borrow::factory()->create([
            'member_id' => $member->id,
            'book_id' => $knownBook->id,
        ]);

        Review::create([
            'member_id' => $member->id,
            'book_id' => $knownBook->id,
            'rating' => 5,
            'comment' => 'Already known.',
        ]);

        (new GenerateRecommendations($member->id))->handle(app(\App\Services\GroqService::class));

        $ids = Cache::get(GenerateRecommendations::cacheKey($member->id));

        $this->assertContains($preferredBook->id, $ids);
        $this->assertNotContains($knownBook->id, $ids);
    }
}
