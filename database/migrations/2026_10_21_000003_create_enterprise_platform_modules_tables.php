<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations for the 8 Enterprise Modules.
     */
    public function up(): void
    {
        // ==========================================
        // MODULE 1: AUDIO ENHANCEMENTS
        // ==========================================
        Schema::create('audio_timestamp_comments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('chapter_id')->constrained('chapters')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->unsignedInteger('timestamp_seconds'); // Vị trí giây trong audio
            $table->text('comment_text');
            $table->unsignedInteger('likes_count')->default(0);
            $table->timestamps();

            $table->index(['chapter_id', 'timestamp_seconds']);
        });

        // ==========================================
        // MODULE 2: ADVANCED READER (HIGHLIGHTS & NOTES)
        // ==========================================
        Schema::create('user_highlights', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('chapter_id')->constrained('chapters')->cascadeOnDelete();
            $table->text('highlighted_text');
            $table->unsignedInteger('start_offset')->default(0);
            $table->unsignedInteger('end_offset')->default(0);
            $table->string('color_code', 16)->default('#fef08a'); // Vàng, xanh ngọc, hồng...
            $table->text('note_text')->nullable();
            $table->timestamps();

            $table->index(['user_id', 'chapter_id']);
        });

        // ==========================================
        // MODULE 3: GAMIFICATION & ENGAGEMENT
        // ==========================================
        Schema::create('user_gamifications', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained('users')->cascadeOnDelete();
            $table->unsignedBigInteger('exp')->default(0);
            $table->unsignedInteger('level')->default(1);
            $table->unsignedInteger('current_streak_days')->default(0);
            $table->unsignedInteger('longest_streak_days')->default(0);
            $table->date('last_activity_date')->nullable();
            $table->unsignedBigInteger('total_reading_seconds')->default(0);
            $table->unsignedBigInteger('total_listening_seconds')->default(0);
            $table->timestamps();
        });

        Schema::create('badges', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('slug')->unique();
            $table->string('icon');
            $table->string('description');
            $table->string('criteria_type'); // streak, reading_hours, listening_hours, comments
            $table->unsignedInteger('criteria_value')->default(1);
            $table->timestamps();
        });

        Schema::create('user_badges', function (Blueprint $table) {
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('badge_id')->constrained('badges')->cascadeOnDelete();
            $table->timestamp('unlocked_at')->useCurrent();

            $table->primary(['user_id', 'badge_id']);
        });

        // Update bookmarks to support categorized bookshelf
        Schema::table('bookmarks', function (Blueprint $table) {
            $table->enum('shelf_type', ['reading', 'completed', 'plan_to_read', 'favorite'])->default('reading')->after('story_id');
        });

        // ==========================================
        // MODULE 4: MONETIZATION & OPERATIONS
        // ==========================================
        Schema::table('chapters', function (Blueprint $table) {
            $table->boolean('is_vip')->default(false)->after('type');
            $table->unsignedInteger('price_coins')->default(0)->after('is_vip');
            $table->unsignedBigInteger('unlock_count')->default(0)->after('price_coins');
        });

        Schema::create('wallets', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained('users')->cascadeOnDelete();
            $table->unsignedBigInteger('coin_balance')->default(0);
            $table->boolean('is_vip_member')->default(false);
            $table->timestamp('vip_expires_at')->nullable();
            $table->timestamps();
        });

        Schema::create('coin_transactions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('wallet_id')->constrained('wallets')->cascadeOnDelete();
            $table->bigInteger('amount'); // Dương (nạp/thưởng) hoặc Âm (tiêu)
            $table->enum('type', ['topup', 'unlock_chapter', 'donation', 'daily_reward', 'refund']);
            $table->string('reference_id')->nullable(); // Mã giao dịch cổng thanh toán hoặc chapter_id
            $table->string('description')->nullable();
            $table->timestamps();

            $table->index(['wallet_id', 'type']);
        });

        Schema::create('chapter_unlocks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('chapter_id')->constrained('chapters')->cascadeOnDelete();
            $table->unsignedInteger('coins_spent')->default(0);
            $table->timestamp('unlocked_at')->useCurrent();

            $table->unique(['user_id', 'chapter_id']);
        });

        Schema::create('moderation_keywords', function (Blueprint $table) {
            $table->id();
            $table->string('keyword')->unique();
            $table->enum('action', ['block', 'flag', 'mask'])->default('mask');
            $table->timestamps();
        });

        // ==========================================
        // MODULE 5: SOCIAL & CREATOR ECONOMY
        // ==========================================
        Schema::create('story_reviews', function (Blueprint $table) {
            $table->id();
            $table->foreignId('story_id')->constrained('stories')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->unsignedTinyInteger('score')->default(5); // 1-5 sao
            $table->text('content');
            $table->json('emotional_tags')->nullable(); // ["Hài hước", "Cảm động", "Nhiệt huyết"]
            $table->unsignedInteger('likes_count')->default(0);
            $table->timestamps();

            $table->unique(['story_id', 'user_id']);
        });

        Schema::create('creator_profiles', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained('users')->cascadeOnDelete();
            $table->string('pen_name');
            $table->text('bio')->nullable();
            $table->text('payout_details')->nullable();
            $table->unsignedBigInteger('total_earned_coins')->default(0);
            $table->timestamps();
        });

        Schema::create('creator_donations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('donor_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('story_id')->constrained('stories')->cascadeOnDelete();
            $table->enum('item_type', ['flower', 'bean', 'gold_coin'])->default('flower');
            $table->unsignedInteger('coins_value')->default(10);
            $table->string('message')->nullable();
            $table->timestamps();

            $table->index('story_id');
        });

        // ==========================================
        // MODULE 6: ACCESSIBILITY & DICTIONARY
        // ==========================================
        Schema::create('glossary_terms', function (Blueprint $table) {
            $table->id();
            $table->string('term'); // Từ Hán Việt hoặc danh từ riêng
            $table->string('han_viet')->nullable();
            $table->string('pinyin')->nullable();
            $table->text('meaning'); // Nghĩa giải thích
            $table->string('category')->default('general'); // cultivation_rank, weapon, martial_art, title
            $table->foreignId('story_id')->nullable()->constrained('stories')->nullOnDelete();
            $table->timestamps();

            $table->index('term');
        });

        // ==========================================
        // MODULE 7: PUSH NOTIFICATIONS & ENGAGEMENT
        // ==========================================
        Schema::create('user_push_subscriptions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->text('endpoint');
            $table->string('p256dh_key')->nullable();
            $table->string('auth_token')->nullable();
            $table->string('user_agent')->nullable();
            $table->timestamps();

            $table->index('user_id');
        });

        Schema::create('notifications', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->string('type'); // new_chapter, donation_received, level_up, system
            $table->string('title');
            $table->text('body');
            $table->string('action_url')->nullable();
            $table->boolean('is_read')->default(false);
            $table->timestamps();

            $table->index(['user_id', 'is_read']);
        });

        // ==========================================
        // MODULE 8: SECURITY & QUICK REPORTS
        // ==========================================
        Schema::create('story_reports', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('story_id')->constrained('stories')->cascadeOnDelete();
            $table->foreignId('chapter_id')->nullable()->constrained('chapters')->nullOnDelete();
            $table->enum('report_type', ['typo', 'audio_error', 'missing_content', 'copyright', 'other']);
            $table->text('description');
            $table->enum('status', ['pending', 'resolved', 'dismissed'])->default('pending');
            $table->timestamps();

            $table->index(['status', 'report_type']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('story_reports');
        Schema::dropIfExists('notifications');
        Schema::dropIfExists('user_push_subscriptions');
        Schema::dropIfExists('glossary_terms');
        Schema::dropIfExists('creator_donations');
        Schema::dropIfExists('creator_profiles');
        Schema::dropIfExists('story_reviews');
        Schema::dropIfExists('moderation_keywords');
        Schema::dropIfExists('chapter_unlocks');
        Schema::dropIfExists('coin_transactions');
        Schema::dropIfExists('wallets');
        
        Schema::table('chapters', function (Blueprint $table) {
            $table->dropColumn(['is_vip', 'price_coins', 'unlock_count']);
        });

        Schema::table('bookmarks', function (Blueprint $table) {
            $table->dropColumn('shelf_type');
        });

        Schema::dropIfExists('user_badges');
        Schema::dropIfExists('badges');
        Schema::dropIfExists('user_gamifications');
        Schema::dropIfExists('user_highlights');
        Schema::dropIfExists('audio_timestamp_comments');
    }
};
