<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\Story;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminPlatformTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_admin_login_page_renders_successfully(): void
    {
        $response = $this->get('/admin/login');
        $response->assertStatus(200);
        $response->assertSee('Đăng Nhập Quản Trị');
    }

    public function test_admin_can_login_and_access_dashboard(): void
    {
        $response = $this->post('/admin/login', [
            'email' => 'admin@webdoctruyen.com',
            'password' => 'admin123456',
        ]);

        $response->assertRedirect('/admin');

        $admin = User::where('email', 'admin@webdoctruyen.com')->first();
        $dashboardResponse = $this->actingAs($admin)->get('/admin');
        $dashboardResponse->assertStatus(200);
        $dashboardResponse->assertSee('Tổng Quan Hệ Thống');
    }

    public function test_admin_can_view_stories_list_and_create_form(): void
    {
        $admin = User::where('email', 'admin@webdoctruyen.com')->first();

        $indexResponse = $this->actingAs($admin)->get('/admin/stories');
        $indexResponse->assertStatus(200);
        $indexResponse->assertSee('Danh Sách Truyện');

        $createResponse = $this->actingAs($admin)->get('/admin/stories/create');
        $createResponse->assertStatus(200);
        $createResponse->assertSee('Đăng Bộ Truyện Mới');
    }
}
