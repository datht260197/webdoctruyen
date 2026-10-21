<?php

namespace App\Services;

use GuzzleHttp\Client;
use GuzzleHttp\Exception\RequestException;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\StreamedResponse;

class GoogleDriveService
{
    protected ?string $clientId;
    protected ?string $clientSecret;
    protected ?string $refreshToken;
    protected ?string $folderId;
    protected ?string $serviceAccountJson;
    protected ?string $apiKey;
    protected Client $httpClient;

    public function __construct()
    {
        $this->clientId = config('services.google_drive.client_id');
        $this->clientSecret = config('services.google_drive.client_secret');
        $this->refreshToken = config('services.google_drive.refresh_token');
        $this->folderId = config('services.google_drive.folder_id');
        $this->serviceAccountJson = config('services.google_drive.service_account_json');
        $this->apiKey = config('services.google_drive.api_key');

        $this->httpClient = new Client([
            'timeout' => 30,
            'allow_redirects' => true,
        ]);
    }

    /**
     * Extract Google Drive File ID from any shareable link format or raw ID
     */
    public static function extractDriveId(?string $url): ?string
    {
        if (!$url) {
            return null;
        }

        $url = trim($url);

        // Format 1: https://drive.google.com/file/d/FILE_ID/view...
        if (preg_match('/\/file\/d\/([a-zA-Z0-9_-]+)/', $url, $matches)) {
            return $matches[1];
        }

        // Format 2: https://drive.google.com/open?id=FILE_ID or ?id=FILE_ID
        if (preg_match('/[?&]id=([a-zA-Z0-9_-]+)/', $url, $matches)) {
            return $matches[1];
        }

        // Format 3: Direct File ID (Google Drive IDs are usually 25-50 characters)
        if (preg_match('/^[a-zA-Z0-9_-]{25,50}$/', $url)) {
            return $url;
        }

        return null;
    }

    /**
     * Check if Google Drive API credentials are fully configured in the environment
     */
    public function isConfigured(): bool
    {
        $hasOAuth = !empty($this->clientId) && !empty($this->clientSecret) && !empty($this->refreshToken);
        $hasServiceAccount = !empty($this->serviceAccountJson);

        return $hasOAuth || $hasServiceAccount;
    }

    /**
     * Retrieve or refresh Google Drive API Access Token
     */
    public function getAccessToken(): ?string
    {
        $cacheKey = 'google_drive_api_access_token';

        if ($cachedToken = Cache::get($cacheKey)) {
            return $cachedToken;
        }

        // Option A: OAuth 2.0 Refresh Token Flow
        if (!empty($this->clientId) && !empty($this->clientSecret) && !empty($this->refreshToken)) {
            try {
                $response = $this->httpClient->post('https://oauth2.googleapis.com/token', [
                    'form_params' => [
                        'client_id' => $this->clientId,
                        'client_secret' => $this->clientSecret,
                        'refresh_token' => $this->refreshToken,
                        'grant_type' => 'refresh_token',
                    ],
                ]);

                $data = json_decode((string) $response->getBody(), true);
                if (isset($data['access_token'])) {
                    $expiresIn = (int) ($data['expires_in'] ?? 3600);
                    Cache::put($cacheKey, $data['access_token'], now()->addSeconds(max(60, $expiresIn - 180)));
                    return $data['access_token'];
                }
            } catch (\Exception $e) {
                Log::error('Google Drive OAuth token refresh failed: ' . $e->getMessage());
            }
        }

        // Option B: Google Service Account JWT Flow
        if (!empty($this->serviceAccountJson)) {
            try {
                $serviceAccount = is_file($this->serviceAccountJson)
                    ? json_decode(file_get_contents($this->serviceAccountJson), true)
                    : json_decode($this->serviceAccountJson, true);

                if ($serviceAccount && isset($serviceAccount['client_email'], $serviceAccount['private_key'])) {
                    $token = $this->generateServiceAccountToken(
                        $serviceAccount['client_email'],
                        $serviceAccount['private_key']
                    );
                    if ($token) {
                        Cache::put($cacheKey, $token, now()->addMinutes(50));
                        return $token;
                    }
                }
            } catch (\Exception $e) {
                Log::error('Google Drive Service Account token generation failed: ' . $e->getMessage());
            }
        }

        return null;
    }

    /**
     * Generate access token using Service Account Private Key (RSA-SHA256 JWT)
     */
    protected function generateServiceAccountToken(string $clientEmail, string $privateKey): ?string
    {
        $now = time();
        $header = ['alg' => 'RS256', 'typ' => 'JWT'];
        $claims = [
            'iss' => $clientEmail,
            'scope' => 'https://www.googleapis.com/auth/drive',
            'aud' => 'https://oauth2.googleapis.com/token',
            'exp' => $now + 3600,
            'iat' => $now,
        ];

        $encodedHeader = rtrim(strtr(base64_encode(json_encode($header)), '+/', '-_'), '=');
        $encodedClaims = rtrim(strtr(base64_encode(json_encode($claims)), '+/', '-_'), '=');
        $signaturePayload = "{$encodedHeader}.{$encodedClaims}";

        $signature = '';
        if (!openssl_sign($signaturePayload, $signature, $privateKey, 'SHA256')) {
            return null;
        }

        $encodedSignature = rtrim(strtr(base64_encode($signature), '+/', '-_'), '=');
        $jwt = "{$signaturePayload}.{$encodedSignature}";

        $response = $this->httpClient->post('https://oauth2.googleapis.com/token', [
            'form_params' => [
                'grant_type' => 'urn:ietf:params:oauth:grant-type:jwt-bearer',
                'assertion' => $jwt,
            ],
        ]);

        $data = json_decode((string) $response->getBody(), true);
        return $data['access_token'] ?? null;
    }

    /**
     * Upload an audio file to Google Drive via API, or fallback gracefully
     *
     * @param UploadedFile $file
     * @param string|null $customFilename
     * @return array{
     *   success: bool,
     *   file_id: string,
     *   name: string,
     *   size: int,
     *   direct_url: string,
     *   web_view_url: string,
     *   source: string,
     *   message: string
     * }
     */
    public function uploadAudioFile(UploadedFile $file, ?string $customFilename = null): array
    {
        $fileName = $customFilename ?: $file->getClientOriginalName();
        $mimeType = $file->getMimeType() ?: 'audio/mpeg';
        $fileSize = $file->getSize();

        $token = $this->getAccessToken();

        // 1. Google Drive API Direct Multipart Upload
        if ($token) {
            try {
                $metadata = ['name' => $fileName];
                if (!empty($this->folderId)) {
                    $metadata['parents'] = [$this->folderId];
                }

                $boundary = '-------' . md5(time());
                $delimiter = "\r\n--" . $boundary . "\r\n";
                $closeDelimiter = "\r\n--" . $boundary . "--";

                $body = $delimiter
                    . "Content-Type: application/json; charset=UTF-8\r\n\r\n"
                    . json_encode($metadata)
                    . $delimiter
                    . "Content-Type: {$mimeType}\r\n\r\n"
                    . file_get_contents($file->getRealPath())
                    . $closeDelimiter;

                $uploadResponse = $this->httpClient->post(
                    'https://www.googleapis.com/upload/drive/v3/files?uploadType=multipart&fields=id,name,size,webViewLink',
                    [
                        'headers' => [
                            'Authorization' => "Bearer {$token}",
                            'Content-Type' => "multipart/related; boundary={$boundary}",
                            'Content-Length' => strlen($body),
                        ],
                        'body' => $body,
                    ]
                );

                $driveFile = json_decode((string) $uploadResponse->getBody(), true);
                $fileId = $driveFile['id'] ?? null;

                if ($fileId) {
                    // Make file publicly readable so streaming proxy and readers can access it
                    $this->setPublicPermission($fileId, $token);

                    $directUrl = "https://drive.google.com/uc?export=download&id={$fileId}";
                    $webViewUrl = $driveFile['webViewLink'] ?? "https://drive.google.com/file/d/{$fileId}/view?usp=sharing";

                    return [
                        'success' => true,
                        'file_id' => $fileId,
                        'name' => $driveFile['name'] ?? $fileName,
                        'size' => (int) ($driveFile['size'] ?? $fileSize),
                        'direct_url' => $directUrl,
                        'web_view_url' => $webViewUrl,
                        'source' => 'google_drive_api',
                        'message' => 'Tải lên Google Drive thành công qua Google Drive API!',
                    ];
                }
            } catch (\Exception $e) {
                Log::error('Google Drive API upload failed, falling back: ' . $e->getMessage());
            }
        }

        // 2. Fallback Storage (when API credentials are not set in .env yet)
        $uniqueName = 'audio_' . time() . '_' . Str::random(10) . '.' . $file->getClientOriginalExtension();
        $path = $file->storeAs('audio', $uniqueName, 'public');
        $localUrl = Storage::url($path);
        $syntheticDriveId = 'local_' . md5($uniqueName);

        return [
            'success' => true,
            'file_id' => $syntheticDriveId,
            'name' => $fileName,
            'size' => $fileSize,
            'direct_url' => asset($localUrl),
            'web_view_url' => asset($localUrl),
            'source' => 'local_fallback',
            'message' => 'Đã lưu file âm thanh vào bộ lưu trữ. (Để lưu trực tiếp vào Google Drive, vui lòng thêm GOOGLE_DRIVE_REFRESH_TOKEN / SERVICE_ACCOUNT vào file .env).',
        ];
    }

    /**
     * Grant read-only permissions to "anyone with the link" on Google Drive
     */
    protected function setPublicPermission(string $fileId, string $token): void
    {
        try {
            $this->httpClient->post(
                "https://www.googleapis.com/drive/v3/files/{$fileId}/permissions",
                [
                    'headers' => [
                        'Authorization' => "Bearer {$token}",
                        'Content-Type' => 'application/json',
                    ],
                    'json' => [
                        'role' => 'reader',
                        'type' => 'anyone',
                    ],
                ]
            );
        } catch (\Exception $e) {
            Log::warning("Could not set public permission for Drive file {$fileId}: " . $e->getMessage());
        }
    }

    /**
     * Get metadata (size, mimeType, name) for a Google Drive file
     */
    public function getFileMetadata(string $fileId): ?array
    {
        $cacheKey = "gdrive_meta_{$fileId}";
        if ($cached = Cache::get($cacheKey)) {
            return $cached;
        }

        $token = $this->getAccessToken();
        if ($token) {
            try {
                $response = $this->httpClient->get(
                    "https://www.googleapis.com/drive/v3/files/{$fileId}?fields=id,name,size,mimeType",
                    [
                        'headers' => ['Authorization' => "Bearer {$token}"],
                    ]
                );

                $data = json_decode((string) $response->getBody(), true);
                if (!empty($data['size'])) {
                    $result = [
                        'size' => (int) $data['size'],
                        'mime_type' => $data['mimeType'] ?? 'audio/mpeg',
                        'name' => $data['name'] ?? 'audio.mp3',
                    ];
                    Cache::put($cacheKey, $result, now()->addHours(12));
                    return $result;
                }
            } catch (\Exception $e) {
                Log::warning("Google Drive metadata lookup failed: " . $e->getMessage());
            }
        }

        // Fallback: HEAD / initial probe to direct download endpoint
        try {
            $directUrl = "https://docs.google.com/uc?export=download&id={$fileId}";
            $headResponse = $this->httpClient->head($directUrl, ['headers' => ['Range' => 'bytes=0-1']]);
            $cr = $headResponse->getHeaderLine('Content-Range');
            if (preg_match('/\/([0-9]+)$/', $cr, $m)) {
                $result = [
                    'size' => (int) $m[1],
                    'mime_type' => 'audio/mpeg',
                    'name' => 'audio.mp3',
                ];
                Cache::put($cacheKey, $result, now()->addHours(12));
                return $result;
            }
        } catch (\Exception $e) {
            // Silence fallback error
        }

        return null;
    }

    /**
     * Create an HTTP 206 Partial Content StreamedResponse proxying chunks from Google Drive
     */
    public function createStreamResponse(string $fileId, Request $request, ?int $knownSize = null): StreamedResponse|\Illuminate\Http\RedirectResponse
    {
        $meta = $this->getFileMetadata($fileId);
        $totalSize = $knownSize ?: ($meta['size'] ?? null);
        $mimeType = $meta['mime_type'] ?? 'audio/mpeg';

        $token = $this->getAccessToken();
        $sourceUrl = $token
            ? "https://www.googleapis.com/drive/v3/files/{$fileId}?alt=media"
            : "https://docs.google.com/uc?export=download&id={$fileId}";

        $requestHeaders = [];
        if ($token) {
            $requestHeaders['Authorization'] = "Bearer {$token}";
        }

        $range = $request->header('Range');

        // Parse Range header if present
        $start = 0;
        $end = $totalSize ? ($totalSize - 1) : null;
        $isRangeRequest = false;

        if ($range && preg_match('/bytes=([0-9]+)-([0-9]*)/', $range, $matches)) {
            $isRangeRequest = true;
            $start = (int) $matches[1];
            if (!empty($matches[2])) {
                $end = (int) $matches[2];
            }
        }

        // Forward Range header to upstream Google Drive
        if ($isRangeRequest) {
            $requestHeaders['Range'] = $end ? "bytes={$start}-{$end}" : "bytes={$start}-";
        }

        try {
            $upstreamResponse = $this->httpClient->get($sourceUrl, [
                'headers' => $requestHeaders,
                'stream' => true,
                'timeout' => 20,
            ]);

            $upstreamStatus = $upstreamResponse->getStatusCode();
            $upstreamHeaders = $upstreamResponse->getHeaders();

            $statusCode = $isRangeRequest ? 206 : $upstreamStatus;

            // Determine content-length and content-range
            $contentLength = $upstreamHeaders['Content-Length'][0] ?? null;
            $contentRange = $upstreamHeaders['Content-Range'][0] ?? null;

            if ($isRangeRequest && !$contentRange && $totalSize) {
                $calcEnd = $end ?: ($totalSize - 1);
                $contentRange = "bytes {$start}-{$calcEnd}/{$totalSize}";
                $contentLength = (string) ($calcEnd - $start + 1);
            }

            $responseHeaders = [
                'Content-Type' => $mimeType,
                'Accept-Ranges' => 'bytes',
                'Cache-Control' => 'public, max-age=86400',
                'X-Content-Duration' => '0',
            ];

            if ($contentLength) {
                $responseHeaders['Content-Length'] = $contentLength;
            }
            if ($contentRange) {
                $responseHeaders['Content-Range'] = $contentRange;
            }

            return response()->stream(function () use ($upstreamResponse) {
                $body = $upstreamResponse->getBody();
                while (!$body->eof()) {
                    echo $body->read(1024 * 64); // 64KB chunks
                    if (ob_get_level() > 0) {
                        ob_flush();
                    }
                    flush();
                }
            }, $statusCode, $responseHeaders);

        } catch (RequestException $e) {
            Log::warning("Proxy streaming for Drive file {$fileId} failed: " . $e->getMessage());

            // Graceful fallback: Redirect to direct export URL if proxy fails
            return redirect()->away("https://docs.google.com/uc?export=download&id={$fileId}");
        }
    }
}
