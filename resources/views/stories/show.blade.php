@extends('layouts.app')

@section('title', $story->title . ' - ' . ($story->narrator ? 'Truyện Audio & Chữ' : 'Đọc Truyện Chữ') . ' | BunAudio')
@section('meta_description', Str::limit(strip_tags($story->description), 160))

@section('content')
<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-6 space-y-8">

    <!-- 1. Top Story Info Header -->
    <div class="relative rounded-3xl overflow-hidden bg-gray-900/80 border border-gray-800 p-6 sm:p-8 backdrop-blur-xl">
        <!-- Blurred background cover glow -->
        <div class="absolute -top-24 -right-24 w-96 h-96 rounded-full bg-cyan-500/10 blur-3xl pointer-events-none"></div>
        <div class="absolute -bottom-24 -left-24 w-96 h-96 rounded-full bg-indigo-500/10 blur-3xl pointer-events-none"></div>

        <div class="relative grid grid-cols-1 md:grid-cols-12 gap-6 sm:gap-8 items-start">
            <!-- Story Cover Image (Left) -->
            <div class="md:col-span-4 lg:col-span-3 flex flex-col items-center">
                <div class="relative w-48 sm:w-full max-w-[240px] aspect-[3/4] rounded-2xl overflow-hidden shadow-2xl border border-gray-700/80">
                    <img src="{{ $story->cover_image }}" alt="{{ $story->title }}" class="w-full h-full object-cover">
                    @if($story->format === 'audio' || $story->format === 'both')
                    <span class="absolute top-2 left-2 px-2 py-0.5 rounded text-[10px] font-bold bg-pink-500 text-white shadow">
                        AUDIO
                    </span>
                    @endif
                </div>

                <!-- Bookmark Button -->
                <button type="button" onclick="toggleBookmark({{ $story->id }})" id="bookmark-btn" class="mt-4 w-full max-w-[240px] py-2 px-4 rounded-xl bg-gray-800 hover:bg-gray-700 border border-gray-700 text-gray-200 text-xs font-semibold flex items-center justify-center gap-2 transition-all">
                    <i data-lucide="bookmark" id="bookmark-icon" class="w-4 h-4 text-amber-400"></i>
                    <span id="bookmark-text">Lưu Vào Tủ Truyện</span>
                </button>
            </div>

            <!-- Story Meta & Description (Right) -->
            <div class="md:col-span-8 lg:col-span-9 space-y-4">
                <div class="flex flex-wrap items-center gap-2">
                    <span class="px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-cyan-500/10 text-cyan-300 border border-cyan-500/20">
                        {{ $story->category->name ?? 'Truyện' }}
                    </span>
                    <span class="px-2.5 py-0.5 rounded-full text-[11px] font-bold {{ $story->status === 'completed' ? 'bg-emerald-500/10 text-emerald-300 border border-emerald-500/20' : 'bg-amber-500/10 text-amber-300 border border-amber-500/20' }}">
                        {{ $story->status === 'completed' ? 'Hoàn Thành (Full)' : 'Đang Ra' }}
                    </span>
                </div>

                <h1 class="text-2xl sm:text-3xl font-extrabold text-white tracking-tight">
                    {{ $story->title }}
                </h1>

                <!-- Detailed metadata grid -->
                <div class="grid grid-cols-2 sm:grid-cols-4 gap-3 py-3 border-y border-gray-800 text-xs">
                    <div>
                        <span class="text-gray-400 block text-[11px]">Tác giả</span>
                        <span class="text-gray-200 font-semibold">{{ $story->author }}</span>
                    </div>
                    @if($story->narrator)
                    <div>
                        <span class="text-gray-400 block text-[11px]">Giọng đọc (MC)</span>
                        <span class="text-pink-400 font-semibold">{{ $story->narrator }}</span>
                    </div>
                    @endif
                    <div>
                        <span class="text-gray-400 block text-[11px]">Lượt xem</span>
                        <span class="text-gray-200 font-semibold">{{ number_format($story->view_count) }}</span>
                    </div>
                    <div>
                        <span class="text-gray-400 block text-[11px]">Đánh giá</span>
                        <span class="text-amber-400 font-bold flex items-center gap-1">
                            <i data-lucide="star" class="w-3.5 h-3.5 fill-amber-400"></i> {{ number_format($story->rating_avg, 1) }}
                        </span>
                    </div>
                </div>

                <!-- Genre tags -->
                <div class="flex flex-wrap items-center gap-1.5 pt-1">
                    <span class="text-xs text-gray-400 mr-1">Thể loại:</span>
                    @foreach($story->genres as $genre)
                    <a href="{{ route('stories.catalog', ['genre' => $genre->slug]) }}" class="px-2.5 py-0.5 rounded-md bg-gray-800 hover:bg-gray-700 text-gray-300 text-xs transition-colors">
                        {{ $genre->name }}
                    </a>
                    @endforeach
                </div>

                <!-- Action CTA Buttons -->
                <div class="flex flex-wrap items-center gap-3 pt-2">
                    @php 
                        $firstChapter = $story->chapters->first(); 
                        $firstAudioChapter = $story->chapters->whereNotNull('audio_url')->first();
                    @endphp

                    @if($firstChapter)
                    <a href="{{ route('chapters.show', [$story->slug, $firstChapter->chapter_number]) }}" class="px-5 py-2.5 rounded-xl bg-gradient-to-r from-cyan-500 to-indigo-600 hover:from-cyan-400 hover:to-indigo-500 text-white font-semibold text-xs sm:text-sm flex items-center gap-2 shadow-lg shadow-cyan-500/20 transition-all">
                        <i data-lucide="book-open" class="w-4 h-4"></i> Đọc Từ Đầu (Chương 1)
                    </a>
                    @endif

                    @if($firstAudioChapter)
                    <button type="button" onclick="window.playAudioChapter({{ $firstAudioChapter->id }})" class="px-5 py-2.5 rounded-xl bg-pink-600 hover:bg-pink-500 text-white font-semibold text-xs sm:text-sm flex items-center gap-2 shadow-lg shadow-pink-600/20 transition-all">
                        <i data-lucide="headphones" class="w-4 h-4"></i> Nghe Audio Tập 1
                    </button>
                    @endif
                </div>

                <!-- Synopsis -->
                <div class="pt-3">
                    <h3 class="text-sm font-bold text-gray-200 mb-2">Giới thiệu truyện</h3>
                    <div class="text-xs sm:text-sm text-gray-300 leading-relaxed space-y-2 max-w-3xl">
                        {{ $story->description }}
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- 2. Chapter List Section -->
    <div class="bg-gray-900/60 border border-gray-800 rounded-3xl p-6 sm:p-8 space-y-6" x-data="{ tab: 'all', searchCh: '' }">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 border-b border-gray-800 pb-4">
            <div class="flex items-center gap-2">
                <div class="w-2.5 h-6 rounded-full bg-cyan-500"></div>
                <h2 class="text-lg font-bold text-white tracking-tight">Danh Sách Chương ({{ $story->chapters->count() }})</h2>
            </div>

            <!-- Tab filter & chapter search -->
            <div class="flex flex-wrap items-center gap-2">
                <button type="button" @click="tab = 'all'" :class="tab === 'all' ? 'bg-cyan-500 text-black font-bold' : 'bg-gray-800 text-gray-400 hover:text-white'" class="px-3 py-1 rounded-lg text-xs transition-colors">
                    Tất cả
                </button>
                <button type="button" @click="tab = 'audio'" :class="tab === 'audio' ? 'bg-pink-500 text-white font-bold' : 'bg-gray-800 text-gray-400 hover:text-white'" class="px-3 py-1 rounded-lg text-xs transition-colors">
                    Audio
                </button>
                <button type="button" @click="tab = 'text'" :class="tab === 'text' ? 'bg-emerald-500 text-black font-bold' : 'bg-gray-800 text-gray-400 hover:text-white'" class="px-3 py-1 rounded-lg text-xs transition-colors">
                    Chữ
                </button>

                <div class="relative w-40 sm:w-48 ml-auto sm:ml-2">
                    <input type="text" x-model="searchCh" placeholder="Tìm số chương..." class="w-full bg-gray-800 border border-gray-700 rounded-lg py-1 pl-7 pr-2 text-xs text-white placeholder-gray-500 focus:outline-none focus:border-cyan-500">
                    <i data-lucide="search" class="w-3.5 h-3.5 text-gray-500 absolute left-2 top-2"></i>
                </div>
            </div>
        </div>

        <!-- Chapters Grid -->
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-3">
            @foreach($story->chapters as $chapter)
            <div 
                x-show="(tab === 'all' || (tab === 'audio' && {{ $chapter->audio_url ? 'true' : 'false' }}) || (tab === 'text' && {{ $chapter->text_content ? 'true' : 'false' }})) && ('{{ strtolower($chapter->title) }}'.includes(searchCh.toLowerCase()) || '{{ $chapter->chapter_number }}'.includes(searchCh))"
                class="flex items-center justify-between p-3 rounded-xl bg-gray-800/50 hover:bg-gray-800 border border-gray-700/60 hover:border-gray-600 transition-all group">
                
                <a href="{{ route('chapters.show', [$story->slug, $chapter->chapter_number]) }}" class="min-w-0 flex-1 pr-2">
                    <h4 class="text-xs font-semibold text-gray-200 group-hover:text-cyan-400 truncate transition-colors">
                        {{ $chapter->title }}
                    </h4>
                    <span class="text-[10px] text-gray-500">{{ $chapter->created_at->format('d/m/Y') }}</span>
                </a>

                <div class="flex items-center gap-1.5 flex-shrink-0">
                    @if($chapter->audio_url)
                    <button type="button" onclick="window.playAudioChapter({{ $chapter->id }})" class="p-1.5 rounded-lg bg-pink-500/10 text-pink-400 hover:bg-pink-500 hover:text-white transition-colors" title="Phát Audio">
                        <i data-lucide="headphones" class="w-3.5 h-3.5"></i>
                    </button>
                    @endif
                    <a href="{{ route('chapters.show', [$story->slug, $chapter->chapter_number]) }}" class="p-1.5 rounded-lg bg-gray-700/60 text-gray-400 hover:bg-cyan-500 hover:text-black transition-colors" title="Đọc">
                        <i data-lucide="book-open" class="w-3.5 h-3.5"></i>
                    </a>
                </div>
            </div>
            @endforeach
        </div>
    </div>

    <!-- 3. Related Stories Section -->
    @if($relatedStories->count() > 0)
    <div class="space-y-4">
        <h3 class="text-base font-bold text-white tracking-tight flex items-center gap-2">
            <i data-lucide="sparkles" class="w-4 h-4 text-cyan-400"></i> Truyện Cùng Thể Loại
        </h3>
        <div class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-5 gap-4">
            @foreach($relatedStories as $related)
            <a href="{{ route('stories.show', $related->slug) }}" class="group flex flex-col rounded-2xl bg-gray-900/50 border border-gray-800 p-2.5 hover:border-cyan-500/30 transition-all">
                <div class="aspect-[3/4] rounded-xl overflow-hidden mb-2 bg-gray-800">
                    <img src="{{ $related->cover_image }}" alt="{{ $related->title }}" class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-300">
                </div>
                <h4 class="text-xs font-bold text-white line-clamp-1 group-hover:text-cyan-400 transition-colors">{{ $related->title }}</h4>
                <p class="text-[10px] text-gray-400 truncate mt-0.5">{{ $related->author }}</p>
            </a>
            @endforeach
        </div>
    </div>
    @endif

</div>
@endsection

@push('scripts')
<script>
function toggleBookmark(storyId) {
    fetch(`/api/bookmark/${storyId}`, {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content'),
        }
    })
    .then(res => res.json())
    .then(data => {
        if (data.success) {
            const btnText = document.getElementById('bookmark-text');
            const btnIcon = document.getElementById('bookmark-icon');
            if (data.bookmarked) {
                btnText.textContent = 'Đã Lưu Vào Tủ Truyện';
                btnIcon.classList.add('fill-amber-400');
            } else {
                btnText.textContent = 'Lưu Vào Tủ Truyện';
                btnIcon.classList.remove('fill-amber-400');
            }
        }
    })
    .catch(() => alert('Bạn có thể lưu truyện sau khi đăng nhập.'));
}
</script>
@endpush
