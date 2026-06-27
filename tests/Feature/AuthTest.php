<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthTest extends TestCase
{
    use RefreshDatabase;

    // TC-01
    public function test_guest_cannot_access_dashboard_and_is_redirected_to_login(): void
    {
        $this->get('/dashboard')->assertRedirect('/login');
    }

    // AC-01
    public function test_user_can_register_and_receive_a_token(): void
    {
        $response = $this->postJson('/api/v1/register', [
            'name' => 'New User',
            'email' => 'new@example.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ]);

        $response->assertCreated()->assertJsonStructure(['token', 'user' => ['id', 'email', 'role']]);
        $this->assertDatabaseHas('users', ['email' => 'new@example.com']);
    }

    // AC-02
    public function test_user_can_login_and_receive_a_token(): void
    {
        User::factory()->create(['email' => 'log@example.com']);

        $this->postJson('/api/v1/login', [
            'email' => 'log@example.com',
            'password' => 'password',
        ])->assertOk()->assertJsonStructure(['token']);
    }

    // AC-04
    public function test_protected_route_rejects_request_without_token(): void
    {
        $this->getJson('/api/v1/me')->assertUnauthorized();
    }
}
