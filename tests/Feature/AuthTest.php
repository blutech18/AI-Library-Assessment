<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AuthTest extends TestCase
{
    use RefreshDatabase;

    private function assertNoStoreHeaders(\Illuminate\Testing\TestResponse $response): void
    {
        $cacheControl = $response->headers->get('Cache-Control', '');

        $this->assertStringContainsString('no-store', $cacheControl);
        $this->assertStringContainsString('no-cache', $cacheControl);
        $this->assertStringContainsString('must-revalidate', $cacheControl);
        $this->assertStringContainsString('max-age=0', $cacheControl);
    }

    // TC-01
    public function test_guest_cannot_access_dashboard_and_is_redirected_to_login(): void
    {
        $response = $this->get('/dashboard')
            ->assertRedirect('/login');

        $this->assertNoStoreHeaders($response);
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
    public function test_protected_routes_reject_requests_without_token(): void
    {
        $protectedRoutes = [
            ['POST', '/api/v1/logout'],
            ['GET', '/api/v1/me'],
            ['GET', '/api/v1/dashboard/stats'],
            ['GET', '/api/v1/books'],
            ['POST', '/api/v1/books'],
            ['GET', '/api/v1/books/1'],
            ['PUT', '/api/v1/books/1'],
            ['DELETE', '/api/v1/books/1'],
            ['GET', '/api/v1/books/1/stocks'],
            ['POST', '/api/v1/books/1/stocks'],
            ['PUT', '/api/v1/stocks/1/receive'],
            ['GET', '/api/v1/members'],
            ['POST', '/api/v1/members'],
            ['GET', '/api/v1/members/1'],
            ['PUT', '/api/v1/members/1'],
            ['PATCH', '/api/v1/members/1'],
            ['DELETE', '/api/v1/members/1'],
            ['GET', '/api/v1/members/1/borrows'],
            ['GET', '/api/v1/borrows'],
            ['POST', '/api/v1/borrows'],
            ['PUT', '/api/v1/borrows/1/return'],
            ['GET', '/api/v1/borrows/1/fine-preview'],
            ['POST', '/api/v1/reservations'],
            ['DELETE', '/api/v1/reservations/1'],
            ['POST', '/api/v1/reviews'],
            ['POST', '/api/v1/catalog/upload'],
            ['GET', '/api/v1/catalog/status/test-import-id'],
            ['POST', '/api/v1/catalog/confirm'],
            ['GET', '/api/v1/recommendations'],
            ['GET', '/api/v1/catalog/ai-stats'],
            ['POST', '/api/v1/books/1/ai-retry'],
            ['POST', '/api/v1/books/ai-generate'],
        ];

        foreach ($protectedRoutes as [$method, $uri]) {
            $this->json($method, $uri)->assertUnauthorized();
        }
    }

    // AC-03
    public function test_user_can_logout_and_revoke_token(): void
    {
        $user = User::factory()->create();
        $token = $user->createToken('api')->plainTextToken;

        $response = $this->withHeader('Authorization', 'Bearer ' . $token)
            ->postJson('/api/v1/logout');

        $response->assertOk();
        $this->assertCount(0, $user->fresh()->tokens);
    }

    // AC-05
    public function test_passwords_are_hashed_using_bcrypt(): void
    {
        $user = User::factory()->create(['password' => 'secret123']);

        $this->assertNotEquals('secret123', $user->password);
        $this->assertStringStartsWith('$2y$', $user->password);
        $this->assertTrue(Hash::check('secret123', $user->password));
        $this->assertDatabaseMissing('users', ['password' => 'secret123']);
    }

    // AC-06
    public function test_three_roles_exist_on_users_table(): void
    {
        $columns = \Illuminate\Support\Facades\Schema::getColumns('users');
        $roleColumn = collect($columns)->firstWhere('name', 'role');

        $this->assertNotNull($roleColumn, 'Role column should exist on users table.');

        $admin = User::factory()->admin()->create();
        $librarian = User::factory()->librarian()->create();
        $member = User::factory()->member()->create();

        $this->assertEquals('admin', $admin->role);
        $this->assertEquals('librarian', $librarian->role);
        $this->assertEquals('member', $member->role);

        $this->assertDatabaseHas('users', ['id' => $admin->id, 'role' => 'admin']);
        $this->assertDatabaseHas('users', ['id' => $librarian->id, 'role' => 'librarian']);
        $this->assertDatabaseHas('users', ['id' => $member->id, 'role' => 'member']);
    }

    // AC-07
    public function test_admin_redirects_to_admin_dashboard_after_login(): void
    {
        $admin = User::factory()->admin()->create(['email' => 'admin@example.com', 'password' => 'password123']);

        // Test API login redirect field
        $apiResponse = $this->postJson('/api/v1/login', [
            'email' => 'admin@example.com',
            'password' => 'password123',
        ]);
        $apiResponse->assertOk()->assertJsonPath('redirect', 'admin.dashboard');

        // Test Web login redirect destination
        $webResponse = $this->post('/login', [
            'email' => 'admin@example.com',
            'password' => 'password123',
        ]);
        $webResponse->assertRedirect(route('admin.dashboard'));
    }

    // AC-07
    public function test_librarian_redirects_to_librarian_dashboard_after_login(): void
    {
        $librarian = User::factory()->librarian()->create(['email' => 'librarian@example.com', 'password' => 'password123']);

        // Test API login redirect field
        $apiResponse = $this->postJson('/api/v1/login', [
            'email' => 'librarian@example.com',
            'password' => 'password123',
        ]);
        $apiResponse->assertOk()->assertJsonPath('redirect', 'librarian.dashboard');

        // Test Web login redirect destination
        $webResponse = $this->post('/login', [
            'email' => 'librarian@example.com',
            'password' => 'password123',
        ]);
        $webResponse->assertRedirect(route('librarian.dashboard'));
    }

    // AC-07
    public function test_member_redirects_to_member_dashboard_after_login(): void
    {
        $member = User::factory()->member()->create(['email' => 'member@example.com', 'password' => 'password123']);

        // Test API login redirect field
        $apiResponse = $this->postJson('/api/v1/login', [
            'email' => 'member@example.com',
            'password' => 'password123',
        ]);
        $apiResponse->assertOk()->assertJsonPath('redirect', 'member.dashboard');

        // Test Web login redirect destination
        $webResponse = $this->post('/login', [
            'email' => 'member@example.com',
            'password' => 'password123',
        ]);
        $webResponse->assertRedirect(route('member.dashboard'));
    }

    public function test_pages_have_correct_title_format(): void
    {
        $response = $this->get('/login');
        $response->assertOk();
        $response->assertSee('<title>Bleu Open Library</title>', false);
    }

    public function test_authenticated_user_cannot_access_login_area(): void
    {
        $user = User::factory()->member()->create();

        $loginResponse = $this->actingAs($user)
            ->get('/login')
            ->assertRedirect('/dashboard');

        $registerResponse = $this->actingAs($user)
            ->get('/register')
            ->assertRedirect('/dashboard');

        $this->assertNoStoreHeaders($loginResponse);
        $this->assertNoStoreHeaders($registerResponse);
    }

    public function test_auth_sensitive_pages_are_not_cached(): void
    {
        $loginResponse = $this->get('/login')
            ->assertOk()
            ->assertHeader('Pragma', 'no-cache');

        $user = User::factory()->member()->create();

        $dashboardResponse = $this->actingAs($user)
            ->get('/member/dashboard')
            ->assertOk()
            ->assertHeader('Pragma', 'no-cache');

        $this->assertNoStoreHeaders($loginResponse);
        $this->assertNoStoreHeaders($dashboardResponse);
    }
}
