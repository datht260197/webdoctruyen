<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Chapter;
use App\Models\Story;
use App\Models\User;

class DashboardController extends Controller
{
    public function index()
    {
        $stats = [
            'total_stories' => Story::count(),
            'total_chapters' => Chapter::count(),
            'total_audio_chapters' => Chapter::whereNotNull('audio_url')->count(),
            'total_views' => Story::sum('view_count'),
            'total_categories' => Category::count(),
            'total_users' => User::count(),
        ];

        $recentStories = Story::with('category')->latest()->take(6)->get();
        $recentChapters = Chapter::with('story')->latest()->take(8)->get();

        return view('admin.dashboard', compact('stats', 'recentStories', 'recentChapters'));
    }
}
