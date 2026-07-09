<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('risk_settings', function (Blueprint $table) {
            $table->dropColumn('max_overdue_fine_allowed');
        });
    }

    public function down(): void
    {
        Schema::table('risk_settings', function (Blueprint $table) {
            $table->decimal('max_overdue_fine_allowed', 8, 2)->default(5.00)->after('max_books_high_risk');
        });
    }
};
