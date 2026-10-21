@extends('layouts.admin')

@section('title', 'Quản Trị Telegram Bot & Tự Động Hóa - WebDocTruyen CMS')
@section('page_title', 'Telegram Bot Automation & Management')

@section('content')
<div class="space-y-6">

    <!-- Flash message -->
    @if(session('success'))
        <div class="p-4 rounded-2xl bg-emerald-500/10 border border-emerald-500/20 text-emerald-400 text-xs font-semibold flex items-center gap-2">
            <i data-lucide="check-circle" class="w-4 h-4"></i> {{ session('success') }}
        </div>
    @endif
    @if(session('error'))
        <div class="p-4 rounded-2xl bg-rose-500/10 border border-rose-500/20 text-rose-400 text-xs font-semibold flex items-center gap-2">
            <i data-lucide="alert-triangle" class="w-4 h-4"></i> {{ session('error') }}
        </div>
    @endif

    <!-- 1. Bot Connection & Controls Grid -->
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-5">
        
        <!-- Bot Status Card -->
        <div class="p-5 rounded-2xl bg-gray-900/60 border border-gray-800 space-y-4">
            <div class="flex items-center justify-between">
                <div class="flex items-center gap-3">
                    <div class="w-10 h-10 rounded-xl bg-sky-500/10 text-sky-400 flex items-center justify-center">
                        <i data-lucide="bot" class="w-5 h-5"></i>
                    </div>
                    <div>
                        <h4 class="text-sm font-bold text-white">Telegram Bot Status</h4>
                        <p class="text-[11px] text-gray-400">Trạng thái kết nối API</p>
                    </div>
                </div>
                @if($botConfig['has_token'])
                    <span class="px-2.5 py-1 rounded-full text-[10px] font-bold bg-emerald-500/10 text-emerald-400 border border-emerald-500/20 flex items-center gap-1.5">
                        <span class="w-1.5 h-1.5 rounded-full bg-emerald-400 animate-pulse"></span> SẴN SÀNG
                    </span>
                @else
                    <span class="px-2.5 py-1 rounded-full text-[10px] font-bold bg-amber-500/10 text-amber-400 border border-amber-500/20 flex items-center gap-1.5">
                        <span class="w-1.5 h-1.5 rounded-full bg-amber-400"></span> CHƯA CẤU HÌNH
                    </span>
                @endif
            </div>

            <div class="space-y-2 text-xs border-t border-gray-800/80 pt-3">
                <div class="flex justify-between items-center text-gray-400">
                    <span>Admin Chat ID:</span>
                    <span class="font-mono text-white">{{ $botConfig['admin_chat_id'] ?: 'Chưa đặt' }}</span>
                </div>
                <div class="flex justify-between items-center text-gray-400">
                    <span>Marketing Channel:</span>
                    <span class="font-mono text-white">{{ $botConfig['channel_id'] ?: 'Chưa đặt' }}</span>
                </div>
                <div class="flex justify-between items-center text-gray-400">
                    <span>Webhook Secret:</span>
                    <span class="font-mono text-cyan-400">{{ $botConfig['webhook_secret'] ? 'Đã kích hoạt' : 'Tắt' }}</span>
                </div>
                <div class="flex justify-between items-center text-gray-400">
                    <span>Tự động phát chương:</span>
                    <span class="font-medium {{ $botConfig['auto_publish'] ? 'text-emerald-400' : 'text-gray-500' }}">
                        {{ $botConfig['auto_publish'] ? 'BẬT' : 'TẮT' }}
                    </span>
                </div>
            </div>

            <!-- Set Webhook Button -->
            <form action="{{ route('admin.telegram.set_webhook') }}" method="POST">
                @csrf
                <button type="submit" class="w-full py-2.5 px-4 rounded-xl bg-sky-600/20 hover:bg-sky-600/30 border border-sky-500/30 text-sky-400 text-xs font-semibold flex items-center justify-center gap-2 transition-all">
                    <i data-lucide="link-2" class="w-3.5 h-3.5"></i> Đăng Ký Webhook Tự Động
                </button>
            </form>
        </div>

        <!-- Quick Test & Trigger Actions -->
        <div class="p-5 rounded-2xl bg-gray-900/60 border border-gray-800 space-y-4">
            <div class="flex items-center gap-3">
                <div class="w-10 h-10 rounded-xl bg-indigo-500/10 text-indigo-400 flex items-center justify-center">
                    <i data-lucide="send" class="w-5 h-5"></i>
                </div>
                <div>
                    <h4 class="text-sm font-bold text-white">Kiểm Tra Bắn Thông Báo</h4>
                    <p class="text-[11px] text-gray-400">Gửi test alert ngay lập tức</p>
                </div>
            </div>

            <form action="{{ route('admin.telegram.test_alert') }}" method="POST" class="space-y-3">
                @csrf
                <div>
                    <label class="block text-[11px] font-semibold text-gray-400 mb-1">Loại thông báo thử nghiệm:</label>
                    <select name="alert_type" class="w-full px-3 py-2 rounded-xl bg-gray-800/80 border border-gray-700 text-white text-xs focus:ring-1 focus:ring-cyan-500 outline-none">
                        <option value="system_error">🚨 Lỗi Hệ Thống (Server Exception)</option>
                        <option value="user_report">⚠️ Báo Cáo Sự Cố Độc Giả (Quick Report)</option>
                        <option value="financial">💰 Giao Dịch Nạp Xu / VIP</option>
                        <option value="security">🛡️ Cảnh Báo Leech / Scraping</option>
                        <option value="moderation">📝 Kiểm Duyệt Chương 2 Chiều</option>
                    </select>
                </div>

                <button type="submit" class="w-full py-2.5 px-4 rounded-xl bg-indigo-600 hover:bg-indigo-500 text-white text-xs font-semibold flex items-center justify-center gap-2 transition-all shadow-lg shadow-indigo-600/20">
                    <i data-lucide="bell-ring" class="w-3.5 h-3.5"></i> Bắn Thử Cảnh Báo (Test Alert)
                </button>
            </form>

            <form action="{{ route('admin.telegram.send_digest') }}" method="POST" class="pt-1">
                @csrf
                <button type="submit" class="w-full py-2.5 px-4 rounded-xl bg-pink-600/20 hover:bg-pink-600/30 border border-pink-500/30 text-pink-400 text-xs font-semibold flex items-center justify-center gap-2 transition-all">
                    <i data-lucide="sparkles" class="w-3.5 h-3.5"></i> Phát Điểm Tin Hot Hôm Nay (Channel)
                </button>
            </form>
        </div>

        <!-- 2-Way Commands Cheatsheet -->
        <div class="p-5 rounded-2xl bg-gray-900/60 border border-gray-800 space-y-3">
            <div class="flex items-center gap-3">
                <div class="w-10 h-10 rounded-xl bg-amber-500/10 text-amber-400 flex items-center justify-center">
                    <i data-lucide="terminal" class="w-5 h-5"></i>
                </div>
                <div>
                    <h4 class="text-sm font-bold text-white">Lệnh Quản Trị Trực Tiếp</h4>
                    <p class="text-[11px] text-gray-400">Gõ trực tiếp vào chat với Bot</p>
                </div>
            </div>

            <div class="space-y-2 text-xs text-gray-300">
                <div class="p-2 rounded-xl bg-gray-800/50 border border-gray-800">
                    <code class="text-cyan-400 font-bold">/stats</code> hoặc <code class="text-cyan-400 font-bold">/thongke</code>
                    <p class="text-[11px] text-gray-400 mt-0.5">Báo cáo doanh thu xu, người dùng mới và giờ nghe audio thời gian thực.</p>
                </div>
                <div class="p-2 rounded-xl bg-gray-800/50 border border-gray-800">
                    <code class="text-amber-400 font-bold">/reports</code>
                    <p class="text-[11px] text-gray-400 mt-0.5">Danh sách báo cáo lỗi âm thanh/chương kèm nút giải quyết 1 chạm.</p>
                </div>
                <div class="p-2 rounded-xl bg-gray-800/50 border border-gray-800">
                    <code class="text-emerald-400 font-bold">[Duyệt] / [Từ Chối]</code>
                    <p class="text-[11px] text-gray-400 mt-0.5">Nút bấm tương tác trên tin nhắn kiểm duyệt nội dung và khóa tài khoản.</p>
                </div>
            </div>
        </div>
    </div>

    <!-- 2. Activity Logs Table -->
    <div class="p-6 rounded-2xl bg-gray-900/60 border border-gray-800 space-y-4">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <div>
                <h3 class="text-base font-bold text-white flex items-center gap-2">
                    <i data-lucide="history" class="w-4 h-4 text-cyan-400"></i> Nhật Ký Hoạt Động & Kiểm Toán (Audit Logs)
                </h3>
                <p class="text-xs text-gray-400 mt-0.5">Ghi nhận toàn bộ lệnh điều khiển 2 chiều và thông báo phát sóng tự động.</p>
            </div>

            <!-- Stats badges -->
            <div class="flex items-center gap-2 text-xs">
                <span class="px-2.5 py-1 rounded-lg bg-gray-800 text-gray-300 border border-gray-700">
                    Tổng: <b>{{ number_format($stats['total_logs']) }}</b>
                </span>
                <span class="px-2.5 py-1 rounded-lg bg-emerald-500/10 text-emerald-400 border border-emerald-500/20">
                    Thành công: <b>{{ number_format($stats['success_count']) }}</b>
                </span>
                <span class="px-2.5 py-1 rounded-lg bg-rose-500/10 text-rose-400 border border-rose-500/20">
                    Lỗi: <b>{{ number_format($stats['failed_count']) }}</b>
                </span>
            </div>
        </div>

        <!-- Filter bar -->
        <form method="GET" class="flex flex-wrap items-center gap-3 pt-2 border-t border-gray-800">
            <select name="type" class="px-3 py-1.5 rounded-xl bg-gray-800 border border-gray-700 text-white text-xs">
                <option value="">Tất cả loại sự kiện</option>
                <option value="alert_system_error" {{ $type === 'alert_system_error' ? 'selected' : '' }}>Lỗi Hệ Thống</option>
                <option value="alert_user_report" {{ $type === 'alert_user_report' ? 'selected' : '' }}>Báo Cáo Sự Cố</option>
                <option value="broadcast_chapter" {{ $type === 'broadcast_chapter' ? 'selected' : '' }}>Phát Sóng Chương</option>
                <option value="broadcast_digest" {{ $type === 'broadcast_digest' ? 'selected' : '' }}>Điểm Tin Hot</option>
                <option value="command" {{ $type === 'command' ? 'selected' : '' }}>Lệnh Command (/stats, /help...)</option>
                <option value="callback_query" {{ $type === 'callback_query' ? 'selected' : '' }}>Nút Bấm Tương Tác</option>
            </select>

            <select name="status" class="px-3 py-1.5 rounded-xl bg-gray-800 border border-gray-700 text-white text-xs">
                <option value="">Tất cả trạng thái</option>
                <option value="success" {{ $status === 'success' ? 'selected' : '' }}>Thành công</option>
                <option value="failed" {{ $status === 'failed' ? 'selected' : '' }}>Thất bại</option>
            </select>

            <button type="submit" class="px-3 py-1.5 rounded-xl bg-gray-800 hover:bg-gray-700 text-gray-200 text-xs font-semibold">
                Lọc
            </button>
        </form>

        <!-- Table -->
        <div class="overflow-x-auto rounded-xl border border-gray-800">
            <table class="w-full text-left text-xs">
                <thead class="bg-gray-950/70 text-gray-400 font-bold uppercase text-[10px] tracking-wider border-b border-gray-800">
                    <tr>
                        <th class="py-3 px-4">Thời Gian</th>
                        <th class="py-3 px-4">Hướng</th>
                        <th class="py-3 px-4">Loại Sự Kiện</th>
                        <th class="py-3 px-4">Thao Tác / Lệnh</th>
                        <th class="py-3 px-4">Chat / Người Dùng</th>
                        <th class="py-3 px-4">Trạng Thái</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-800/60 font-mono">
                    @forelse($logs as $log)
                        <tr class="hover:bg-gray-800/30 transition-colors">
                            <td class="py-3 px-4 text-gray-400 whitespace-nowrap">
                                {{ $log->created_at->format('d/m/Y H:i:s') }}
                            </td>
                            <td class="py-3 px-4">
                                @if($log->direction === 'outgoing')
                                    <span class="px-2 py-0.5 rounded text-[10px] bg-cyan-500/10 text-cyan-400 border border-cyan-500/20">OUT</span>
                                @else
                                    <span class="px-2 py-0.5 rounded text-[10px] bg-purple-500/10 text-purple-400 border border-purple-500/20">IN</span>
                                @endif
                            </td>
                            <td class="py-3 px-4 font-sans font-semibold text-white">
                                {{ $log->type }}
                            </td>
                            <td class="py-3 px-4 text-gray-300">
                                {{ $log->action ?? 'sendMessage' }}
                            </td>
                            <td class="py-3 px-4 text-gray-400">
                                {{ $log->user_identifier ?? ($log->chat_id ?? '-') }}
                            </td>
                            <td class="py-3 px-4">
                                @if($log->status === 'success')
                                    <span class="px-2 py-0.5 rounded text-[10px] font-sans font-bold bg-emerald-500/10 text-emerald-400">SUCCESS</span>
                                @else
                                    <span class="px-2 py-0.5 rounded text-[10px] font-sans font-bold bg-rose-500/10 text-rose-400" title="{{ $log->error_message }}">FAILED</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="py-8 text-center text-gray-500 font-sans">
                                Chưa có nhật ký sự kiện Telegram nào được ghi lại.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="pt-2">
            {{ $logs->links() }}
        </div>
    </div>
</div>
@endsection
