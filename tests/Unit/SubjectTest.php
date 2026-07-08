<?php

namespace Tests\Unit;

use App\Models\Book;
use App\Models\Subject;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SubjectTest extends TestCase
{
    use RefreshDatabase;

    public function test_subject_parent_child_relationship_works(): void
    {
        $parent = Subject::factory()->create(['name' => 'Computer Science']);
        $child = Subject::factory()->create(['name' => 'Programming', 'parent_id' => $parent->id]);

        $this->assertTrue($parent->children->contains($child));
        $this->assertTrue($child->parent->is($parent));
    }

    public function test_book_subject_relationship_works(): void
    {
        $book = Book::factory()->create();
        $subject = Subject::factory()->create();

        $book->subjects()->attach($subject);

        $this->assertTrue($book->fresh()->subjects->contains($subject));
        $this->assertTrue($subject->fresh()->books->contains($book));
    }

    public function test_user_subject_preference_relationship_works(): void
    {
        $user = User::factory()->member()->create();
        $subject = Subject::factory()->create();

        $user->subjectPreferences()->attach($subject);

        $this->assertTrue($user->fresh()->subjectPreferences->contains($subject));
        $this->assertTrue($subject->fresh()->preferredByUsers->contains($user));
    }
}
