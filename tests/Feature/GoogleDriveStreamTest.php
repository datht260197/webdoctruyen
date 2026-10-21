<?php

namespace Tests\Feature;

use App\Http\Controllers\AudioStreamController;
use App\Models\Chapter;
use App\Models\Story;
use App\Models\User;
use App\Services\GoogleDriveService;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class GoogleDriveStreamTest extends TestCase
{
    use RefreshDatabase;
    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
        Storage::fake('public');
    }

    public function test_extract_google_drive_id_from_various_link_formats(): void
    {
        // Format 1: /file/d/{id}/view
        $link1 = 'https://drive.google.com/file/d/1BxiMVs0XRA5nFMdKvBdBZjgmUUqptlhs/view?usp=sharing';
        $this->assertEquals('1BxiMVs0XRA5nFMdKvBdBZjgmUUqptlhs', AudioStreamController::extractGoogleDriveId($link1));

        // Format 2: ?id={id}
        $link2 = 'https://drive.google.com/open?id=1BxiMVs0XRA5nFMdKvBdBZjgmUUqptlhs';
        $this->assertEquals('1BxiMVs0XRA5nFMdKvBdBZjgmUUqptlhs', AudioStreamController::extractGoogleDriveId($link2));

        // Format 3: Direct ID string
        $link3 = '1BxiMVs0XRA5nFMdKvBdBZjgmUUqptlhs';
        $this->assertEquals('1BxiMVs0XRA5nFMdKvBdBZjgmUUqptlhs', AudioStreamController::extractGoogleDriveId($link3));

        // Format 4: Google Drive Service direct extract
        $link4 = 'https://docs.google.com/uc?export=download&id=1BxiMVs0XRA5nFMdKvBdBZjgmUUqptlhs';
        $this->assertEquals('1BxiMVs0XRA5nFMdKvBdBZjgmUUqptlhs', GoogleDriveService::extractDriveId($link4));

        // Non-Google Drive URL
        $link5 = 'https://example.com/audio/sample.mp3';
        $this->assertNull(AudioStreamController::extractGoogleDriveId($link5));
    }

    public function test_google_drive_service_upload_stores_file_and_returns_structure(): void
    {
        $service = app(GoogleDriveService::class);
        $file = UploadedFile::fake()->create('chapter_audio.mp3', 256, 'audio/mpeg');

        $result = $service->uploadAudioFile($file, 'Chương 1 Audio');

        $this->assertTrue($result['success']);
        $this->assertNotEmpty($result['file_id']);
        $this->assertNotEmpty($result['direct_url']);
        $this->assertNotEmpty($result['web_view_url']);
        $this->assertEquals(256 * 1024, $result['size']);
    }

    public function test_admin_chapter_store_maps_google_drive_id_and_direct_url(): void
    {
        $admin = User::where('email', 'admin@webdoctruyen.com')->first();
        $story = Story::first();

        $shareLink = 'https://drive.google.com/file/d/1BxiMVs0XRA5nFMdKvBdBZjgmUUqptlhs/view?usp=sharing';

        $response = $this->actingAs($admin)->post("/admin/stories/{$story->id}/chapters", [
            'chapter_number' => 99,
            'title' => 'Chương 99: Bí Mật Tông Môn',
            'type' => 'both',
            'audio_url' => $shareLink,
            'audio_duration' => 1500,
            'text_content' => '<p>Nội dung chương 99...</p>',
        ]);

        $response->assertRedirect();

        $chapter = Chapter::where('story_id', $story->id)
            ->where('chapter_number', 99)
            ->first();

        $this->assertNotNull($chapter);
        $this->assertEquals('1BxiMVs0XRA5nFMdKvBdBZjgmUUqptlhs', $chapter->google_drive_file_id);
        $this->assertEquals('https://docs.google.com/uc?export=download&id=1BxiMVs0XRA5nFMdKvBdBZjgmUUqptlhs', $chapter->audio_url);
    }

    public function test_admin_drive_upload_api_endpoint(): void
    {
        $admin = User::where('email', 'admin@webdoctruyen.com')->first();
        $fakeAudio = UploadedFile::fake()->create('test_upload.mp3', 512, 'audio/mpeg');

        $response = $this->actingAs($admin)->postJson('/admin/drive/upload', [
            'audio_file' => $fakeAudio,
            'title' => 'Chương 100 Demo',
        ]);

        $response->assertStatus(200);
        $response->assertJsonStructure([
            'success',
            'file_id',
            'direct_url',
            'web_view_url',
            'size',
            'source',
            'message',
        ]);
        $this->assertTrue($response->json('success'));
    }

    public function test_audio_proxy_controller_http_range_support_and_views_increment(): void
    {
        $story = Story::first();
        $initialStoryViews = $story->view_count;

        // Create a chapter with a local audio file to test HTTP Range Response
        $audioContent = str_repeat('X', 5000); // 5000 bytes
        Storage::disk('public')->put('audio/test_range.mp3', $audioContent);

        $chapter = Chapter::create([
            'story_id' => $story->id,
            'chapter_number' => 101,
            'title' => 'Chương 101: Test Range Audio',
            'slug' => 'chuong-101',
            'type' => 'audio',
            'audio_url' => '/storage/audio/test_range.mp3',
            'audio_duration' => 60,
            'view_count' => 0,
        ]);

        // Request with HTTP Range header: bytes=0-499
        $response = $this->withHeaders([
            'Range' => 'bytes=0-499',
        ])->get("/audio/stream/{$chapter->id}");

        $response->assertStatus(206);
        $response->assertHeader('Accept-Ranges', 'bytes');
        $response->assertHeader('Content-Range', 'bytes 0-499/5000');
        $response->assertHeader('Content-Length', '500');

        // Verify views were incremented
        $chapter->refresh();
        $story->refresh();
        $this->assertEquals(1, $chapter->view_count);
        $this->assertEquals($initialStoryViews + 1, $story->view_count);
    }
}
