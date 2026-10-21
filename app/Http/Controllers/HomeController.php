<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Chapter;
use App\Models\Story;
use Illuminate\Http\Request;

class HomeController extends Controller
{
    public function index(Request $request)
    {
        $format = $request->query('format'); // 'text', 'audio', or null for all

        $featuredStories = Story::with(['category', 'genres'])
            ->where('is_featured', true)
            ->when($format && $format !== 'all', function ($query) use ($format) {
                return $query->whereIn('format', [$format, 'both']);
            })
            ->latest()
            ->take(5)
            ->get();

        $popularStories = Story::with(['category'])
            ->when($format && $format !== 'all', function ($query) use ($format) {
                return $query->whereIn('format', [$format, 'both']);
            })
            ->orderBy('view_count', 'desc')
            ->take(8)
            ->get();

        $latestChapters = Chapter::with(['story.category'])
            ->when($format && $format !== 'all', function ($query) use ($format) {
                return $query->whereHas('story', function ($q) use ($format) {
                    $q->whereIn('format', [$format, 'both']);
                });
            })
            ->latest()
            ->take(12)
            ->get();

        $categories = Category::withCount('stories')->get();

        return view('home.index', compact('featuredStories', 'popularStories', 'latestChapters', 'categories', 'format'));
    }
}
