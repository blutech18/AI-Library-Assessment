<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\Book;
use App\Services\GroqService;
use App\Jobs\GenerateBookMetadata;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

class GroqSettingsTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_view_groq_api_key_setting()
    {
        $user = User::factory()->create(['role' => User::ROLE_ADMIN]);

        $response = $this->actingAs($user)
            ->get('/settings');

        $response->assertStatus(200);
        $response->assertSee('Groq API Key');
    }

    public function test_librarian_cannot_see_groq_api_key_setting()
    {
        $user = User::factory()->create(['role' => User::ROLE_LIBRARIAN]);

        $response = $this->actingAs($user)
            ->get('/settings');

        $response->assertStatus(200);
        $response->assertDontSee('Groq API Key');
    }

    public function test_admin_can_update_groq_api_key()
    {
        $user = User::factory()->create(['role' => User::ROLE_ADMIN]);

        $response = $this->actingAs($user)
            ->post('/settings', [
                'name' => $user->name,
                'email' => $user->email,
                'phone' => '1234567890',
                'department' => 'Administration',
                'groq_api_key' => 'gsk_testkey12345',
            ]);

        $response->assertRedirect();
        $this->assertEquals('gsk_testkey12345', $user->fresh()->groq_api_key);
    }

    public function test_librarian_cannot_update_groq_api_key()
    {
        $user = User::factory()->create([
            'role' => User::ROLE_LIBRARIAN,
            'groq_api_key' => null,
        ]);

        $response = $this->actingAs($user)
            ->post('/settings', [
                'name' => $user->name,
                'email' => $user->email,
                'phone' => '1234567890',
                'department' => 'Cataloging',
                'groq_api_key' => 'gsk_unauthorized_key',
            ]);

        $response->assertRedirect();
        $this->assertNull($user->fresh()->groq_api_key);
    }

    public function test_member_cannot_see_groq_api_key_or_rules_or_health_stats()
    {
        $user = User::factory()->create(['role' => User::ROLE_MEMBER]);

        $response = $this->actingAs($user)
            ->get('/settings');

        $response->assertStatus(200);
        $response->assertDontSee('Groq API Key');
        $response->assertDontSee('Library rules');
        $response->assertDontSee('AI Provider');
    }

    public function test_member_cannot_update_groq_api_key()
    {
        $user = User::factory()->create([
            'role' => User::ROLE_MEMBER,
            'groq_api_key' => null,
        ]);

        $response = $this->actingAs($user)
            ->post('/settings', [
                'name' => $user->name,
                'email' => $user->email,
                'phone' => '1234567890',
                'department' => 'Reference',
                'groq_api_key' => 'gsk_unauthorized_key',
            ]);

        $response->assertRedirect();
        $this->assertNull($user->fresh()->groq_api_key);
    }

    public function test_groq_service_uses_user_custom_key_and_increments_usage()
    {
        Http::fake([
            'api.groq.com/*' => Http::response([
                'choices' => [
                    ['message' => ['content' => json_encode([
                        'genre' => 'History',
                        'description' => 'A history book.',
                        'published_year' => 2020,
                        'categories' => ['History']
                    ])]]
                ]
            ], 200)
        ]);

        $user = User::factory()->create([
            'groq_api_key' => 'gsk_custom_key_here',
            'groq_usage_count' => 0,
        ]);

        $service = app(GroqService::class);
        $service->setUserContext($user);

        $result = $service->chat('System prompt', 'User prompt', true);

        $this->assertNotNull($result);
        $user->refresh();
        $this->assertEquals(1, $user->groq_usage_count);

        Http::assertSent(function ($request) {
            return $request->hasHeader('Authorization', 'Bearer gsk_custom_key_here');
        });
    }

    public function test_groq_service_throws_exception_when_user_key_is_null()
    {
        User::query()->update(['groq_api_key' => null]);

        $user = User::factory()->create([
            'groq_api_key' => null,
            'groq_usage_count' => 0,
        ]);

        $service = app(GroqService::class);
        $service->setUserContext($user);

        $this->expectException(\Exception::class);
        $this->expectExceptionMessage('Server is down.');

        $service->chat('System prompt', 'User prompt', true);
    }

    public function test_generate_book_metadata_job_uses_user_key_and_increments_usage()
    {
        Http::fake([
            'api.groq.com/*' => Http::response([
                'choices' => [
                    ['message' => ['content' => json_encode([
                        'genre' => 'History',
                        'description' => 'A description.',
                        'published_year' => 2020,
                        'categories' => ['History']
                    ])]]
                ]
            ], 200)
        ]);

        $user = User::factory()->create([
            'role' => User::ROLE_ADMIN,
            'groq_api_key' => 'gsk_job_user_key',
            'groq_usage_count' => 0,
        ]);

        $book = Book::create([
            'title' => 'Sample Title',
            'author' => 'Sample Author',
            'total_copies' => 1,
            'available_copies' => 1,
            'ai_status' => 'pending',
        ]);

        $job = new GenerateBookMetadata($book->id, $user->id);
        $job->handle(app(GroqService::class));

        $user->refresh();
        $this->assertEquals(1, $user->groq_usage_count);

        Http::assertSent(function ($request) {
            return $request->hasHeader('Authorization', 'Bearer gsk_job_user_key');
        });
    }
}
