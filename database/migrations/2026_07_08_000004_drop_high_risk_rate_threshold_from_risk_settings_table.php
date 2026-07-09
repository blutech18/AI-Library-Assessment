<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('risk_settings', function (Blueprint $table) {
            $table->dropColumn('high_risk_rate_threshold');
        });
    }

    public function down(): void
    {
        Schema::table('risk_settings', function (Blueprint $table) {
            $table->decimal('high_risk_rate_threshold', 8, 2)->default(0.50)->after('id');
        });
    }
};
