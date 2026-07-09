<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('risk_settings', function (Blueprint $table) {
            $table->dropColumn('max_books_low_risk');
        });
    }

    public function down(): void
    {
        Schema::table('risk_settings', function (Blueprint $table) {
            $table->integer('max_books_low_risk')->nullable()->after('max_books_high_risk');
        });
    }
};
