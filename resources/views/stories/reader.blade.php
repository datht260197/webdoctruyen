@extends('layouts.app')

@section('title', $chapter->title . ' - ' . $story->title . ' | Đọc Truyện Chữ')

@section('content')
<!-- Metadata tag for scroll tracker auto-sync & user watermark -->
<div id="reader-metadata" data-story-id="{{ $story->id }}" data-chapter-id="{{ $chapter->id }}" data-user-label="{{ auth()->check() ? auth()->user()->name . ' (ID:' . auth()->id() . ')' : 'BunAudio ' . request()->ip() }}" class="hidden"></div>

<!-- Top Scroll Reading Progress Indicator -->
<div class="fixed top-16 left-0 right-0 z-40 h-1 bg-gray-800">
    <div id="reading-progress-bar" class="h-full bg-cyan-500 transition-all duration-75" style="width: 0%"></div>
</div>

<!-- Reader Sticky Toolbar -->
<div class="sticky top-16 z-30 bg-gray-900/90 backdrop-blur-md border-b border-gray-800 px-4 py-2.5">
    <div class="max-w-4xl mx-auto flex items-center justify-between gap-2">
        <!-- Back link & Chapter info -->
        <div class="flex items-center gap-2 min-w-0">
            <a href="{{ route('stories.show', $story->slug) }}" class="p-1.5 rounded-lg text-gray-400 hover:text-white hover:bg-gray-800 transition-colors flex-shrink-0" title="Quay lại truyện">
                <i data-lucide="arrow-left" class="w-4 h-4"></i>
            </a>
            <div class="truncate">
                <h1 class="text-xs sm:text-sm font-bold text-white truncate">{{ $chapter->title }}</h1>
                <a href="{{ route('stories.show', $story->slug) }}" class="text-[11px] text-cyan-400 hover:underline truncate block">
                    {{ $story->title }}
                </a>
            </div>
        </div>

        <!-- Controls: TTS, Auto-scroll, Settings, Chapter Modal, Audio Quick-play -->
        <div class="flex items-center gap-1.5 sm:gap-2 flex-shrink-0">
            <!-- Smart Text-to-Speech (TTS) Voice Engine -->
            <button type="button" id="tts-toggle-btn" onclick="window.textReader.toggleTTS()" class="px-2.5 py-1 rounded-lg bg-gray-800 hover:bg-gray-700 text-gray-300 hover:text-white text-xs font-semibold flex items-center gap-1.5 transition-colors" title="Đọc giọng AI tự động">
                <i data-lucide="volume-2" class="w-3.5 h-3.5 text-pink-400"></i>
                <span class="hidden md:inline">Giọng AI</span>
            </button>

            <!-- Auto-Scroll Toggle -->
            <button type="button" id="auto-scroll-btn" onclick="window.textReader.toggleAutoScroll()" class="px-2.5 py-1 rounded-lg bg-gray-800 hover:bg-gray-700 text-gray-300 hover:text-white text-xs font-semibold flex items-center gap-1.5 transition-colors" title="Tự động cuộn trang">
                <i data-lucide="arrow-down" class="w-3.5 h-3.5 text-cyan-400"></i>
                <span class="hidden md:inline">Tự cuộn</span>
            </button>

            <!-- Audio button if available for this chapter -->
            @if($chapter->audio_url)
            <button type="button" onclick="window.playAudioChapter({{ $chapter->id }})" class="px-2.5 py-1 rounded-lg bg-pink-500/20 text-pink-400 hover:bg-pink-500 hover:text-white text-xs font-semibold flex items-center gap-1.5 transition-colors" title="Nghe Audio chương này">
                <i data-lucide="headphones" class="w-3.5 h-3.5"></i>
                <span class="hidden sm:inline">Nghe Audio</span>
            </button>
            @endif

            <!-- Chapter drawer modal trigger -->
            <button type="button" onclick="document.getElementById('chapter-drawer-modal').classList.remove('hidden')" class="p-2 rounded-lg bg-gray-800 text-gray-300 hover:text-white transition-colors" title="Danh sách chương">
                <i data-lucide="list" class="w-4 h-4"></i>
            </button>

            <!-- Quick Report (Telegram Admin Alert) -->
            <div x-data="{ 
                openReport: false, 
                type: 'audio_error', 
                desc: '', 
                sending: false, 
                sent: false, 
                error: '',
                submit() {
                    if (!this.desc.trim()) { this.error = 'Vui lòng nhập mô tả lỗi'; return; }
                    this.sending = true; this.error = '';
                    fetch('/api/reports', {
                        method: 'POST',
                        headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': '{{ csrf_token() }}' },
                        body: JSON.stringify({
                            story_id: {{ $story->id }},
                            chapter_id: {{ $chapter->id }},
                            report_type: this.type,
                            description: this.desc
                        })
                    })
                    .then(r => r.json())
                    .then(data => {
                        this.sending = false;
                        if (data.success) { this.sent = true; this.desc = ''; }
                        else { this.error = data.message || 'Lỗi gửi báo cáo'; }
                    })
                    .catch(() => { this.sending = false; this.error = 'Lỗi kết nối'; });
                }
            }">
                <button type="button" @click="openReport = true; sent = false; error = ''" class="p-2 rounded-lg bg-rose-500/10 text-rose-400 hover:bg-rose-500/20 transition-colors" title="Báo cáo lỗi (Gửi cảnh báo Telegram)">
                    <i data-lucide="flag" class="w-4 h-4"></i>
                </button>

                <!-- Modal -->
                <div x-show="openReport" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/80 backdrop-blur-md">
                    <div @click.outside="openReport = false" class="bg-gray-900 border border-gray-800 rounded-3xl p-6 max-w-md w-full shadow-2xl space-y-4 text-left">
                        <div class="flex items-center justify-between border-b border-gray-800 pb-3">
                            <h4 class="text-sm font-bold text-white flex items-center gap-2">
                                <i data-lucide="alert-circle" class="w-4 h-4 text-rose-400"></i> Báo Cáo Sự Cố Tới Ban Quản Trị
                            </h4>
                            <button type="button" @click="openReport = false" class="text-gray-400 hover:text-white">
                                <i data-lucide="x" class="w-4 h-4"></i>
                            </button>
                        </div>

                        <template x-if="sent">
                            <div class="p-4 rounded-2xl bg-emerald-500/10 border border-emerald-500/20 text-center space-y-2">
                                <i data-lucide="check-circle-2" class="w-8 h-8 text-emerald-400 mx-auto"></i>
                                <h5 class="text-sm font-bold text-white">Đã Gửi Cảnh Báo Telegram Thành Công!</h5>
                                <p class="text-xs text-gray-400">Báo cáo của bạn đã được chuyển thẳng tới nhóm quản trị viên để khắc phục ngay.</p>
                                <button type="button" @click="openReport = false" class="mt-2 px-4 py-2 rounded-xl bg-gray-800 text-white text-xs font-semibold hover:bg-gray-700">
                                    Đóng cửa sổ
                                </button>
                            </div>
                        </template>

                        <template x-if="!sent">
                            <div class="space-y-3 text-xs">
                                <div>
                                    <label class="block text-gray-400 mb-1 font-semibold">Loại sự cố:</label>
                                    <select x-model="type" class="w-full px-3 py-2 rounded-xl bg-gray-800 border border-gray-700 text-white outline-none focus:border-cyan-500">
                                        <option value="audio_error">🎧 Lỗi phát Audio / Gián đoạn âm thanh</option>
                                        <option value="typo">📝 Lỗi chính tả / Lộn thứ tự chương</option>
                                        <option value="missing_content">🚫 Thiếu nội dung chữ / Mất trang</option>
                                        <option value="copyright">⚖️ Vấn đề bản quyền</option>
                                        <option value="other">❓ Vấn đề khác</option>
                                    </select>
                                </div>

                                <div>
                                    <label class="block text-gray-400 mb-1 font-semibold">Mô tả chi tiết:</label>
                                    <textarea x-model="desc" rows="3" placeholder="Ví dụ: Audio ở phút 02:15 bị rè hoặc mất tiếng..." class="w-full px-3 py-2 rounded-xl bg-gray-800 border border-gray-700 text-white outline-none focus:border-cyan-500"></textarea>
                                </div>

                                <template x-if="error">
                                    <p class="text-rose-400 text-[11px]" x-text="error"></p>
                                </template>

                                <div class="flex items-center justify-end gap-2 pt-2">
                                    <button type="button" @click="openReport = false" class="px-4 py-2 rounded-xl bg-gray-800 text-gray-300 hover:text-white font-semibold">
                                        Hủy
                                    </button>
                                    <button type="button" @click="submit()" :disabled="sending" class="px-4 py-2 rounded-xl bg-rose-600 hover:bg-rose-500 text-white font-bold flex items-center gap-1.5 transition-all">
                                        <span x-show="!sending">Gửi Báo Cáo</span>
                                        <span x-show="sending">Đang gửi...</span>
                                    </button>
                                </div>
                            </div>
                        </template>
                    </div>
                </div>
            </div>

            <!-- Reader Settings dropdown -->
            <div class="relative" x-data="{ open: false }">
                <button type="button" @click="open = !open" class="p-2 rounded-lg bg-gray-800 text-gray-300 hover:text-cyan-400 transition-colors" title="Tùy chỉnh đọc">
                    <i data-lucide="settings-2" class="w-4 h-4"></i>
                </button>

                <!-- Settings Panel -->
                <div x-show="open" @click.outside="open = false" x-cloak class="absolute right-0 top-full mt-2 w-72 sm:w-80 bg-gray-900 border border-gray-700 rounded-2xl shadow-2xl p-4 space-y-4 text-xs z-50">
                    <div class="font-bold text-gray-200 border-b border-gray-800 pb-2">TÙY CHỈNH ĐỌC TRUYỆN</div>

                    <!-- Theme selection (Light / Sepia / Dark) -->
                    <div>
                        <label class="text-gray-400 block mb-1.5">Màu nền bảo vệ mắt:</label>
                        <div class="grid grid-cols-3 gap-2">
                            <button type="button" data-theme-btn="light" onclick="window.textReader.setTheme('light')" class="py-2 px-3 rounded-xl bg-[#fdfdfd] text-[#1f2937] font-semibold text-center border border-gray-300">
                                Sáng
                            </button>
                            <button type="button" data-theme-btn="sepia" onclick="window.textReader.setTheme('sepia')" class="py-2 px-3 rounded-xl bg-[#fbf0d9] text-[#45321f] font-semibold text-center border border-[#ebd9b8]">
                                Vàng ấm
                            </button>
                            <button type="button" data-theme-btn="dark" onclick="window.textReader.setTheme('dark')" class="py-2 px-3 rounded-xl bg-[#0f141c] text-gray-200 font-semibold text-center border border-gray-700">
                                Tối OLED
                            </button>
                        </div>
                    </div>

                    <!-- Font size controls -->
                    <div>
                        <div class="flex justify-between items-center mb-1.5">
                            <span class="text-gray-400">Cỡ chữ:</span>
                            <span id="reader-font-size-label" class="text-cyan-400 font-bold font-mono">18px</span>
                        </div>
                        <div class="flex items-center gap-2">
                            <button type="button" onclick="window.textReader.changeFontSize(-2)" class="flex-1 py-1.5 rounded-lg bg-gray-800 hover:bg-gray-700 text-white font-bold text-center">
                                A-
                            </button>
                            <button type="button" onclick="window.textReader.changeFontSize(2)" class="flex-1 py-1.5 rounded-lg bg-gray-800 hover:bg-gray-700 text-white font-bold text-center">
                                A+
                            </button>
                        </div>
                    </div>

                    <!-- Font family switcher -->
                    <div>
                        <label class="text-gray-400 block mb-1.5">Kiểu chữ:</label>
                        <div class="grid grid-cols-2 gap-2">
                            <button type="button" onclick="window.textReader.setFontFamily('font-reader-serif')" class="py-1.5 rounded-lg bg-gray-800 hover:bg-gray-700 text-white font-serif text-center">
                                Có chân (Serif)
                            </button>
                            <button type="button" onclick="window.textReader.setFontFamily('font-reader-sans')" class="py-1.5 rounded-lg bg-gray-800 hover:bg-gray-700 text-white font-sans text-center">
                                Không chân (Sans)
                            </button>
                        </div>
                    </div>

                    <!-- Fullscreen button -->
                    <button type="button" onclick="window.textReader.toggleFullscreen()" class="w-full py-2 rounded-xl bg-cyan-500/10 hover:bg-cyan-500/20 text-cyan-400 font-semibold text-center flex items-center justify-center gap-2">
                        <i data-lucide="maximize" class="w-4 h-4"></i> Toàn màn hình
                    </button>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Main Reader Reading Canvas adhering to theme variables -->
<div id="reader-container" data-reader-theme="dark" class="min-h-screen py-8 px-4 transition-colors duration-200" style="background-color: var(--reader-bg); color: var(--reader-text);">
    <article class="max-w-3xl mx-auto space-y-6">
        <!-- Chapter Header Title -->
        <header class="text-center space-y-2 pb-6 border-b" style="border-color: var(--reader-border);">
            <p class="text-xs uppercase tracking-widest font-semibold text-cyan-500">{{ $story->title }}</p>
            <h2 class="text-xl sm:text-2xl font-bold tracking-tight">{{ $chapter->title }}</h2>
            <div class="text-xs" style="color: var(--reader-muted);">
                <span>Cập nhật: {{ $chapter->created_at->format('d/m/Y') }}</span>
                <span class="mx-2">•</span>
                <span>Lượt xem: {{ number_format($chapter->view_count) }}</span>
            </div>
        </header>

        <!-- Chapter Formatted Content -->
        <div id="chapter-content" class="font-reader-serif leading-relaxed space-y-4 tracking-normal transition-all" style="font-size: 18px; line-height: 1.8;">
            {!! $chapter->text_content !!}
        </div>

        <!-- Bottom Chapter Navigation -->
        <nav class="pt-10 border-t flex items-center justify-between gap-3 text-xs sm:text-sm font-semibold" style="border-color: var(--reader-border);">
            @if($previousChapter)
            <a href="{{ route('chapters.show', [$story->slug, $previousChapter->chapter_number]) }}" class="px-4 py-2.5 rounded-xl bg-gray-800 text-gray-200 hover:bg-cyan-500 hover:text-black flex items-center gap-1.5 transition-colors">
                <i data-lucide="chevron-left" class="w-4 h-4"></i> Chương Trước
            </a>
            @else
            <button disabled class="px-4 py-2.5 rounded-xl bg-gray-800/40 text-gray-600 cursor-not-allowed">
                Chương Đầu
            </button>
            @endif

            <button type="button" onclick="document.getElementById('chapter-drawer-modal').classList.remove('hidden')" class="px-4 py-2.5 rounded-xl bg-gray-800 text-gray-200 hover:bg-gray-700 transition-colors">
                Mục Lục
            </button>

            @if($nextChapter)
            <a href="{{ route('chapters.show', [$story->slug, $nextChapter->chapter_number]) }}" class="px-4 py-2.5 rounded-xl bg-gradient-to-r from-cyan-500 to-indigo-600 hover:from-cyan-400 hover:to-indigo-500 text-white flex items-center gap-1.5 shadow-lg shadow-cyan-500/20 transition-all">
                Chương Sau <i data-lucide="chevron-right" class="w-4 h-4"></i>
            </a>
            @else
            <span class="px-4 py-2.5 rounded-xl bg-gray-800/40 text-gray-600">
                Đang chờ chương mới
            </span>
            @endif
        </nav>
    </article>
</div>

<!-- Modal / Drawer danh sách chương chọn nhanh -->
<div id="chapter-drawer-modal" class="fixed inset-0 z-50 bg-black/80 backdrop-blur-sm hidden flex items-center justify-center p-4">
    <div class="bg-gray-900 border border-gray-800 rounded-3xl max-w-lg w-full max-h-[80vh] flex flex-col overflow-hidden shadow-2xl">
        <div class="flex items-center justify-between p-4 border-b border-gray-800">
            <h3 class="text-sm font-bold text-white flex items-center gap-2">
                <i data-lucide="list" class="w-4 h-4 text-cyan-400"></i> Mục Lục Chương ({{ $allChapters->count() }})
            </h3>
            <button type="button" onclick="document.getElementById('chapter-drawer-modal').classList.add('hidden')" class="p-1 rounded-lg text-gray-400 hover:text-white">
                <i data-lucide="x" class="w-5 h-5"></i>
            </button>
        </div>

        <div class="overflow-y-auto p-4 space-y-1.5 flex-1">
            @foreach($allChapters as $item)
            <a href="{{ route('chapters.show', [$story->slug, $item->chapter_number]) }}" class="flex items-center justify-between p-2.5 rounded-xl text-xs transition-colors {{ $item->id === $chapter->id ? 'bg-cyan-500/20 text-cyan-400 font-bold border border-cyan-500/30' : 'text-gray-300 hover:bg-gray-800' }}">
                <span class="truncate">{{ $item->title }}</span>
                @if($item->audio_url)
                <i data-lucide="disc" class="w-3.5 h-3.5 text-pink-400 flex-shrink-0 ml-2"></i>
                @endif
            </a>
            @endforeach
        </div>
    </div>
</div>
@endsection
