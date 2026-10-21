<?php

namespace App\Console\Commands;

use App\Jobs\SendTelegramDigestJob;
use App\Services\Telegram\TelegramBotService;
use Illuminate\Console\Command;

class TelegramSendDigestCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'telegram:send-digest 
                            {--sync : Execute synchronously without queuing}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Generate and broadcast the Daily Highlights Digest to the Telegram marketing channel';

    /**
     * Execute the console command.
     */
    public function handle(TelegramBotService $telegram): int
    {
        $channelId = config('telegram.channel_id');
        if (empty($channelId)) {
            $this->error('❌ TELEGRAM_CHANNEL_ID is not configured in .env.');
            return self::FAILURE;
        }

        $this->info("🚀 Dispatching Daily Highlights Digest to Channel: {$channelId}...");

        if ($this->option('sync')) {
            (new SendTelegramDigestJob())->handle($telegram);
            $this->info('✅ Digest broadcasted synchronously.');
        } else {
            SendTelegramDigestJob::dispatch();
            $this->info('✅ SendTelegramDigestJob queued successfully.');
        }

        return self::SUCCESS;
    }
}
