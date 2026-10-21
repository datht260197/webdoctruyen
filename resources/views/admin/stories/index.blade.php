@extends('layouts.admin')

@section('title', 'Quản Lý Truyện - BunAudio CMS')
@section('page_title', 'Danh Sách Truyện')

@section('content')
<div class="space-y-6">

    <!-- Top Action & Filter -->
    <div class="flex flex-col sm:flex-row items-center justify-between gap-4 bg-gray-900/60 border border-gray-800 p-4 rounded-2xl">
        <form action="{{ route('admin.stories.index') }}" method="GET" class="flex items-center gap-2 max-w-md w-full">
            <div class="relative flex-1">
                <input type="text" name="q" value="{{ $search }}" placeholder="Tìm tên truyện, tác giả, MC..." class="w-full bg-gray-800 border border-gray-700 rounded-xl py-2 pl-9 pr-3 text-xs text-white focus:outline-none focus:border-cyan-500">
                <i data-lucide="search" class="w-4 h-4 text-gray-400 absolute left-3 top-2.5"></i>
            </div>
            <button type="submit" class="px-3.5 py-2 rounded-xl bg-gray-800 hover:bg-gray-700 text-gray-200 text-xs font-semibold">
                Lọc
            </button>
        </form>

        <a href="{{ route('admin.stories.create') }}" class="px-4 py-2.5 rounded-xl bg-gradient-to-r from-cyan-500 to-indigo-600 hover:from-cyan-400 hover:to-indigo-500 text-white font-bold text-xs flex items-center gap-1.5 shadow-md shadow-cyan-500/20 whitespace-nowrap">
            <i data-lucide="plus" class="w-4 h-4"></i> Đăng Truyện Mới
        </a>
    </div>

    <!-- Stories Table -->
    <div class="bg-gray-900/60 border border-gray-800 rounded-3xl overflow-hidden shadow-xl">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs">
                <thead>
                    <tr class="border-b border-gray-800 text-gray-400 uppercase text-[10px] bg-gray-900/80">
                        <th class="py-3.5 px-4">Truyện</th>
                        <th class="py-3.5 px-4">Tác giả / MC</th>
                        <th class="py-3.5 px-4">Danh mục</th>
                        <th class="py-3.5 px-4">Định dạng</th>
                        <th class="py-3.5 px-4">Số chương</th>
                        <th class="py-3.5 px-4">Lượt xem</th>
                        <th class="py-3.5 px-4 text-right">Hành động</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-800/60 text-gray-300">
                    @forelse($stories as $story)
                    <tr class="hover:bg-gray-800/40 transition-colors">
                        <td class="py-3.5 px-4 flex items-center gap-3">
                            <img src="{{ $story->cover_image }}" alt="{{ $story->title }}" class="w-10 h-13 rounded-lg object-cover flex-shrink-0 bg-gray-800 border border-gray-700/50">
                            <div>
                                <a href="{{ route('stories.show', $story->slug) }}" target="_blank" class="font-bold text-white hover:text-cyan-400 transition-colors block">
                                    {{ $story->title }}
                                </a>
                                <span class="text-[10px] text-gray-500">Cập nhật: {{ $story->updated_at->format('d/m/Y') }}</span>
                            </div>
                        </td>
                        <td class="py-3.5 px-4">
                            <div class="font-medium text-gray-200">{{ $story->author }}</div>
                            @if($story->narrator)
                            <div class="text-[10px] text-pink-400">MC: {{ $story->narrator }}</div>
                            @endif
                        </td>
                        <td class="py-3.5 px-4">
                            <span class="px-2 py-0.5 rounded bg-gray-800 text-gray-300 text-[10px]">
                                {{ $story->category->name ?? '---' }}
                            </span>
                        </td>
                        <td class="py-3.5 px-4">
                            @if($story->format === 'both')
                            <span class="px-2 py-0.5 rounded bg-indigo-500/20 text-indigo-300 text-[10px] font-bold">Chữ + Audio</span>
                            @elseif($story->format === 'audio')
                            <span class="px-2 py-0.5 rounded bg-pink-500/20 text-pink-300 text-[10px] font-bold">Audio</span>
                            @else
                            <span class="px-2 py-0.5 rounded bg-emerald-500/20 text-emerald-300 text-[10px] font-bold">Chữ</span>
                            @endif
                        </td>
                        <td class="py-3.5 px-4">
                            <a href="{{ route('admin.stories.chapters.index', $story->id) }}" class="px-2.5 py-1 rounded-lg bg-cyan-500/10 text-cyan-400 hover:bg-cyan-500 hover:text-black font-bold text-[11px] transition-colors inline-flex items-center gap-1">
                                <i data-lucide="list" class="w-3 h-3"></i> {{ $story->chapters_count }} chương
                            </a>
                        </td>
                        <td class="py-3.5 px-4 font-mono">{{ number_format($story->view_count) }}</td>
                        <td class="py-3.5 px-4 text-right">
                            <div class="flex items-center justify-end gap-2">
                                <a href="{{ route('admin.stories.chapters.create', $story->id) }}" class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl bg-gradient-to-r from-cyan-500/15 to-indigo-500/15 border border-cyan-500/30 text-cyan-300 hover:bg-cyan-500 hover:text-black font-bold text-xs transition-all shadow-sm group" title="Tải lên Audio hoặc thêm chương mới">
                                    <i data-lucide="cloud-upload" class="w-3.5 h-3.5 text-cyan-400 group-hover:text-black"></i> Đăng Audio
                                </a>
                                <a href="{{ route('admin.stories.edit', $story->id) }}" class="p-1.5 rounded-lg bg-gray-800 hover:bg-gray-700 text-gray-300 transition-colors" title="Sửa thông tin truyện">
                                    <i data-lucide="edit-3" class="w-4 h-4"></i>
                                </a>
                                <form action="{{ route('admin.stories.destroy', $story->id) }}" method="POST" onsubmit="return confirm('Bạn có chắc chắn muốn xóa bộ truyện này không?')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="p-1.5 rounded-lg bg-red-500/10 text-red-400 hover:bg-red-500 hover:text-white transition-colors" title="Xóa truyện">
                                        <i data-lucide="trash-2" class="w-4 h-4"></i>
                                    </button>
                                </form>
                            </div>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="7" class="py-12 text-center text-gray-500">Chưa có truyện nào trong hệ thống.</td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="p-4 border-t border-gray-800">
            {{ $stories->links() }}
        </div>
    </div>

</div>
@endsection
