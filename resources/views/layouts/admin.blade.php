<!DOCTYPE html>
<html lang="vi" class="dark">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Quản Trị CMS - BunAudio')</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-[#0b0f19] text-[#f3f4f6] min-h-screen flex antialiased">

    <!-- Admin Sidebar -->
    <aside class="w-64 bg-gray-900/90 border-r border-gray-800 flex flex-col flex-shrink-0 min-h-screen">
        <!-- Logo -->
        <div class="p-5 border-b border-gray-800 flex items-center justify-between">
            <a href="{{ route('admin.dashboard') }}" class="flex items-center gap-2.5">
                <div class="w-8 h-8 rounded-lg bg-gradient-to-tr from-cyan-500 to-indigo-600 flex items-center justify-center text-white font-bold">
                    <i data-lucide="shield" class="w-4 h-4"></i>
                </div>
                <span class="font-extrabold text-base tracking-tight text-white">BunAudio <span class="text-xs text-cyan-400">CMS</span></span>
            </a>
        </div>

        <!-- Navigation Links -->
        <nav class="p-4 space-y-1.5 flex-1">
            <a href="{{ route('admin.dashboard') }}" class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl text-xs font-semibold transition-all {{ request()->routeIs('admin.dashboard') ? 'bg-cyan-500/10 text-cyan-400 border border-cyan-500/20' : 'text-gray-400 hover:text-white hover:bg-gray-800' }}">
                <i data-lucide="layout-dashboard" class="w-4 h-4"></i> Tổng Quan
            </a>

            <div class="pt-3 pb-1 px-3 text-[10px] font-bold uppercase tracking-wider text-gray-500">Quản Lý Nội Dung</div>

            <a href="{{ route('admin.stories.index') }}" class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl text-xs font-semibold transition-all {{ request()->routeIs('admin.stories.index') || request()->routeIs('admin.stories.edit') ? 'bg-cyan-500/10 text-cyan-400 border border-cyan-500/20' : 'text-gray-400 hover:text-white hover:bg-gray-800' }}">
                <i data-lucide="book" class="w-4 h-4"></i> Quản Lý & Đăng Audio
            </a>

            <a href="{{ route('admin.stories.create') }}" class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl text-xs font-semibold transition-all {{ request()->routeIs('admin.stories.create') ? 'bg-cyan-500/10 text-cyan-400 border border-cyan-500/20' : 'text-gray-400 hover:text-white hover:bg-gray-800' }}">
                <i data-lucide="plus-circle" class="w-4 h-4 text-emerald-400"></i> Đăng Truyện Mới (+ Audio)
            </a>

            <div class="pt-3 pb-1 px-3 text-[10px] font-bold uppercase tracking-wider text-gray-500">Hệ Thống & Tự Động Hóa</div>

            <a href="{{ route('admin.telegram.index') }}" class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl text-xs font-semibold transition-all {{ request()->routeIs('admin.telegram.*') ? 'bg-sky-500/10 text-sky-400 border border-sky-500/20' : 'text-gray-400 hover:text-white hover:bg-gray-800' }}">
                <i data-lucide="bot" class="w-4 h-4 text-sky-400"></i> Telegram Bot & Alerts
            </a>

            <a href="{{ route('home') }}" target="_blank" class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl text-xs font-semibold text-gray-400 hover:text-white hover:bg-gray-800">
                <i data-lucide="external-link" class="w-4 h-4"></i> Xem Web Người Đọc
            </a>
        </nav>

        <!-- Admin user profile & logout -->
        <div class="p-4 border-t border-gray-800 flex items-center justify-between">
            <div class="flex items-center gap-2.5 min-w-0">
                <div class="w-8 h-8 rounded-full bg-cyan-600 text-white font-bold flex items-center justify-center text-xs">
                    AD
                </div>
                <div class="min-w-0">
                    <p class="text-xs font-bold text-white truncate">{{ auth()->user()->name ?? 'Quản Trị Viên' }}</p>
                    <p class="text-[10px] text-gray-400 truncate">{{ auth()->user()->email ?? 'admin' }}</p>
                </div>
            </div>

            <form action="{{ route('admin.logout') }}" method="POST">
                @csrf
                <button type="submit" class="p-1.5 rounded-lg text-gray-400 hover:text-red-400 transition-colors" title="Đăng xuất">
                    <i data-lucide="log-out" class="w-4 h-4"></i>
                </button>
            </form>
        </div>
    </aside>

    <!-- Main Content -->
    <div class="flex-1 flex flex-col min-h-screen overflow-x-hidden">
        <!-- Topbar -->
        <header class="h-16 border-b border-gray-800 bg-gray-900/40 backdrop-blur-md px-6 flex items-center justify-between">
            <h2 class="text-sm font-bold text-gray-200">@yield('page_title', 'Bảng Điều Khiển Quản Trị')</h2>

            <div class="flex items-center gap-3">
                <a href="{{ route('admin.stories.create') }}" class="px-3.5 py-1.5 rounded-xl bg-gradient-to-r from-cyan-500 to-indigo-600 hover:from-cyan-400 hover:to-indigo-500 text-white font-semibold text-xs flex items-center gap-1.5 shadow-md shadow-cyan-500/20">
                    <i data-lucide="plus" class="w-3.5 h-3.5"></i> Đăng Truyện
                </a>
            </div>
        </header>

        <!-- Notification Banner -->
        @if(session('success'))
        <div class="mx-6 mt-4 p-3.5 rounded-xl bg-emerald-500/10 border border-emerald-500/30 text-emerald-300 text-xs font-semibold flex items-center gap-2">
            <i data-lucide="check-circle" class="w-4 h-4 text-emerald-400"></i>
            {{ session('success') }}
        </div>
        @endif

        @if($errors->any())
        <div class="mx-6 mt-4 p-3.5 rounded-xl bg-red-500/10 border border-red-500/30 text-red-300 text-xs font-semibold">
            <ul class="list-disc pl-4 space-y-1">
                @foreach($errors->all() as $err)
                <li>{{ $err }}</li>
                @endforeach
            </ul>
        </div>
        @endif

        <main class="p-6 flex-1">
            @yield('content')
        </main>
    </div>

</body>
</html>
