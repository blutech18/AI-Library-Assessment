<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::table('risk_settings')->update([
            'overdue_count_high_trigger' => 3,
        ]);
    }

    public function down(): void
    {
        DB::table('risk_settings')->update([
            'overdue_count_high_trigger' => 1,
        ]);
    }
};
