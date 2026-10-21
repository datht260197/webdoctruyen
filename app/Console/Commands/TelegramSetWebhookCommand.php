<?php

namespace App\Console\Commands;

use App\Services\Telegram\TelegramBotService;
use Illuminate\Console\Command;

class TelegramSetWebhookCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'telegram:set-webhook 
                            {--url= : Custom webhook URL (defaults to APP_URL/api/telegram/webhook)}
                            {--info : Display current webhook status instead of updating}
                            {--delete : Remove current webhook}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Register, inspect or remove the Telegram Bot Webhook endpoint';

    /**
     * Execute the console command.
     */
    public function handle(TelegramBotService $telegram): int
    {
        if (!$telegram->isConfigured()) {
            $this->error('❌ TELEGRAM_BOT_TOKEN is not configured in .env or config/telegram.php.');
            return self::FAILURE;
        }

        if ($this->option('info')) {
            $this->info('📡 Fetching Telegram Webhook Info...');
            $info = $telegram->getWebhookInfo();
            $this->table(['Field', 'Value'], [
                ['Status', ($info['ok'] ?? false) ? 'OK' : 'Error'],
                ['URL', $info['result']['url'] ?? 'None'],
                ['Has Custom Certificate', ($info['result']['has_custom_certificate'] ?? false) ? 'Yes' : 'No'],
                ['Pending Update Count', $info['result']['pending_update_count'] ?? 0],
                ['Last Error Date', isset($info['result']['last_error_date']) ? date('Y-m-d H:i:s', $info['result']['last_error_date']) : 'None'],
                ['Last Error Message', $info['result']['last_error_message'] ?? 'None'],
            ]);
            return self::SUCCESS;
        }

        if ($this->option('delete')) {
            $this->warn('🗑️ Deleting Telegram Webhook...');
            $res = $telegram->deleteWebhook();
            if ($res['ok'] ?? false) {
                $this->info('✅ Webhook successfully deleted.');
                return self::SUCCESS;
            } else {
                $this->error('❌ Failed to delete webhook: ' . ($res['description'] ?? 'Unknown error'));
                return self::FAILURE;
            }
        }

        $appUrl = rtrim(config('telegram.app_url', config('app.url', 'http://localhost:8000')), '/');
        $webhookUrl = $this->option('url') ?: "{$appUrl}/api/telegram/webhook";
        $secretToken = config('telegram.webhook_secret');

        $this->info("🚀 Setting Webhook URL to: {$webhookUrl}");
        $response = $telegram->setWebhook($webhookUrl, $secretToken);

        if ($response['ok'] ?? false) {
            $this->info("✅ SUCCESS! {$response['description']}");
            $this->line("🔒 Secret Token: " . ($secretToken ? 'Configured' : 'None'));
            return self::SUCCESS;
        } else {
            $this->error("❌ FAILED: " . ($response['description'] ?? 'Unknown error'));
            return self::FAILURE;
        }
    }
}
