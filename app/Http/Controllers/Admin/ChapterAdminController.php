<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Chapter;
use App\Models\Story;
use App\Services\GoogleDriveService;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class ChapterAdminController extends Controller
{
    protected GoogleDriveService $googleDriveService;

    public function __construct(GoogleDriveService $googleDriveService)
    {
        $this->googleDriveService = $googleDriveService;
    }

    public function index(Story $story)
    {
        $chapters = $story->chapters()->orderBy('chapter_number', 'asc')->paginate(15);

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
            'google_drive_file_id' => 'nullable|string|max:100',
            'audio_duration' => 'nullable|integer',
            'audio_file' => 'nullable|file|max:204800',
        ]);

        $validated['slug'] = !empty($validated['slug']) ? Str::slug($validated['slug']) : "chuong-{$validated['chapter_number']}";
        $validated['story_id'] = $story->id;
        $validated['audio_duration'] = $validated['audio_duration'] ?? 0;

        // Handle direct file upload via Google Drive API
        if ($request->hasFile('audio_file')) {
            $uploadResult = $this->googleDriveService->uploadAudioFile($request->file('audio_file'), $validated['title']);
            if ($uploadResult['success']) {
                $validated['audio_url'] = $uploadResult['direct_url'];
                $validated['google_drive_file_id'] = $uploadResult['file_id'];
                $validated['audio_size_bytes'] = $uploadResult['size'];
            }
        } elseif (!empty($validated['audio_url'])) {
            $extractedId = GoogleDriveService::extractDriveId($validated['audio_url']);
            if ($extractedId) {
                $validated['google_drive_file_id'] = $extractedId;
                // Normalize URL to direct export stream link
                $validated['audio_url'] = "https://docs.google.com/uc?export=download&id={$extractedId}";
            }
        }

        unset($validated['audio_file']);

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
            'slug' => 'nullable|string|max:255',
            'type' => 'required|in:text,audio,both',
            'text_content' => 'nullable|string',
            'audio_url' => 'nullable|string|max:1000',
            'google_drive_file_id' => 'nullable|string|max:100',
            'audio_duration' => 'nullable|integer',
            'audio_file' => 'nullable|file|max:204800',
        ]);

        $validated['slug'] = !empty($validated['slug']) ? Str::slug($validated['slug']) : ($chapter->slug ?: "chuong-{$validated['chapter_number']}");
        $validated['audio_duration'] = $validated['audio_duration'] ?? 0;

        // Handle direct file upload via Google Drive API
        if ($request->hasFile('audio_file')) {
            $uploadResult = $this->googleDriveService->uploadAudioFile($request->file('audio_file'), $validated['title']);
            if ($uploadResult['success']) {
                $validated['audio_url'] = $uploadResult['direct_url'];
                $validated['google_drive_file_id'] = $uploadResult['file_id'];
                $validated['audio_size_bytes'] = $uploadResult['size'];
            }
        } elseif (!empty($validated['audio_url'])) {
            $extractedId = GoogleDriveService::extractDriveId($validated['audio_url']);
            if ($extractedId) {
                $validated['google_drive_file_id'] = $extractedId;
                $validated['audio_url'] = "https://drive.google.com/uc?export=download&id={$extractedId}";
            }
        }

        unset($validated['audio_file']);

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
