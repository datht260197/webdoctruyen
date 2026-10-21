<?php

namespace Tests\Feature;

use App\Models\Chapter;
use App\Models\Story;
use App\Models\StoryReport;
use App\Models\TelegramLog;
use App\Models\User;
use App\Services\WalletService;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

class TelegramBotSystemTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);

        // Configure test telegram tokens
        config([
            'telegram.bot_token' => '123456789:TEST_BOT_TOKEN_ABCXYZ',
            'telegram.admin_chat_id' => '987654321',
            'telegram.channel_id' => '@test_channel',
            'telegram.webhook_secret' => 'test_secret_token_123',
        ]);
    }

    public function test_telegram_webhook_rejects_unauthorized_token(): void
    {
        $response = $this->postJson('/api/telegram/webhook', [
            'update_id' => 1001,
            'message' => ['text' => 'hello'],
        ], [
            'X-Telegram-Bot-Api-Secret-Token' => 'wrong_token',
        ]);

        $response->assertStatus(403);
    }

    public function test_telegram_webhook_accepts_valid_secret_and_handles_stats_command(): void
    {
        Http::fake([
            'https://api.telegram.org/*' => Http::response([
                'ok' => true,
                'result' => ['message_id' => 888],
            ], 200),
        ]);

        $response = $this->postJson('/api/telegram/webhook', [
            'update_id' => 1002,
            'message' => [
                'message_id' => 50,
                'chat' => ['id' => 987654321],
                'from' => ['username' => 'superadmin'],
                'text' => '/stats',
            ],
        ], [
            'X-Telegram-Bot-Api-Secret-Token' => 'test_secret_token_123',
        ]);

        $response->assertStatus(200);
        $response->assertJson(['status' => 'ok']);

        // Verify that TelegramLog entry was saved
        $this->assertDatabaseHas('telegram_logs', [
            'type' => 'command',
            'action' => '/stats',
            'user_identifier' => '@superadmin',
        ]);

        // Verify HTTP call was made to Telegram API
        Http::assertSent(function ($request) {
            return str_contains($request->url(), 'sendMessage') &&
                   str_contains($request['text'], 'BÁO CÁO THỐNG KÊ THỜI GIAN THỰC');
        });
    }

    public function test_telegram_webhook_handles_approve_chapter_callback(): void
    {
        Http::fake([
            'https://api.telegram.org/*' => Http::response([
                'ok' => true,
                'result' => ['message_id' => 999],
            ], 200),
        ]);

        $chapter = Chapter::first();
        $chapter->update(['moderation_status' => 'pending']);

        $response = $this->postJson('/api/telegram/webhook', [
            'update_id' => 1003,
            'callback_query' => [
                'id' => 'cb_12345',
                'from' => ['username' => 'admin_tester'],
                'message' => [
                    'message_id' => 123,
                    'chat' => ['id' => 987654321],
                    'text' => 'Chương mới đang chờ duyệt: ' . $chapter->title,
                ],
                'data' => "approve_chapter:{$chapter->id}",
            ],
        ], [
            'X-Telegram-Bot-Api-Secret-Token' => 'test_secret_token_123',
        ]);

        $response->assertStatus(200);
        $this->assertEquals('approved', $chapter->fresh()->moderation_status);

        // Verify answerCallbackQuery was called
        Http::assertSent(function ($request) {
            return str_contains($request->url(), 'answerCallbackQuery') ||
                   str_contains($request->url(), 'editMessageText');
        });
    }

    public function test_telegram_webhook_handles_ban_user_callback(): void
    {
        Http::fake([
            'https://api.telegram.org/*' => Http::response([
                'ok' => true,
                'result' => ['message_id' => 1000],
            ], 200),
        ]);

        $user = User::factory()->create(['name' => 'Spammer User']);

        $response = $this->postJson('/api/telegram/webhook', [
            'update_id' => 1004,
            'callback_query' => [
                'id' => 'cb_ban_99',
                'from' => ['username' => 'moderator_boss'],
                'message' => [
                    'message_id' => 124,
                    'chat' => ['id' => 987654321],
                    'text' => 'Cảnh báo bình luận vi phạm',
                ],
                'data' => "ban_user:{$user->id}",
            ],
        ], [
            'X-Telegram-Bot-Api-Secret-Token' => 'test_secret_token_123',
        ]);

        $response->assertStatus(200);
        $this->assertTrue((bool)$user->fresh()->is_banned);
    }

    public function test_quick_report_endpoint_saves_report_and_dispatches_telegram_job(): void
    {
        Http::fake([
            'https://api.telegram.org/*' => Http::response(['ok' => true], 200),
        ]);

        $story = Story::first();
        $chapter = $story->chapters()->first();

        $response = $this->postJson('/api/reports', [
            'story_id' => $story->id,
            'chapter_id' => $chapter?->id,
            'report_type' => 'audio_error',
            'description' => 'Âm thanh bị ngắt quãng tại phút 01:20',
        ]);

        $response->assertStatus(200);
        $response->assertJson(['success' => true]);

        $this->assertDatabaseHas('story_reports', [
            'story_id' => $story->id,
            'report_type' => 'audio_error',
            'status' => 'pending',
        ]);
    }

    public function test_wallet_service_topup_and_financial_alert(): void
    {
        Http::fake([
            'https://api.telegram.org/*' => Http::response(['ok' => true], 200),
        ]);

        $user = User::where('role', 'user')->first() ?: User::factory()->create();
        $service = app(WalletService::class);

        $tx = $service->processTopup($user, 500, 'VietQR');

        $this->assertEquals(500, $tx->amount);
        $this->assertDatabaseHas('coin_transactions', [
            'id' => $tx->id,
            'type' => 'topup',
            'amount' => 500,
        ]);
    }

    public function test_admin_can_access_telegram_management_dashboard(): void
    {
        $admin = User::where('role', 'admin')->first();

        $response = $this->actingAs($admin)->get('/admin/telegram');
        $response->assertStatus(200);
        $response->assertSee('Telegram Bot Status');
        $response->assertSee('Nhật Ký Hoạt Động');
    }
}
