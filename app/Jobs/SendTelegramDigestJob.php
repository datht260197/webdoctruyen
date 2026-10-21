<?php

namespace App\Jobs;

use App\Models\Chapter;
use App\Models\Story;
use App\Services\Telegram\TelegramBotService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;
use Throwable;

class SendTelegramDigestJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 2;
    public int $backoff = 10;

    /**
     * Execute the job.
     */
    public function handle(TelegramBotService $telegram): void
    {
        $channelId = config('telegram.channel_id');
        if (empty($channelId)) {
            Log::info("[SendTelegramDigestJob] Skipped: TELEGRAM_CHANNEL_ID not set.");
            return;
        }

        try {
            $topStories = Story::with('category')
                ->orderBy('view_count', 'desc')
                ->limit(5)
                ->get();

            $todayChaptersCount = Chapter::whereDate('created_at', today())->count();
            $baseUrl = rtrim(config('telegram.app_url', config('app.url', 'http://localhost:8000')), '/');
            $dateFormatted = now()->timezone('Asia/Ho_Chi_Minh')->format('d/m/Y');

            $text = "🔥 <b>ĐIỂM TIN TRUYỆN HOT HÔM NAY ({$dateFormatted})</b> 🔥\n\n";
            $text .= "Kính gửi quý thính giả & độc giả! Dưới đây là bảng xếp hạng những tác phẩm được nghe và đọc nhiều nhất trong ngày trên hệ thống <b>WebDocTruyen</b>:\n\n";

            foreach ($topStories as $index => $story) {
                $rankIcon = match ($index) {
                    0 => '🥇',
                    1 => '🥈',
                    2 => '🥉',
                    default => '⭐',
                };
                $storyUrl = "{$baseUrl}/truyen/{$story->slug}";
                $text .= "{$rankIcon} <a href=\"{$storyUrl}\"><b>" . htmlspecialchars($story->title) . "</b></a>\n";
                $text .= "   • Tác giả: <i>" . htmlspecialchars($story->author) . "</i>\n";
                $text .= "   • Lượt xem: <b>" . number_format($story->view_count) . "</b> | Thể loại: <i>" . htmlspecialchars($story->category?->name ?? 'Tổng hợp') . "</i>\n\n";
            }

            $text .= "📊 <b>Thống kê trong ngày:</b> Đã cập nhật <b>{$todayChaptersCount}</b> chương truyện mới!\n\n";
            $text .= "💡 <i>Cài đặt PWA trên điện thoại để đọc offline mượt mà không quảng cáo!</i>\n";
            $text .= "👉 <a href=\"{$baseUrl}/kham-pha\">Khám phá thêm hàng ngàn bộ truyện đặc sắc tại đây</a>";

            $inlineKeyboard = [
                [
                    ['text' => '🌐 Truy cập Trang Chủ', 'url' => $baseUrl],
                    ['text' => '🔍 Lọc Theo Thể Loại', 'url' => "{$baseUrl}/kham-pha"],
                ]
            ];

            $telegram->sendMessage($channelId, $text, [
                'log_type' => 'broadcast_digest',
                'reply_markup' => json_encode(['inline_keyboard' => $inlineKeyboard]),
                'disable_web_page_preview' => true,
            ]);
        } catch (Throwable $e) {
            Log::error("[SendTelegramDigestJob] Failed: " . $e->getMessage());
            throw $e;
        }
    }
}
