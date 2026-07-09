<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (DB::getDriverName() !== 'sqlite') {
            return;
        }

        Schema::disableForeignKeyConstraints();
        Schema::rename('borrow_appeals', 'borrow_appeals_old');
        DB::statement('DROP INDEX IF EXISTS borrow_appeals_borrow_id_unique');
        DB::statement('DROP INDEX IF EXISTS borrow_appeals_member_id_status_index');
        DB::statement('DROP INDEX IF EXISTS borrow_appeals_status_reviewed_at_index');

        Schema::create('borrow_appeals', function (Blueprint $table) {
            $table->id();
            $table->foreignId('borrow_id')->constrained()->cascadeOnDelete();
            $table->foreignId('member_id')->constrained()->cascadeOnDelete();
            $table->text('reason');
            $table->string('status')->default('pending');
            $table->foreignId('reviewed_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->text('reviewed_notes')->nullable();
            $table->timestamp('reviewed_at')->nullable();
            $table->timestamps();

            $table->unique('borrow_id');
            $table->index(['member_id', 'status']);
            $table->index(['status', 'reviewed_at']);
        });

        DB::statement(
            "INSERT INTO borrow_appeals (id, borrow_id, member_id, reason, status, reviewed_by_user_id, reviewed_notes, reviewed_at, created_at, updated_at)
             SELECT id, borrow_id, member_id, reason, status, reviewed_by_user_id, reviewed_notes, reviewed_at, created_at, updated_at
             FROM borrow_appeals_old"
        );

        Schema::drop('borrow_appeals_old');
        Schema::enableForeignKeyConstraints();
    }

    public function down(): void
    {
        if (DB::getDriverName() !== 'sqlite') {
            return;
        }

        Schema::disableForeignKeyConstraints();
        Schema::rename('borrow_appeals', 'borrow_appeals_new');
        DB::statement('DROP INDEX IF EXISTS borrow_appeals_borrow_id_unique');
        DB::statement('DROP INDEX IF EXISTS borrow_appeals_member_id_status_index');
        DB::statement('DROP INDEX IF EXISTS borrow_appeals_status_reviewed_at_index');

        Schema::create('borrow_appeals', function (Blueprint $table) {
            $table->id();
            $table->foreignId('borrow_id')->constrained()->cascadeOnDelete();
            $table->foreignId('member_id')->constrained()->cascadeOnDelete();
            $table->text('reason');
            $table->string('status')->default('pending');
            $table->foreignId('reviewed_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->text('reviewed_notes')->nullable();
            $table->timestamp('reviewed_at')->nullable();
            $table->timestamps();

            $table->unique('borrow_id');
            $table->index(['member_id', 'status']);
            $table->index(['status', 'reviewed_at']);
        });

        DB::statement(
            "INSERT INTO borrow_appeals (id, borrow_id, member_id, reason, status, reviewed_by_user_id, reviewed_notes, reviewed_at, created_at, updated_at)
             SELECT id, borrow_id, member_id, reason, status, reviewed_by_user_id, reviewed_notes, reviewed_at, created_at, updated_at
             FROM borrow_appeals_new"
        );

        Schema::drop('borrow_appeals_new');
        Schema::enableForeignKeyConstraints();
    }
};
