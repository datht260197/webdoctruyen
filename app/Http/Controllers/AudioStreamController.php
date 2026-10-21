<?php

namespace App\Http\Controllers;

use App\Models\Chapter;
use GuzzleHttp\Client;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class AudioStreamController extends Controller
{
    /**
     * Extract Google Drive File ID from any shareable link format
     */
    public static function extractGoogleDriveId(?string $url): ?string
    {
        return \App\Services\GoogleDriveService::extractDriveId($url);
    }

    /**
     * Stream audio supporting HTTP Range requests (206 Partial Content) and Google Drive
     */
    public function stream(Request $request, Chapter $chapter)
    {
        /** @var \App\Http\Controllers\AudioProxyController $proxyController */
        $proxyController = app(\App\Http\Controllers\AudioProxyController::class);
        return $proxyController->stream($request, $chapter);
    }



    /**
     * Return chapter audio details in JSON for the global player
     */
    public function info(Chapter $chapter)
    {
        $chapter->load('story');

        return response()->json([
            'id' => $chapter->id,
            'title' => $chapter->title,
            'chapter_number' => $chapter->chapter_number,
            'story_id' => $chapter->story_id,
            'story_title' => $chapter->story->title,
            'story_slug' => $chapter->story->slug,
            'author' => $chapter->story->author,
            'narrator' => $chapter->story->narrator,
            'cover_image' => $chapter->story->cover_image,
            'audio_url' => $chapter->audio_url ? route('audio.stream', $chapter->id) : null,
            'duration' => $chapter->audio_duration,
        ]);
    }

    /**
     * Lưu bình luận gắn mốc thời gian (SoundCloud-style)
     */
    public function storeTimestampComment(Request $request)
    {
        $validated = $request->validate([
            'chapter_id' => 'required|exists:chapters,id',
            'timestamp_seconds' => 'required|integer|min:0',
            'comment_text' => 'required|string|max:1000',
        ]);

        $userId = \Illuminate\Support\Facades\Auth::id() ?? 1; // Default to user 1 for guests

        $comment = \Illuminate\Support\Facades\DB::table('audio_timestamp_comments')->insertGetId([
            'chapter_id' => $validated['chapter_id'],
            'user_id' => $userId,
            'timestamp_seconds' => $validated['timestamp_seconds'],
            'comment_text' => $validated['comment_text'],
            'likes_count' => 0,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return response()->json(['success' => true, 'comment_id' => $comment]);
    }

    /**
     * Lấy danh sách bình luận mốc thời gian của chương
     */
    public function getTimestampComments(Chapter $chapter)
    {
        $comments = \Illuminate\Support\Facades\DB::table('audio_timestamp_comments')
            ->join('users', 'audio_timestamp_comments.user_id', '=', 'users.id')
            ->where('audio_timestamp_comments.chapter_id', $chapter->id)
            ->select('audio_timestamp_comments.*', 'users.name as user_name')
            ->orderBy('timestamp_seconds', 'asc')
            ->get();

        return response()->json($comments);
    }
}
