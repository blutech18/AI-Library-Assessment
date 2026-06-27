<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('books', function (Blueprint $table) {
            $table->id();
            $table->string('title');
            $table->string('author');
            $table->string('isbn')->nullable()->unique();
            $table->string('genre')->nullable();
            $table->text('description')->nullable();
            $table->string('cover_image')->nullable();
            $table->unsignedInteger('total_copies')->default(0);
            $table->unsignedInteger('available_copies')->default(0);
            $table->unsignedSmallInteger('published_year')->nullable();
            $table->enum('stock_status', ['upcoming', 'new', 'available', 'unavailable'])
                ->default('available');
            // AI cataloger status for the "Processing..." badge (AC-60)
            $table->enum('ai_status', ['none', 'pending', 'processing', 'completed', 'failed'])
                ->default('none');
            $table->timestamps();

            $table->index('title');
            $table->index('author');
            $table->index('stock_status');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('books');
    }
};
