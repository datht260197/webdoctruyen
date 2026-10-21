<?php

namespace App\Console\Commands;

use App\Services\Telegram\TelegramBotService;
use Illuminate\Console\Command;

class TelegramTestAlertCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'telegram:test-alert 
                            {--type=system_error : Alert type (system_error, user_report, financial, security, moderation)}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Send a test diagnostic alert to the configured Admin Telegram chat with interactive buttons';

    /**
     * Execute the console command.
     */
    public function handle(TelegramBotService $telegram): int
    {
        $this->info('🔍 Verifying Telegram Bot Configuration...');
        $botToken = config('telegram.bot_token');
        $adminChatId = config('telegram.admin_chat_id');
        $channelId = config('telegram.channel_id');

        $this->table(['Key', 'Configured Value'], [
            ['TELEGRAM_BOT_TOKEN', $botToken ? (substr($botToken, 0, 8) . '...' . substr($botToken, -4)) : '<MISSING>'],
            ['TELEGRAM_ADMIN_CHAT_ID', $adminChatId ?: '<MISSING>'],
            ['TELEGRAM_CHANNEL_ID', $channelId ?: '<NOT SET>'],
            ['TELEGRAM_WEBHOOK_SECRET', config('telegram.webhook_secret') ? 'Configured' : '<NONE>'],
        ]);

        if (empty($botToken)) {
            $this->warn("⚠️ TELEGRAM_BOT_TOKEN is not set. Please set it in your .env file.");
            return self::FAILURE;
        }

        if (empty($adminChatId)) {
            $this->warn("⚠️ TELEGRAM_ADMIN_CHAT_ID is not set. Please set your Telegram user or group ID in .env.");
            return self::FAILURE;
        }

        $type = $this->option('type') ?: 'system_error';
        $this->info("🚀 Dispatching Test Alert of type: [{$type}] to Admin Chat: {$adminChatId}...");

        $inlineButtons = match ($type) {
            'user_report' => [
                [
                    ['text' => '✅ Giải Quyết Ngay', 'callback_data' => 'resolve_report:1'],
                    ['text' => '🔍 Mở Truyện', 'url' => config('app.url')],
                ]
            ],
            'security' => [
                [
                    ['text' => '🚫 Khóa IP / Tài Khoản', 'callback_data' => 'ban_user:2'],
                    ['text' => '🛡️ Xem Logs', 'url' => config('app.url') . '/admin'],
                ]
            ],
            'moderation' => [
                [
                    ['text' => '✅ Duyệt Ngay', 'callback_data' => 'approve_chapter:1'],
                    ['text' => '❌ Từ Chối', 'callback_data' => 'reject_chapter:1'],
                ]
            ],
            default => [
                [
                    ['text' => '🛠️ Mở Trang Quản Trị', 'url' => config('app.url') . '/admin'],
                    ['text' => '📊 Xem Thống Kê', 'callback_data' => 'cmd_stats'],
                ]
            ]
        };

        $success = $telegram->sendAdminAlert(
            alertType: $type,
            title: 'Kiểm tra kết nối hệ thống Telegram Bot',
            details: "Đây là tin nhắn kiểm tra tự động từ WebDocTruyen.\nHệ thống cảnh báo lỗi, kiểm duyệt 2 chiều và báo cáo sự cố đã sẵn sàng hoạt động!",
            extra: [
                'Environment' => config('app.env'),
                'PHP_Version' => PHP_VERSION,
                'Laravel' => app()->version(),
                'Server_Time' => now()->toIso8601String(),
            ],
            inlineKeyboard: $inlineButtons
        );

        if ($success) {
            $this->info('✅ Test alert sent successfully! Check your Telegram chat.');
            return self::SUCCESS;
        } else {
            $this->error('❌ Failed to send alert. Check logs or verify bot permissions.');
            return self::FAILURE;
        }
    }
}
