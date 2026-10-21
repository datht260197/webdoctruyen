<?php

namespace App\Jobs;

use App\Models\Chapter;
use App\Services\Telegram\TelegramBotService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;
use Throwable;

class PublishChapterToTelegramJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 3;
    public int $backoff = 5;

    public function __construct(
        public int $chapterId
    ) {}

    /**
     * Execute the job.
     */
    public function handle(TelegramBotService $telegram): void
    {
        $chapter = Chapter::with(['story.category'])->find($this->chapterId);

        if (!$chapter || !$chapter->story) {
            Log::warning("[PublishChapterToTelegramJob] Chapter {$this->chapterId} not found or has no story.");
            return;
        }

        // Avoid duplicate broadcasting
        if ($chapter->telegram_published_at) {
            Log::info("[PublishChapterToTelegramJob] Chapter {$this->chapterId} was already published to Telegram at {$chapter->telegram_published_at}.");
            return;
        }

        try {
            $story = $chapter->story;
            $success = $telegram->publishChapterToChannel(
                storyTitle: $story->title,
                chapterTitle: $chapter->title,
                chapterNumber: (float)$chapter->chapter_number,
                formatType: $chapter->type,
                storySlug: $story->slug,
                coverImage: $story->cover_image,
                storyCategory: $story->category?->name,
                author: $story->author
            );

            if ($success) {
                $chapter->update(['telegram_published_at' => now()]);
            }
        } catch (Throwable $e) {
            Log::error("[PublishChapterToTelegramJob] Failed: " . $e->getMessage());
            throw $e;
        }
    }
}
