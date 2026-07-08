<?php

namespace Tests\Feature;

use App\Models\RiskSetting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RiskSettingsTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_see_risk_policy_controls(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)
            ->get(route('borrows.setup'))
            ->assertOk()
            ->assertSee('Risk Policy')
            ->assertSee('Default borrow cap')
            ->assertSee('High risk rate')
            ->assertSee('Max overdue fine');
    }

    public function test_member_cannot_see_risk_policy_controls(): void
    {
        $member = User::factory()->member()->create();

        $this->actingAs($member)
            ->get(route('borrows.setup'))
            ->assertForbidden();
    }

    public function test_admin_can_update_risk_policy_settings(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)
            ->post(route('system.settings.risk'), [
                'high_risk_rate_threshold' => 0.65,
                'medium_risk_rate_threshold' => 0.30,
                'overdue_count_high_trigger' => 2,
                'max_books_per_member' => 5,
                'max_books_high_risk' => 1,
                'max_books_medium_risk' => 2,
                'max_books_low_risk' => 4,
                'max_overdue_fine_allowed' => 7.50,
            ])
            ->assertRedirect();

        $settings = RiskSetting::current()->fresh();

        $this->assertEquals(0.65, (float) $settings->high_risk_rate_threshold);
        $this->assertEquals(0.30, (float) $settings->medium_risk_rate_threshold);
        $this->assertSame(2, (int) $settings->overdue_count_high_trigger);
        $this->assertSame(5, (int) app(\App\Services\LibrarySettings::class)->maxBooksPerMember());
        $this->assertSame(1, (int) $settings->max_books_high_risk);
        $this->assertSame(2, (int) $settings->max_books_medium_risk);
        $this->assertSame(4, (int) $settings->max_books_low_risk);
        $this->assertEquals(7.50, (float) $settings->max_overdue_fine_allowed);
    }
}
