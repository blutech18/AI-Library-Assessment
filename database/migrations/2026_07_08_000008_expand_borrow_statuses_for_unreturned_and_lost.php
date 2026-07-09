<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $driver = DB::getDriverName();

        if ($driver === 'sqlite') {
            Schema::disableForeignKeyConstraints();
            Schema::rename('borrows', 'borrows_old');
            DB::statement('DROP INDEX IF EXISTS borrows_member_id_status_index');
            DB::statement('DROP INDEX IF EXISTS borrows_status_index');
            DB::statement('DROP INDEX IF EXISTS borrow_appeals_borrow_id_unique');
            DB::statement('DROP INDEX IF EXISTS borrow_appeals_member_id_status_index');
            DB::statement('DROP INDEX IF EXISTS borrow_appeals_status_reviewed_at_index');

            Schema::create('borrows', function (Blueprint $table) {
                $table->id();
                $table->foreignId('book_id')->constrained()->cascadeOnDelete();
                $table->foreignId('member_id')->constrained()->cascadeOnDelete();
                $table->dateTime('borrowed_at');
                $table->dateTime('due_date');
                $table->dateTime('returned_at')->nullable();
                $table->string('status')->default('active');
                $table->decimal('fine_amount', 8, 2)->default(0);
                $table->timestamps();

                $table->index(['member_id', 'status']);
                $table->index('status');
            });

            DB::statement(
                "INSERT INTO borrows (id, book_id, member_id, borrowed_at, due_date, returned_at, status, fine_amount, created_at, updated_at)
                 SELECT id, book_id, member_id, borrowed_at, due_date, returned_at, status, fine_amount, created_at, updated_at
                 FROM borrows_old"
            );

            Schema::drop('borrows_old');
            Schema::enableForeignKeyConstraints();

            return;
        }

        if ($driver === 'mysql') {
            DB::statement("ALTER TABLE borrows MODIFY status VARCHAR(20) NOT NULL DEFAULT 'active'");
        }
    }

    public function down(): void
    {
        $driver = DB::getDriverName();

        if ($driver === 'sqlite') {
            Schema::disableForeignKeyConstraints();
            Schema::rename('borrows', 'borrows_new');
            DB::statement('DROP INDEX IF EXISTS borrows_member_id_status_index');
            DB::statement('DROP INDEX IF EXISTS borrows_status_index');
            DB::statement('DROP INDEX IF EXISTS borrow_appeals_borrow_id_unique');
            DB::statement('DROP INDEX IF EXISTS borrow_appeals_member_id_status_index');
            DB::statement('DROP INDEX IF EXISTS borrow_appeals_status_reviewed_at_index');

            Schema::create('borrows', function (Blueprint $table) {
                $table->id();
                $table->foreignId('book_id')->constrained()->cascadeOnDelete();
                $table->foreignId('member_id')->constrained()->cascadeOnDelete();
                $table->dateTime('borrowed_at');
                $table->dateTime('due_date');
                $table->dateTime('returned_at')->nullable();
                $table->enum('status', ['active', 'returned', 'overdue'])->default('active');
                $table->decimal('fine_amount', 8, 2)->default(0);
                $table->timestamps();

                $table->index(['member_id', 'status']);
                $table->index('status');
            });

            DB::statement(
                "INSERT INTO borrows (id, book_id, member_id, borrowed_at, due_date, returned_at, status, fine_amount, created_at, updated_at)
                 SELECT id, book_id, member_id, borrowed_at, due_date, returned_at,
                        CASE WHEN status IN ('unreturned', 'lost') THEN 'overdue' ELSE status END,
                        fine_amount, created_at, updated_at
                 FROM borrows_new"
            );

            Schema::drop('borrows_new');
            Schema::enableForeignKeyConstraints();

            return;
        }

        if ($driver === 'mysql') {
            DB::statement("ALTER TABLE borrows MODIFY status ENUM('active', 'returned', 'overdue') NOT NULL DEFAULT 'active'");
        }
    }
};
