@extends('layouts.admin')

@section('title', 'Quản Lý Chương: ' . $story->title . ' - BunAudio CMS')
@section('page_title', 'Danh Sách Chương - ' . $story->title)

@section('content')
<div class="space-y-6">

    <div class="flex flex-col sm:flex-row items-center justify-between gap-4 bg-gray-900/60 border border-gray-800 p-4 rounded-2xl">
        <div class="flex items-center gap-3">
            <a href="{{ route('admin.stories.index') }}" class="p-2 rounded-xl bg-gray-800 text-gray-400 hover:text-white transition-colors">
                <i data-lucide="arrow-left" class="w-4 h-4"></i>
            </a>
            <div>
                <h3 class="text-sm font-bold text-white">{{ $story->title }}</h3>
                <p class="text-xs text-gray-400">Tổng cộng {{ $story->chapters()->count() }} chương đã đăng</p>
            </div>
        </div>

        <a href="{{ route('admin.stories.chapters.create', $story->id) }}" class="px-4 py-2 rounded-xl bg-gradient-to-r from-cyan-500 to-indigo-600 hover:from-cyan-400 hover:to-indigo-500 text-white font-bold text-xs flex items-center gap-1.5 shadow-md shadow-cyan-500/20 whitespace-nowrap">
            <i data-lucide="plus" class="w-4 h-4"></i> Thêm Chương Mới
        </a>
    </div>

    <!-- Chapters Table -->
    <div class="bg-gray-900/60 border border-gray-800 rounded-3xl overflow-hidden shadow-xl">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs">
                <thead>
                    <tr class="border-b border-gray-800 text-gray-400 uppercase text-[10px] bg-gray-900/80">
                        <th class="py-3 px-4 w-20">Số chương</th>
                        <th class="py-3 px-4">Tên chương</th>
                        <th class="py-3 px-4">Định dạng</th>
                        <th class="py-3 px-4">Thời lượng Audio</th>
                        <th class="py-3 px-4">Lượt xem</th>
                        <th class="py-3 px-4">Ngày đăng</th>
                        <th class="py-3 px-4 text-right">Thao tác</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-800/60 text-gray-300">
                    @forelse($chapters as $chapter)
                    <tr class="hover:bg-gray-800/40 transition-colors">
                        <td class="py-3 px-4 font-mono font-bold text-cyan-400">#{{ $chapter->chapter_number }}</td>
                        <td class="py-3 px-4 font-semibold text-white">
                            <a href="{{ route('chapters.show', [$story->slug, $chapter->chapter_number]) }}" target="_blank" class="hover:text-cyan-400 transition-colors">
                                {{ $chapter->title }}
                            </a>
                        </td>
                        <td class="py-3 px-4">
                            @if($chapter->audio_url && $chapter->text_content)
                            <span class="px-2 py-0.5 rounded bg-indigo-500/20 text-indigo-300 text-[10px] font-bold">Chữ + Audio</span>
                            @elseif($chapter->audio_url)
                            <span class="px-2 py-0.5 rounded bg-pink-500/20 text-pink-300 text-[10px] font-bold">Audio</span>
                            @else
                            <span class="px-2 py-0.5 rounded bg-emerald-500/20 text-emerald-300 text-[10px] font-bold">Chữ</span>
                            @endif
                        </td>
                        <td class="py-3 px-4 text-gray-400">
                            @if($chapter->audio_duration > 0)
                            <span class="font-mono">{{ floor($chapter->audio_duration / 60) }}m {{ $chapter->audio_duration % 60 }}s</span>
                            @else
                            ---
                            @endif
                        </td>
                        <td class="py-3 px-4 font-mono">{{ number_format($chapter->view_count) }}</td>
                        <td class="py-3 px-4 text-gray-500">{{ $chapter->created_at->format('d/m/Y') }}</td>
                        <td class="py-3 px-4 text-right">
                            <div class="flex items-center justify-end gap-2">
                                <a href="{{ route('admin.stories.chapters.edit', [$story->id, $chapter->id]) }}" class="p-1.5 rounded-lg bg-gray-800 hover:bg-gray-700 text-gray-300 transition-colors" title="Sửa chương">
                                    <i data-lucide="edit-3" class="w-3.5 h-3.5"></i>
                                </a>
                                <form action="{{ route('admin.stories.chapters.destroy', [$story->id, $chapter->id]) }}" method="POST" onsubmit="return confirm('Bạn có chắc muốn xóa chương này?')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="p-1.5 rounded-lg bg-red-500/10 text-red-400 hover:bg-red-500 hover:text-white transition-colors" title="Xóa chương">
                                        <i data-lucide="trash-2" class="w-3.5 h-3.5"></i>
                                    </button>
                                </form>
                            </div>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="7" class="py-12 text-center text-gray-500">Chưa có chương nào được đăng cho truyện này.</td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="p-4 border-t border-gray-800">
            {{ $chapters->links() }}
        </div>
    </div>

</div>
@endsection
