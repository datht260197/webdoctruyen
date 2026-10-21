<?php

namespace App\Jobs;

use App\Services\Telegram\TelegramBotService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;
use Throwable;

class SendTelegramAlertJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 3;
    public int $backoff = 5;

    public function __construct(
        public string $alertType,
        public string $title,
        public string $details,
        public array $extra = [],
        public ?array $inlineKeyboard = null
    ) {}

    /**
     * Execute the job.
     */
    public function handle(TelegramBotService $telegram): void
    {
        try {
            $telegram->sendAdminAlert(
                alertType: $this->alertType,
                title: $this->title,
                details: $this->details,
                extra: $this->extra,
                inlineKeyboard: $this->inlineKeyboard
            );
        } catch (Throwable $e) {
            Log::error("[SendTelegramAlertJob] Failed: " . $e->getMessage());
            throw $e;
        }
    }
}
