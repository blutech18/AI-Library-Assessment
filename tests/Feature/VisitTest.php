<?php

namespace Tests\Feature;

use App\Models\Member;
use App\Models\User;
use App\Models\Visit;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class VisitTest extends TestCase
{
    use RefreshDatabase;

    public function test_staff_can_view_library_visits_pages(): void
    {
        $staff = User::factory()->librarian()->create();

        $this->actingAs($staff)
            ->get('/visits')
            ->assertOk()
            ->assertSee('Library Visits')
            ->assertSee('Open Kiosk Mode');

        $this->actingAs($staff)
            ->get('/visits/kiosk')
            ->assertOk()
            ->assertSee('Check-In Kiosk');
    }

    public function test_member_cannot_access_visit_management(): void
    {
        $member = Member::factory()->create();

        $this->actingAs($member->user)
            ->get('/visits')
            ->assertForbidden();

        $this->actingAs($member->user, 'sanctum')
            ->postJson('/api/v1/visits/check-in', [
                'identifier' => $member->member_code,
            ])
            ->assertForbidden();
    }

    public function test_staff_can_check_member_in_and_out(): void
    {
        $staff = User::factory()->librarian()->create();
        $member = Member::factory()->create();

        $this->actingAs($staff, 'sanctum')
            ->postJson('/api/v1/visits/check-in', [
                'identifier' => $member->member_code,
                'purpose' => 'Study',
            ])
            ->assertCreated()
            ->assertJsonPath('visit.member_code', $member->member_code)
            ->assertJsonPath('visit.purpose', 'Study');

        $this->assertDatabaseHas('visits', [
            'member_id' => $member->id,
            'purpose' => 'Study',
            'checked_in_by' => $staff->id,
            'checked_out_at' => null,
        ]);

        $this->actingAs($staff, 'sanctum')
            ->postJson('/api/v1/visits/check-out', [
                'identifier' => $member->member_code,
            ])
            ->assertOk()
            ->assertJsonPath('visit.member_code', $member->member_code)
            ->assertJsonPath('visit.checkout_type', Visit::CHECKOUT_MANUAL);

        $this->assertDatabaseHas('visits', [
            'member_id' => $member->id,
            'checked_out_by' => $staff->id,
            'checkout_type' => Visit::CHECKOUT_MANUAL,
        ]);
    }

    public function test_duplicate_check_in_is_rejected(): void
    {
        $staff = User::factory()->librarian()->create();
        $member = Member::factory()->create();
        Visit::factory()->active()->create(['member_id' => $member->id]);

        $this->actingAs($staff, 'sanctum')
            ->postJson('/api/v1/visits/check-in', [
                'identifier' => $member->member_code,
                'purpose' => 'Study',
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('identifier');
    }

    public function test_member_profile_shows_visit_stats(): void
    {
        $staff = User::factory()->librarian()->create();
        $member = Member::factory()->create();

        Visit::factory()->create([
            'member_id' => $member->id,
            'checked_in_at' => now()->subHours(3),
            'checked_out_at' => now()->subHours(1),
            'purpose' => 'Research',
        ]);

        $this->actingAs($staff)
            ->get("/members/{$member->id}")
            ->assertOk()
            ->assertSee('Library Visit Activity')
            ->assertSee('Research')
            ->assertSee('Total Visits');
    }

    public function test_visit_board_api_returns_active_visits(): void
    {
        $staff = User::factory()->admin()->create();
        $member = Member::factory()->create();
        Visit::factory()->active()->create([
            'member_id' => $member->id,
            'purpose' => 'Computer Use',
        ]);

        $this->actingAs($staff, 'sanctum')
            ->getJson('/api/v1/visits')
            ->assertOk()
            ->assertJsonPath('active_count', 1)
            ->assertJsonPath('active.0.member_code', $member->member_code)
            ->assertJsonPath('active.0.purpose', 'Computer Use');
    }
}
