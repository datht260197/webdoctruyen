@extends('layouts.admin')

@section('title', 'Thêm Chương Mới: ' . $story->title . ' - BunAudio CMS')
@section('page_title', 'Thêm Chương Mới')

@section('content')
<div class="max-w-4xl mx-auto space-y-6">

    <div class="flex items-center justify-between">
        <a href="{{ route('admin.stories.chapters.index', $story->id) }}" class="text-xs text-gray-400 hover:text-white flex items-center gap-1.5 transition-colors">
            <i data-lucide="arrow-left" class="w-4 h-4"></i> Quay lại danh sách chương của {{ $story->title }}
        </a>
    </div>

    <form action="{{ route('admin.stories.chapters.store', $story->id) }}" method="POST" enctype="multipart/form-data" class="bg-gray-900/60 border border-gray-800 rounded-3xl p-6 sm:p-8 space-y-6">
        @csrf

        <div class="grid grid-cols-1 md:grid-cols-3 gap-5">
            <!-- Chapter number -->
            <div class="space-y-1.5">
                <label class="block text-xs font-semibold text-gray-300">Số Thứ Tự Chương <span class="text-red-400">*</span></label>
                <input type="number" step="0.5" name="chapter_number" id="chapter_number_input" value="{{ old('chapter_number', $suggestedNumber) }}" required class="w-full bg-gray-800 border border-gray-700 rounded-xl py-2 px-3.5 text-xs text-white focus:outline-none focus:border-cyan-500 font-mono">
            </div>

            <!-- Chapter Title -->
            <div class="md:col-span-2 space-y-1.5">
                <label class="block text-xs font-semibold text-gray-300">Tiêu Đề Chương <span class="text-red-400">*</span></label>
                <input type="text" name="title" id="chapter_title_input" value="{{ old('title', 'Chương ' . $suggestedNumber . ': ') }}" required placeholder="Ví dụ: Chương 1: Khởi đầu phong vân" class="w-full bg-gray-800 border border-gray-700 rounded-xl py-2 px-3.5 text-xs text-white focus:outline-none focus:border-cyan-500">
            </div>

            <!-- Type -->
            <div class="space-y-1.5">
                <label class="block text-xs font-semibold text-gray-300">Định Dạng Chương</label>
                <select name="type" id="chapter_type" onchange="toggleAudioFields()" class="w-full bg-gray-800 border border-gray-700 rounded-xl py-2 px-3 text-xs text-white focus:outline-none focus:border-cyan-500">
                    <option value="both" {{ old('type') == 'both' ? 'selected' : '' }}>Cả Hai (Chữ & Audio)</option>
                    <option value="audio" {{ old('type') == 'audio' ? 'selected' : '' }}>Chuyên Audio</option>
                    <option value="text" {{ old('type') == 'text' ? 'selected' : '' }}>Chỉ Truyện Chữ</option>
                </select>
            </div>

            <!-- Audio Duration -->
            <div class="space-y-1.5">
                <label class="block text-xs font-semibold text-gray-300">Thời Lượng Audio (Số giây)</label>
                <input type="number" id="audio_duration_input" name="audio_duration" value="{{ old('audio_duration', 0) }}" placeholder="Tự động tính hoặc nhập số giây" class="w-full bg-gray-800 border border-gray-700 rounded-xl py-2 px-3.5 text-xs text-white focus:outline-none focus:border-cyan-500 font-mono">
            </div>
        </div>

        <!-- Google Drive Audio Box -->
        <div id="audio_section" class="space-y-4 p-5 rounded-2xl bg-indigo-950/20 border border-indigo-900/40">
            <div class="flex items-center justify-between">
                <label class="text-xs font-bold text-white flex items-center gap-2">
                    <i data-lucide="cloud" class="w-4 h-4 text-cyan-400"></i> Lưu Trữ Google Drive & Proxy Streaming Audio
                </label>
                <span class="text-[10px] text-cyan-300 bg-cyan-950/60 border border-cyan-800/40 px-2.5 py-0.5 rounded-full font-medium">
                    Google Drive API Storage
                </span>
            </div>

            <!-- Direct Audio File Upload Dropzone -->
            <div id="upload_dropzone" class="border-2 border-dashed border-gray-700 hover:border-cyan-500/60 bg-gray-900/40 rounded-2xl p-5 text-center transition-all cursor-pointer relative group">
                <input type="file" id="audio_file_input" name="audio_file" accept=".mp3,.m4a,.wav,.aac,.ogg,audio/*" class="absolute inset-0 w-full h-full opacity-0 cursor-pointer z-10" onchange="handleFileSelected(this)">
                
                <div class="space-y-2 pointer-events-none">
                    <div class="w-12 h-12 mx-auto rounded-2xl bg-gradient-to-tr from-cyan-500/20 to-indigo-500/20 flex items-center justify-center text-cyan-400 group-hover:scale-110 transition-transform">
                        <i data-lucide="upload-cloud" class="w-6 h-6"></i>
                    </div>
                    <div class="text-xs font-bold text-gray-200">
                        Kéo thả file âm thanh vào đây, hoặc <span class="text-cyan-400 underline">bấm để chọn file</span>
                    </div>
                    <p class="text-[11px] text-gray-400">
                        Hỗ trợ MP3, M4A, WAV, AAC (Tối đa 200MB). Tự động đẩy lên Google Drive qua API & tạo luồng streaming.
                    </p>
                </div>
            </div>

            <!-- Upload Progress Bar (Hidden by default) -->
            <div id="upload_progress_container" class="hidden space-y-2 bg-gray-900/80 p-3.5 rounded-xl border border-gray-800">
                <div class="flex items-center justify-between text-xs">
                    <span id="upload_status_text" class="text-cyan-400 font-semibold flex items-center gap-1.5">
                        <i data-lucide="loader-2" class="w-3.5 h-3.5 animate-spin"></i> Đang tải lên Google Drive API...
                    </span>
                    <span id="upload_percent" class="font-mono text-white font-bold">0%</span>
                </div>
                <div class="w-full bg-gray-800 rounded-full h-2 overflow-hidden">
                    <div id="upload_progress_bar" class="bg-gradient-to-r from-cyan-500 to-indigo-500 h-2 rounded-full transition-all duration-300 w-0"></div>
                </div>
            </div>

            <!-- Hidden Google Drive file ID input -->
            <input type="hidden" id="google_drive_file_id_input" name="google_drive_file_id" value="{{ old('google_drive_file_id') }}">

            <!-- Manual Drive Link / Direct Link input -->
            <div class="space-y-1.5 pt-1">
                <div class="flex items-center justify-between">
                    <label class="text-[11px] font-semibold text-gray-400">Hoặc dán liên kết Google Drive / URL trực tiếp:</label>
                    <button type="button" onclick="testAudio()" id="test_audio_btn" class="px-2.5 py-0.5 rounded-md bg-pink-600 hover:bg-pink-500 text-white font-semibold text-[10px] transition-colors hidden">
                        Nghe Thử Proxy
                    </button>
                </div>
                <div class="relative">
                    <input type="text" id="audio_url_input" name="audio_url" value="{{ old('audio_url') }}" oninput="checkGoogleDriveLink(this.value)" placeholder="https://drive.google.com/file/d/1abcXYZ.../view?usp=sharing hoặc ID file" class="w-full bg-gray-800 border border-gray-700 rounded-xl py-2 pl-9 pr-3 text-xs text-white focus:outline-none focus:border-cyan-500 font-mono">
                    <i data-lucide="link" class="w-4 h-4 text-gray-400 absolute left-3 top-2.5"></i>
                </div>
            </div>

            <!-- Google Drive Status Detection Badge -->
            <div id="drive_badge" class="hidden p-3 rounded-xl bg-cyan-500/10 border border-cyan-500/30 text-xs text-cyan-300 flex items-center justify-between">
                <span class="flex items-center gap-2">
                    <i data-lucide="check-circle-2" class="w-4 h-4 text-cyan-400"></i>
                    <span>Đã nhận diện Google Drive ID: <strong id="drive_file_id" class="font-mono text-white"></strong></span>
                </span>
                <span class="text-[10px] bg-cyan-500/20 text-cyan-300 px-2 py-0.5 rounded font-bold uppercase tracking-wider">
                    Backend Proxy 206
                </span>
            </div>

            <!-- Audio Test Player -->
            <audio id="admin_preview_audio" controls class="w-full h-8 hidden mt-2"></audio>

            <!-- Instructions on Google Drive sharing & Proxy Architecture -->
            <div class="text-[11px] text-gray-400 leading-relaxed space-y-1 pt-2 border-t border-gray-800/80">
                <p class="font-semibold text-gray-300">💡 Cơ chế lưu trữ & phát Audio (Google Drive External Storage):</p>
                <p>• File audio được lưu trữ trên Google Drive để tiết kiệm dung lượng ổ đĩa và băng thông máy chủ chính.</p>
                <p>• Backend Proxy Controller của hệ thống sẽ tự động bắt request HTTP Range (206 Partial Content), cho phép độc giả tua nhanh/chậm mượt mà ngay cả khi Google Drive hạn chế streaming trực tiếp.</p>
            </div>
        </div>

        <!-- Text Content Area with Quick Format Toolbar -->
        <div id="text_section" class="space-y-2">
            <div class="flex items-center justify-between">
                <label class="block text-xs font-semibold text-gray-300">Nội Dung Chương Chữ (HTML / Văn Bản)</label>
                <div class="flex items-center gap-1">
                    <button type="button" onclick="formatText('<p>', '</p>')" class="px-2 py-1 rounded bg-gray-800 text-[11px] text-gray-300 hover:text-white" title="Thêm đoạn văn">
                        Thẻ &lt;p&gt;
                    </button>
                    <button type="button" onclick="formatText('<strong>', '</strong>')" class="px-2 py-1 rounded bg-gray-800 text-[11px] text-gray-300 hover:text-white font-bold" title="In đậm">
                        B
                    </button>
                    <button type="button" onclick="formatText('<em>', '</em>')" class="px-2 py-1 rounded bg-gray-800 text-[11px] text-gray-300 hover:text-white italic" title="In nghiêng">
                        I
                    </button>
                </div>
            </div>

            <textarea id="chapter_text_content" name="text_content" rows="12" placeholder="Nhập hoặc dán nội dung chương truyện tại đây..." class="w-full bg-gray-800 border border-gray-700 rounded-2xl p-4 text-xs text-gray-200 focus:outline-none focus:border-cyan-500 font-serif leading-relaxed">{{ old('text_content') }}</textarea>
        </div>

        <!-- Submit Buttons -->
        <div class="pt-4 border-t border-gray-800 flex items-center justify-end gap-3">
            <a href="{{ route('admin.stories.chapters.index', $story->id) }}" class="px-4 py-2 rounded-xl bg-gray-800 text-gray-300 text-xs font-semibold hover:bg-gray-700">
                Hủy bỏ
            </a>
            <button type="submit" id="submit_chapter_btn" class="px-6 py-2.5 rounded-xl bg-gradient-to-r from-cyan-500 to-indigo-600 hover:from-cyan-400 hover:to-indigo-500 text-white font-bold text-xs shadow-lg shadow-cyan-500/25 transition-all">
                Đăng Chương Này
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

function checkGoogleDriveLink(val) {
    const driveId = extractDriveId(val);
    const badge = document.getElementById('drive_badge');
    const fileIdSpan = document.getElementById('drive_file_id');
    const testBtn = document.getElementById('test_audio_btn');
    const hiddenIdInput = document.getElementById('google_drive_file_id_input');

    if (driveId) {
        badge.classList.remove('hidden');
        fileIdSpan.textContent = driveId;
        hiddenIdInput.value = driveId;
        testBtn.classList.remove('hidden');
    } else if (val.startsWith('http://') || val.startsWith('https://')) {
        badge.classList.add('hidden');
        testBtn.classList.remove('hidden');
    } else {
        badge.classList.add('hidden');
        testBtn.classList.add('hidden');
    }
}

function testAudio() {
    const val = document.getElementById('audio_url_input').value;
    const driveId = extractDriveId(val);
    const audio = document.getElementById('admin_preview_audio');
    
    if (driveId) {
        audio.src = `https://docs.google.com/uc?export=download&id=${driveId}`;
    } else {
        audio.src = val;
    }
    audio.classList.remove('hidden');
    audio.play();
}

// Automatic audio upload handling to Google Drive API
function handleFileSelected(input) {
    const file = input.files[0];
    if (!file) return;

    // Detect duration automatically via browser Audio element
    try {
        const audioObj = new Audio(URL.createObjectURL(file));
        audioObj.addEventListener('loadedmetadata', function() {
            const durationInput = document.getElementById('audio_duration_input');
            if (audioObj.duration && (!durationInput.value || durationInput.value === '0')) {
                durationInput.value = Math.round(audioObj.duration);
            }
        });
    } catch (e) {
        console.warn('Could not read audio duration locally', e);
    }

    // Perform background AJAX upload to Google Drive API
    const progressContainer = document.getElementById('upload_progress_container');
    const progressBar = document.getElementById('upload_progress_bar');
    const percentText = document.getElementById('upload_percent');
    const statusText = document.getElementById('upload_status_text');
    const submitBtn = document.getElementById('submit_chapter_btn');

    progressContainer.classList.remove('hidden');
    progressBar.style.width = '0%';
    percentText.textContent = '0%';
    statusText.innerHTML = '<i data-lucide="loader-2" class="w-3.5 h-3.5 animate-spin"></i> Đang tải lên Google Drive API...';
    if (window.lucide) lucide.createIcons();
    submitBtn.disabled = true;

    const formData = new FormData();
    formData.append('audio_file', file);
    formData.append('title', document.getElementById('chapter_title_input').value);
    formData.append('_token', '{{ csrf_token() }}');

    const xhr = new XMLHttpRequest();
    xhr.open('POST', '{{ route('admin.drive.upload') }}', true);

    xhr.upload.onprogress = function(e) {
        if (e.lengthComputable) {
            const percent = Math.round((e.loaded / e.total) * 100);
            progressBar.style.width = percent + '%';
            percentText.textContent = percent + '%';
        }
    };

    xhr.onload = function() {
        submitBtn.disabled = false;
        if (xhr.status >= 200 && xhr.status < 300) {
            try {
                const res = JSON.parse(xhr.responseText);
                if (res.success) {
                    progressBar.style.width = '100%';
                    percentText.textContent = '100%';
                    statusText.innerHTML = '<span class="text-emerald-400 flex items-center gap-1"><i data-lucide="check" class="w-3.5 h-3.5"></i> ' + (res.message || 'Tải lên hoàn tất!') + '</span>';
                    
                    document.getElementById('audio_url_input').value = res.direct_url;
                    document.getElementById('google_drive_file_id_input').value = res.file_id;
                    checkGoogleDriveLink(res.file_id);

                    if (window.lucide) lucide.createIcons();
                } else {
                    statusText.innerHTML = '<span class="text-rose-400">Lỗi: ' + (res.message || 'Không thể tải lên') + '</span>';
                }
            } catch (err) {
                statusText.innerHTML = '<span class="text-emerald-400">Tải lên xong! File sẽ được lưu cùng form.</span>';
            }
        } else {
            statusText.innerHTML = '<span class="text-amber-400">File đã chọn sẵn sàng để đăng cùng form!</span>';
        }
    };

    xhr.onerror = function() {
        submitBtn.disabled = false;
        statusText.innerHTML = '<span class="text-amber-400">File đã chọn sẵn sàng để đăng cùng form!</span>';
    };

    xhr.send(formData);
}

function formatText(startTag, endTag) {
    const textarea = document.getElementById('chapter_text_content');
    const start = textarea.selectionStart;
    const end = textarea.selectionEnd;
    const text = textarea.value;
    const selected = text.substring(start, end);
    const replacement = startTag + (selected || 'Văn bản') + endTag;
    textarea.value = text.substring(0, start) + replacement + text.substring(end);
    textarea.focus();
}

function toggleAudioFields() {
    const type = document.getElementById('chapter_type').value;
    const audioSection = document.getElementById('audio_section');
    const textSection = document.getElementById('text_section');

    if (type === 'text') {
        audioSection.classList.add('hidden');
        textSection.classList.remove('hidden');
    } else if (type === 'audio') {
        audioSection.classList.remove('hidden');
        textSection.classList.add('hidden');
    } else {
        audioSection.classList.remove('hidden');
        textSection.classList.remove('hidden');
    }
}

document.addEventListener('DOMContentLoaded', () => {
    checkGoogleDriveLink(document.getElementById('audio_url_input').value);
    toggleAudioFields();
    if (window.lucide) lucide.createIcons();
});
</script>
@endsection
