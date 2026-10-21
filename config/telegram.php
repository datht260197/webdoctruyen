<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Telegram Bot Authentication & Channels
    |--------------------------------------------------------------------------
    |
    | Credentials and Chat IDs for managing alerts, 2-way admin interactions,
    | and automated public channel marketing.
    |
    */

    'bot_token' => env('TELEGRAM_BOT_TOKEN', ''),

    // Admin Chat / Group ID for Real-Time Alerts & 2-Way Moderation
    'admin_chat_id' => env('TELEGRAM_ADMIN_CHAT_ID', ''),

    // Support Chat / Group ID for User Tickets & Bug Reports
    'support_chat_id' => env('TELEGRAM_SUPPORT_CHAT_ID', env('TELEGRAM_ADMIN_CHAT_ID', '')),

    // Public Community Channel ID (e.g., @webdoctruyen_channel or -100xxxxxxxxx)
    'channel_id' => env('TELEGRAM_CHANNEL_ID', ''),

    // Secret Token for Webhook Validation (X-Telegram-Bot-Api-Secret-Token)
    'webhook_secret' => env('TELEGRAM_WEBHOOK_SECRET', 'webdoctruyen_secret_token_2026'),

    // Toggles
    'alerts_enabled' => env('TELEGRAM_ALERTS_ENABLED', true),
    'auto_publish_chapter' => env('TELEGRAM_AUTO_PUBLISH_CHAPTER', true),

    // Base API URL (can be customized for self-hosted Telegram Bot API server if needed)
    'api_url' => env('TELEGRAM_API_URL', 'https://api.telegram.org'),

    // Public Base URL for Deep Links
    'app_url' => env('APP_URL', 'http://localhost:8000'),
];
