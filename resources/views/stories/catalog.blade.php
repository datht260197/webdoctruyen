@extends('layouts.app')

@section('title', 'Khám Phá & Lọc Truyện - BunAudio')

@section('content')
<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-6 space-y-6">

    <!-- Header & Search Box -->
    <div class="flex flex-col md:flex-row md:items-center justify-between gap-4 border-b border-gray-800 pb-6">
        <div>
            <h1 class="text-2xl font-extrabold text-white tracking-tight">Khám Phá Thư Viện Truyện</h1>
            <p class="text-xs text-gray-400 mt-1">Tìm kiếm hàng nghìn bộ truyện chữ và truyện audio đặc sắc</p>
        </div>

        <form action="{{ route('stories.catalog') }}" method="GET" class="flex items-center gap-2 max-w-md w-full">
            <input type="hidden" name="category" value="{{ $categorySlug }}">
            <input type="hidden" name="genre" value="{{ $genreSlug }}">
            <input type="hidden" name="format" value="{{ $format }}">
            <input type="hidden" name="status" value="{{ $status }}">
            <input type="hidden" name="sort" value="{{ $sort }}">

            <div class="relative flex-1">
                <input type="text" name="q" value="{{ $search }}" placeholder="Nhập tên truyện, tác giả, MC..." class="w-full bg-gray-900 border border-gray-700 rounded-xl py-2 pl-9 pr-4 text-xs text-white placeholder-gray-400 focus:outline-none focus:border-cyan-500">
                <i data-lucide="search" class="w-4 h-4 text-gray-400 absolute left-3 top-2.5"></i>
            </div>
            <button type="submit" class="px-4 py-2 rounded-xl bg-cyan-500 hover:bg-cyan-400 text-black font-semibold text-xs transition-colors">
                Tìm
            </button>
        </form>
    </div>

    <!-- Filter Pills Grid -->
    <div class="space-y-3 bg-gray-900/60 border border-gray-800 rounded-2xl p-4 sm:p-5">
        <!-- 1. Format Filter -->
        <div class="flex items-center flex-wrap gap-2 text-xs">
            <span class="text-gray-400 font-semibold w-20 flex-shrink-0">Định dạng:</span>
            <a href="{{ route('stories.catalog', array_merge(request()->query(), ['format' => null])) }}" class="px-3 py-1 rounded-lg {{ !$format ? 'bg-cyan-500 text-black font-bold' : 'bg-gray-800 text-gray-300 hover:bg-gray-700' }}">
                Tất cả
            </a>
            <a href="{{ route('stories.catalog', array_merge(request()->query(), ['format' => 'audio'])) }}" class="px-3 py-1 rounded-lg flex items-center gap-1 {{ $format === 'audio' ? 'bg-pink-500 text-white font-bold' : 'bg-gray-800 text-gray-300 hover:bg-gray-700' }}">
                <i data-lucide="disc" class="w-3.5 h-3.5"></i> Truyện Audio
            </a>
            <a href="{{ route('stories.catalog', array_merge(request()->query(), ['format' => 'text'])) }}" class="px-3 py-1 rounded-lg flex items-center gap-1 {{ $format === 'text' ? 'bg-emerald-500 text-black font-bold' : 'bg-gray-800 text-gray-300 hover:bg-gray-700' }}">
                <i data-lucide="book-open" class="w-3.5 h-3.5"></i> Truyện Chữ
            </a>
        </div>

        <!-- 2. Categories Filter -->
        <div class="flex items-center flex-wrap gap-2 text-xs">
            <span class="text-gray-400 font-semibold w-20 flex-shrink-0">Danh mục:</span>
            <a href="{{ route('stories.catalog', array_merge(request()->query(), ['category' => null])) }}" class="px-3 py-1 rounded-lg {{ !$categorySlug ? 'bg-cyan-500 text-black font-bold' : 'bg-gray-800 text-gray-300 hover:bg-gray-700' }}">
                Tất cả
            </a>
            @foreach($categories as $cat)
            <a href="{{ route('stories.catalog', array_merge(request()->query(), ['category' => $cat->slug])) }}" class="px-3 py-1 rounded-lg {{ $categorySlug === $cat->slug ? 'bg-cyan-500 text-black font-bold' : 'bg-gray-800 text-gray-300 hover:bg-gray-700' }}">
                {{ $cat->name }}
            </a>
            @endforeach
        </div>

        <!-- 3. Genres Filter -->
        <div class="flex items-center flex-wrap gap-2 text-xs">
            <span class="text-gray-400 font-semibold w-20 flex-shrink-0">Thể loại:</span>
            <a href="{{ route('stories.catalog', array_merge(request()->query(), ['genre' => null])) }}" class="px-3 py-1 rounded-lg {{ !$genreSlug ? 'bg-cyan-500 text-black font-bold' : 'bg-gray-800 text-gray-300 hover:bg-gray-700' }}">
                Tất cả
            </a>
            @foreach($genres as $gen)
            <a href="{{ route('stories.catalog', array_merge(request()->query(), ['genre' => $gen->slug])) }}" class="px-3 py-1 rounded-lg {{ $genreSlug === $gen->slug ? 'bg-cyan-500 text-black font-bold' : 'bg-gray-800 text-gray-300 hover:bg-gray-700' }}">
                {{ $gen->name }}
            </a>
            @endforeach
        </div>

        <!-- 4. Status & Sorting -->
        <div class="flex items-center flex-wrap gap-4 text-xs pt-2 border-t border-gray-800/80">
            <div class="flex items-center gap-2">
                <span class="text-gray-400 font-semibold">Tình trạng:</span>
                <a href="{{ route('stories.catalog', array_merge(request()->query(), ['status' => null])) }}" class="px-2.5 py-1 rounded {{ !$status ? 'text-cyan-400 font-bold' : 'text-gray-400 hover:text-white' }}">Tất cả</a>
                <a href="{{ route('stories.catalog', array_merge(request()->query(), ['status' => 'ongoing'])) }}" class="px-2.5 py-1 rounded {{ $status === 'ongoing' ? 'text-cyan-400 font-bold' : 'text-gray-400 hover:text-white' }}">Đang ra</a>
                <a href="{{ route('stories.catalog', array_merge(request()->query(), ['status' => 'completed'])) }}" class="px-2.5 py-1 rounded {{ $status === 'completed' ? 'text-cyan-400 font-bold' : 'text-gray-400 hover:text-white' }}">Hoàn thành</a>
            </div>

            <div class="flex items-center gap-2 ml-auto">
                <span class="text-gray-400 font-semibold">Sắp xếp:</span>
                <a href="{{ route('stories.catalog', array_merge(request()->query(), ['sort' => 'latest'])) }}" class="px-2.5 py-1 rounded {{ $sort === 'latest' ? 'text-cyan-400 font-bold' : 'text-gray-400 hover:text-white' }}">Mới nhất</a>
                <a href="{{ route('stories.catalog', array_merge(request()->query(), ['sort' => 'views'])) }}" class="px-2.5 py-1 rounded {{ $sort === 'views' ? 'text-cyan-400 font-bold' : 'text-gray-400 hover:text-white' }}">Lượt xem</a>
                <a href="{{ route('stories.catalog', array_merge(request()->query(), ['sort' => 'rating'])) }}" class="px-2.5 py-1 rounded {{ $sort === 'rating' ? 'text-cyan-400 font-bold' : 'text-gray-400 hover:text-white' }}">Đánh giá</a>
            </div>
        </div>
    </div>

    <!-- Stories Result Grid -->
    @if($stories->count() > 0)
    <div class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 lg:grid-cols-6 gap-4">
        @foreach($stories as $story)
        <div class="group flex flex-col rounded-2xl bg-gray-900/60 border border-gray-800 hover:border-cyan-500/40 p-2.5 transition-all hover:shadow-xl hover:shadow-cyan-500/5">
            <div class="relative aspect-[3/4] rounded-xl overflow-hidden mb-2.5 bg-gray-800">
                <img src="{{ $story->cover_image }}" alt="{{ $story->title }}" class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-300" loading="lazy">
                
                <div class="absolute inset-0 bg-gradient-to-t from-black/80 via-transparent to-transparent opacity-0 group-hover:opacity-100 transition-opacity flex items-end p-2">
                    <div class="w-full flex items-center justify-between gap-1">
                        <a href="{{ route('stories.show', $story->slug) }}" class="flex-1 py-1 text-center text-[11px] font-semibold rounded bg-cyan-500 text-black">
                            Chi tiết
                        </a>
                        @php $audioCh = $story->chapters->whereNotNull('audio_url')->first(); @endphp
                        @if($audioCh)
                        <button type="button" onclick="event.preventDefault(); window.playAudioChapter({{ $audioCh->id }})" class="p-1 rounded bg-pink-500 text-white" title="Nghe Audio">
                            <i data-lucide="headphones" class="w-3.5 h-3.5"></i>
                        </button>
                        @endif
                    </div>
                </div>

                <div class="absolute top-1.5 left-1.5 flex flex-col gap-1">
                    @if($story->format === 'audio' || $story->format === 'both')
                    <span class="px-1.5 py-0.5 rounded text-[9px] font-bold bg-pink-500 text-white shadow">
                        AUDIO
                    </span>
                    @endif
                </div>
            </div>

            <h3 class="text-xs font-bold text-white line-clamp-1 group-hover:text-cyan-400 transition-colors">
                <a href="{{ route('stories.show', $story->slug) }}">{{ $story->title }}</a>
            </h3>

            <p class="text-[10px] text-gray-400 truncate mt-0.5">{{ $story->author }}</p>

            <div class="mt-auto pt-2 flex items-center justify-between text-[10px] text-gray-500 border-t border-gray-800/80">
                <span class="text-amber-400 flex items-center gap-0.5">
                    <i data-lucide="star" class="w-3 h-3 fill-amber-400"></i> {{ number_format($story->rating_avg, 1) }}
                </span>
                <span>{{ number_format($story->view_count) }} xem</span>
            </div>
        </div>
        @endforeach
    </div>

    <!-- Pagination -->
    <div class="pt-6">
        {{ $stories->links() }}
    </div>
    @else
    <div class="text-center py-16 bg-gray-900/40 rounded-2xl border border-gray-800 space-y-3">
        <i data-lucide="book-x" class="w-12 h-12 text-gray-500 mx-auto"></i>
        <h3 class="text-base font-bold text-gray-300">Không tìm thấy truyện phù hợp</h3>
        <p class="text-xs text-gray-500">Hãy thử đổi từ khóa tìm kiếm hoặc bỏ bớt các điều kiện lọc.</p>
        <a href="{{ route('stories.catalog') }}" class="inline-block px-4 py-2 rounded-xl bg-cyan-500 text-black font-semibold text-xs">
            Xóa bộ lọc
        </a>
    </div>
    @endif

</div>
@endsection
