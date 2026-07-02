<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        $users = \App\Models\User::where('role', 'member')->get();
        foreach ($users as $user) {
            if (!\App\Models\Member::where('user_id', $user->id)->exists()) {
                \App\Models\Member::create([
                    'user_id' => $user->id,
                    'membership_expires_at' => now()->addYear(),
                ]);
            }
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // No-op or delete profiles created in up() if needed
    }
};
