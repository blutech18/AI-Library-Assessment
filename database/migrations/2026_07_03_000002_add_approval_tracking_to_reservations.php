<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('reservations', function (Blueprint $table) {
            $table->foreignId('approved_by')->nullable()->constrained('users')->cascadeOnDelete()->comment('Admin/Librarian who approved or denied this reservation');
            $table->timestamp('approved_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('reservations', function (Blueprint $table) {
            $table->dropForeignIdFor('users', 'approved_by');
            $table->dropColumn(['approved_by', 'approved_at']);
        });
    }
};
