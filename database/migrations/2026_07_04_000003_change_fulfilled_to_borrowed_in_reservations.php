<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        if (DB::getDriverName() === 'sqlite') {
            DB::statement("UPDATE reservations SET status = 'borrowed' WHERE status = 'fulfilled'");

            return;
        }

        // Step 1: Add 'borrowed' to the ENUM while keeping 'fulfilled' temporarily
        DB::statement("ALTER TABLE reservations CHANGE COLUMN `status` `status` ENUM('pending', 'fulfilled', 'borrowed', 'cancelled') NOT NULL DEFAULT 'pending'");
        
        // Step 2: Now update all 'fulfilled' values to 'borrowed' - this works because 'borrowed' is now in the ENUM
        DB::statement("UPDATE reservations SET status = 'borrowed' WHERE status = 'fulfilled'");
        
        // Step 3: Remove 'fulfilled' from the ENUM since all values are now 'borrowed'
        DB::statement("ALTER TABLE reservations CHANGE COLUMN `status` `status` ENUM('pending', 'borrowed', 'cancelled') NOT NULL DEFAULT 'pending'");
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (DB::getDriverName() === 'sqlite') {
            DB::statement("UPDATE reservations SET status = 'fulfilled' WHERE status = 'borrowed'");

            return;
        }

        // This migration updates existing data, so reversal would require storing old values
        // For now, we'll just update back to 'fulfilled' if needed
        DB::table('reservations')
            ->where('status', 'borrowed')
            ->update(['status' => 'fulfilled']);

        Schema::table('reservations', function (Blueprint $table) {
            $table->enum('status', ['pending', 'fulfilled', 'cancelled'])->default('pending')->change();
        });
    }
};
