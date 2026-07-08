<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('risk_settings', function (Blueprint $table) {
            $table->id();
            $table->decimal('high_risk_rate_threshold', 8, 2)->default(0.50);
            $table->decimal('medium_risk_rate_threshold', 8, 2)->default(0.20);
            $table->integer('overdue_count_high_trigger')->default(1);
            $table->integer('max_books_high_risk')->nullable();
            $table->integer('max_books_medium_risk')->nullable();
            $table->integer('max_books_low_risk')->nullable();
            $table->decimal('max_overdue_fine_allowed', 8, 2)->default(5.00);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('risk_settings');
    }
};
