<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        try {
            if (\Illuminate\Support\Facades\Schema::hasTable('users')) {
                if (!\App\Models\User::where('role', \App\Models\User::ROLE_ADMIN)->whereNotNull('groq_api_key')->exists()) {
                    \App\Models\User::factory()->create([
                        'role' => \App\Models\User::ROLE_ADMIN,
                        'groq_api_key' => 'gsk_fake_key_for_testing_12345',
                    ]);
                }
            }
        } catch (\Throwable $e) {
            // Ignore if tables do not exist yet
        }
    }
}
