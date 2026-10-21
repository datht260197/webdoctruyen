@extends('layouts.admin')

@section('title', 'Sửa Truyện: ' . $story->title . ' - BunAudio CMS')
@section('page_title', 'Chỉnh Sửa Bộ Truyện')

@section('content')
<div class="max-w-4xl mx-auto space-y-6">

    <div class="flex items-center justify-between">
        <a href="{{ route('admin.stories.index') }}" class="text-xs text-gray-400 hover:text-white flex items-center gap-1.5 transition-colors">
            <i data-lucide="arrow-left" class="w-4 h-4"></i> Quay lại danh sách truyện
        </a>

        <a href="{{ route('admin.stories.chapters.index', $story->id) }}" class="px-3.5 py-1.5 rounded-xl bg-cyan-500/10 text-cyan-400 hover:bg-cyan-500 hover:text-black font-semibold text-xs flex items-center gap-1.5 transition-colors">
            <i data-lucide="list" class="w-4 h-4"></i> Quản lý các chương ({{ $story->chapters->count() }})
        </a>
    </div>

    <form action="{{ route('admin.stories.update', $story->id) }}" method="POST" class="bg-gray-900/60 border border-gray-800 rounded-3xl p-6 sm:p-8 space-y-6">
        @csrf
        @method('PUT')

        <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
            <!-- Title -->
            <div class="space-y-1.5">
                <label class="block text-xs font-semibold text-gray-300">Tên Truyện <span class="text-red-400">*</span></label>
                <input type="text" name="title" value="{{ old('title', $story->title) }}" required class="w-full bg-gray-800 border border-gray-700 rounded-xl py-2 px-3.5 text-xs text-white focus:outline-none focus:border-cyan-500">
            </div>

            <!-- Slug -->
            <div class="space-y-1.5">
                <label class="block text-xs font-semibold text-gray-300">Đường dẫn Slug <span class="text-red-400">*</span></label>
                <input type="text" name="slug" value="{{ old('slug', $story->slug) }}" required class="w-full bg-gray-800 border border-gray-700 rounded-xl py-2 px-3.5 text-xs text-white focus:outline-none focus:border-cyan-500">
            </div>

            <!-- Author -->
            <div class="space-y-1.5">
                <label class="block text-xs font-semibold text-gray-300">Tác Giả <span class="text-red-400">*</span></label>
                <input type="text" name="author" value="{{ old('author', $story->author) }}" required class="w-full bg-gray-800 border border-gray-700 rounded-xl py-2 px-3.5 text-xs text-white focus:outline-none focus:border-cyan-500">
            </div>

            <!-- Narrator -->
            <div class="space-y-1.5">
                <label class="block text-xs font-semibold text-gray-300">Người Đọc / MC Audio</label>
                <input type="text" name="narrator" value="{{ old('narrator', $story->narrator) }}" class="w-full bg-gray-800 border border-gray-700 rounded-xl py-2 px-3.5 text-xs text-white focus:outline-none focus:border-cyan-500">
            </div>

            <!-- Category -->
            <div class="space-y-1.5">
                <label class="block text-xs font-semibold text-gray-300">Danh Mục Chính <span class="text-red-400">*</span></label>
                <select name="category_id" required class="w-full bg-gray-800 border border-gray-700 rounded-xl py-2 px-3 text-xs text-white focus:outline-none focus:border-cyan-500">
                    @foreach($categories as $category)
                    <option value="{{ $category->id }}" {{ old('category_id', $story->category_id) == $category->id ? 'selected' : '' }}>
                        {{ $category->name }}
                    </option>
                    @endforeach
                </select>
            </div>

            <!-- Format -->
            <div class="space-y-1.5">
                <label class="block text-xs font-semibold text-gray-300">Định Dạng Phát Hành</label>
                <select name="format" class="w-full bg-gray-800 border border-gray-700 rounded-xl py-2 px-3 text-xs text-white focus:outline-none focus:border-cyan-500">
                    <option value="both" {{ old('format', $story->format) == 'both' ? 'selected' : '' }}>Cả Truyện Chữ & Audio</option>
                    <option value="audio" {{ old('format', $story->format) == 'audio' ? 'selected' : '' }}>Chuyên Audio</option>
                    <option value="text" {{ old('format', $story->format) == 'text' ? 'selected' : '' }}>Chỉ Truyện Chữ</option>
                </select>
            </div>

            <!-- Status -->
            <div class="space-y-1.5">
                <label class="block text-xs font-semibold text-gray-300">Tình Trạng Ra Chương</label>
                <select name="status" class="w-full bg-gray-800 border border-gray-700 rounded-xl py-2 px-3 text-xs text-white focus:outline-none focus:border-cyan-500">
                    <option value="ongoing" {{ old('status', $story->status) == 'ongoing' ? 'selected' : '' }}>Đang ra</option>
                    <option value="completed" {{ old('status', $story->status) == 'completed' ? 'selected' : '' }}>Đã hoàn thành (Full)</option>
                </select>
            </div>

            <!-- Cover Image URL -->
            <div class="space-y-1.5">
                <label class="block text-xs font-semibold text-gray-300">Đường Dẫn Ảnh Bìa (URL)</label>
                <input type="url" name="cover_image" value="{{ old('cover_image', $story->cover_image) }}" class="w-full bg-gray-800 border border-gray-700 rounded-xl py-2 px-3.5 text-xs text-white focus:outline-none focus:border-cyan-500">
            </div>
        </div>

        <!-- Genres Checkboxes -->
        <div class="space-y-2">
            <label class="block text-xs font-semibold text-gray-300">Thể Loại Gắn Kèm</label>
            <div class="grid grid-cols-2 sm:grid-cols-4 gap-2.5 p-3 rounded-2xl bg-gray-800/40 border border-gray-700/60">
                @foreach($genres as $genre)
                <label class="flex items-center gap-2 cursor-pointer text-xs text-gray-300 hover:text-white">
                    <input type="checkbox" name="genres[]" value="{{ $genre->id }}" {{ in_array($genre->id, old('genres', $storyGenreIds)) ? 'checked' : '' }} class="rounded bg-gray-800 border-gray-700 text-cyan-500 focus:ring-0">
                    <span>{{ $genre->name }}</span>
                </label>
                @endforeach
            </div>
        </div>

        <!-- Description -->
        <div class="space-y-1.5">
            <label class="block text-xs font-semibold text-gray-300">Tóm Tắt Giới Thiệu Truyện</label>
            <textarea name="description" rows="5" class="w-full bg-gray-800 border border-gray-700 rounded-xl p-3.5 text-xs text-white focus:outline-none focus:border-cyan-500 leading-relaxed">{{ old('description', $story->description) }}</textarea>
        </div>

        <!-- Featured Checkbox -->
        <div>
            <label class="flex items-center gap-2 cursor-pointer text-xs text-gray-300">
                <input type="checkbox" name="is_featured" value="1" {{ old('is_featured', $story->is_featured) ? 'checked' : '' }} class="rounded bg-gray-800 border-gray-700 text-cyan-500 focus:ring-0">
                <span class="font-semibold text-amber-400">Đánh dấu là Truyện Nổi Bật (Hiển thị Banner Trang chủ)</span>
            </label>
        </div>

        <!-- Submit Button -->
        <div class="pt-4 border-t border-gray-800 flex items-center justify-end gap-3">
            <a href="{{ route('admin.stories.index') }}" class="px-4 py-2 rounded-xl bg-gray-800 text-gray-300 text-xs font-semibold hover:bg-gray-700">
                Hủy bỏ
            </a>
            <button type="submit" class="px-6 py-2.5 rounded-xl bg-cyan-500 hover:bg-cyan-400 text-black font-bold text-xs shadow-lg shadow-cyan-500/20 transition-all">
                Lưu Thay Đổi
            </button>
        </div>
    </form>

</div>
@endsection
