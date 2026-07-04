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
        Schema::table('users', function (Blueprint $table) {
            $table->string('profile_picture')->nullable()->after('groq_usage_count')->comment('Path or URL to user profile picture');
        });

        Schema::table('members', function (Blueprint $table) {
            $table->string('profile_picture')->nullable()->after('risk_reason')->comment('Optional member-specific profile picture (falls back to user.profile_picture)');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('profile_picture');
        });

        Schema::table('members', function (Blueprint $table) {
            $table->dropColumn('profile_picture');
        });
    }
};
