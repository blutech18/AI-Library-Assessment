<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('risk_settings', function (Blueprint $table) {
            $table->dropColumn([
                'medium_risk_rate_threshold',
                'max_books_medium_risk',
            ]);
        });
    }

    public function down(): void
    {
        Schema::table('risk_settings', function (Blueprint $table) {
            $table->decimal('medium_risk_rate_threshold', 8, 2)->default(0.20)->after('high_risk_rate_threshold');
            $table->integer('max_books_medium_risk')->nullable()->after('max_books_high_risk');
        });
    }
};
