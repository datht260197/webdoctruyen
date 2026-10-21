<?php

namespace App\Http\Controllers;

use App\Models\Chapter;
use App\Models\Story;
use Illuminate\Http\Request;

class ChapterController extends Controller
{
    /**
     * Text Reader Interface
     */
    public function show(string $storySlug, float $chapterNumber)
    {
        $story = Story::with(['category'])
            ->where('slug', $storySlug)
            ->firstOrFail();

        $chapter = Chapter::where('story_id', $story->id)
            ->where('chapter_number', $chapterNumber)
            ->firstOrFail();

        // Increment chapter view count
        $chapter->increment('view_count');
        $story->increment('view_count');

        // All chapters for quick modal navigation
        $allChapters = Chapter::where('story_id', $story->id)
            ->select('id', 'chapter_number', 'title', 'slug', 'type', 'audio_url', 'audio_duration')
            ->orderBy('chapter_number', 'asc')
            ->get();

        $previousChapter = $chapter->previous_chapter;
        $nextChapter = $chapter->next_chapter;

        return view('stories.reader', compact('story', 'chapter', 'allChapters', 'previousChapter', 'nextChapter'));
    }
}
