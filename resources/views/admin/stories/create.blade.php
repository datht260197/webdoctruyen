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

    <form action="{{ route('admin.stories.store') }}" method="POST" enctype="multipart/form-data" class="bg-gray-900/60 border border-gray-800 rounded-3xl p-6 sm:p-8 space-y-6">
        @csrf

        <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
            <!-- Title -->
            <div class="space-y-1.5">
                <label class="block text-xs font-semibold text-gray-300">Tên Truyện <span class="text-red-400">*</span></label>
                <input type="text" name="title" id="story_title_input" value="{{ old('title') }}" required placeholder="Ví dụ: Phàm Nhân Tu Tiên" class="w-full bg-gray-800 border border-gray-700 rounded-xl py-2 px-3.5 text-xs text-white focus:outline-none focus:border-cyan-500">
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
                <select name="format" id="story_format_select" onchange="handleFormatChange(this.value)" class="w-full bg-gray-800 border border-gray-700 rounded-xl py-2 px-3 text-xs text-white focus:outline-none focus:border-cyan-500">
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

        <!-- ==================== TẢI LÊN AUDIO GOOGLE DRIVE KHỞI TẠO (TÙY CHỌN) ==================== -->
        <div id="initial_audio_box" class="space-y-4 p-5 rounded-3xl bg-gradient-to-br from-indigo-950/30 to-purple-950/20 border-2 border-indigo-700/50 shadow-xl">
            <div class="flex items-center justify-between">
                <div class="flex items-center gap-2.5">
                    <div class="w-8 h-8 rounded-xl bg-cyan-500/20 flex items-center justify-center text-cyan-400">
                        <i data-lucide="headphones" class="w-4 h-4"></i>
                    </div>
                    <div>
                        <h3 class="text-xs font-bold text-white flex items-center gap-2">
                            Tải Lên Audio Chương 1 (Google Drive API)
                            <span class="text-[10px] bg-cyan-500/20 text-cyan-300 px-2 py-0.5 rounded font-normal">Tùy Chọn</span>
                        </h3>
                        <p class="text-[11px] text-gray-400">Bạn có thể tải file audio chương đầu tiên ngay tại đây hoặc tạo bộ truyện trước rồi đăng nhiều chương sau.</p>
                    </div>
                </div>
                <span class="text-[10px] text-indigo-300 bg-indigo-900/60 border border-indigo-700/50 px-2.5 py-1 rounded-full font-medium hidden sm:inline-block">
                    Proxy Streaming 206
                </span>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-3 gap-4 pt-2">
                <!-- Chapter 1 Title -->
                <div class="md:col-span-2 space-y-1.5">
                    <label class="block text-xs font-semibold text-gray-300">Tiêu Đề Chương 1</label>
                    <input type="text" name="chapter_1_title" id="chapter_1_title_input" value="{{ old('chapter_1_title', 'Chương 1: Mở Đầu') }}" placeholder="Chương 1: Mở Đầu" class="w-full bg-gray-800 border border-gray-700 rounded-xl py-2 px-3.5 text-xs text-white focus:outline-none focus:border-cyan-500">
                </div>

                <!-- Duration -->
                <div class="space-y-1.5">
                    <label class="block text-xs font-semibold text-gray-300">Thời Lượng (Giây)</label>
                    <input type="number" name="audio_duration" id="story_audio_duration" value="{{ old('audio_duration', 0) }}" placeholder="Tự đo khi chọn file" class="w-full bg-gray-800 border border-gray-700 rounded-xl py-2 px-3.5 text-xs text-white focus:outline-none focus:border-cyan-500 font-mono">
                </div>
            </div>

            <!-- Drag and drop audio upload zone -->
            <div id="story_upload_dropzone" class="border-2 border-dashed border-gray-700 hover:border-cyan-500/70 bg-gray-900/50 rounded-2xl p-5 text-center transition-all cursor-pointer relative group">
                <input type="file" id="story_audio_file_input" name="audio_file" accept=".mp3,.m4a,.wav,.aac,.ogg,audio/*" class="absolute inset-0 w-full h-full opacity-0 cursor-pointer z-10" onchange="handleStoryAudioSelected(this)">
                
                <div class="space-y-2 pointer-events-none">
                    <div class="w-12 h-12 mx-auto rounded-2xl bg-cyan-500/20 flex items-center justify-center text-cyan-400 group-hover:scale-110 transition-transform">
                        <i data-lucide="cloud-upload" class="w-6 h-6"></i>
                    </div>
                    <div class="text-xs font-bold text-gray-200">
                        Kéo thả file âm thanh vào đây, hoặc <span class="text-cyan-400 underline">bấm để chọn file audio</span>
                    </div>
                    <p class="text-[11px] text-gray-400">
                        Hỗ trợ MP3, M4A, WAV, AAC (Tối đa 200MB). Tự động đẩy lên Google Drive API và tạo luồng proxy stream.
                    </p>
                </div>
            </div>

            <!-- Upload progress bar -->
            <div id="story_upload_progress" class="hidden space-y-2 bg-gray-900/80 p-3.5 rounded-xl border border-gray-800">
                <div class="flex items-center justify-between text-xs">
                    <span id="story_status_text" class="text-cyan-400 font-semibold flex items-center gap-1.5">
                        <i data-lucide="loader-2" class="w-3.5 h-3.5 animate-spin"></i> Đang tải lên Google Drive API...
                    </span>
                    <span id="story_percent_text" class="font-mono text-white font-bold">0%</span>
                </div>
                <div class="w-full bg-gray-800 rounded-full h-2 overflow-hidden">
                    <div id="story_progress_bar" class="bg-gradient-to-r from-cyan-500 to-indigo-500 h-2 rounded-full transition-all duration-300 w-0"></div>
                </div>
            </div>

            <!-- Hidden Google Drive file ID input -->
            <input type="hidden" id="story_drive_file_id" name="google_drive_file_id" value="{{ old('google_drive_file_id') }}">

            <!-- Manual link input fallback -->
            <div class="space-y-1.5 pt-1">
                <div class="flex items-center justify-between">
                    <label class="text-[11px] font-semibold text-gray-400">Hoặc dán liên kết Google Drive chia sẻ:</label>
                    <button type="button" onclick="testStoryAudio()" id="story_test_audio_btn" class="px-2.5 py-0.5 rounded-md bg-pink-600 hover:bg-pink-500 text-white font-semibold text-[10px] transition-colors hidden">
                        Nghe Thử Audio
                    </button>
                </div>
                <div class="relative">
                    <input type="text" id="story_audio_url_input" name="audio_url" value="{{ old('audio_url') }}" oninput="checkStoryDriveLink(this.value)" placeholder="https://drive.google.com/file/d/1abcXYZ.../view?usp=sharing hoặc ID file" class="w-full bg-gray-800 border border-gray-700 rounded-xl py-2 pl-9 pr-3 text-xs text-white focus:outline-none focus:border-cyan-500 font-mono">
                    <i data-lucide="link" class="w-4 h-4 text-gray-400 absolute left-3 top-2.5"></i>
                </div>
            </div>

            <!-- Google Drive badge -->
            <div id="story_drive_badge" class="hidden p-3 rounded-xl bg-cyan-500/10 border border-cyan-500/30 text-xs text-cyan-300 flex items-center justify-between">
                <span class="flex items-center gap-2">
                    <i data-lucide="check-circle-2" class="w-4 h-4 text-cyan-400"></i>
                    <span>Đã nhận diện Google Drive ID: <strong id="story_drive_id_span" class="font-mono text-white"></strong></span>
                </span>
                <span class="text-[10px] bg-cyan-500/20 text-cyan-300 px-2 py-0.5 rounded font-bold uppercase tracking-wider">
                    Sẵn sàng lưu
                </span>
            </div>

            <!-- Audio test player -->
            <audio id="story_preview_audio" controls class="w-full h-8 hidden mt-2"></audio>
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
            <button type="submit" id="submit_story_btn" class="px-6 py-2.5 rounded-xl bg-gradient-to-r from-cyan-500 to-indigo-600 hover:from-cyan-400 hover:to-indigo-500 text-white font-bold text-xs shadow-lg shadow-cyan-500/25 transition-all">
                Đăng Bộ Truyện Này
            </button>
        </div>
    </form>

</div>

<script>
function extractDriveId(url) {
    if (!url) return null;
    let match = url.match(/\/file\/d\/([a-zA-Z0-9_-]+)/);
    if (match) return match[1];
    match = url.match(/[?&]id=([a-zA-Z0-9_-]+)/);
    if (match) return match[1];
    if (/^[a-zA-Z0-9_-]{25,50}$/.test(url.trim())) return url.trim();
    return null;
}

function checkStoryDriveLink(val) {
    const driveId = extractDriveId(val);
    const badge = document.getElementById('story_drive_badge');
    const idSpan = document.getElementById('story_drive_id_span');
    const testBtn = document.getElementById('story_test_audio_btn');
    const hiddenId = document.getElementById('story_drive_file_id');

    if (driveId) {
        badge.classList.remove('hidden');
        idSpan.textContent = driveId;
        hiddenId.value = driveId;
        testBtn.classList.remove('hidden');
    } else if (val.startsWith('http://') || val.startsWith('https://')) {
        badge.classList.add('hidden');
        testBtn.classList.remove('hidden');
    } else {
        badge.classList.add('hidden');
        testBtn.classList.add('hidden');
    }
}

function testStoryAudio() {
    const val = document.getElementById('story_audio_url_input').value;
    const driveId = extractDriveId(val);
    const audio = document.getElementById('story_preview_audio');
    
    if (driveId) {
        audio.src = `https://docs.google.com/uc?export=download&id=${driveId}`;
    } else {
        audio.src = val;
    }
    audio.classList.remove('hidden');
    audio.play();
}

function handleStoryAudioSelected(input) {
    const file = input.files[0];
    if (!file) return;

    // Detect duration
    try {
        const audioObj = new Audio(URL.createObjectURL(file));
        audioObj.addEventListener('loadedmetadata', function() {
            const durationInput = document.getElementById('story_audio_duration');
            if (audioObj.duration && (!durationInput.value || durationInput.value === '0')) {
                durationInput.value = Math.round(audioObj.duration);
            }
        });
    } catch (e) {
        console.warn('Could not read duration', e);
    }

    // AJAX upload directly to Google Drive API
    const progress = document.getElementById('story_upload_progress');
    const bar = document.getElementById('story_progress_bar');
    const percent = document.getElementById('story_percent_text');
    const status = document.getElementById('story_status_text');
    const submitBtn = document.getElementById('submit_story_btn');

    progress.classList.remove('hidden');
    bar.style.width = '0%';
    percent.textContent = '0%';
    status.innerHTML = '<i data-lucide="loader-2" class="w-3.5 h-3.5 animate-spin"></i> Đang tải lên Google Drive API...';
    if (window.lucide) lucide.createIcons();
    submitBtn.disabled = true;

    const formData = new FormData();
    formData.append('audio_file', file);
    formData.append('title', document.getElementById('chapter_1_title_input').value || document.getElementById('story_title_input').value);
    formData.append('_token', '{{ csrf_token() }}');

    const xhr = new XMLHttpRequest();
    xhr.open('POST', '{{ route('admin.drive.upload') }}', true);

    xhr.upload.onprogress = function(e) {
        if (e.lengthComputable) {
            const p = Math.round((e.loaded / e.total) * 100);
            bar.style.width = p + '%';
            percent.textContent = p + '%';
        }
    };

    xhr.onload = function() {
        submitBtn.disabled = false;
        if (xhr.status >= 200 && xhr.status < 300) {
            try {
                const res = JSON.parse(xhr.responseText);
                if (res.success) {
                    bar.style.width = '100%';
                    percent.textContent = '100%';
                    status.innerHTML = '<span class="text-emerald-400 flex items-center gap-1"><i data-lucide="check" class="w-3.5 h-3.5"></i> ' + (res.message || 'Tải lên hoàn tất!') + '</span>';
                    
                    document.getElementById('story_audio_url_input').value = res.direct_url;
                    document.getElementById('story_drive_file_id').value = res.file_id;
                    checkStoryDriveLink(res.file_id);

                    if (window.lucide) lucide.createIcons();
                } else {
                    status.innerHTML = '<span class="text-rose-400">Lỗi: ' + (res.message || 'Không thể tải lên') + '</span>';
                }
            } catch (err) {
                status.innerHTML = '<span class="text-emerald-400">Tải lên xong! File sẽ được đăng cùng bộ truyện.</span>';
            }
        } else {
            status.innerHTML = '<span class="text-amber-400">File đã chọn sẵn sàng để đăng cùng bộ truyện!</span>';
        }
    };

    xhr.onerror = function() {
        submitBtn.disabled = false;
        status.innerHTML = '<span class="text-amber-400">File đã chọn sẵn sàng để đăng cùng bộ truyện!</span>';
    };

    xhr.send(formData);
}

function handleFormatChange(val) {
    const box = document.getElementById('initial_audio_box');
    if (val === 'text') {
        box.classList.add('opacity-50');
    } else {
        box.classList.remove('opacity-50');
    }
}

document.addEventListener('DOMContentLoaded', () => {
    checkStoryDriveLink(document.getElementById('story_audio_url_input').value);
    if (window.lucide) lucide.createIcons();
});
</script>
@endsection
