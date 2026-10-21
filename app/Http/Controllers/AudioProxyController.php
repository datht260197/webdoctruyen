<?php

namespace App\Http\Controllers;

use App\Models\Chapter;
use App\Services\GoogleDriveService;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class AudioProxyController extends Controller
{
    protected GoogleDriveService $googleDriveService;

    public function __construct(GoogleDriveService $googleDriveService)
    {
        $this->googleDriveService = $googleDriveService;
    }

    /**
     * Proxy audio streaming with full HTTP 206 Partial Content (HTTP Range requests)
     * Supports Google Drive files, local audio storage, and external URLs.
     */
    public function stream(Request $request, Chapter $chapter)
    {
        if (!$chapter->audio_url && !$chapter->google_drive_file_id) {
            abort(404, 'Audio không tồn tại cho chương này');
        }

        // Increment chapter & story view count
        $chapter->increment('view_count');
        $chapter->story->increment('view_count');

        // 1. Check for Google Drive File ID
        $driveId = $chapter->google_drive_file_id;
        if (!$driveId) {
            $driveId = GoogleDriveService::extractDriveId($chapter->audio_url);
        }

        if ($driveId && !str_starts_with($driveId, 'local_')) {
            return $this->googleDriveService->createStreamResponse(
                $driveId,
                $request,
                $chapter->audio_size_bytes
            );
        }

        // 2. Check for local storage file
        $audioUrl = $chapter->audio_url;
        $localRelative = str_replace(asset('storage/'), '', $audioUrl);
        $localRelative = ltrim(str_replace('/storage/', '', $localRelative), '/');

        if (\Illuminate\Support\Facades\Storage::disk('public')->exists($localRelative)) {
            $storagePath = \Illuminate\Support\Facades\Storage::disk('public')->path($localRelative);
            $response = new BinaryFileResponse($storagePath);
            $response->headers->set('Content-Type', 'audio/mpeg');
            $response->headers->set('Accept-Ranges', 'bytes');
            $response->setAutoEtag();

            return $response;
        }

        $fallbackPath = storage_path('app/public/' . $localRelative);
        if (file_exists($fallbackPath)) {
            $response = new BinaryFileResponse($fallbackPath);
            $response->headers->set('Content-Type', 'audio/mpeg');
            $response->headers->set('Accept-Ranges', 'bytes');
            $response->setAutoEtag();

            return $response;
        }

        // 3. Fallback for external URLs (CDN / Cloudflare R2 / S3)
        if (str_starts_with($audioUrl, 'http://') || str_starts_with($audioUrl, 'https://')) {
            return redirect()->away($audioUrl);
        }

        abort(404, 'File audio không tìm thấy trên hệ thống');
    }
}
