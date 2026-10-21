<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Chapter;
use App\Models\Story;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class ChapterAdminController extends Controller
{
    public function index(Story $story)
    {
        $chapters = $story->chapters()->paginate(15);

        return view('admin.chapters.index', compact('story', 'chapters'));
    }

    public function create(Story $story)
    {
        // Suggest next chapter number
        $latestChapter = $story->chapters()->orderBy('chapter_number', 'desc')->first();
        $suggestedNumber = $latestChapter ? ($latestChapter->chapter_number + 1) : 1;

        return view('admin.chapters.create', compact('story', 'suggestedNumber'));
    }

    public function store(Request $request, Story $story)
    {
        $validated = $request->validate([
            'chapter_number' => 'required|numeric',
            'title' => 'required|string|max:255',
            'slug' => 'nullable|string|max:255',
            'type' => 'required|in:text,audio,both',
            'text_content' => 'nullable|string',
            'audio_url' => 'nullable|string|max:1000',
            'audio_duration' => 'nullable|integer',
        ]);

        $validated['slug'] = $validated['slug'] ? Str::slug($validated['slug']) : "chuong-{$validated['chapter_number']}";
        $validated['story_id'] = $story->id;
        $validated['audio_duration'] = $validated['audio_duration'] ?? 0;

        $chapter = Chapter::create($validated);

        // Auto-broadcast new chapter to Telegram Public Channel asynchronously
        if (config('telegram.auto_publish_chapter', true)) {
            \App\Jobs\PublishChapterToTelegramJob::dispatch($chapter->id);
        }

        return redirect()->route('admin.stories.chapters.index', $story->id)->with('success', "Đã thêm '{$chapter->title}' thành công và lập lịch phát sóng Telegram!");
    }

    public function edit(Story $story, Chapter $chapter)
    {
        return view('admin.chapters.edit', compact('story', 'chapter'));
    }

    public function update(Request $request, Story $story, Chapter $chapter)
    {
        $validated = $request->validate([
            'chapter_number' => 'required|numeric',
            'title' => 'required|string|max:255',
            'slug' => 'required|string|max:255',
            'type' => 'required|in:text,audio,both',
            'text_content' => 'nullable|string',
            'audio_url' => 'nullable|string|max:1000',
            'audio_duration' => 'nullable|integer',
        ]);

        $validated['audio_duration'] = $validated['audio_duration'] ?? 0;

        $chapter->update($validated);

        return redirect()->route('admin.stories.chapters.index', $story->id)->with('success', "Cập nhật '{$chapter->title}' thành công!");
    }

    public function destroy(Story $story, Chapter $chapter)
    {
        $title = $chapter->title;
        $chapter->delete();

        return redirect()->route('admin.stories.chapters.index', $story->id)->with('success', "Đã xóa '{$title}'!");
    }
}
