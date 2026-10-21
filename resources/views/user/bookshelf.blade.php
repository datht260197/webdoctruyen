@extends('layouts.app')

@section('title', 'Tủ Truyện Cá Nhân & Lịch Sử Đọc / Nghe - BunAudio')

@section('content')
<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8 space-y-6" x-data="{ tab: 'history' }">

    <!-- Header -->
    <div class="flex items-center justify-between border-b border-gray-800 pb-5">
        <div>
            <h1 class="text-2xl font-extrabold text-white tracking-tight flex items-center gap-2">
                <i data-lucide="bookmark" class="w-6 h-6 text-cyan-400"></i> Tủ Truyện Của Bạn
            </h1>
            <p class="text-xs text-gray-400 mt-1">Quản lý truyện yêu thích và tiếp tục các chương bạn đang nghe hoặc đọc dở</p>
        </div>

        <!-- Navigation Tabs -->
        <div class="flex items-center gap-2 bg-gray-900 p-1 rounded-xl border border-gray-800">
            <button type="button" @click="tab = 'history'" :class="tab === 'history' ? 'bg-cyan-500 text-black font-bold' : 'text-gray-400 hover:text-white'" class="px-3.5 py-1.5 rounded-lg text-xs transition-all">
                Lịch Sử ({{ $histories->count() }})
            </button>
            <button type="button" @click="tab = 'bookmarks'" :class="tab === 'bookmarks' ? 'bg-cyan-500 text-black font-bold' : 'text-gray-400 hover:text-white'" class="px-3.5 py-1.5 rounded-lg text-xs transition-all">
                Đang Theo Dõi ({{ count($bookmarks) }})
            </button>
        </div>
    </div>

    <!-- 1. History Tab (Reading & Audio Listening Progress) -->
    <div x-show="tab === 'history'" class="space-y-4">
        @if($histories->count() > 0)
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
            @foreach($histories as $item)
            <div class="flex items-center gap-3 p-3.5 rounded-2xl bg-gray-900/60 border border-gray-800 hover:border-gray-700 transition-all">
                <a href="{{ route('stories.show', $item->story->slug) }}" class="w-14 h-18 rounded-xl overflow-hidden flex-shrink-0 bg-gray-800">
                    <img src="{{ $item->story->cover_image }}" alt="{{ $item->story->title }}" class="w-full h-full object-cover">
                </a>

                <div class="min-w-0 flex-1 space-y-1">
                    <div class="flex items-center gap-1.5">
                        <span class="px-1.5 py-0.5 rounded text-[9px] font-bold {{ $item->format === 'audio' ? 'bg-pink-500/20 text-pink-400' : 'bg-emerald-500/20 text-emerald-400' }}">
                            {{ $item->format === 'audio' ? 'AUDIO' : 'TRUYỆN CHỮ' }}
                        </span>
                        <span class="text-[10px] text-gray-500">{{ $item->updated_at->diffForHumans() }}</span>
                    </div>

                    <h4 class="text-xs font-bold text-white truncate">
                        <a href="{{ route('stories.show', $item->story->slug) }}">{{ $item->story->title }}</a>
                    </h4>

                    <p class="text-[11px] text-gray-400 truncate">
                        Đang đọc: <span class="text-cyan-400">{{ $item->chapter->title }}</span>
                    </p>

                    @if($item->format === 'audio' && $item->progress_seconds > 0)
                    <div class="text-[10px] text-gray-500">
                        Đã nghe: {{ floor($item->progress_seconds / 60) }}m {{ $item->progress_seconds % 60 }}s
                    </div>
                    @elseif($item->format === 'text' && $item->scroll_percentage > 0)
                    <div class="text-[10px] text-gray-500">
                        Tiến độ cuộn: {{ $item->scroll_percentage }}%
                    </div>
                    @endif
                </div>

                <div class="flex-shrink-0">
                    @if($item->format === 'audio')
                    <button type="button" onclick="window.playAudioChapter({{ $item->chapter->id }})" class="p-2.5 rounded-xl bg-pink-500 text-white shadow-md shadow-pink-500/20 hover:scale-105 transition-transform" title="Nghe tiếp">
                        <i data-lucide="play" class="w-4 h-4 ml-0.5"></i>
                    </button>
                    @else
                    <a href="{{ route('chapters.show', [$item->story->slug, $item->chapter->chapter_number]) }}" class="p-2.5 rounded-xl bg-cyan-500 text-black shadow-md shadow-cyan-500/20 hover:scale-105 transition-transform block" title="Đọc tiếp">
                        <i data-lucide="book-open" class="w-4 h-4"></i>
                    </a>
                    @endif
                </div>
            </div>
            @endforeach
        </div>
        @else
        <div class="text-center py-16 bg-gray-900/40 rounded-2xl border border-gray-800 space-y-2">
            <i data-lucide="history" class="w-10 h-10 text-gray-500 mx-auto"></i>
            <h3 class="text-sm font-bold text-gray-300">Chưa có lịch sử đọc hoặc nghe</h3>
            <p class="text-xs text-gray-500">Hãy chọn một bộ truyện để bắt đầu trải nghiệm.</p>
            <a href="{{ route('home') }}" class="inline-block mt-2 px-4 py-2 rounded-xl bg-cyan-500 text-black font-semibold text-xs">
                Khám phá ngay
            </a>
        </div>
        @endif
    </div>

    <!-- 2. Bookmarks Tab -->
    <div x-show="tab === 'bookmarks'" class="space-y-4" x-cloak>
        @if(count($bookmarks) > 0)
        <div class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 lg:grid-cols-6 gap-4">
            @foreach($bookmarks as $b)
            <div class="group flex flex-col rounded-2xl bg-gray-900/60 border border-gray-800 p-2.5 hover:border-cyan-500/40 transition-all">
                <div class="aspect-[3/4] rounded-xl overflow-hidden mb-2 bg-gray-800">
                    <img src="{{ $b->story->cover_image }}" alt="{{ $b->story->title }}" class="w-full h-full object-cover group-hover:scale-105 transition-transform">
                </div>
                <h4 class="text-xs font-bold text-white line-clamp-1 group-hover:text-cyan-400 transition-colors">
                    <a href="{{ route('stories.show', $b->story->slug) }}">{{ $b->story->title }}</a>
                </h4>
                <p class="text-[10px] text-gray-400 truncate mt-0.5">{{ $b->story->author }}</p>
            </div>
            @endforeach
        </div>
        @else
        <div class="text-center py-16 bg-gray-900/40 rounded-2xl border border-gray-800 space-y-2">
            <i data-lucide="bookmark-x" class="w-10 h-10 text-gray-500 mx-auto"></i>
            <h3 class="text-sm font-bold text-gray-300">Tủ truyện trống</h3>
            <p class="text-xs text-gray-500">Bấm "Lưu Vào Tủ Truyện" ở trang chi tiết truyện để theo dõi nhanh.</p>
        </div>
        @endif
    </div>

</div>
@endsection
