<?php

namespace Tests\Feature;

use App\Models\Chapter;
use App\Models\Story;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StoryPlatformTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }
    public function test_home_page_returns_successful_response(): void
    {
        $response = $this->get('/');
        $response->assertStatus(200);
        $response->assertSee('BunAudio');
        $response->assertSee('Truyện Thịnh Hành');
    }

    public function test_catalog_page_returns_successful_response(): void
    {
        $response = $this->get('/kham-pha');
        $response->assertStatus(200);
        $response->assertSee('Khám Phá Thư Viện Truyện');
    }

    public function test_story_detail_page_returns_successful_response(): void
    {
        $story = Story::first();
        $this->assertNotNull($story);

        $response = $this->get('/truyen/' . $story->slug);
        $response->assertStatus(200);
        $response->assertSee($story->title);
        $response->assertSee('Danh Sách Chương');
    }

    public function test_text_reader_page_returns_successful_response(): void
    {
        $story = Story::first();
        $chapter = $story->chapters()->first();
        $this->assertNotNull($chapter);

        $response = $this->get("/truyen/{$story->slug}/chuong-{$chapter->chapter_number}");
        $response->assertStatus(200);
        $response->assertSee($chapter->title);
        $response->assertSee('reader-container');
    }

    public function test_audio_info_api_returns_json(): void
    {
        $chapter = Chapter::whereNotNull('audio_url')->first();
        if ($chapter) {
            $response = $this->get('/api/audio/info/' . $chapter->id);
            $response->assertStatus(200);
            $response->assertJsonStructure([
                'id',
                'title',
                'chapter_number',
                'story_id',
                'story_title',
                'audio_url',
            ]);
        }
    }

    public function test_bookshelf_page_returns_successful_response(): void
    {
        $response = $this->get('/tu-truyen');
        $response->assertStatus(200);
        $response->assertSee('Tủ Truyện Của Bạn');
    }
}
