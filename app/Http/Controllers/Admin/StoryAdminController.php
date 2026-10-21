<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Genre;
use App\Models\Story;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class StoryAdminController extends Controller
{
    public function index(Request $request)
    {
        $search = $request->query('q');
        $format = $request->query('format');
        $status = $request->query('status');

        $query = Story::with(['category', 'genres'])->withCount('chapters');

        if ($search) {
            $query->where(function ($q) use ($search) {
                $q->where('title', 'like', "%{$search}%")
                  ->orWhere('author', 'like', "%{$search}%")
                  ->orWhere('narrator', 'like', "%{$search}%");
            });
        }

        if ($format) {
            $query->where('format', $format);
        }

        if ($status) {
            $query->where('status', $status);
        }

        $stories = $query->latest()->paginate(10)->withQueryString();

        return view('admin.stories.index', compact('stories', 'search', 'format', 'status'));
    }

    public function create()
    {
        $categories = Category::all();
        $genres = Genre::all();

        return view('admin.stories.create', compact('categories', 'genres'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'slug' => 'nullable|string|max:255|unique:stories,slug',
            'author' => 'required|string|max:255',
            'narrator' => 'nullable|string|max:255',
            'category_id' => 'required|exists:categories,id',
            'genres' => 'nullable|array',
            'genres.*' => 'exists:genres,id',
            'format' => 'required|in:text,audio,both',
            'status' => 'required|in:ongoing,completed',
            'cover_image' => 'nullable|string|max:1000',
            'description' => 'nullable|string',
            'is_featured' => 'nullable|boolean',
        ]);

        $validated['slug'] = $validated['slug'] ? Str::slug($validated['slug']) : Str::slug($validated['title']);
        $validated['is_featured'] = $request->boolean('is_featured');

        // Fallback default cover if empty
        if (empty($validated['cover_image'])) {
            $validated['cover_image'] = 'https://images.unsplash.com/photo-1518709268805-4e9042af9f23?w=600&auto=format&fit=crop&q=80';
        }

        $story = Story::create($validated);

        if (!empty($validated['genres'])) {
            $story->genres()->sync($validated['genres']);
        }

        return redirect()->route('admin.stories.index')->with('success', "Đã đăng truyện '{$story->title}' thành công!");
    }

    public function edit(Story $story)
    {
        $categories = Category::all();
        $genres = Genre::all();
        $storyGenreIds = $story->genres->pluck('id')->toArray();

        return view('admin.stories.edit', compact('story', 'categories', 'genres', 'storyGenreIds'));
    }

    public function update(Request $request, Story $story)
    {
        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'slug' => 'required|string|max:255|unique:stories,slug,' . $story->id,
            'author' => 'required|string|max:255',
            'narrator' => 'nullable|string|max:255',
            'category_id' => 'required|exists:categories,id',
            'genres' => 'nullable|array',
            'genres.*' => 'exists:genres,id',
            'format' => 'required|in:text,audio,both',
            'status' => 'required|in:ongoing,completed',
            'cover_image' => 'nullable|string|max:1000',
            'description' => 'nullable|string',
            'is_featured' => 'nullable|boolean',
        ]);

        $validated['is_featured'] = $request->boolean('is_featured');

        $story->update($validated);

        if (isset($validated['genres'])) {
            $story->genres()->sync($validated['genres']);
        }

        return redirect()->route('admin.stories.index')->with('success', "Cập nhật truyện '{$story->title}' thành công!");
    }

    public function destroy(Story $story)
    {
        $title = $story->title;
        $story->delete();

        return redirect()->route('admin.stories.index')->with('success', "Đã xóa truyện '{$title}'!");
    }
}
