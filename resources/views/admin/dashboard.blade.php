@extends('layouts.admin')

@section('title', 'Bảng Điều Khiển Quản Trị - BunAudio CMS')
@section('page_title', 'Tổng Quan Hệ Thống')

@section('content')
<div class="space-y-6">

    <!-- 1. Stats Overview Cards -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
        <!-- Total Stories -->
        <div class="p-5 rounded-2xl bg-gray-900/60 border border-gray-800 flex items-center justify-between">
            <div>
                <span class="text-xs text-gray-400 font-semibold uppercase">Tổng Số Truyện</span>
                <h3 class="text-2xl font-extrabold text-white mt-1">{{ number_format($stats['total_stories']) }}</h3>
            </div>
            <div class="w-12 h-12 rounded-xl bg-cyan-500/10 text-cyan-400 flex items-center justify-center">
                <i data-lucide="book-marked" class="w-6 h-6"></i>
            </div>
        </div>

        <!-- Total Chapters -->
        <div class="p-5 rounded-2xl bg-gray-900/60 border border-gray-800 flex items-center justify-between">
            <div>
                <span class="text-xs text-gray-400 font-semibold uppercase">Tổng Số Chương</span>
                <h3 class="text-2xl font-extrabold text-white mt-1">{{ number_format($stats['total_chapters']) }}</h3>
            </div>
            <div class="w-12 h-12 rounded-xl bg-indigo-500/10 text-indigo-400 flex items-center justify-center">
                <i data-lucide="file-text" class="w-6 h-6"></i>
            </div>
        </div>

        <!-- Total Audio Chapters -->
        <div class="p-5 rounded-2xl bg-gray-900/60 border border-gray-800 flex items-center justify-between">
            <div>
                <span class="text-xs text-gray-400 font-semibold uppercase">Chương Audio</span>
                <h3 class="text-2xl font-extrabold text-pink-400 mt-1">{{ number_format($stats['total_audio_chapters']) }}</h3>
            </div>
            <div class="w-12 h-12 rounded-xl bg-pink-500/10 text-pink-400 flex items-center justify-center">
                <i data-lucide="headphones" class="w-6 h-6"></i>
            </div>
        </div>

        <!-- Total Views -->
        <div class="p-5 rounded-2xl bg-gray-900/60 border border-gray-800 flex items-center justify-between">
            <div>
                <span class="text-xs text-gray-400 font-semibold uppercase">Tổng Lượt Xem</span>
                <h3 class="text-2xl font-extrabold text-amber-400 mt-1">{{ number_format($stats['total_views']) }}</h3>
            </div>
            <div class="w-12 h-12 rounded-xl bg-amber-500/10 text-amber-400 flex items-center justify-center">
                <i data-lucide="eye" class="w-6 h-6"></i>
            </div>
        </div>
    </div>

    <!-- 2. Quick Actions Banner -->
    <div class="p-6 rounded-3xl bg-gradient-to-r from-cyan-950/40 via-indigo-950/30 to-gray-900 border border-gray-800 flex flex-col sm:flex-row items-center justify-between gap-4">
        <div>
            <h3 class="text-lg font-bold text-white">Bạn muốn đăng truyện hoặc cập nhật chương mới?</h3>
            <p class="text-xs text-gray-400 mt-0.5">Thêm truyện mới với đầy đủ định dạng chữ và audio streaming.</p>
        </div>
        <div class="flex items-center gap-2">
            <a href="{{ route('admin.stories.create') }}" class="px-4 py-2.5 rounded-xl bg-cyan-500 hover:bg-cyan-400 text-black font-bold text-xs shadow-lg shadow-cyan-500/20 transition-all flex items-center gap-1.5">
                <i data-lucide="plus" class="w-4 h-4"></i> Đăng Truyện Mới
            </a>
            <a href="{{ route('admin.stories.index') }}" class="px-4 py-2.5 rounded-xl bg-gray-800 hover:bg-gray-700 text-gray-200 font-semibold text-xs transition-colors">
                Xem Tất Cả Truyện
            </a>
        </div>
    </div>

    <!-- 3. Recent Stories Table -->
    <div class="bg-gray-900/60 border border-gray-800 rounded-3xl p-6 space-y-4">
        <div class="flex items-center justify-between">
            <h3 class="text-sm font-bold text-white flex items-center gap-2">
                <i data-lucide="clock" class="w-4 h-4 text-cyan-400"></i> Truyện Mới Đăng Gần Đây
            </h3>
            <a href="{{ route('admin.stories.index') }}" class="text-xs text-cyan-400 hover:underline">Xem tất cả</a>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs">
                <thead>
                    <tr class="border-b border-gray-800 text-gray-400 uppercase text-[10px]">
                        <th class="py-3 px-4">Truyện</th>
                        <th class="py-3 px-4">Tác giả / MC</th>
                        <th class="py-3 px-4">Danh mục</th>
                        <th class="py-3 px-4">Định dạng</th>
                        <th class="py-3 px-4">Lượt xem</th>
                        <th class="py-3 px-4 text-right">Thao tác</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-800/60 text-gray-300">
                    @foreach($recentStories as $story)
                    <tr class="hover:bg-gray-800/40 transition-colors">
                        <td class="py-3 px-4 flex items-center gap-3">
                            <img src="{{ $story->cover_image }}" alt="{{ $story->title }}" class="w-9 h-12 rounded object-cover flex-shrink-0 bg-gray-800">
                            <div>
                                <span class="font-bold text-white block">{{ $story->title }}</span>
                                <span class="text-[10px] text-gray-500">{{ $story->created_at->format('d/m/Y H:i') }}</span>
                            </div>
                        </td>
                        <td class="py-3 px-4">
                            <div>{{ $story->author }}</div>
                            @if($story->narrator)
                            <div class="text-[10px] text-pink-400">MC: {{ $story->narrator }}</div>
                            @endif
                        </td>
                        <td class="py-3 px-4">
                            <span class="px-2 py-0.5 rounded bg-gray-800 text-gray-300 text-[10px]">
                                {{ $story->category->name ?? '---' }}
                            </span>
                        </td>
                        <td class="py-3 px-4">
                            @if($story->format === 'both')
                            <span class="px-2 py-0.5 rounded bg-indigo-500/20 text-indigo-300 text-[10px] font-bold">Chữ + Audio</span>
                            @elseif($story->format === 'audio')
                            <span class="px-2 py-0.5 rounded bg-pink-500/20 text-pink-300 text-[10px] font-bold">Audio</span>
                            @else
                            <span class="px-2 py-0.5 rounded bg-emerald-500/20 text-emerald-300 text-[10px] font-bold">Chữ</span>
                            @endif
                        </td>
                        <td class="py-3 px-4 font-mono">{{ number_format($story->view_count) }}</td>
                        <td class="py-3 px-4 text-right">
                            <div class="flex items-center justify-end gap-1.5">
                                <a href="{{ route('admin.stories.chapters.index', $story->id) }}" class="p-1.5 rounded-lg bg-gray-800 hover:bg-gray-700 text-cyan-400" title="Quản lý chương">
                                    <i data-lucide="list" class="w-3.5 h-3.5"></i>
                                </a>
                                <a href="{{ route('admin.stories.edit', $story->id) }}" class="p-1.5 rounded-lg bg-gray-800 hover:bg-gray-700 text-gray-300" title="Chỉnh sửa">
                                    <i data-lucide="edit-3" class="w-3.5 h-3.5"></i>
                                </a>
                            </div>
                        </td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>

</div>
@endsection
