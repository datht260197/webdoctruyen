<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // 1. Categories
        Schema::create('categories', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('slug')->unique();
            $table->text('description')->nullable();
            $table->timestamps();
        });

        // 2. Genres
        Schema::create('genres', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('slug')->unique();
            $table->timestamps();
        });

        // 3. Stories
        Schema::create('stories', function (Blueprint $table) {
            $table->id();
            $table->string('title');
            $table->string('slug')->unique();
            $table->string('author')->default('Đang cập nhật');
            $table->string('narrator')->nullable(); // Người đọc audio
            $table->text('description')->nullable();
            $table->string('cover_image')->nullable();
            $table->enum('format', ['text', 'audio', 'both'])->default('both');
            $table->enum('status', ['ongoing', 'completed'])->default('ongoing');
            $table->unsignedBigInteger('view_count')->default(0);
            $table->decimal('rating_avg', 3, 2)->default(5.00);
            $table->unsignedInteger('rating_count')->default(1);
            $table->boolean('is_featured')->default(false);
            $table->foreignId('category_id')->nullable()->constrained('categories')->nullOnDelete();
            $table->timestamps();

            $table->index(['status', 'format']);
            $table->index('view_count');
        });

        // 4. Story - Genre pivot
        Schema::create('story_genres', function (Blueprint $table) {
            $table->foreignId('story_id')->constrained('stories')->cascadeOnDelete();
            $table->foreignId('genre_id')->constrained('genres')->cascadeOnDelete();
            $table->primary(['story_id', 'genre_id']);
        });

        // 5. Chapters
        Schema::create('chapters', function (Blueprint $table) {
            $table->id();
            $table->foreignId('story_id')->constrained('stories')->cascadeOnDelete();
            $table->float('chapter_number');
            $table->string('title');
            $table->string('slug');
            $table->enum('type', ['text', 'audio', 'both'])->default('text');
            $table->longText('text_content')->nullable();
            $table->string('audio_url')->nullable();
            $table->unsignedInteger('audio_duration')->default(0); // in seconds
            $table->unsignedBigInteger('view_count')->default(0);
            $table->timestamps();

            $table->unique(['story_id', 'chapter_number']);
            $table->index(['story_id', 'chapter_number']);
        });

        // 6. Bookmarks
        Schema::create('bookmarks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('story_id')->constrained('stories')->cascadeOnDelete();
            $table->timestamps();

            $table->unique(['user_id', 'story_id']);
        });

        // 7. Reading and Audio History
        Schema::create('reading_histories', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained('users')->cascadeOnDelete();
            $table->string('session_id')->nullable()->index(); // Supports guest users tracking
            $table->foreignId('story_id')->constrained('stories')->cascadeOnDelete();
            $table->foreignId('chapter_id')->constrained('chapters')->cascadeOnDelete();
            $table->enum('format', ['text', 'audio'])->default('text');
            $table->unsignedInteger('progress_seconds')->default(0);
            $table->float('scroll_percentage')->default(0);
            $table->timestamps();

            $table->index(['user_id', 'story_id']);
        });

        // 8. Playlists
        Schema::create('playlists', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->string('name');
            $table->text('description')->nullable();
            $table->boolean('is_public')->default(false);
            $table->timestamps();
        });

        Schema::create('playlist_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('playlist_id')->constrained('playlists')->cascadeOnDelete();
            $table->foreignId('chapter_id')->constrained('chapters')->cascadeOnDelete();
            $table->unsignedInteger('order_index')->default(0);
            $table->timestamps();

            $table->unique(['playlist_id', 'chapter_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('playlist_items');
        Schema::dropIfExists('playlists');
        Schema::dropIfExists('reading_histories');
        Schema::dropIfExists('bookmarks');
        Schema::dropIfExists('chapters');
        Schema::dropIfExists('story_genres');
        Schema::dropIfExists('stories');
        Schema::dropIfExists('genres');
        Schema::dropIfExists('categories');
    }
};
