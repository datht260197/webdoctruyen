@extends('layouts.admin')

@section('title', 'Đăng Truyện Mới - BunAudio CMS')
@section('page_title', 'Đăng Bộ Truyện Mới')

@section('content')
<div class="max-w-4xl mx-auto space-y-6">

    <div class="flex items-center justify-between">
        <a href="{{ route('admin.stories.index') }}" class="text-xs text-gray-400 hover:text-white flex items-center gap-1.5 transition-colors">
            <i data-lucide="arrow-left" class="w-4 h-4"></i> Quay lại danh sách truyện
        </a>
    </div>

    <form action="{{ route('admin.stories.store') }}" method="POST" class="bg-gray-900/60 border border-gray-800 rounded-3xl p-6 sm:p-8 space-y-6">
        @csrf

        <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
            <!-- Title -->
            <div class="space-y-1.5">
                <label class="block text-xs font-semibold text-gray-300">Tên Truyện <span class="text-red-400">*</span></label>
                <input type="text" name="title" value="{{ old('title') }}" required placeholder="Ví dụ: Phàm Nhân Tu Tiên" class="w-full bg-gray-800 border border-gray-700 rounded-xl py-2 px-3.5 text-xs text-white focus:outline-none focus:border-cyan-500">
            </div>

            <!-- Slug -->
            <div class="space-y-1.5">
                <label class="block text-xs font-semibold text-gray-300">Đường dẫn Slug (Tùy chọn)</label>
                <input type="text" name="slug" value="{{ old('slug') }}" placeholder="Tự tạo theo tên nếu để trống" class="w-full bg-gray-800 border border-gray-700 rounded-xl py-2 px-3.5 text-xs text-white focus:outline-none focus:border-cyan-500">
            </div>

            <!-- Author -->
            <div class="space-y-1.5">
                <label class="block text-xs font-semibold text-gray-300">Tác Giả <span class="text-red-400">*</span></label>
                <input type="text" name="author" value="{{ old('author', 'Đang cập nhật') }}" required class="w-full bg-gray-800 border border-gray-700 rounded-xl py-2 px-3.5 text-xs text-white focus:outline-none focus:border-cyan-500">
            </div>

            <!-- Narrator -->
            <div class="space-y-1.5">
                <label class="block text-xs font-semibold text-gray-300">Người Đọc / MC Audio</label>
                <input type="text" name="narrator" value="{{ old('narrator') }}" placeholder="Ví dụ: MC Tiến Thành" class="w-full bg-gray-800 border border-gray-700 rounded-xl py-2 px-3.5 text-xs text-white focus:outline-none focus:border-cyan-500">
            </div>

            <!-- Category -->
            <div class="space-y-1.5">
                <label class="block text-xs font-semibold text-gray-300">Danh Mục Chính <span class="text-red-400">*</span></label>
                <select name="category_id" required class="w-full bg-gray-800 border border-gray-700 rounded-xl py-2 px-3 text-xs text-white focus:outline-none focus:border-cyan-500">
                    <option value="">-- Chọn danh mục --</option>
                    @foreach($categories as $category)
                    <option value="{{ $category->id }}" {{ old('category_id') == $category->id ? 'selected' : '' }}>
                        {{ $category->name }}
                    </option>
                    @endforeach
                </select>
            </div>

            <!-- Format -->
            <div class="space-y-1.5">
                <label class="block text-xs font-semibold text-gray-300">Định Dạng Phát Hành</label>
                <select name="format" class="w-full bg-gray-800 border border-gray-700 rounded-xl py-2 px-3 text-xs text-white focus:outline-none focus:border-cyan-500">
                    <option value="both" {{ old('format') == 'both' ? 'selected' : '' }}>Cả Truyện Chữ & Audio (Khuyên Dùng)</option>
                    <option value="audio" {{ old('format') == 'audio' ? 'selected' : '' }}>Chuyên Audio</option>
                    <option value="text" {{ old('format') == 'text' ? 'selected' : '' }}>Chỉ Truyện Chữ</option>
                </select>
            </div>

            <!-- Status -->
            <div class="space-y-1.5">
                <label class="block text-xs font-semibold text-gray-300">Tình Trạng Ra Chương</label>
                <select name="status" class="w-full bg-gray-800 border border-gray-700 rounded-xl py-2 px-3 text-xs text-white focus:outline-none focus:border-cyan-500">
                    <option value="ongoing" {{ old('status') == 'ongoing' ? 'selected' : '' }}>Đang ra (Chưa hoàn thành)</option>
                    <option value="completed" {{ old('status') == 'completed' ? 'selected' : '' }}>Đã hoàn thành (Full)</option>
                </select>
            </div>

            <!-- Cover Image URL -->
            <div class="space-y-1.5">
                <label class="block text-xs font-semibold text-gray-300">Đường Dẫn Ảnh Bìa (URL)</label>
                <input type="url" name="cover_image" value="{{ old('cover_image') }}" placeholder="https://domain.com/anh-bia.jpg" class="w-full bg-gray-800 border border-gray-700 rounded-xl py-2 px-3.5 text-xs text-white focus:outline-none focus:border-cyan-500">
            </div>
        </div>

        <!-- Genres Checkboxes -->
        <div class="space-y-2">
            <label class="block text-xs font-semibold text-gray-300">Thể Loại Gắn Kèm</label>
            <div class="grid grid-cols-2 sm:grid-cols-4 gap-2.5 p-3 rounded-2xl bg-gray-800/40 border border-gray-700/60">
                @foreach($genres as $genre)
                <label class="flex items-center gap-2 cursor-pointer text-xs text-gray-300 hover:text-white">
                    <input type="checkbox" name="genres[]" value="{{ $genre->id }}" class="rounded bg-gray-800 border-gray-700 text-cyan-500 focus:ring-0">
                    <span>{{ $genre->name }}</span>
                </label>
                @endforeach
            </div>
        </div>

        <!-- Description -->
        <div class="space-y-1.5">
            <label class="block text-xs font-semibold text-gray-300">Tóm Tắt Giới Thiệu Truyện</label>
            <textarea name="description" rows="5" placeholder="Nhập tóm tắt cốt truyện..." class="w-full bg-gray-800 border border-gray-700 rounded-xl p-3.5 text-xs text-white focus:outline-none focus:border-cyan-500 leading-relaxed">{{ old('description') }}</textarea>
        </div>

        <!-- Featured Checkbox -->
        <div>
            <label class="flex items-center gap-2 cursor-pointer text-xs text-gray-300">
                <input type="checkbox" name="is_featured" value="1" {{ old('is_featured') ? 'checked' : '' }} class="rounded bg-gray-800 border-gray-700 text-cyan-500 focus:ring-0">
                <span class="font-semibold text-amber-400">Đánh dấu là Truyện Nổi Bật (Hiển thị Banner Trang chủ)</span>
            </label>
        </div>

        <!-- Submit Button -->
        <div class="pt-4 border-t border-gray-800 flex items-center justify-end gap-3">
            <a href="{{ route('admin.stories.index') }}" class="px-4 py-2 rounded-xl bg-gray-800 text-gray-300 text-xs font-semibold hover:bg-gray-700">
                Hủy bỏ
            </a>
            <button type="submit" class="px-6 py-2.5 rounded-xl bg-gradient-to-r from-cyan-500 to-indigo-600 hover:from-cyan-400 hover:to-indigo-500 text-white font-bold text-xs shadow-lg shadow-cyan-500/25 transition-all">
                Đăng Bộ Truyện Này
            </button>
        </div>
    </form>

</div>
@endsection
