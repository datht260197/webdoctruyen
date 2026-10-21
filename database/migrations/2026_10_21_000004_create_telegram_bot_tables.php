<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations for Telegram Bot Automation & Management System.
     */
    public function up(): void
    {
        // 1. Telegram Activity & Audit Logs
        Schema::create('telegram_logs', function (Blueprint $table) {
            $table->id();
            $table->enum('direction', ['outgoing', 'incoming'])->default('outgoing');
            $table->string('type', 64)->index(); // alert_error, alert_report, alert_finance, alert_security, broadcast_chapter, broadcast_digest, command, callback_query
            $table->string('chat_id', 64)->nullable()->index();
            $table->string('message_id', 64)->nullable();
            $table->string('user_identifier', 128)->nullable(); // @username or Telegram ID
            $table->string('action', 128)->nullable(); // e.g. /stats, approve_chapter:1, ban_user:5
            $table->json('payload')->nullable();
            $table->json('response')->nullable();
            $table->enum('status', ['success', 'failed', 'pending'])->default('success');
            $table->text('error_message')->nullable();
            $table->timestamps();

            $table->index(['created_at', 'type']);
        });

        // 2. Enhance Users with Ban & Telegram fields
        Schema::table('users', function (Blueprint $table) {
            $table->boolean('is_banned')->default(false)->after('role');
            $table->string('ban_reason')->nullable()->after('is_banned');
            $table->string('telegram_chat_id', 64)->nullable()->after('ban_reason');
        });

        // 3. Enhance Stories & Chapters with Moderation & Telegram tracking
        Schema::table('stories', function (Blueprint $table) {
            $table->enum('moderation_status', ['pending', 'approved', 'rejected'])->default('approved')->after('status');
        });

        Schema::table('chapters', function (Blueprint $table) {
            $table->enum('moderation_status', ['pending', 'approved', 'rejected'])->default('approved')->after('type');
            $table->timestamp('telegram_published_at')->nullable()->after('view_count');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('chapters', function (Blueprint $table) {
            $table->dropColumn(['moderation_status', 'telegram_published_at']);
        });

        Schema::table('stories', function (Blueprint $table) {
            $table->dropColumn('moderation_status');
        });

        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['is_banned', 'ban_reason', 'telegram_chat_id']);
        });

        Schema::dropIfExists('telegram_logs');
    }
};
