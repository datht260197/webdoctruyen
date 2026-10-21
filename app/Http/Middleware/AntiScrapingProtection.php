<?php

namespace App\Http\Middleware;

use App\Jobs\SendTelegramAlertJob;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Symfony\Component\HttpFoundation\Response;

class AntiScrapingProtection
{
    /**
     * Handle an incoming request and detect suspicious automated scraping.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $ip = $request->ip();
        $userAgent = $request->userAgent() ?? 'Unknown';

        // 0. Check if IP was already banned by Admin via Telegram
        if (Cache::has("banned_ip:{$ip}")) {
            return response()->json([
                'error' => 'IP của bạn đã bị quản trị viên chặn truy cập vì vi phạm chính sách khai thác nội dung.',
            ], 403);
        }

        // 1. Detect common scraping user agents
        $suspiciousPatterns = [
            'scrapy', 'python-requests', 'aiohttp', 'curl/', 'wget/', 'httpclient', 'postman',
        ];

        $isSuspiciousAgent = false;
        foreach ($suspiciousPatterns as $pattern) {
            if (stripos($userAgent, $pattern) !== false) {
                $isSuspiciousAgent = true;
                break;
            }
        }

        // 2. Rate limiter for chapter requests (max 60 chapter requests per minute)
        $cacheKey = "leech_guard:{$ip}";
        $requestCount = Cache::get($cacheKey, 0) + 1;
        Cache::put($cacheKey, $requestCount, now()->addMinute());

        $alertCooldownKey = "leech_alert_cooldown:{$ip}";

        if (($requestCount > 50 || $isSuspiciousAgent) && !Cache::has($alertCooldownKey)) {
            // Set 10-minute cooldown to avoid alert spamming
            Cache::put($alertCooldownKey, true, now()->addMinutes(10));

            // Dispatch Security Alert to Telegram
            SendTelegramAlertJob::dispatch(
                alertType: 'security',
                title: 'Nghi vấn tự động cào dữ liệu (Leech Story Bot)',
                details: "Hệ thống phát hiện IP có tần suất truy cập bất thường hoặc sử dụng bot scraping.\n" .
                         "• Tần suất: <b>{$requestCount} requests/phút</b>\n" .
                         "• User-Agent: <code>" . htmlspecialchars(substr($userAgent, 0, 100)) . "</code>",
                extra: [
                    'Client_IP' => $ip,
                    'Target_URL' => $request->fullUrl(),
                    'Request_Count_1m' => $requestCount,
                ],
                inlineKeyboard: [
                    [
                        ['text' => '🚫 Khóa IP & Chặn Truy Cập', 'callback_data' => "ban_ip:{$ip}"],
                        ['text' => '🔍 Kiểm Tra IP (Whois)', 'url' => "https://whois.domaintools.com/{$ip}"],
                    ]
                ]
            );
        }

        if ($requestCount > 90) {
            return response()->json([
                'error' => 'Rate limit exceeded. Tần suất truy cập quá cao, vui lòng thử lại sau ít phút.',
            ], 429);
        }

        return $next($request);
    }
}
