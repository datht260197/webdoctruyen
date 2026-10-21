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
        if (!$url) return null;

        // Pattern 1: https://drive.google.com/file/d/FILE_ID/view...
        if (preg_match('/\/file\/d\/([a-zA-Z0-9_-]+)/', $url, $matches)) {
            return $matches[1];
        }

        // Pattern 2: https://drive.google.com/open?id=FILE_ID or ?id=FILE_ID
        if (preg_match('/[?&]id=([a-zA-Z0-9_-]+)/', $url, $matches)) {
            return $matches[1];
        }

        // Pattern 3: Direct File ID
        if (preg_match('/^[a-zA-Z0-9_-]{25,50}$/', trim($url))) {
            return trim($url);
        }

        return null;
    }

    /**
     * Stream audio supporting HTTP Range requests (206 Partial Content) and Google Drive
     */
    public function stream(Request $request, Chapter $chapter)
    {
        if (!$chapter->audio_url) {
            abort(404, 'Audio not found for this chapter');
        }

        // Increment audio view count
        $chapter->increment('view_count');
        $chapter->story->increment('view_count');

        $audioUrl = $chapter->audio_url;

        // 1. Google Drive Audio Streaming Handler
        $driveId = self::extractGoogleDriveId($audioUrl);
        if ($driveId) {
            $directDriveUrl = "https://docs.google.com/uc?export=download&id={$driveId}";

            // If range request header is passed, proxy through Guzzle with byte ranges
            $range = $request->header('Range');
            if ($range) {
                try {
                    $client = new Client([
                        'allow_redirects' => true,
                        'timeout' => 15,
                    ]);

                    $guzzleResponse = $client->request('GET', $directDriveUrl, [
                        'headers' => ['Range' => $range],
                        'stream' => true,
                    ]);

                    $status = $guzzleResponse->getStatusCode();
                    $headers = [
                        'Content-Type' => 'audio/mpeg',
                        'Accept-Ranges' => 'bytes',
                    ];

                    if ($cr = $guzzleResponse->getHeaderLine('Content-Range')) {
                        $headers['Content-Range'] = $cr;
                    }
                    if ($cl = $guzzleResponse->getHeaderLine('Content-Length')) {
                        $headers['Content-Length'] = $cl;
                    }

                    return response()->stream(function () use ($guzzleResponse) {
                        $body = $guzzleResponse->getBody();
                        while (!$body->eof()) {
                            echo $body->read(1024 * 64);
                            flush();
                        }
                    }, $status, $headers);
                } catch (\Exception $e) {
                    // Fallback to direct redirect if proxying fails
                    return redirect()->away($directDriveUrl);
                }
            }

            return redirect()->away($directDriveUrl);
        }

        // 2. Standard External Link (CDN, Cloudflare R2, S3)
        if (str_starts_with($audioUrl, 'http://') || str_starts_with($audioUrl, 'https://')) {
            return redirect()->away($audioUrl);
        }

        // 3. Local storage file
        $filePath = storage_path('app/public/' . $audioUrl);
        if (!file_exists($filePath)) {
            abort(404, 'File does not exist on storage');
        }

        $response = new BinaryFileResponse($filePath);
        $response->headers->set('Content-Type', 'audio/mpeg');
        $response->setAutoEtag();

        return $response;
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
