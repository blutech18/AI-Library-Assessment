<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('members', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('member_code')->unique();
            $table->date('membership_expires_at')->nullable();
            $table->decimal('fine_total', 8, 2)->default(0);
            // AI #4 Overdue Risk Predictor (bonus)
            $table->enum('risk_level', ['low', 'medium', 'high'])->nullable();
            $table->string('risk_reason')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('members');
    }
};
