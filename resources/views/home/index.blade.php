@extends('layouts.app')

@section('title', 'BunAudio - Trang Chủ Đọc Truyện Chữ & Nghe Truyện Audio')

@section('content')
<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-6 space-y-10">

    <!-- 1. Hero Featured Banner Slider -->
    @if($featuredStories->count() > 0)
    <div class="relative rounded-3xl overflow-hidden shadow-2xl border border-gray-800 bg-gradient-to-r from-gray-900 via-indigo-950/40 to-gray-900">
        @php $spotlight = $featuredStories->first(); @endphp
        <div class="grid grid-cols-1 lg:grid-cols-12 items-center p-6 sm:p-10 gap-8">
            <div class="lg:col-span-7 space-y-4">
                <div class="flex items-center gap-2">
                    <span class="px-2.5 py-0.5 rounded-full text-xs font-bold bg-amber-500/20 text-amber-300 border border-amber-500/30 flex items-center gap-1">
                        <i data-lucide="sparkles" class="w-3.5 h-3.5"></i> SIÊU PHẨM NỔI BẬT
                    </span>
                    @if($spotlight->format === 'audio' || $spotlight->format === 'both')
                    <span class="px-2.5 py-0.5 rounded-full text-xs font-bold bg-pink-500/20 text-pink-300 border border-pink-500/30 flex items-center gap-1">
                        <i data-lucide="disc" class="w-3.5 h-3.5"></i> AUDIO ĐẶC SẮC
                    </span>
                    @endif
                </div>

                <h1 class="text-2xl sm:text-4xl font-extrabold text-white tracking-tight leading-tight">
                    {{ $spotlight->title }}
                </h1>

                <div class="flex flex-wrap items-center gap-4 text-xs text-gray-300">
                    <span class="flex items-center gap-1">
                        <i data-lucide="user" class="w-3.5 h-3.5 text-cyan-400"></i> {{ $spotlight->author }}
                    </span>
                    @if($spotlight->narrator)
                    <span class="flex items-center gap-1">
                        <i data-lucide="mic" class="w-3.5 h-3.5 text-pink-400"></i> MC: {{ $spotlight->narrator }}
                    </span>
                    @endif
                    <span class="flex items-center gap-1">
                        <i data-lucide="tag" class="w-3.5 h-3.5 text-indigo-400"></i> {{ $spotlight->category->name ?? 'Đa thể loại' }}
                    </span>
                    <span class="flex items-center gap-1 text-amber-400 font-semibold">
                        <i data-lucide="star" class="w-3.5 h-3.5 fill-amber-400"></i> {{ number_format($spotlight->rating_avg, 1) }}
                    </span>
                </div>

                <p class="text-xs sm:text-sm text-gray-300/90 line-clamp-3 leading-relaxed">
                    {{ $spotlight->description }}
                </p>

                <!-- Action CTAs -->
                <div class="flex flex-wrap items-center gap-3 pt-2">
                    @php $firstChapter = $spotlight->chapters->first(); @endphp
                    @if($firstChapter)
                        <a href="{{ route('chapters.show', [$spotlight->slug, $firstChapter->chapter_number]) }}" class="px-5 py-2.5 rounded-xl bg-gradient-to-r from-cyan-500 to-indigo-600 hover:from-cyan-400 hover:to-indigo-500 text-white font-semibold text-xs sm:text-sm flex items-center gap-2 shadow-lg shadow-cyan-500/20 transition-all">
                            <i data-lucide="book-open" class="w-4 h-4"></i> Đọc Chương 1
                        </a>

                        @if($firstChapter->audio_url)
                        <button type="button" onclick="window.playAudioChapter({{ $firstChapter->id }})" class="px-5 py-2.5 rounded-xl bg-pink-600/90 hover:bg-pink-500 text-white font-semibold text-xs sm:text-sm flex items-center gap-2 shadow-lg shadow-pink-600/20 transition-all">
                            <i data-lucide="headphones" class="w-4 h-4"></i> Nghe Audio Tập 1
                        </button>
                        @endif
                    @endif

                    <a href="{{ route('stories.show', $spotlight->slug) }}" class="px-4 py-2.5 rounded-xl bg-white/10 hover:bg-white/15 text-gray-200 font-medium text-xs sm:text-sm border border-white/10 transition-colors">
                        Xem Chi Tiết
                    </a>
                </div>
            </div>

            <!-- Cover Image (Right) -->
            <div class="lg:col-span-5 flex justify-center lg:justify-end">
                <div class="relative w-48 sm:w-56 aspect-[3/4] rounded-2xl overflow-hidden shadow-2xl border border-white/10 group">
                    <img src="{{ $spotlight->cover_image }}" alt="{{ $spotlight->title }}" class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-500">
                    <div class="absolute inset-0 bg-gradient-to-t from-black/80 via-transparent to-transparent"></div>
                    <div class="absolute bottom-3 left-3 right-3 text-center">
                        <span class="text-[11px] font-semibold text-white/90 bg-black/50 backdrop-blur-md px-2.5 py-1 rounded-full border border-white/10">
                            {{ $spotlight->chapters->count() }} Chương cập nhật
                        </span>
                    </div>
                </div>
            </div>
        </div>
    </div>
    @endif

    <!-- 2. Format Quick Filter Bar -->
    <div class="flex items-center justify-between border-b border-gray-800 pb-3">
        <div class="flex items-center gap-2">
            <a href="{{ route('home') }}" class="px-3.5 py-1.5 rounded-full text-xs font-semibold transition-all {{ !$format || $format === 'all' ? 'bg-cyan-500 text-black shadow-md shadow-cyan-500/20' : 'bg-gray-800/80 text-gray-300 hover:bg-gray-700' }}">
                Tất Cả
            </a>
            <a href="{{ route('home', ['format' => 'audio']) }}" class="px-3.5 py-1.5 rounded-full text-xs font-semibold transition-all flex items-center gap-1.5 {{ $format === 'audio' ? 'bg-pink-500 text-white shadow-md shadow-pink-500/20' : 'bg-gray-800/80 text-gray-300 hover:bg-gray-700' }}">
                <i data-lucide="disc" class="w-3.5 h-3.5"></i> Truyện Audio
            </a>
            <a href="{{ route('home', ['format' => 'text']) }}" class="px-3.5 py-1.5 rounded-full text-xs font-semibold transition-all flex items-center gap-1.5 {{ $format === 'text' ? 'bg-emerald-500 text-black shadow-md shadow-emerald-500/20' : 'bg-gray-800/80 text-gray-300 hover:bg-gray-700' }}">
                <i data-lucide="book-open" class="w-3.5 h-3.5"></i> Truyện Chữ
            </a>
        </div>

        <a href="{{ route('stories.catalog') }}" class="text-xs font-medium text-cyan-400 hover:text-cyan-300 flex items-center gap-1">
            Xem tất cả <i data-lucide="chevron-right" class="w-3.5 h-3.5"></i>
        </a>
    </div>

    <!-- 3. Popular / Trending Stories Grid -->
    <section class="space-y-4">
        <div class="flex items-center gap-2">
            <div class="w-2.5 h-6 rounded-full bg-cyan-500"></div>
            <h2 class="text-lg sm:text-xl font-bold text-white tracking-tight">Truyện Thịnh Hành & Đọc Nhiều</h2>
        </div>

        <div class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 lg:grid-cols-4 gap-4 sm:gap-6">
            @foreach($popularStories as $story)
            <div class="group flex flex-col rounded-2xl bg-gray-900/60 border border-gray-800 hover:border-cyan-500/40 p-3 transition-all hover:shadow-xl hover:shadow-cyan-500/5">
                <!-- Cover with Format Badges -->
                <div class="relative aspect-[3/4] rounded-xl overflow-hidden mb-3 bg-gray-800">
                    <img src="{{ $story->cover_image }}" alt="{{ $story->title }}" class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-300" loading="lazy">
                    <div class="absolute inset-0 bg-gradient-to-t from-black/80 via-transparent to-transparent opacity-0 group-hover:opacity-100 transition-opacity flex items-end p-2.5">
                        <div class="w-full flex items-center justify-between gap-1">
                            <a href="{{ route('stories.show', $story->slug) }}" class="flex-1 py-1.5 text-center text-xs font-semibold rounded-lg bg-cyan-500 text-black shadow">
                                Đọc ngay
                            </a>
                            @php $audioCh = $story->chapters->whereNotNull('audio_url')->first(); @endphp
                            @if($audioCh)
                            <button type="button" onclick="event.preventDefault(); window.playAudioChapter({{ $audioCh->id }})" class="p-1.5 rounded-lg bg-pink-500 text-white shadow" title="Nghe Audio ngay">
                                <i data-lucide="headphones" class="w-4 h-4"></i>
                            </button>
                            @endif
                        </div>
                    </div>

                    <!-- Top badges -->
                    <div class="absolute top-2 left-2 flex flex-col gap-1">
                        @if($story->format === 'audio' || $story->format === 'both')
                        <span class="px-2 py-0.5 rounded-md text-[10px] font-bold bg-pink-500 text-white shadow">
                            AUDIO
                        </span>
                        @endif
                        @if($story->status === 'completed')
                        <span class="px-2 py-0.5 rounded-md text-[10px] font-bold bg-emerald-500 text-white shadow">
                            FULL
                        </span>
                        @endif
                    </div>
                </div>

                <!-- Story Info -->
                <h3 class="text-xs sm:text-sm font-bold text-white line-clamp-1 group-hover:text-cyan-400 transition-colors">
                    <a href="{{ route('stories.show', $story->slug) }}">{{ $story->title }}</a>
                </h3>

                <p class="text-[11px] text-gray-400 truncate mt-1">
                    {{ $story->author }}
                </p>

                <div class="mt-auto pt-2 flex items-center justify-between text-[11px] text-gray-500 border-t border-gray-800/80">
                    <span class="flex items-center gap-1 text-amber-400 font-medium">
                        <i data-lucide="star" class="w-3 h-3 fill-amber-400"></i> {{ number_format($story->rating_avg, 1) }}
                    </span>
                    <span class="flex items-center gap-1">
                        <i data-lucide="eye" class="w-3 h-3"></i> {{ number_format($story->view_count) }}
                    </span>
                </div>
            </div>
            @endforeach
        </div>
    </section>

    <!-- 4. Latest Updated Chapters Section -->
    <section class="space-y-4">
        <div class="flex items-center justify-between">
            <div class="flex items-center gap-2">
                <div class="w-2.5 h-6 rounded-full bg-indigo-500"></div>
                <h2 class="text-lg sm:text-xl font-bold text-white tracking-tight">Mới Cập Nhật Gần Đây</h2>
            </div>
            <a href="{{ route('stories.catalog') }}" class="text-xs text-gray-400 hover:text-white">Xem thêm</a>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-3">
            @foreach($latestChapters as $chapter)
            <div class="flex items-center justify-between p-3 rounded-xl bg-gray-900/60 border border-gray-800/80 hover:border-gray-700 transition-all group">
                <div class="flex items-center gap-3 min-w-0">
                    <a href="{{ route('stories.show', $chapter->story->slug) }}" class="w-10 h-13 rounded-lg overflow-hidden flex-shrink-0 bg-gray-800">
                        <img src="{{ $chapter->story->cover_image }}" alt="{{ $chapter->story->title }}" class="w-full h-full object-cover">
                    </a>
                    <div class="min-w-0">
                        <h4 class="text-xs font-bold text-white truncate group-hover:text-cyan-400 transition-colors">
                            <a href="{{ route('stories.show', $chapter->story->slug) }}">{{ $chapter->story->title }}</a>
                        </h4>
                        <a href="{{ route('chapters.show', [$chapter->story->slug, $chapter->chapter_number]) }}" class="text-[11px] text-gray-400 hover:text-white truncate block">
                            {{ $chapter->title }}
                        </a>
                        <span class="text-[10px] text-gray-500">{{ $chapter->created_at->diffForHumans() }}</span>
                    </div>
                </div>

                <div class="flex items-center gap-1.5 flex-shrink-0 ml-2">
                    @if($chapter->audio_url)
                    <button type="button" onclick="window.playAudioChapter({{ $chapter->id }})" class="p-2 rounded-lg bg-pink-500/10 text-pink-400 hover:bg-pink-500 hover:text-white transition-colors" title="Nghe Audio">
                        <i data-lucide="headphones" class="w-4 h-4"></i>
                    </button>
                    @endif
                    <a href="{{ route('chapters.show', [$chapter->story->slug, $chapter->chapter_number]) }}" class="p-2 rounded-lg bg-gray-800 text-gray-400 hover:bg-cyan-500 hover:text-black transition-colors" title="Đọc chữ">
                        <i data-lucide="book-open" class="w-4 h-4"></i>
                    </a>
                </div>
            </div>
            @endforeach
        </div>
    </section>

    <!-- 5. Category Explore Badges -->
    <section class="space-y-4 pt-4">
        <h2 class="text-base sm:text-lg font-bold text-white tracking-tight flex items-center gap-2">
            <i data-lucide="compass" class="w-5 h-5 text-cyan-400"></i> Khám Phá Theo Danh Mục
        </h2>
        <div class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-5 gap-3">
            @foreach($categories as $category)
            <a href="{{ route('stories.catalog', ['category' => $category->slug]) }}" class="flex flex-col p-4 rounded-xl bg-gray-900/50 border border-gray-800 hover:border-cyan-500/50 hover:bg-gray-800/60 transition-all text-center group">
                <span class="text-sm font-bold text-gray-200 group-hover:text-cyan-400 transition-colors">{{ $category->name }}</span>
                <span class="text-[11px] text-gray-500 mt-1">{{ $category->stories_count }} truyện</span>
            </a>
            @endforeach
        </div>
    </section>

</div>
@endsection
