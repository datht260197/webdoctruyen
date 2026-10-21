<?php

namespace App\Http\Controllers;

use App\Models\Bookmark;
use App\Models\ReadingHistory;
use App\Models\Story;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class UserInteractionController extends Controller
{
    /**
     * User Bookshelf (Bookmarks & History)
     */
    public function bookshelf(Request $request)
    {
        $userId = Auth::id();
        $sessionId = session()->getId();

        $bookmarks = [];
        if ($userId) {
            $bookmarks = Bookmark::with('story.category')
                ->where('user_id', $userId)
                ->latest()
                ->get();
        }

        $histories = ReadingHistory::with(['story', 'chapter'])
            ->when($userId, function ($q) use ($userId) {
                return $q->where('user_id', $userId);
            }, function ($q) use ($sessionId) {
                return $q->where('session_id', $sessionId);
            })
            ->latest('updated_at')
            ->take(20)
            ->get();

        return view('user.bookshelf', compact('bookmarks', 'histories'));
    }

    /**
     * Toggle Bookmark (Ajax / Form)
     */
    public function toggleBookmark(Request $request, Story $story)
    {
        if (!Auth::check()) {
            return response()->json(['success' => false, 'message' => 'Vui lòng đăng nhập để lưu truyện'], 401);
        }

        $bookmark = Bookmark::where('user_id', Auth::id())
            ->where('story_id', $story->id)
            ->first();

        if ($bookmark) {
            $bookmark->delete();
            $bookmarked = false;
        } else {
            Bookmark::create([
                'user_id' => Auth::id(),
                'story_id' => $story->id,
            ]);
            $bookmarked = true;
        }

        return response()->json([
            'success' => true,
            'bookmarked' => $bookmarked,
            'message' => $bookmarked ? 'Đã thêm vào tủ truyện' : 'Đã xóa khỏi tủ truyện',
        ]);
    }

    /**
     * Sync reading or audio listening progress
     */
    public function syncProgress(Request $request)
    {
        $validated = $request->validate([
            'story_id' => 'required|exists:stories,id',
            'chapter_id' => 'required|exists:chapters,id',
            'format' => 'required|in:text,audio',
            'progress_seconds' => 'nullable|integer',
            'scroll_percentage' => 'nullable|numeric',
        ]);

        $userId = Auth::id();
        $sessionId = session()->getId();

        $history = ReadingHistory::updateOrCreate(
            [
                'user_id' => $userId,
                'session_id' => $userId ? null : $sessionId,
                'story_id' => $validated['story_id'],
                'format' => $validated['format'],
            ],
            [
                'chapter_id' => $validated['chapter_id'],
                'progress_seconds' => $validated['progress_seconds'] ?? 0,
                'scroll_percentage' => $validated['scroll_percentage'] ?? 0,
            ]
        );

        return response()->json(['success' => true, 'history' => $history]);
    }

    /**
     * Submit Quick Report (Typo, Broken Audio, Missing Content) & Alert Telegram Admin
     */
    public function submitReport(Request $request)
    {
        $validated = $request->validate([
            'story_id' => 'required|exists:stories,id',
            'chapter_id' => 'nullable|exists:chapters,id',
            'report_type' => 'required|in:audio_error,typo,missing_content,copyright,other',
            'description' => 'required|string|max:1000',
        ]);

        $report = \App\Models\StoryReport::create([
            'user_id' => Auth::id(),
            'story_id' => $validated['story_id'],
            'chapter_id' => $validated['chapter_id'] ?? null,
            'report_type' => $validated['report_type'],
            'description' => $validated['description'],
            'status' => 'pending',
        ]);

        $story = \App\Models\Story::find($validated['story_id']);
        $chapter = !empty($validated['chapter_id']) ? \App\Models\Chapter::find($validated['chapter_id']) : null;
        $userName = Auth::check() ? Auth::user()->name : 'Khách vãng lai';

        $typeLabel = match ($validated['report_type']) {
            'audio_error' => '🎧 Lỗi Audio / Không phát được',
            'typo' => '📝 Lỗi chính tả / Lộn chương',
            'missing_content' => '🚫 Thiếu nội dung chữ',
            'copyright' => '⚖️ Bản quyền',
            default => '❓ Khác',
        };

        $baseUrl = rtrim(config('telegram.app_url', config('app.url', 'http://localhost:8000')), '/');
        $storyUrl = $chapter 
            ? "{$baseUrl}/truyen/{$story->slug}/chuong-{$chapter->chapter_number}"
            : "{$baseUrl}/truyen/{$story->slug}";

        // Dispatch Telegram alert asynchronously
        \App\Jobs\SendTelegramAlertJob::dispatch(
            alertType: 'user_report',
            title: "Sự cố #{$report->id}: {$typeLabel}",
            details: "📖 <b>Truyện:</b> " . htmlspecialchars($story->title) . ($chapter ? " (Chương {$chapter->chapter_number})" : '') . "\n" .
                     "👤 <b>Người báo cáo:</b> {$userName}\n" .
                     "💬 <b>Nội dung mô tả:</b> <i>" . htmlspecialchars($validated['description']) . "</i>",
            extra: [
                'Report_ID' => $report->id,
                'Type' => $validated['report_type'],
                'IP' => $request->ip(),
            ],
            inlineKeyboard: [
                [
                    ['text' => '✅ Đã Xử Lý Xong', 'callback_data' => "resolve_report:{$report->id}"],
                    ['text' => '🔍 Mở Chương Lỗi', 'url' => $storyUrl],
                ]
            ]
        );

        return response()->json([
            'success' => true,
            'message' => 'Cảm ơn bạn! Báo cáo sự cố đã được gửi trực tiếp đến ban quản trị.',
            'report_id' => $report->id,
        ]);
    }
}
