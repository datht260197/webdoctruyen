<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\GoogleDriveService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class GoogleDriveAdminController extends Controller
{
    protected GoogleDriveService $googleDriveService;

    public function __construct(GoogleDriveService $googleDriveService)
    {
        $this->googleDriveService = $googleDriveService;
    }

    /**
     * Upload an audio file to Google Drive via Google Drive API
     */
    public function upload(Request $request): JsonResponse
    {
        $request->validate([
            'audio_file' => 'required|file|max:204800', // max 200MB
            'title' => 'nullable|string|max:255',
        ]);

        $file = $request->file('audio_file');
        $customName = $request->input('title') ? ($request->input('title') . '.' . $file->getClientOriginalExtension()) : null;

        $result = $this->googleDriveService->uploadAudioFile($file, $customName);

        return response()->json($result);
    }

    /**
     * Status check of Google Drive API configuration
     */
    public function status(): JsonResponse
    {
        return response()->json([
            'is_configured' => $this->googleDriveService->isConfigured(),
            'has_access_token' => !empty($this->googleDriveService->getAccessToken()),
            'folder_id' => config('services.google_drive.folder_id'),
        ]);
    }
}
