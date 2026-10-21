<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Jobs\PublishChapterToTelegramJob;
use App\Models\AudioTimestampComment;
use App\Models\Chapter;
use App\Models\CoinTransaction;
use App\Models\Story;
use App\Models\StoryReport;
use App\Models\User;
use App\Models\UserGamification;
use App\Services\Telegram\TelegramBotService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Throwable;

class TelegramWebhookController extends Controller
{
    public function __construct(
        protected TelegramBotService $telegram
    ) {}

    /**
     * Handle incoming webhook updates from Telegram servers.
     */
    public function handle(Request $request): JsonResponse
    {
        // 1. Verify Secret Token
        $secretToken = $request->header('X-Telegram-Bot-Api-Secret-Token');
        $expectedSecret = config('telegram.webhook_secret');

        if ($expectedSecret && $secretToken !== $expectedSecret) {
            Log::warning('[TelegramWebhook] Unauthorized access attempt with invalid secret token.');
            return response()->json(['error' => 'Unauthorized'], 403);
        }

        $update = $request->all();
        if (empty($update)) {
            return response()->json(['status' => 'empty_payload']);
        }

        // 2. Route based on update type
        try {
            if (isset($update['callback_query'])) {
                $this->handleCallbackQuery($update['callback_query']);
            } elseif (isset($update['message'])) {
                $this->handleMessage($update['message']);
            }
        } catch (Throwable $e) {
            Log::error('[TelegramWebhook] Error processing update: ' . $e->getMessage(), [
                'trace' => $e->getTraceAsString(),
            ]);
        }

        return response()->json(['status' => 'ok']);
    }

    /**
     * Process 2-way Interactive Callback Queries from Inline Keyboards.
     */
    protected function handleCallbackQuery(array $callbackQuery): void
    {
        $callbackId = $callbackQuery['id'];
        $data = $callbackQuery['data'] ?? '';
        $from = $callbackQuery['from'] ?? [];
        $username = $from['username'] ? "@{$from['username']}" : ($from['first_name'] ?? 'Admin');
        $message = $callbackQuery['message'] ?? [];
        $chatId = $message['chat']['id'] ?? null;
        $messageId = $message['message_id'] ?? null;
        $originalText = $message['text'] ?? ($message['caption'] ?? '');

        $this->telegram->logActivity(
            direction: 'incoming',
            type: 'callback_query',
            chatId: (string)$chatId,
            messageId: (string)$messageId,
            userIdentifier: $username,
            action: $data,
            payload: $callbackQuery,
            response: null
        );

        $now = now()->timezone('Asia/Ho_Chi_Minh')->format('H:i:s d/m/Y');

        // Parse action: e.g. "approve_chapter:12"
        [$action, $targetId] = array_pad(explode(':', $data, 2), 2, null);

        switch ($action) {
            case 'approve_chapter':
                $chapter = Chapter::with('story')->find($targetId);
                if ($chapter) {
                    $chapter->update(['moderation_status' => 'approved']);
                    $this->telegram->answerCallbackQuery($callbackId, "✅ Đã duyệt chương '{$chapter->title}'!", false);

                    if ($chatId && $messageId) {
                        $newText = "{$originalText}\n\n✅ <b>ĐÃ DUYỆT BỞI {$username}</b> lúc {$now}";
                        $this->telegram->editMessageText($chatId, $messageId, $newText);
                    }

                    // Auto broadcast to marketing channel if enabled
                    if (config('telegram.auto_publish_chapter', true)) {
                        PublishChapterToTelegramJob::dispatch($chapter->id);
                    }
                } else {
                    $this->telegram->answerCallbackQuery($callbackId, "❌ Không tìm thấy chương này!", true);
                }
                break;

            case 'reject_chapter':
                $chapter = Chapter::find($targetId);
                if ($chapter) {
                    $chapter->update(['moderation_status' => 'rejected']);
                    $this->telegram->answerCallbackQuery($callbackId, "❌ Đã từ chối chương '{$chapter->title}'!", false);

                    if ($chatId && $messageId) {
                        $newText = "{$originalText}\n\n❌ <b>ĐÃ TỪ CHỐI BỞI {$username}</b> lúc {$now}";
                        $this->telegram->editMessageText($chatId, $messageId, $newText);
                    }
                }
                break;

            case 'resolve_report':
                $report = StoryReport::find($targetId);
                if ($report) {
                    $report->update(['status' => 'resolved']);
                    $this->telegram->answerCallbackQuery($callbackId, "✅ Sự cố #{$report->id} đã được đánh dấu giải quyết!", false);

                    if ($chatId && $messageId) {
                        $newText = "{$originalText}\n\n✅ <b>ĐÃ XỬ LÝ XONG BỞI {$username}</b> lúc {$now}";
                        $this->telegram->editMessageText($chatId, $messageId, $newText);
                    }
                } else {
                    $this->telegram->answerCallbackQuery($callbackId, "❌ Không tìm thấy báo cáo này!", true);
                }
                break;

            case 'ban_user':
                $user = User::find($targetId);
                if ($user) {
                    $user->update([
                        'is_banned' => true,
                        'ban_reason' => "Bị khóa bởi quản trị viên {$username} qua Telegram lúc {$now}",
                    ]);
                    $this->telegram->answerCallbackQuery($callbackId, "🚫 Đã khóa tài khoản '{$user->name}' thành công!", true);

                    if ($chatId && $messageId) {
                        $newText = "{$originalText}\n\n🚫 <b>TÀI KHOẢN ĐÃ BỊ KHÓA BỞI {$username}</b> lúc {$now}";
                        $this->telegram->editMessageText($chatId, $messageId, $newText);
                    }
                } else {
                    $this->telegram->answerCallbackQuery($callbackId, "❌ Không tìm thấy người dùng!", true);
                }
                break;

            case 'del_comment':
                $comment = AudioTimestampComment::find($targetId);
                if ($comment) {
                    $comment->delete();
                    $this->telegram->answerCallbackQuery($callbackId, "🗑️ Đã xóa bình luận vi phạm!", false);

                    if ($chatId && $messageId) {
                        $newText = "{$originalText}\n\n🗑️ <b>BÌNH LUẬN ĐÃ ĐƯỢC XÓA BỞI {$username}</b> lúc {$now}";
                        $this->telegram->editMessageText($chatId, $messageId, $newText);
                    }
                }
                break;

            case 'ban_ip':
                if ($targetId) {
                    \Illuminate\Support\Facades\Cache::forever("banned_ip:{$targetId}", true);
                    $this->telegram->answerCallbackQuery($callbackId, "🚫 Đã cấm IP {$targetId} vĩnh viễn!", true);

                    if ($chatId && $messageId) {
                        $newText = "{$originalText}\n\n🚫 <b>ĐÃ KHÓA IP {$targetId} BỞI {$username}</b> lúc {$now}";
                        $this->telegram->editMessageText($chatId, $messageId, $newText);
                    }
                }
                break;

            default:
                $this->telegram->answerCallbackQuery($callbackId, "Đã nhận thao tác.");
                break;
        }
    }

    /**
     * Process Incoming Telegram Commands & Text Messages.
     */
    protected function handleMessage(array $message): void
    {
        $chatId = $message['chat']['id'] ?? null;
        $text = trim($message['text'] ?? '');
        $from = $message['from'] ?? [];
        $username = $from['username'] ? "@{$from['username']}" : ($from['first_name'] ?? 'User');

        if (empty($chatId) || empty($text)) {
            return;
        }

        $this->telegram->logActivity(
            direction: 'incoming',
            type: 'command',
            chatId: (string)$chatId,
            messageId: (string)($message['message_id'] ?? ''),
            userIdentifier: $username,
            action: Str::before($text, ' '),
            payload: $message,
            response: null
        );

        $command = strtolower(explode(' ', $text)[0]);

        switch ($command) {
            case '/start':
                $this->replyStart($chatId, $username);
                break;

            case '/stats':
            case '/thongke':
                $this->replyStats($chatId);
                break;

            case '/reports':
            case '/baocao':
                $this->replyPendingReports($chatId);
                break;

            case '/recent':
                $this->replyRecentStories($chatId);
                break;

            case '/faq':
            case '/trogiup':
                $this->replyFaq($chatId);
                break;

            case '/naptien':
                $this->replyTopupGuide($chatId);
                break;

            case '/pwa':
                $this->replyPwaGuide($chatId);
                break;

            case '/help':
                $this->replyHelp($chatId);
                break;

            default:
                // Reader keyword auto-responder
                $this->handleNaturalLanguageKeywords($chatId, $text);
                break;
        }
    }

    /**
     * /start command handler.
     */
    protected function replyStart(int|string $chatId, string $username): void
    {
        $baseUrl = rtrim(config('telegram.app_url', config('app.url', 'http://localhost:8000')), '/');
        $msg = "👋 Xin chào <b>{$username}</b>!\n\n";
        $msg .= "Chào mừng bạn đến với hệ thống <b>WebDocTruyen Bot Automation & Management</b> 📚🎧\n\n";
        $msg .= "Bot này phục vụ 2 vai trò chính:\n";
        $msg .= "1️⃣ <b>Quản trị 2 chiều (Admin):</b> Nhận cảnh báo lỗi tức thì, duyệt chương 1 chạm, theo dõi doanh thu và tra cứu số liệu.\n";
        $msg .= "2️⃣ <b>Hỗ trợ bạn đọc (Reader):</b> Hướng dẫn nạp xu, kích hoạt VIP, cài đặt đọc offline PWA và gửi phản hồi.\n\n";
        $msg .= "📌 Gõ <code>/help</code> để xem toàn bộ danh sách lệnh quản trị và phím tắt.";

        $keyboard = [
            [
                ['text' => '📊 Xem Thống Kê /stats', 'callback_data' => 'cmd_stats'],
                ['text' => '⚠️ Báo Cáo Chờ Duyệt', 'callback_data' => 'cmd_reports'],
            ],
            [
                ['text' => '🌐 Truy Cập Website', 'url' => $baseUrl],
                ['text' => '📱 Cài Đặt Đọc Offline (PWA)', 'callback_data' => 'cmd_pwa'],
            ]
        ];

        $this->telegram->sendMessage($chatId, $msg, [
            'reply_markup' => json_encode(['inline_keyboard' => $keyboard]),
        ]);
    }

    /**
     * /stats command handler (Real-time analytics).
     */
    protected function replyStats(int|string $chatId): void
    {
        $today = today();
        $totalStories = Story::count();
        $totalChapters = Chapter::count();
        $todayChapters = Chapter::whereDate('created_at', $today)->count();
        $totalUsers = User::count();
        $todayUsers = User::whereDate('created_at', $today)->count();

        // Financial stats
        $todayCoinRevenue = CoinTransaction::where('type', 'topup')
            ->whereDate('created_at', $today)
            ->sum('amount');

        // Audio & Reading engagement
        $totalListeningSec = UserGamification::sum('total_listening_seconds');
        $listeningHours = round($totalListeningSec / 3600, 1);

        // Pending Reports
        $pendingReports = StoryReport::where('status', 'pending')->count();

        $now = now()->timezone('Asia/Ho_Chi_Minh')->format('d/m/Y H:i:s');

        $msg = "📊 <b>BÁO CÁO THỐNG KÊ THỜI GIAN THỰC (REAL-TIME METRICS)</b>\n";
        $msg .= "🕒 <i>Cập nhật: {$now} (Giờ VN)</i>\n\n";

        $msg .= "📚 <b>Kho Nội Dung:</b>\n";
        $msg .= "• Tổng số truyện: <b>" . number_format($totalStories) . "</b> bộ\n";
        $msg .= "• Tổng số chương: <b>" . number_format($totalChapters) . "</b> chương\n";
        $msg .= "• Chương mới hôm nay: <b>+" . number_format($todayChapters) . "</b> chương\n\n";

        $msg .= "👥 <b>Người Dùng & Tương Tác:</b>\n";
        $msg .= "• Tổng thành viên: <b>" . number_format($totalUsers) . "</b> độc giả\n";
        $msg .= "• Đăng ký mới hôm nay: <b>+" . number_format($todayUsers) . "</b> tài khoản\n";
        $msg .= "• Tổng thời lượng nghe Audio: <b>" . number_format($listeningHours) . "</b> giờ\n\n";

        $msg .= "💰 <b>Tài Chính & Doanh Thu:</b>\n";
        $msg .= "• Xu nạp hôm nay: <b>" . number_format($todayCoinRevenue) . "</b> Xu\n\n";

        $msg .= "⚠️ <b>Vận Hành & Sự Cố:</b>\n";
        $msg .= "• Báo cáo đang chờ xử lý: <b>" . number_format($pendingReports) . "</b> báo cáo\n\n";

        $msg .= "<i>Gõ <code>/reports</code> để xem danh sách báo cáo sự cố cần xử lý ngay.</i>";

        $this->telegram->sendMessage($chatId, $msg);
    }

    /**
     * /reports command handler.
     */
    protected function replyPendingReports(int|string $chatId): void
    {
        $reports = StoryReport::with(['story', 'chapter', 'user'])
            ->where('status', 'pending')
            ->latest()
            ->limit(5)
            ->get();

        if ($reports->isEmpty()) {
            $this->telegram->sendMessage($chatId, "🎉 <b>Tuyệt vời!</b> Không có báo cáo sự cố nào đang chờ xử lý.");
            return;
        }

        $baseUrl = rtrim(config('telegram.app_url', config('app.url', 'http://localhost:8000')), '/');
        $msg = "⚠️ <b>DANH SÁCH BÁO CÁO SỰ CỐ CẦN XỬ LÝ (" . $reports->count() . " gần nhất):</b>\n\n";

        foreach ($reports as $r) {
            $storyTitle = $r->story?->title ?? 'N/A';
            $chapterTitle = $r->chapter ? "Chương {$r->chapter->chapter_number}" : "Toàn bộ truyện";
            $type = match ($r->report_type) {
                'audio_error' => '🎧 Lỗi Audio / Không nghe được',
                'typo' => '📝 Lỗi chính tả / Lộn chương',
                'missing_content' => '🚫 Thiếu nội dung',
                default => '❓ Khác',
            };

            $msg .= "• <b>Mã #{$r->id}:</b> [{$type}]\n";
            $msg .= "  📖 Truyện: <b>" . htmlspecialchars($storyTitle) . "</b> ({$chapterTitle})\n";
            $msg .= "  💬 Mô tả: <i>" . htmlspecialchars($r->description) . "</i>\n\n";
        }

        // Inline actions for the top report
        $firstReport = $reports->first();
        $keyboard = [
            [
                ['text' => "✅ Đánh dấu #{$firstReport->id} Đã Xử Lý", 'callback_data' => "resolve_report:{$firstReport->id}"],
            ]
        ];

        $this->telegram->sendMessage($chatId, $msg, [
            'reply_markup' => json_encode(['inline_keyboard' => $keyboard]),
        ]);
    }

    /**
     * /recent command handler.
     */
    protected function replyRecentStories(int|string $chatId): void
    {
        $stories = Story::with('category')->latest()->limit(5)->get();
        $baseUrl = rtrim(config('telegram.app_url', config('app.url', 'http://localhost:8000')), '/');

        $msg = "📖 <b>5 TÁC PHẨM MỚI CẬP NHẬT GẦN ĐÂY:</b>\n\n";
        foreach ($stories as $story) {
            $url = "{$baseUrl}/truyen/{$story->slug}";
            $msg .= "• <a href=\"{$url}\"><b>" . htmlspecialchars($story->title) . "</b></a>\n";
            $msg .= "  Tác giả: <i>" . htmlspecialchars($story->author) . "</i> | " . strtoupper($story->format) . "\n\n";
        }

        $this->telegram->sendMessage($chatId, $msg, ['disable_web_page_preview' => true]);
    }

    /**
     * /help command handler.
     */
    protected function replyHelp(int|string $chatId): void
    {
        $msg = "📖 <b>DANH SÁCH LỆNH QUẢN TRỊ & HỖ TRỢ BOT:</b>\n\n";
        $msg .= "<b>Dành cho Quản trị viên (Admin):</b>\n";
        $msg .= "• <code>/stats</code> hoặc <code>/thongke</code> : Xem thống kê doanh thu, người dùng và số liệu thời gian thực.\n";
        $msg .= "• <code>/reports</code> hoặc <code>/baocao</code> : Xem danh sách báo cáo lỗi âm thanh/chương từ độc giả kèm nút giải quyết.\n";
        $msg .= "• <code>/recent</code> : Xem 5 truyện cập nhật gần nhất.\n\n";

        $msg .= "<b>Dành cho Độc giả & Khách hàng:</b>\n";
        $msg .= "• <code>/naptien</code> : Hướng dẫn nạp Xu và mua gói hội viên VIP.\n";
        $msg .= "• <code>/pwa</code> : Hướng dẫn cài đặt Web App lên điện thoại để nghe và đọc offline.\n";
        $msg .= "• <code>/faq</code> : Câu hỏi thường gặp.\n\n";

        $msg .= "💡 <i>Bot hỗ trợ duyệt chương và khóa tài khoản vi phạm trực tiếp qua các nút bấm tương tác!</i>";

        $this->telegram->sendMessage($chatId, $msg);
    }

    /**
     * /naptien command handler.
     */
    protected function replyTopupGuide(int|string $chatId): void
    {
        $baseUrl = rtrim(config('telegram.app_url', config('app.url', 'http://localhost:8000')), '/');
        $msg = "💰 <b>HƯỚNG DẪN NẠP XU & KÍCH HOẠT VIP:</b>\n\n";
        $msg .= "1. Đăng nhập tài khoản trên website <b>WebDocTruyen</b>.\n";
        $msg .= "2. Vào mục <b>Tủ Truyện</b> -> chọn <b>Nạp Xu</b>.\n";
        $msg .= "3. Quét mã VietQR hoặc chuyển khoản qua ví MoMo/Ngân hàng với nội dung ghi rõ Tên tài khoản.\n";
        $msg .= "4. Hệ thống sẽ cộng Xu tự động trong vòng 30s sau khi giao dịch thành công!\n\n";
        $msg .= "👑 <b>Quyền lợi VIP:</b> Mở khóa toàn bộ chương độc quyền, nghe audio chất lượng cao và không có quảng cáo!";

        $keyboard = [
            [['text' => '💳 Đi đến Trang Nạp Xu', 'url' => "{$baseUrl}/tu-truyen"]]
        ];

        $this->telegram->sendMessage($chatId, $msg, [
            'reply_markup' => json_encode(['inline_keyboard' => $keyboard]),
        ]);
    }

    /**
     * /pwa command handler.
     */
    protected function replyPwaGuide(int|string $chatId): void
    {
        $baseUrl = rtrim(config('telegram.app_url', config('app.url', 'http://localhost:8000')), '/');
        $msg = "📱 <b>HƯỚNG DẪN CÀI ĐẶT WEB APP (PWA) ĐỌC OFFLINE:</b>\n\n";
        $msg .= "<b>Trên iPhone / iPad (Safari):</b>\n";
        $msg .= "1. Mở website bằng trình duyệt Safari.\n";
        $msg .= "2. Nhấn nút <b>Chia sẻ (Share)</b> (biểu tượng hình vuông có mũi tên hướng lên).\n";
        $msg .= "3. Chọn <b>'Thêm vào MH chính' (Add to Home Screen)</b>.\n\n";
        $msg .= "<b>Trên Android (Chrome):</b>\n";
        $msg .= "1. Mở website bằng Google Chrome.\n";
        $msg .= "2. Nhấn vào dấu 3 chấm góc phải trên cùng.\n";
        $msg .= "3. Chọn <b>'Cài đặt ứng dụng' (Install App)</b>.\n\n";
        $msg .= "🎉 <i>Sau khi cài đặt, bạn có thể nghe nhạc trong nền khi tắt màn hình và đọc truyện mượt mà như app gốc!</i>";

        $keyboard = [
            [['text' => '🌐 Mở WebDocTruyen', 'url' => $baseUrl]]
        ];

        $this->telegram->sendMessage($chatId, $msg, [
            'reply_markup' => json_encode(['inline_keyboard' => $keyboard]),
        ]);
    }

    /**
     * /faq command handler.
     */
    protected function replyFaq(int|string $chatId): void
    {
        $msg = "❓ <b>CÂU HỎI THƯỜNG GẶP (FAQ):</b>\n\n";
        $msg .= "Q: Làm sao để nghe audio khi tắt màn hình điện thoại?\n";
        $msg .= "A: Hệ thống đã tích hợp MediaSession API. Bạn chỉ cần nhấn Play, sau đó khóa màn hình thì âm thanh vẫn tiếp tục phát và hiển thị thanh điều khiển trên màn hình khóa.\n\n";
        $msg .= "Q: Tôi bị lỗi không phát được audio?\n";
        $msg .= "A: Hãy nhấn nút <b>'Báo lỗi'</b> ngay cạnh trình phát để đội ngũ kỹ thuật khắc phục link trong 5 phút.\n\n";
        $msg .= "Q: Đổi giọng đọc Text-to-Speech như thế nào?\n";
        $msg .= "A: Trong giao diện đọc truyện chữ, nhấn vào biểu tượng 🎧 để mở thanh công cụ TTS, chọn tốc độ và giọng đọc ưa thích.";

        $this->telegram->sendMessage($chatId, $msg);
    }

    /**
     * Natural Language keyword auto-responder for reader queries.
     */
    protected function handleNaturalLanguageKeywords(int|string $chatId, string $text): void
    {
        $lower = mb_strtolower($text, 'UTF-8');

        if (str_contains($lower, 'nạp') || str_contains($lower, 'xu') || str_contains($lower, 'vip')) {
            $this->replyTopupGuide($chatId);
        } elseif (str_contains($lower, 'app') || str_contains($lower, 'offline') || str_contains($lower, 'pwa') || str_contains($lower, 'tải')) {
            $this->replyPwaGuide($chatId);
        } elseif (str_contains($lower, 'lỗi') || str_contains($lower, 'hỏng') || str_contains($lower, 'không nghe')) {
            $baseUrl = rtrim(config('telegram.app_url', config('app.url', 'http://localhost:8000')), '/');
            $msg = "🛠️ <b>Bạn gặp sự cố khi đọc hoặc nghe truyện?</b>\n\n";
            $msg .= "Vui lòng cho chúng tôi biết tên truyện và số chương gặp sự cố bằng cách truy cập trang truyện và bấm nút <b>'Báo Lỗi'</b>, hoặc gửi tin nhắn chi tiết tại đây để kỹ thuật viên hỗ trợ.";
            $this->telegram->sendMessage($chatId, $msg);
        }
    }
}
