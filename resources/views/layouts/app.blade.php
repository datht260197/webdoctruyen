<!DOCTYPE html>
<html lang="vi" class="dark">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Web Đọc Truyện & Nghe Truyện Audio Đỉnh Cao')</title>
    <meta name="description" content="@yield('meta_description', 'Nền tảng đọc truyện chữ và nghe truyện audio trực tuyến mượt mà, tối ưu hóa cho di động với âm thanh chạy nền và nhiều giao diện đọc thoải mái cho mắt.')">
    
    <!-- Google Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&family=Literata:ital,opsz,wght@0,7..72,400;0,7..72,600;1,7..72,400&display=swap" rel="stylesheet">

    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @stack('styles')
</head>
<body class="bg-[#0b0f19] text-[#f3f4f6] min-h-screen flex flex-col antialiased selection:bg-cyan-500 selection:text-black">

    <!-- Top Navigation Header -->
    <header class="sticky top-0 z-40 glass-nav transition-all">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex items-center justify-between h-16">
                <!-- Brand Logo -->
                <div class="flex items-center gap-8">
                    <a href="{{ route('home') }}" class="flex items-center gap-3 group">
                        <div class="w-10 h-10 rounded-xl bg-gradient-to-tr from-cyan-500 via-indigo-500 to-fuchsia-500 flex items-center justify-center shadow-lg shadow-cyan-500/20 group-hover:scale-105 transition-transform">
                            <i data-lucide="headphones" class="w-5 h-5 text-white"></i>
                        </div>
                        <div>
                            <span class="text-xl font-extrabold tracking-tight bg-gradient-to-r from-cyan-400 via-teal-300 to-indigo-300 bg-clip-text text-transparent">BunAudio</span>
                            <span class="text-xs font-semibold px-1.5 py-0.5 ml-1.5 rounded bg-cyan-500/20 text-cyan-300 border border-cyan-500/30">PRO</span>
                        </div>
                    </a>

                    <!-- Desktop Nav Links -->
                    <nav class="hidden md:flex items-center gap-1">
                        <a href="{{ route('home') }}" class="px-3.5 py-2 rounded-lg text-sm font-medium transition-colors {{ request()->routeIs('home') ? 'bg-white/10 text-cyan-400' : 'text-gray-300 hover:text-white hover:bg-white/5' }}">
                            Trang Chủ
                        </a>
                        <a href="{{ route('stories.catalog') }}" class="px-3.5 py-2 rounded-lg text-sm font-medium transition-colors {{ request()->routeIs('stories.catalog') && !request('format') ? 'bg-white/10 text-cyan-400' : 'text-gray-300 hover:text-white hover:bg-white/5' }}">
                            Khám Phá
                        </a>
                        <a href="{{ route('stories.catalog', ['format' => 'audio']) }}" class="px-3.5 py-2 rounded-lg text-sm font-medium transition-colors {{ request('format') === 'audio' ? 'bg-white/10 text-cyan-400' : 'text-gray-300 hover:text-white hover:bg-white/5' }}">
                            <span class="flex items-center gap-1.5">
                                <i data-lucide="disc" class="w-4 h-4 text-pink-400"></i>
                                Truyện Audio
                            </span>
                        </a>
                        <a href="{{ route('stories.catalog', ['format' => 'text']) }}" class="px-3.5 py-2 rounded-lg text-sm font-medium transition-colors {{ request('format') === 'text' ? 'bg-white/10 text-cyan-400' : 'text-gray-300 hover:text-white hover:bg-white/5' }}">
                            <span class="flex items-center gap-1.5">
                                <i data-lucide="book-open" class="w-4 h-4 text-emerald-400"></i>
                                Truyện Chữ
                            </span>
                        </a>
                        <a href="{{ route('user.bookshelf') }}" class="px-3.5 py-2 rounded-lg text-sm font-medium transition-colors {{ request()->routeIs('user.bookshelf') ? 'bg-white/10 text-cyan-400' : 'text-gray-300 hover:text-white hover:bg-white/5' }}">
                            <span class="flex items-center gap-1.5">
                                <i data-lucide="bookmark" class="w-4 h-4 text-amber-400"></i>
                                Tủ Truyện
                            </span>
                        </a>
                    </nav>
                </div>

                <!-- Right Section: Search & Actions -->
                <div class="flex items-center gap-3">
                    <!-- Quick Search Form -->
                    <form action="{{ route('stories.catalog') }}" method="GET" class="relative hidden sm:block w-48 lg:w-64">
                        <input type="text" name="q" value="{{ request('q') }}" placeholder="Tìm truyện, tác giả, MC..." class="w-full bg-gray-900/90 border border-gray-700/80 rounded-full py-1.5 pl-9 pr-4 text-xs text-gray-200 placeholder-gray-400 focus:outline-none focus:border-cyan-500 focus:ring-1 focus:ring-cyan-500 transition-all">
                        <i data-lucide="search" class="w-4 h-4 text-gray-400 absolute left-3 top-2 pointer-events-none"></i>
                    </form>

                    <!-- Mobile search trigger -->
                    <a href="{{ route('stories.catalog') }}" class="sm:hidden p-2 rounded-lg text-gray-400 hover:text-white hover:bg-white/5">
                        <i data-lucide="search" class="w-5 h-5"></i>
                    </a>

                    <!-- User Account / Bookshelf shortcut -->
                    <a href="{{ route('user.bookshelf') }}" class="flex items-center gap-2 p-1.5 sm:px-3 sm:py-1.5 rounded-full bg-gray-800/80 border border-gray-700 hover:border-cyan-500/50 transition-all">
                        <div class="w-7 h-7 rounded-full bg-gradient-to-tr from-cyan-600 to-indigo-600 flex items-center justify-center text-xs font-bold text-white">
                            <i data-lucide="user" class="w-4 h-4"></i>
                        </div>
                        <span class="hidden sm:inline text-xs font-semibold text-gray-200">Độc Giả</span>
                    </a>
                </div>
            </div>
        </div>
    </header>

    <!-- Main Content Area -->
    <main class="flex-1 pb-32">
        @yield('content')
    </main>

    <!-- Global Persistent Audio Bar (Uninterrupted across Turbo navigations) -->
    <div id="global-audio-bar" data-turbo-permanent class="fixed bottom-0 left-0 right-0 z-50 transition-transform duration-300 hidden">
        <!-- Progress Bar at top edge of mini player -->
        <div class="relative w-full h-1.5 bg-gray-800 cursor-pointer group" onclick="const rect = this.getBoundingClientRect(); const pos = (event.clientX - rect.left) / rect.width; window.audioEngine.seek(pos * window.audioEngine.duration);">
            <div id="audio-mini-progress" class="h-full bg-gradient-to-r from-cyan-500 to-indigo-500 rounded-r-full transition-all duration-100" style="width: 0%"></div>
        </div>

        <div class="bg-gray-900/95 backdrop-blur-xl border-t border-gray-800/80 px-4 py-2.5 sm:py-3 shadow-2xl">
            <div class="max-w-7xl mx-auto flex items-center justify-between gap-3">
                <!-- Track Info (Left) -->
                <div class="flex items-center gap-3 min-w-0 max-w-[45%] sm:max-w-sm cursor-pointer" onclick="document.getElementById('full-player-modal').classList.remove('hidden')">
                    <img data-player="cover" src="" alt="Cover" class="w-11 h-11 sm:w-12 sm:h-12 rounded-lg object-cover shadow border border-gray-700/60 flex-shrink-0">
                    <div class="min-w-0">
                        <h4 data-player="title" class="text-xs sm:text-sm font-semibold text-white truncate">Chưa phát audio</h4>
                        <div class="flex items-center gap-1.5 text-[11px] text-gray-400 truncate">
                            <span data-player="story" class="text-cyan-400 font-medium truncate">...</span>
                            <span>•</span>
                            <span data-player="narrator" class="truncate">...</span>
                        </div>
                    </div>
                </div>

                <!-- Center Controls (Play, Seek, Next, Prev) -->
                <div class="flex items-center gap-2 sm:gap-4">
                    <button type="button" onclick="window.audioEngine.seek(Math.max(0, window.audioEngine.currentTime - 15))" class="hidden sm:flex p-2 text-gray-400 hover:text-white transition-colors" title="Lùi 15s">
                        <i data-lucide="rotate-ccw" class="w-4 h-4"></i>
                    </button>

                    <button type="button" onclick="window.audioEngine.previousTrack()" class="p-2 text-gray-400 hover:text-white transition-colors" title="Tập trước">
                        <i data-lucide="skip-back" class="w-4 h-4 sm:w-5 sm:h-5"></i>
                    </button>

                    <button type="button" onclick="window.audioEngine.togglePlay()" class="w-10 h-10 sm:w-11 sm:h-11 rounded-full bg-gradient-to-r from-cyan-500 to-indigo-600 hover:from-cyan-400 hover:to-indigo-500 text-white flex items-center justify-center shadow-lg shadow-cyan-500/25 transition-transform active:scale-95">
                        <i data-lucide="play" data-player="play-icon" class="w-5 h-5 ml-0.5"></i>
                        <i data-lucide="pause" data-player="pause-icon" class="w-5 h-5 hidden"></i>
                    </button>

                    <button type="button" onclick="window.audioEngine.nextTrack()" class="p-2 text-gray-400 hover:text-white transition-colors" title="Tập tiếp">
                        <i data-lucide="skip-forward" class="w-4 h-4 sm:w-5 sm:h-5"></i>
                    </button>

                    <button type="button" onclick="window.audioEngine.seek(Math.min(window.audioEngine.duration, window.audioEngine.currentTime + 15))" class="hidden sm:flex p-2 text-gray-400 hover:text-white transition-colors" title="Tua 15s">
                        <i data-lucide="rotate-cw" class="w-4 h-4"></i>
                    </button>
                </div>

                <!-- Right Controls (Speed, Sleep timer, Expand) -->
                <div class="flex items-center gap-1.5 sm:gap-2">
                    <span id="audio-current-time" class="hidden lg:inline text-xs font-mono text-gray-400">00:00</span>
                    <span class="hidden lg:inline text-xs text-gray-600">/</span>
                    <span id="audio-duration" class="hidden lg:inline text-xs font-mono text-gray-400">00:00</span>

                    <!-- Speed dropdown -->
                    <div class="relative" x-data="{ open: false }">
                        <button type="button" @click="open = !open" class="px-2 py-1 rounded bg-gray-800 hover:bg-gray-700 text-[11px] font-bold text-gray-300 border border-gray-700" title="Tốc độ đọc">
                            <span data-player="speed-text">1.0x</span>
                        </button>
                        <div x-show="open" @click.outside="open = false" x-cloak class="absolute bottom-full right-0 mb-2 w-24 bg-gray-800 border border-gray-700 rounded-lg shadow-xl py-1 text-xs z-50">
                            <button type="button" @click="window.audioEngine.setSpeed(0.75); open = false" class="w-full px-3 py-1.5 text-left hover:bg-cyan-500/20 hover:text-cyan-300">0.75x</button>
                            <button type="button" @click="window.audioEngine.setSpeed(1.0); open = false" class="w-full px-3 py-1.5 text-left hover:bg-cyan-500/20 hover:text-cyan-300 font-bold">1.0x (Chuẩn)</button>
                            <button type="button" @click="window.audioEngine.setSpeed(1.25); open = false" class="w-full px-3 py-1.5 text-left hover:bg-cyan-500/20 hover:text-cyan-300">1.25x</button>
                            <button type="button" @click="window.audioEngine.setSpeed(1.5); open = false" class="w-full px-3 py-1.5 text-left hover:bg-cyan-500/20 hover:text-cyan-300">1.5x</button>
                            <button type="button" @click="window.audioEngine.setSpeed(2.0); open = false" class="w-full px-3 py-1.5 text-left hover:bg-cyan-500/20 hover:text-cyan-300">2.0x</button>
                        </div>
                    </div>

                    <!-- Sleep timer trigger -->
                    <div class="relative" x-data="{ open: false }">
                        <button type="button" @click="open = !open" class="p-2 text-gray-400 hover:text-amber-400 transition-colors relative" title="Hẹn giờ tắt">
                            <i data-lucide="moon" class="w-4 h-4"></i>
                            <span id="audio-sleep-badge" class="absolute -top-1 -right-1 px-1 rounded-full bg-amber-500 text-[9px] font-bold text-black hidden"></span>
                        </button>
                        <div x-show="open" @click.outside="open = false" x-cloak class="absolute bottom-full right-0 mb-2 w-36 bg-gray-800 border border-gray-700 rounded-lg shadow-xl py-1 text-xs z-50">
                            <div class="px-3 py-1 font-semibold text-gray-400 border-b border-gray-700 text-[10px]">HẸN GIỜ TẮT</div>
                            <button type="button" @click="window.audioEngine.setSleepTimer(15); open = false" class="w-full px-3 py-1.5 text-left hover:bg-amber-500/20 hover:text-amber-300">15 phút</button>
                            <button type="button" @click="window.audioEngine.setSleepTimer(30); open = false" class="w-full px-3 py-1.5 text-left hover:bg-amber-500/20 hover:text-amber-300">30 phút</button>
                            <button type="button" @click="window.audioEngine.setSleepTimer(45); open = false" class="w-full px-3 py-1.5 text-left hover:bg-amber-500/20 hover:text-amber-300">45 phút</button>
                            <button type="button" @click="window.audioEngine.setSleepTimer(60); open = false" class="w-full px-3 py-1.5 text-left hover:bg-amber-500/20 hover:text-amber-300">60 phút</button>
                            <button type="button" @click="window.audioEngine.setSleepTimer(0); open = false" class="w-full px-3 py-1.5 text-left text-red-400 hover:bg-red-500/20">Tắt hẹn giờ</button>
                        </div>
                    </div>

                    <!-- Expand button -->
                    <button type="button" onclick="document.getElementById('full-player-modal').classList.remove('hidden')" class="p-2 text-gray-400 hover:text-cyan-400 transition-colors" title="Mở rộng trình phát">
                        <i data-lucide="maximize-2" class="w-4 h-4"></i>
                    </button>
                </div>
            </div>
        </div>
    </div>

    <!-- Full Screen Player Modal -->
    <div id="full-player-modal" data-turbo-permanent class="fixed inset-0 z-50 bg-[#0b0f19]/95 backdrop-blur-2xl hidden flex flex-col justify-between p-6 sm:p-10 transition-all">
        <!-- Top bar: Minimize -->
        <div class="flex items-center justify-between max-w-md mx-auto w-full">
            <button type="button" onclick="document.getElementById('full-player-modal').classList.add('hidden')" class="p-2.5 rounded-full bg-gray-800 text-gray-400 hover:text-white transition-colors">
                <i data-lucide="chevron-down" class="w-6 h-6"></i>
            </button>
            <span class="text-xs font-semibold tracking-wider uppercase text-cyan-400">Đang phát Audio</span>
            <button type="button" onclick="window.audioEngine.setSleepTimer(30)" class="p-2.5 rounded-full bg-gray-800 text-gray-400 hover:text-amber-400 transition-colors">
                <i data-lucide="moon" class="w-5 h-5"></i>
            </button>
        </div>

        <!-- Center: Big Artwork and Titles -->
        <div class="flex flex-col items-center text-center max-w-sm mx-auto w-full my-auto">
            <div class="relative w-64 h-64 sm:w-72 sm:h-72 rounded-2xl overflow-hidden shadow-2xl border border-gray-700/60 mb-8 group">
                <img data-player="cover" src="" alt="Album Art" class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-500">
                <div class="absolute inset-0 bg-gradient-to-t from-black/60 via-transparent to-transparent"></div>
            </div>

            <h3 data-player="title" class="text-xl sm:text-2xl font-bold text-white mb-2 line-clamp-2">Chưa phát audio</h3>
            <p data-player="story" class="text-sm font-semibold text-cyan-400 mb-1">...</p>
            <p data-player="narrator" class="text-xs text-gray-400">...</p>
        </div>

        <!-- Bottom Controls & Seek -->
        <div class="max-w-md mx-auto w-full space-y-6">
            <!-- Range Slider -->
            <div class="space-y-1.5">
                <input id="audio-full-progress" type="range" min="0" max="100" value="0" step="0.1" class="w-full h-1.5 bg-gray-700 rounded-lg appearance-none cursor-pointer" oninput="window.audioEngine.seek((this.value / 100) * window.audioEngine.duration)">
                <div class="flex justify-between text-xs font-mono text-gray-400">
                    <span id="audio-full-current-time">00:00</span>
                    <span id="audio-full-duration">00:00</span>
                </div>
            </div>

            <!-- Action buttons -->
            <div class="flex items-center justify-between px-4">
                <button type="button" onclick="window.audioEngine.previousTrack()" class="p-3 text-gray-300 hover:text-white transition-colors">
                    <i data-lucide="skip-back" class="w-6 h-6"></i>
                </button>
                <button type="button" onclick="window.audioEngine.seek(Math.max(0, window.audioEngine.currentTime - 15))" class="p-3 text-gray-400 hover:text-white transition-colors">
                    <i data-lucide="rotate-ccw" class="w-6 h-6"></i>
                </button>

                <button type="button" onclick="window.audioEngine.togglePlay()" class="w-16 h-16 rounded-full bg-gradient-to-tr from-cyan-500 to-indigo-600 text-white flex items-center justify-center shadow-xl shadow-cyan-500/30 hover:scale-105 transition-transform active:scale-95">
                    <i data-lucide="play" data-player="play-icon" class="w-8 h-8 ml-1"></i>
                    <i data-lucide="pause" data-player="pause-icon" class="w-8 h-8 hidden"></i>
                </button>

                <button type="button" onclick="window.audioEngine.seek(Math.min(window.audioEngine.duration, window.audioEngine.currentTime + 15))" class="p-3 text-gray-400 hover:text-white transition-colors">
                    <i data-lucide="rotate-cw" class="w-6 h-6"></i>
                </button>
                <button type="button" onclick="window.audioEngine.nextTrack()" class="p-3 text-gray-300 hover:text-white transition-colors">
                    <i data-lucide="skip-forward" class="w-6 h-6"></i>
                </button>
            </div>
        </div>
    </div>

    <!-- Footer -->
    <footer class="bg-gray-950 border-t border-gray-900 py-12 text-sm text-gray-400 mt-auto">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="grid grid-cols-1 md:grid-cols-4 gap-8 mb-8">
                <div class="md:col-span-2">
                    <div class="flex items-center gap-2 mb-3">
                        <div class="w-7 h-7 rounded-lg bg-gradient-to-tr from-cyan-500 to-indigo-500 flex items-center justify-center">
                            <i data-lucide="headphones" class="w-4 h-4 text-white"></i>
                        </div>
                        <span class="text-lg font-bold text-white">BunAudio</span>
                    </div>
                    <p class="text-xs text-gray-400 leading-relaxed max-w-md">
                        Nền tảng đọc truyện chữ & nghe truyện audio chất lượng cao. Tối ưu hóa trải nghiệm di động với trình phát nền mượt mà, hỗ trợ tua tức thì và điều khiển trên màn hình khóa.
                    </p>
                </div>
                <div>
                    <h5 class="text-xs font-semibold uppercase tracking-wider text-white mb-3">Danh Mục Nổi Bật</h5>
                    <ul class="space-y-1.5 text-xs">
                        <li><a href="{{ route('stories.catalog', ['category' => 'tien-hiep']) }}" class="hover:text-cyan-400 transition-colors">Tiên Hiệp</a></li>
                        <li><a href="{{ route('stories.catalog', ['category' => 'kiem-hiep']) }}" class="hover:text-cyan-400 transition-colors">Kiếm Hiệp</a></li>
                        <li><a href="{{ route('stories.catalog', ['category' => 'huyen-huyen']) }}" class="hover:text-cyan-400 transition-colors">Huyền Huyễn</a></li>
                        <li><a href="{{ route('stories.catalog', ['category' => 'do-thi']) }}" class="hover:text-cyan-400 transition-colors">Đô Thị</a></li>
                    </ul>
                </div>
                <div>
                    <h5 class="text-xs font-semibold uppercase tracking-wider text-white mb-3">Hỗ Trợ & Bản Quyền</h5>
                    <p class="text-xs text-gray-500 leading-relaxed">
                        Mọi nội dung truyện được tổng hợp và sưu tầm phi thương mại. Thắc mắc bản quyền xin liên hệ: contact@webdoctruyen.com
                    </p>
                </div>
            </div>
            <div class="border-t border-gray-900 pt-6 text-center text-xs text-gray-500">
                &copy; {{ date('Y') }} BunAudio Web Đọc Truyện. All rights reserved.
            </div>
        </div>
    </footer>

    @stack('scripts')
</body>
</html>
