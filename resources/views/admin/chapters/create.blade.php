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

    <form action="{{ route('admin.stories.chapters.store', $story->id) }}" method="POST" class="bg-gray-900/60 border border-gray-800 rounded-3xl p-6 sm:p-8 space-y-6">
        @csrf

        <div class="grid grid-cols-1 md:grid-cols-3 gap-5">
            <!-- Chapter number -->
            <div class="space-y-1.5">
                <label class="block text-xs font-semibold text-gray-300">Số Thứ Tự Chương <span class="text-red-400">*</span></label>
                <input type="number" step="0.5" name="chapter_number" value="{{ old('chapter_number', $suggestedNumber) }}" required class="w-full bg-gray-800 border border-gray-700 rounded-xl py-2 px-3.5 text-xs text-white focus:outline-none focus:border-cyan-500 font-mono">
            </div>

            <!-- Chapter Title -->
            <div class="md:col-span-2 space-y-1.5">
                <label class="block text-xs font-semibold text-gray-300">Tiêu Đề Chương <span class="text-red-400">*</span></label>
                <input type="text" name="title" value="{{ old('title', 'Chương ' . $suggestedNumber . ': ') }}" required placeholder="Ví dụ: Chương 1: Khởi đầu phong vân" class="w-full bg-gray-800 border border-gray-700 rounded-xl py-2 px-3.5 text-xs text-white focus:outline-none focus:border-cyan-500">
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
                <input type="number" name="audio_duration" value="{{ old('audio_duration', 0) }}" placeholder="Ví dụ: 1200 (20 phút)" class="w-full bg-gray-800 border border-gray-700 rounded-xl py-2 px-3.5 text-xs text-white focus:outline-none focus:border-cyan-500 font-mono">
            </div>
        </div>

        <!-- Google Drive Audio Box -->
        <div id="audio_section" class="space-y-3 p-4 rounded-2xl bg-indigo-950/20 border border-indigo-900/40">
            <div class="flex items-center justify-between">
                <label class="text-xs font-bold text-white flex items-center gap-1.5">
                    <i data-lucide="cloud" class="w-4 h-4 text-cyan-400"></i> Đường Dẫn Audio (Google Drive hoặc URL trực tiếp)
                </label>
                <span class="text-[10px] text-gray-400">Hỗ trợ link chia sẻ Google Drive</span>
            </div>

            <div class="relative">
                <input type="text" id="audio_url_input" name="audio_url" value="{{ old('audio_url') }}" oninput="checkGoogleDriveLink(this.value)" placeholder="Dán link Google Drive (Ví dụ: https://drive.google.com/file/d/1abcXYZ.../view?usp=sharing)" class="w-full bg-gray-800 border border-gray-700 rounded-xl py-2 pl-9 pr-24 text-xs text-white focus:outline-none focus:border-cyan-500">
                <i data-lucide="link" class="w-4 h-4 text-gray-400 absolute left-3 top-2.5"></i>
                <button type="button" onclick="testAudio()" id="test_audio_btn" class="absolute right-1.5 top-1.5 px-3 py-1 rounded-lg bg-pink-600 hover:bg-pink-500 text-white font-semibold text-[11px] transition-colors hidden">
                    Nghe Thử
                </button>
            </div>

            <!-- Google Drive Status Detection Badge -->
            <div id="drive_badge" class="hidden p-2.5 rounded-xl bg-cyan-500/10 border border-cyan-500/30 text-xs text-cyan-300 flex items-center justify-between">
                <span class="flex items-center gap-1.5">
                    <i data-lucide="check-circle-2" class="w-4 h-4 text-cyan-400"></i>
                    Đã nhận diện Google Drive File ID: <span id="drive_file_id" class="font-mono font-bold text-white"></span>
                </span>
                <span class="text-[10px] bg-cyan-500/20 text-cyan-300 px-2 py-0.5 rounded font-bold">Auto Stream 206</span>
            </div>

            <!-- Audio Test Player -->
            <audio id="admin_preview_audio" controls class="w-full h-8 hidden mt-2"></audio>

            <!-- Instructions on Google Drive sharing -->
            <div class="text-[11px] text-gray-400 leading-relaxed space-y-1 pt-1 border-t border-gray-800/80">
                <p class="font-semibold text-gray-300">💡 Hướng dẫn lấy link từ Google Drive:</p>
                <p>1. Tải file âm thanh (.mp3, .m4a) lên Google Drive của bạn.</p>
                <p>2. Chuột phải vào file audio -> Chọn <strong>Chia sẻ (Share)</strong> -> Đổi quyền thành <strong>"Bất kỳ ai có đường liên kết" (Anyone with the link can view)</strong>.</p>
                <p>3. Copy link và dán vào ô bên trên. Hệ thống sẽ tự động biến thành luồng audio trực tiếp mượt mà cho độc giả!</p>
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
            <button type="submit" class="px-6 py-2.5 rounded-xl bg-gradient-to-r from-cyan-500 to-indigo-600 hover:from-cyan-400 hover:to-indigo-500 text-white font-bold text-xs shadow-lg shadow-cyan-500/25 transition-all">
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

    if (driveId) {
        badge.classList.remove('hidden');
        fileIdSpan.textContent = driveId;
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
});
</script>
@endsection
