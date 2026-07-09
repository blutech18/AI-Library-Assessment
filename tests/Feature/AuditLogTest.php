<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\Book;
use App\Models\Borrow;
use App\Models\Member;
use App\Models\Reservation;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuditLogTest extends TestCase
{
    use RefreshDatabase;

    public function test_model_changes_create_audit_logs_with_actor_snapshot(): void
    {
        $admin = User::factory()->admin()->create(['name' => 'Audit Admin']);

        $this->actingAs($admin);

        $book = Book::factory()->create(['title' => 'Audit Trail Book']);
        $book->update(['title' => 'Updated Audit Trail Book']);

        $this->assertDatabaseHas('audit_logs', [
            'event_type' => 'created',
            'module' => 'Books',
            'actor_id' => $admin->id,
            'actor_name_snapshot' => 'Audit Admin',
            'target_label' => 'Audit Trail Book',
        ]);

        $this->assertDatabaseHas('audit_logs', [
            'event_type' => 'updated',
            'module' => 'Books',
            'actor_id' => $admin->id,
            'target_label' => 'Updated Audit Trail Book',
        ]);

        $updatedLog = AuditLog::where('event_type', 'updated')
            ->where('target_id', $book->id)
            ->latest()
            ->first();

        $this->assertSame('Audit Trail Book', $updatedLog->old_values['title']);
        $this->assertSame('Updated Audit Trail Book', $updatedLog->new_values['title']);
    }

    public function test_audit_log_visibility_differs_for_librarian_and_admin(): void
    {
        $librarian = User::factory()->librarian()->create();
        $admin = User::factory()->admin()->create();

        AuditLog::create([
            'event_type' => 'created',
            'module' => 'Books',
            'actor_id' => $librarian->id,
            'actor_name_snapshot' => $librarian->name,
            'actor_role_snapshot' => $librarian->role,
            'target_type' => Book::class,
            'target_id' => 1,
            'target_label' => 'Visible Audit Book',
            'description' => 'Books created: Visible Audit Book',
            'status' => 'success',
        ]);

        AuditLog::create([
            'event_type' => 'borrowed',
            'module' => 'Borrowing',
            'actor_id' => $librarian->id,
            'actor_name_snapshot' => $librarian->name,
            'actor_role_snapshot' => $librarian->role,
            'target_type' => Borrow::class,
            'target_id' => 1,
            'target_label' => 'Visible Member Borrow',
            'description' => 'Borrowed book for member.',
            'status' => 'success',
        ]);

        $this->actingAs($librarian)
            ->get(route('system.activity'))
            ->assertOk()
            ->assertSee('Audit Logs')
            ->assertSee('Visible Member Borrow')
            ->assertDontSee('Visible Audit Book')
            ->assertSee('Date & Time', false);

        $this->actingAs($admin)
            ->get(route('system.activity'))
            ->assertOk()
            ->assertSee('Visible Audit Book')
            ->assertSee('Visible Member Borrow');
    }

    public function test_audit_logs_show_borrow_return_and_cancellation_histories_with_date_range(): void
    {
        $librarian = User::factory()->librarian()->create(['name' => 'History Librarian']);
        $member = Member::factory()->create();
        $member->user->update(['name' => 'History Member']);
        $book = Book::factory()->create(['title' => 'Complete History Book']);

        $this->actingAs($librarian);

        $borrow = Borrow::factory()->create([
            'book_id' => $book->id,
            'member_id' => $member->id,
            'status' => Borrow::STATUS_ACTIVE,
        ]);

        $borrow->update([
            'status' => Borrow::STATUS_RETURNED,
            'returned_at' => now(),
        ]);

        $reservation = Reservation::factory()->create([
            'book_id' => $book->id,
            'member_id' => $member->id,
            'status' => Reservation::STATUS_PENDING,
        ]);

        $reservation->update(['status' => Reservation::STATUS_CANCELLED]);

        $this->assertDatabaseHas('audit_logs', [
            'event_type' => 'borrowed',
            'module' => 'Borrowing',
            'actor_name_snapshot' => 'History Librarian',
        ]);

        $this->assertDatabaseHas('audit_logs', [
            'event_type' => 'returned',
            'module' => 'Borrowing',
            'actor_name_snapshot' => 'History Librarian',
        ]);

        $this->assertDatabaseHas('audit_logs', [
            'event_type' => 'cancelled',
            'module' => 'Reservations',
            'actor_name_snapshot' => 'History Librarian',
            'status' => 'warning',
        ]);

        $this->get(route('system.activity', [
            'start_date' => now()->toDateString(),
            'end_date' => now()->toDateString(),
            'group_by' => 'actor',
        ]))
            ->assertOk()
            ->assertSee('History Librarian')
            ->assertSee('Complete History Book')
            ->assertSee('Borrowed')
            ->assertSee('Returned')
            ->assertSee('Reservation cancelled');

        $this->get(route('system.activity', [
            'member_id' => $member->id,
        ]))
            ->assertOk()
            ->assertSee('History Member')
            ->assertSee('Complete History Book')
            ->assertSee('Member');
    }

    public function test_audit_log_export_respects_filters(): void
    {
        $admin = User::factory()->admin()->create();

        AuditLog::create([
            'event_type' => 'borrowed',
            'module' => 'Borrowing',
            'actor_id' => $admin->id,
            'actor_name_snapshot' => $admin->name,
            'actor_role_snapshot' => $admin->role,
            'target_type' => Borrow::class,
            'target_id' => 1,
            'target_label' => 'Exported Borrow Row',
            'description' => 'Borrowing row that should export.',
            'status' => 'success',
        ]);

        AuditLog::create([
            'event_type' => 'created',
            'module' => 'Books',
            'actor_id' => $admin->id,
            'actor_name_snapshot' => $admin->name,
            'actor_role_snapshot' => $admin->role,
            'target_type' => Book::class,
            'target_id' => 2,
            'target_label' => 'Hidden Book Row',
            'description' => 'Book row that should not export.',
            'status' => 'success',
        ]);

        $response = $this->actingAs($admin)->get(route('system.activity.export', ['module' => 'Borrowing']));

        $response->assertOk();
        $csv = $response->streamedContent();

        $this->assertStringContainsString('Exported Borrow Row', $csv);
        $this->assertStringNotContainsString('Hidden Book Row', $csv);
    }
}
