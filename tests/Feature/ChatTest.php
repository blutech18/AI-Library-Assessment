<?php

namespace Tests\Feature;

use App\Models\ChatThread;
use App\Models\Member;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ChatTest extends TestCase
{
    use RefreshDatabase;

    public function test_member_can_start_a_library_chat(): void
    {
        $member = Member::factory()->create();
        $staff = User::factory()->librarian()->create();

        $response = $this->actingAs($member->user)
            ->post('/chat', [
                'category' => ChatThread::CATEGORY_RESERVATION,
                'subject' => 'Reservation help',
                'body' => 'Can I ask about a pending reservation?',
            ]);

        $thread = ChatThread::first();

        $response->assertRedirect("/chat/{$thread->id}");

        $this->assertDatabaseHas('chat_threads', [
            'member_id' => $member->id,
            'subject' => 'Reservation help',
            'category' => ChatThread::CATEGORY_RESERVATION,
            'status' => ChatThread::STATUS_OPEN,
        ]);

        $this->assertDatabaseHas('chat_messages', [
            'chat_thread_id' => $thread->id,
            'sender_id' => $member->user_id,
            'body' => 'Can I ask about a pending reservation?',
        ]);

        $this->assertEquals('chat_message', $staff->notifications()->first()->data['type']);
    }

    public function test_staff_can_reply_to_member_chat(): void
    {
        $member = Member::factory()->create();
        $staff = User::factory()->librarian()->create();
        $thread = ChatThread::create([
            'member_id' => $member->id,
            'subject' => 'Borrowing',
        ]);

        $this->actingAs($staff)
            ->post("/chat/{$thread->id}/messages", [
                'body' => 'Yes, we can help with that.',
            ])
            ->assertRedirect("/chat/{$thread->id}");

        $this->assertDatabaseHas('chat_messages', [
            'chat_thread_id' => $thread->id,
            'sender_id' => $staff->id,
            'body' => 'Yes, we can help with that.',
        ]);

        $this->assertEquals($staff->id, $thread->fresh()->assigned_staff_id);
        $this->assertEquals('chat_message', $member->user->notifications()->first()->data['type']);
    }

    public function test_chat_index_and_thread_pages_render_next_stage_ui(): void
    {
        $member = Member::factory()->create();
        $staff = User::factory()->librarian()->create();
        $thread = ChatThread::create([
            'member_id' => $member->id,
            'subject' => 'Catalog help',
            'category' => ChatThread::CATEGORY_CATALOG,
        ]);
        $thread->messages()->create([
            'sender_id' => $member->user_id,
            'body' => 'Can you help me find this title?',
        ]);

        $this->actingAs($member->user)
            ->get('/chat')
            ->assertOk()
            ->assertSee('Catalog help')
            ->assertSee('Catalog');

        $this->actingAs($staff)
            ->get("/chat/{$thread->id}")
            ->assertOk()
            ->assertSee('Quick Replies')
            ->assertSee('data-chat-status-url', false);
    }

    public function test_member_cannot_view_another_members_chat(): void
    {
        $owner = Member::factory()->create();
        $other = Member::factory()->create();
        $thread = ChatThread::create([
            'member_id' => $owner->id,
            'subject' => 'Private question',
        ]);

        $this->actingAs($other->user)
            ->get("/chat/{$thread->id}")
            ->assertForbidden();
    }

    public function test_closed_chat_cannot_receive_new_messages(): void
    {
        $member = Member::factory()->create();
        $thread = ChatThread::create([
            'member_id' => $member->id,
            'subject' => 'Done',
            'status' => ChatThread::STATUS_CLOSED,
            'closed_at' => now(),
        ]);

        $this->actingAs($member->user)
            ->post("/chat/{$thread->id}/messages", [
                'body' => 'One more question',
            ])
            ->assertForbidden();

        $this->assertDatabaseMissing('chat_messages', [
            'chat_thread_id' => $thread->id,
            'body' => 'One more question',
        ]);
    }

    public function test_chat_status_endpoint_returns_latest_message_metadata(): void
    {
        $member = Member::factory()->create();
        $thread = ChatThread::create([
            'member_id' => $member->id,
            'subject' => 'Status check',
        ]);
        $message = $thread->messages()->create([
            'sender_id' => $member->user_id,
            'body' => 'Any updates?',
        ]);

        $this->actingAs($member->user)
            ->getJson("/chat/{$thread->id}/status")
            ->assertOk()
            ->assertJsonPath('status', ChatThread::STATUS_OPEN)
            ->assertJsonPath('message_count', 1)
            ->assertJsonPath('latest_message_id', $message->id);
    }
}
