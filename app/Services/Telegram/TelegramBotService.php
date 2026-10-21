<?php

namespace App\Services\Telegram;

use App\Models\TelegramLog;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

class TelegramBotService
{
    protected ?string $botToken;
    protected string $apiUrl;
    protected ?string $adminChatId;
    protected ?string $channelId;
    protected ?string $supportChatId;

    public function __construct()
    {
        $this->botToken = config('telegram.bot_token');
        $this->apiUrl = rtrim(config('telegram.api_url', 'https://api.telegram.org'), '/');
        $this->adminChatId = config('telegram.admin_chat_id');
        $this->channelId = config('telegram.channel_id');
        $this->supportChatId = config('telegram.support_chat_id');
    }

    public function getBotToken(): ?string
    {
        return config('telegram.bot_token') ?: $this->botToken;
    }

    public function getApiUrl(): string
    {
        return rtrim(config('telegram.api_url') ?: $this->apiUrl, '/');
    }

    public function getAdminChatId(): ?string
    {
        return config('telegram.admin_chat_id') ?: $this->adminChatId;
    }

    public function getChannelId(): ?string
    {
        return config('telegram.channel_id') ?: $this->channelId;
    }

    public function getSupportChatId(): ?string
    {
        return config('telegram.support_chat_id') ?: $this->supportChatId;
    }

    /**
     * Check if the bot has token configured.
     */
    public function isConfigured(): bool
    {
        $token = $this->getBotToken();
        return !empty($token);
    }

    /**
     * Call Telegram Bot API endpoint.
     */
    public function makeRequest(string $method, array $params = [], string $logType = 'api_call'): ?array
    {
        if (!$this->isConfigured()) {
            Log::warning("[TelegramBot] Cannot call '{$method}' because TELEGRAM_BOT_TOKEN is not configured.");
            $this->logActivity('outgoing', $logType, $params['chat_id'] ?? null, null, null, $method, $params, null, 'failed', 'Missing bot token');
            return null;
        }

        $botToken = $this->getBotToken();
        $apiUrl = $this->getApiUrl();
        $url = "{$apiUrl}/bot{$botToken}/{$method}";

        try {
            $response = Http::timeout(10)->post($url, $params);
            $data = $response->json();

            $isSuccess = $response->successful() && ($data['ok'] ?? false);
            $errorMsg = $isSuccess ? null : ($data['description'] ?? "HTTP error {$response->status()}");

            $messageId = $data['result']['message_id'] ?? null;
            $this->logActivity(
                direction: 'outgoing',
                type: $logType,
                chatId: (string)($params['chat_id'] ?? ''),
                messageId: (string)($messageId ?? ''),
                userIdentifier: null,
                action: $method,
                payload: $params,
                response: $data,
                status: $isSuccess ? 'success' : 'failed',
                errorMessage: $errorMsg
            );

            if (!$isSuccess) {
                Log::error("[TelegramBot] Error calling '{$method}': " . ($errorMsg ?? 'Unknown error'));
            }

            return $data;
        } catch (Throwable $e) {
            Log::error("[TelegramBot] Exception calling '{$method}': {$e->getMessage()}");
            $this->logActivity('outgoing', $logType, $params['chat_id'] ?? null, null, null, $method, $params, null, 'failed', $e->getMessage());
            return null;
        }
    }

    /**
     * Send standard HTML or Markdown text message.
     */
    public function sendMessage(string|int $chatId, string $text, array $options = []): ?array
    {
        $params = array_merge([
            'chat_id' => $chatId,
            'text' => $text,
            'parse_mode' => 'HTML',
            'disable_web_page_preview' => false,
        ], $options);

        return $this->makeRequest('sendMessage', $params, $options['log_type'] ?? 'send_message');
    }

    /**
     * Send photo with caption.
     */
    public function sendPhoto(string|int $chatId, string $photoUrl, string $caption = '', array $options = []): ?array
    {
        $params = array_merge([
            'chat_id' => $chatId,
            'photo' => $photoUrl,
            'caption' => $caption,
            'parse_mode' => 'HTML',
        ], $options);

        return $this->makeRequest('sendPhoto', $params, $options['log_type'] ?? 'send_photo');
    }

    /**
     * Edit existing message text (for interactive inline responses).
     */
    public function editMessageText(string|int $chatId, int $messageId, string $text, array $options = []): ?array
    {
        $params = array_merge([
            'chat_id' => $chatId,
            'message_id' => $messageId,
            'text' => $text,
            'parse_mode' => 'HTML',
        ], $options);

        return $this->makeRequest('editMessageText', $params, 'edit_message');
    }

    /**
     * Edit message reply markup (e.g. remove or replace buttons after action).
     */
    public function editMessageReplyMarkup(string|int $chatId, int $messageId, ?array $replyMarkup = null): ?array
    {
        $params = [
            'chat_id' => $chatId,
            'message_id' => $messageId,
            'reply_markup' => $replyMarkup ? json_encode($replyMarkup) : json_encode(['inline_keyboard' => []]),
        ];

        return $this->makeRequest('editMessageReplyMarkup', $params, 'edit_markup');
    }

    /**
     * Answer callback query from inline button tap.
     */
    public function answerCallbackQuery(string $callbackQueryId, string $text = '', bool $showAlert = false): ?array
    {
        $params = [
            'callback_query_id' => $callbackQueryId,
            'text' => $text,
            'show_alert' => $showAlert,
        ];

        return $this->makeRequest('answerCallbackQuery', $params, 'callback_query_answer');
    }

    /**
     * Set Webhook URL.
     */
    public function setWebhook(string $url, ?string $secretToken = null): ?array
    {
        $secret = $secretToken ?: config('telegram.webhook_secret');
        $params = [
            'url' => $url,
            'allowed_updates' => json_encode(['message', 'callback_query', 'channel_post']),
            'drop_pending_updates' => false,
        ];

        if ($secret) {
            $params['secret_token'] = $secret;
        }

        return $this->makeRequest('setWebhook', $params, 'set_webhook');
    }

    /**
     * Get Webhook Info.
     */
    public function getWebhookInfo(): ?array
    {
        return $this->makeRequest('getWebhookInfo', [], 'webhook_info');
    }

    /**
     * Delete Webhook.
     */
    public function deleteWebhook(): ?array
    {
        return $this->makeRequest('deleteWebhook', ['drop_pending_updates' => false], 'delete_webhook');
    }

    /**
     * Get Bot profile (getMe).
     */
    public function getMe(): ?array
    {
        return $this->makeRequest('getMe', [], 'get_me');
    }

    /**
     * High-Level: Send Admin Alert to designated Admin Chat ID.
     */
    public function sendAdminAlert(string $alertType, string $title, string $details, array $extra = [], ?array $inlineKeyboard = null): bool
    {
        if (!config('telegram.alerts_enabled', true)) {
            return false;
        }

        $targetChatId = $this->getAdminChatId();
        if (empty($targetChatId)) {
            Log::info("[TelegramBot] Alert skipped: TELEGRAM_ADMIN_CHAT_ID is empty.");
            return false;
        }

        // Emoji icons based on alert type
        $badge = match ($alertType) {
            'system_error' => '🚨 <b>[LỖI HỆ THỐNG / SERVER CRASH]</b>',
            'user_report' => '⚠️ <b>[BÁO CÁO SỰ CỐ TỪ ĐỘC GIẢ]</b>',
            'financial' => '💰 <b>[GIAO DỊCH TÀI CHÍNH / NẠP XU]</b>',
            'security' => '🛡️ <b>[CẢNH BÁO BẢO MẬT & LEECH TRUYỆN]</b>',
            'moderation' => '📝 <b>[YÊU CẦU KIỂM DUYỆT NỘI DUNG]</b>',
            default => '🔔 <b>[THÔNG BÁO QUẢN TRỊ]</b>',
        };

        $timestamp = now()->timezone('Asia/Ho_Chi_Minh')->format('d/m/Y H:i:s');
        $message = "{$badge}\n";
        $message .= "<b>{$title}</b>\n\n";
        $message .= "{$details}\n\n";

        if (!empty($extra)) {
            $message .= "📋 <b>Chi tiết kỹ thuật:</b>\n";
            foreach ($extra as $key => $val) {
                if (is_array($val)) {
                    $val = json_encode($val, JSON_UNESCAPED_UNICODE);
                }
                $message .= "• <i>" . htmlspecialchars((string)$key) . "</i>: <code>" . htmlspecialchars((string)$val) . "</code>\n";
            }
            $message .= "\n";
        }

        $message .= "🕒 <i>Thời gian: {$timestamp} (VN)</i>\n";
        $message .= "🌐 <i>Hệ thống: " . config('app.name', 'WebDocTruyen') . "</i>";

        $options = ['log_type' => "alert_{$alertType}"];
        if ($inlineKeyboard) {
            $options['reply_markup'] = json_encode(['inline_keyboard' => $inlineKeyboard]);
        }

        $result = $this->sendMessage($targetChatId, $message, $options);
        return !empty($result['ok']);
    }

    /**
     * High-Level: Auto-publish new chapter to Marketing Telegram Channel.
     */
    public function publishChapterToChannel(
        string $storyTitle,
        string $chapterTitle,
        float $chapterNumber,
        string $formatType,
        string $storySlug,
        ?string $coverImage = null,
        ?string $storyCategory = null,
        ?string $author = null
    ): bool {
        if (!config('telegram.auto_publish_chapter', true)) {
            return false;
        }

        $channelId = $this->getChannelId();
        if (empty($channelId)) {
            Log::info("[TelegramBot] Broadcast skipped: TELEGRAM_CHANNEL_ID is empty.");
            return false;
        }

        $baseUrl = rtrim(config('telegram.app_url', config('app.url', 'http://localhost:8000')), '/');
        $readUrl = "{$baseUrl}/truyen/{$storySlug}/chuong-{$chapterNumber}";
        $storyUrl = "{$baseUrl}/truyen/{$storySlug}";

        $typeBadge = match ($formatType) {
            'audio' => '🎧 <b>TRUYỆN AUDIO MỚI</b>',
            'both' => '🌟 <b>AUDIO & TRUYỆN CHỮ MỚI</b>',
            default => '📖 <b>CHƯƠNG TRUYỆN CHỮ MỚI</b>',
        };

        $caption = "{$typeBadge}\n\n";
        $caption .= "📚 <b>" . htmlspecialchars($storyTitle) . "</b>\n";
        $caption .= "🔖 <b>Chương " . $chapterNumber . ":</b> " . htmlspecialchars($chapterTitle) . "\n\n";

        if ($author) {
            $caption .= "✍️ Tác giả: <i>" . htmlspecialchars($author) . "</i>\n";
        }
        if ($storyCategory) {
            $caption .= "🏷️ Thể loại: <b>#" . StrSlugTag($storyCategory) . "</b>\n";
        }

        $caption .= "✨ <i>Đã cập nhật bản đẹp nhất trên hệ thống WebDocTruyen. Nhấn nút bên dưới để thưởng thức ngay!</i>\n\n";
        $caption .= "📲 Tham gia kênh để không bỏ lỡ chương mới mỗi ngày!";

        $inlineKeyboard = [
            [
                ['text' => '🚀 Đọc / Nghe Ngay', 'url' => $readUrl],
                ['text' => '📑 Mục Lục Truyện', 'url' => $storyUrl],
            ]
        ];

        $options = [
            'log_type' => 'broadcast_chapter',
            'reply_markup' => json_encode(['inline_keyboard' => $inlineKeyboard]),
        ];

        if ($coverImage && (filter_var($coverImage, FILTER_VALIDATE_URL) || str_starts_with($coverImage, 'http'))) {
            $result = $this->sendPhoto($channelId, $coverImage, $caption, $options);
        } else {
            $result = $this->sendMessage($channelId, $caption, $options);
        }

        return !empty($result['ok']);
    }

    /**
     * Log activity to database for observability.
     */
    public function logActivity(
        string $direction,
        string $type,
        ?string $chatId,
        ?string $messageId,
        ?string $userIdentifier,
        ?string $action,
        $payload,
        $response,
        string $status = 'success',
        ?string $errorMessage = null
    ): void {
        try {
            TelegramLog::create([
                'direction' => $direction,
                'type' => $type,
                'chat_id' => $chatId,
                'message_id' => $messageId,
                'user_identifier' => $userIdentifier,
                'action' => $action,
                'payload' => is_array($payload) ? $payload : (is_string($payload) ? ['raw' => $payload] : null),
                'response' => is_array($response) ? $response : (is_string($response) ? ['raw' => $response] : null),
                'status' => $status,
                'error_message' => $errorMessage,
            ]);
        } catch (Throwable $e) {
            Log::error("[TelegramBot] Failed to save TelegramLog: " . $e->getMessage());
        }
    }
}

// Helper to sanitize tag
if (!function_exists('StrSlugTag')) {
    function StrSlugTag(string $str): string {
        $slug = preg_replace('/[^\p{L}\p{N}]+/u', '', $str);
        return $slug ?: 'truyen';
    }
}
