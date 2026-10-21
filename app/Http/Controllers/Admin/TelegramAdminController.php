<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Jobs\SendTelegramAlertJob;
use App\Jobs\SendTelegramDigestJob;
use App\Models\TelegramLog;
use App\Services\Telegram\TelegramBotService;
use Illuminate\Http\Request;

class TelegramAdminController extends Controller
{
    public function __construct(
        protected TelegramBotService $telegram
    ) {}

    /**
     * Telegram Management Dashboard & Logs.
     */
    public function index(Request $request)
    {
        $type = $request->query('type');
        $status = $request->query('status');

        $query = TelegramLog::latest();

        if ($type) {
            $query->where('type', $type);
        }
        if ($status) {
            $query->where('status', $status);
        }

        $logs = $query->paginate(20)->withQueryString();

        $stats = [
            'total_logs' => TelegramLog::count(),
            'success_count' => TelegramLog::where('status', 'success')->count(),
            'failed_count' => TelegramLog::where('status', 'failed')->count(),
            'outgoing_count' => TelegramLog::where('direction', 'outgoing')->count(),
            'incoming_count' => TelegramLog::where('direction', 'incoming')->count(),
        ];

        $botConfig = [
            'has_token' => $this->telegram->isConfigured(),
            'bot_token' => config('telegram.bot_token'),
            'admin_chat_id' => config('telegram.admin_chat_id'),
            'channel_id' => config('telegram.channel_id'),
            'webhook_secret' => config('telegram.webhook_secret'),
            'alerts_enabled' => config('telegram.alerts_enabled', true),
            'auto_publish' => config('telegram.auto_publish_chapter', true),
        ];

        return view('admin.telegram.index', compact('logs', 'stats', 'botConfig', 'type', 'status'));
    }

    /**
     * Send test alert from admin interface.
     */
    public function sendTestAlert(Request $request)
    {
        $type = $request->input('alert_type', 'system_error');

        SendTelegramAlertJob::dispatch(
            alertType: $type,
            title: 'Thử nghiệm cảnh báo từ Admin CMS',
            details: "Quản trị viên đã bấm nút kiểm tra gửi thông báo Telegram.\nHệ thống hoạt động ổn định và chính xác!",
            extra: [
                'Admin_IP' => $request->ip(),
                'Triggered_By' => auth()->user()?->name ?? 'Admin',
                'Time' => now()->toIso8601String(),
            ],
            inlineKeyboard: [
                [
                    ['text' => '🛠️ Mở Trang Quản Trị', 'url' => config('app.url') . '/admin'],
                    ['text' => '📊 Xem Thống Kê', 'callback_data' => 'cmd_stats'],
                ]
            ]
        );

        return redirect()->route('admin.telegram.index')->with('success', "Đã xếp hàng gửi thông báo thử nghiệm loại [{$type}]!");
    }

    /**
     * Trigger Daily Digest to Public Channel.
     */
    public function sendDigest()
    {
        SendTelegramDigestJob::dispatch();

        return redirect()->route('admin.telegram.index')->with('success', 'Đã xếp hàng gửi Điểm tin Truyện Hot (Daily Digest) tới Telegram Channel!');
    }

    /**
     * Set Webhook from Admin Interface.
     */
    public function setWebhook(Request $request)
    {
        $appUrl = rtrim(config('telegram.app_url', config('app.url', 'http://localhost:8000')), '/');
        $webhookUrl = "{$appUrl}/api/telegram/webhook";
        $secretToken = config('telegram.webhook_secret');

        $result = $this->telegram->setWebhook($webhookUrl, $secretToken);

        if ($result && ($result['ok'] ?? false)) {
            return redirect()->route('admin.telegram.index')->with('success', "Đã đăng ký Webhook thành công: {$webhookUrl}");
        }

        $errorMsg = $result['description'] ?? 'Không thể kết nối Telegram API. Vui lòng kiểm tra lại TELEGRAM_BOT_TOKEN.';
        return redirect()->route('admin.telegram.index')->with('error', "Đăng ký Webhook thất bại: {$errorMsg}");
    }
}
