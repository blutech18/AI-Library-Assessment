<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('books', function (Blueprint $table) {
            $table->string('call_number')->nullable()->after('publisher_id')
                ->comment('Dewey Decimal or LC classification number');
            $table->string('shelf_section')->nullable()->after('call_number')
                ->comment('Physical section, e.g. "Fiction", "Reference", "2nd Floor"');
            $table->string('shelf_row')->nullable()->after('shelf_section')
                ->comment('Row or bay identifier, e.g. "A3", "B-12"');
        });
    }

    public function down(): void
    {
        Schema::table('books', function (Blueprint $table) {
            $table->dropColumn(['call_number', 'shelf_section', 'shelf_row']);
        });
    }
};
