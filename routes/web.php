<?php

use App\Http\Controllers\AudioStreamController;
use App\Http\Controllers\ChapterController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\StoryController;
use App\Http\Controllers\UserInteractionController;
use Illuminate\Support\Facades\Route;

// Trang chủ
Route::get('/', [HomeController::class, 'index'])->name('home');

// Khám phá / Lọc danh mục truyện
Route::get('/kham-pha', [StoryController::class, 'index'])->name('stories.catalog');

// Chi tiết truyện & danh sách chương
Route::get('/truyen/{slug}', [StoryController::class, 'show'])->name('stories.show');

// Giao diện Đọc truyện chữ (Text Reader)
Route::get('/truyen/{storySlug}/chuong-{chapterNumber}', [ChapterController::class, 'show'])
    ->middleware(\App\Http\Middleware\AntiScrapingProtection::class)
    ->name('chapters.show');

// Audio Streaming & Proxy Controller (HTTP 206 Range Support)
Route::get('/audio/stream/{chapter}', [AudioStreamController::class, 'stream'])->name('audio.stream');
Route::get('/audio/proxy/{chapter}', [App\Http\Controllers\AudioProxyController::class, 'stream'])->name('audio.proxy');
Route::get('/api/audio/info/{chapter}', [AudioStreamController::class, 'info'])->name('api.audio.info');
Route::post('/api/audio/comments', [AudioStreamController::class, 'storeTimestampComment'])->name('api.audio.comments.store');
Route::get('/api/audio/{chapter}/comments', [AudioStreamController::class, 'getTimestampComments'])->name('api.audio.comments.index');

// Tiện ích Tra cứu Từ điển Hán-Việt & Thuật ngữ
Route::get('/api/glossary/lookup', [StoryController::class, 'glossaryLookup'])->name('api.glossary.lookup');

// Báo cáo sự cố độc giả (Quick Report) -> Kích hoạt cảnh báo Telegram Admin
Route::post('/api/reports', [UserInteractionController::class, 'submitReport'])->name('api.reports.store');

// Telegram Bot Webhook Endpoint (2-Way Admin Moderation & Commands)
Route::post('/api/telegram/webhook', [App\Http\Controllers\Api\TelegramWebhookController::class, 'handle'])->name('api.telegram.webhook');

// Tủ truyện & Lịch sử đọc/nghe
Route::get('/tu-truyen', [UserInteractionController::class, 'bookshelf'])->name('user.bookshelf');
Route::post('/api/bookmark/{story}', [UserInteractionController::class, 'toggleBookmark'])->name('api.bookmark.toggle');
Route::post('/api/progress/sync', [UserInteractionController::class, 'syncProgress'])->name('api.progress.sync');

// ==================== TRANG QUẢN TRỊ (ADMIN CMS) ====================
Route::prefix('admin')->group(function () {
    Route::get('/login', [App\Http\Controllers\Admin\AuthController::class, 'showLoginForm'])->name('admin.login');
    Route::post('/login', [App\Http\Controllers\Admin\AuthController::class, 'login']);
    Route::post('/logout', [App\Http\Controllers\Admin\AuthController::class, 'logout'])->name('admin.logout');

    Route::middleware([App\Http\Middleware\AdminMiddleware::class])->group(function () {
        Route::get('/', [App\Http\Controllers\Admin\DashboardController::class, 'index'])->name('admin.dashboard');
        
        // Quản lý truyện
        Route::resource('stories', App\Http\Controllers\Admin\StoryAdminController::class, ['as' => 'admin']);
        
        // Quản lý chương của truyện
        Route::get('/stories/{story}/chapters', [App\Http\Controllers\Admin\ChapterAdminController::class, 'index'])->name('admin.stories.chapters.index');
        Route::get('/stories/{story}/chapters/create', [App\Http\Controllers\Admin\ChapterAdminController::class, 'create'])->name('admin.stories.chapters.create');
        Route::post('/stories/{story}/chapters', [App\Http\Controllers\Admin\ChapterAdminController::class, 'store'])->name('admin.stories.chapters.store');
        Route::get('/stories/{story}/chapters/{chapter}/edit', [App\Http\Controllers\Admin\ChapterAdminController::class, 'edit'])->name('admin.stories.chapters.edit');
        Route::put('/stories/{story}/chapters/{chapter}', [App\Http\Controllers\Admin\ChapterAdminController::class, 'update'])->name('admin.stories.chapters.update');
        Route::delete('/stories/{story}/chapters/{chapter}', [App\Http\Controllers\Admin\ChapterAdminController::class, 'destroy'])->name('admin.stories.chapters.destroy');

        // Quản trị Telegram Bot & Nhật ký thông báo
        Route::get('/telegram', [App\Http\Controllers\Admin\TelegramAdminController::class, 'index'])->name('admin.telegram.index');
        Route::post('/telegram/test-alert', [App\Http\Controllers\Admin\TelegramAdminController::class, 'sendTestAlert'])->name('admin.telegram.test_alert');
        Route::post('/telegram/send-digest', [App\Http\Controllers\Admin\TelegramAdminController::class, 'sendDigest'])->name('admin.telegram.send_digest');
        Route::post('/telegram/set-webhook', [App\Http\Controllers\Admin\TelegramAdminController::class, 'setWebhook'])->name('admin.telegram.set_webhook');

        // Quản trị Google Drive Audio Upload API
        Route::post('/drive/upload', [App\Http\Controllers\Admin\GoogleDriveAdminController::class, 'upload'])->name('admin.drive.upload');
        Route::get('/drive/status', [App\Http\Controllers\Admin\GoogleDriveAdminController::class, 'status'])->name('admin.drive.status');
    });
});
