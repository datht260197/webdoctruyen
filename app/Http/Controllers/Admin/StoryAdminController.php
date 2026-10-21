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
    protected \App\Services\GoogleDriveService $googleDriveService;

    public function __construct(\App\Services\GoogleDriveService $googleDriveService)
    {
        $this->googleDriveService = $googleDriveService;
    }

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
            // Optional initial audio chapter fields
            'audio_file' => 'nullable|file|max:204800',
            'audio_url' => 'nullable|string|max:1000',
            'google_drive_file_id' => 'nullable|string|max:100',
            'chapter_1_title' => 'nullable|string|max:255',
            'audio_duration' => 'nullable|integer',
        ]);

        $validated['slug'] = $validated['slug'] ? Str::slug($validated['slug']) : Str::slug($validated['title']);
        $validated['is_featured'] = $request->boolean('is_featured');

        // Fallback default cover if empty
        if (empty($validated['cover_image'])) {
            $validated['cover_image'] = 'https://images.unsplash.com/photo-1518709268805-4e9042af9f23?w=600&auto=format&fit=crop&q=80';
        }

        $storyData = collect($validated)->except(['audio_file', 'audio_url', 'google_drive_file_id', 'chapter_1_title', 'audio_duration'])->toArray();
        $story = Story::create($storyData);

        if (!empty($validated['genres'])) {
            $story->genres()->sync($validated['genres']);
        }

        // Check if an initial audio chapter was uploaded/provided
        $hasAudioFile = $request->hasFile('audio_file');
        $hasAudioUrl = !empty($validated['audio_url']);

        if ($hasAudioFile || $hasAudioUrl) {
            $chapterTitle = $validated['chapter_1_title'] ?: 'Chương 1: Mở Đầu';
            $audioUrl = $validated['audio_url'] ?? null;
            $driveFileId = $validated['google_drive_file_id'] ?? null;
            $audioBytes = null;

            if ($hasAudioFile) {
                $uploadRes = $this->googleDriveService->uploadAudioFile($request->file('audio_file'), $chapterTitle);
                if ($uploadRes['success']) {
                    $audioUrl = $uploadRes['direct_url'];
                    $driveFileId = $uploadRes['file_id'];
                    $audioBytes = $uploadRes['size'];
                }
            } elseif ($hasAudioUrl) {
                $extracted = \App\Services\GoogleDriveService::extractDriveId($audioUrl);
                if ($extracted) {
                    $driveFileId = $extracted;
                    $audioUrl = "https://docs.google.com/uc?export=download&id={$extracted}";
                }
            }

            if ($audioUrl || $driveFileId) {
                \App\Models\Chapter::create([
                    'story_id' => $story->id,
                    'chapter_number' => 1,
                    'title' => $chapterTitle,
                    'slug' => 'chuong-1',
                    'type' => $story->format === 'text' ? 'both' : $story->format,
                    'audio_url' => $audioUrl,
                    'google_drive_file_id' => $driveFileId,
                    'audio_size_bytes' => $audioBytes,
                    'audio_duration' => $validated['audio_duration'] ?? 0,
                    'text_content' => '<p>Chương mở đầu...</p>',
                ]);

                return redirect()->route('admin.stories.chapters.index', $story->id)
                    ->with('success', "Đã tạo bộ truyện '{$story->title}' và tải lên Audio Chương 1 thành công!");
            }
        }

        // If story format is audio and no chapter was attached, guide admin directly to chapter creation
        if ($story->format === 'audio' || $story->format === 'both') {
            return redirect()->route('admin.stories.chapters.create', $story->id)
                ->with('success', "Đã tạo truyện '{$story->title}' thành công! Bây giờ hãy tải lên file âm thanh (Google Drive) cho chương đầu tiên.");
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
