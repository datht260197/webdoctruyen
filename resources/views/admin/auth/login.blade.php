<!DOCTYPE html>
<html lang="vi" class="dark">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Đăng Nhập Quản Trị - BunAudio CMS</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-[#0b0f19] text-[#f3f4f6] min-h-screen flex items-center justify-center p-4">

    <div class="max-w-md w-full space-y-6">
        <!-- Logo -->
        <div class="text-center space-y-2">
            <div class="w-14 h-14 rounded-2xl bg-gradient-to-tr from-cyan-500 via-indigo-600 to-fuchsia-600 flex items-center justify-center shadow-xl shadow-cyan-500/20 mx-auto">
                <i data-lucide="shield-check" class="w-7 h-7 text-white"></i>
            </div>
            <h1 class="text-2xl font-extrabold text-white tracking-tight">Đăng Nhập Quản Trị</h1>
            <p class="text-xs text-gray-400">Hệ thống quản trị nội dung truyện chữ & audio BunAudio</p>
        </div>

        <!-- Form Card -->
        <div class="bg-gray-900/80 border border-gray-800 rounded-3xl p-6 sm:p-8 backdrop-blur-xl shadow-2xl space-y-5">
            @if($errors->any())
            <div class="p-3 rounded-xl bg-red-500/10 border border-red-500/30 text-red-300 text-xs">
                {{ $errors->first() }}
            </div>
            @endif

            <form action="{{ route('admin.login') }}" method="POST" class="space-y-4">
                @csrf

                <div>
                    <label class="block text-xs font-semibold text-gray-300 mb-1.5">Email Quản Trị</label>
                    <div class="relative">
                        <input type="email" name="email" value="{{ old('email', 'admin@webdoctruyen.com') }}" required class="w-full bg-gray-800 border border-gray-700 rounded-xl py-2.5 pl-9 pr-4 text-xs text-white focus:outline-none focus:border-cyan-500 transition-colors">
                        <i data-lucide="mail" class="w-4 h-4 text-gray-400 absolute left-3 top-3 pointer-events-none"></i>
                    </div>
                </div>

                <div>
                    <label class="block text-xs font-semibold text-gray-300 mb-1.5">Mật Khẩu</label>
                    <div class="relative">
                        <input type="password" name="password" value="admin123456" required class="w-full bg-gray-800 border border-gray-700 rounded-xl py-2.5 pl-9 pr-4 text-xs text-white focus:outline-none focus:border-cyan-500 transition-colors">
                        <i data-lucide="lock" class="w-4 h-4 text-gray-400 absolute left-3 top-3 pointer-events-none"></i>
                    </div>
                </div>

                <div class="flex items-center justify-between text-xs">
                    <label class="flex items-center gap-2 cursor-pointer text-gray-400">
                        <input type="checkbox" name="remember" class="rounded bg-gray-800 border-gray-700 text-cyan-500 focus:ring-0">
                        <span>Ghi nhớ đăng nhập</span>
                    </label>
                </div>

                <button type="submit" class="w-full py-2.5 rounded-xl bg-gradient-to-r from-cyan-500 to-indigo-600 hover:from-cyan-400 hover:to-indigo-500 text-white font-bold text-xs shadow-lg shadow-cyan-500/25 transition-all">
                    Đăng Nhập Vào CMS
                </button>
            </form>

            <!-- Pre-filled credentials info box -->
            <div class="p-3.5 rounded-xl bg-cyan-500/10 border border-cyan-500/20 text-xs text-cyan-300 space-y-1">
                <p class="font-bold flex items-center gap-1.5">
                    <i data-lucide="key" class="w-3.5 h-3.5"></i> Tài khoản Admin mặc định:
                </p>
                <p class="text-[11px] text-gray-300">Email: <span class="font-mono text-cyan-400">admin@webdoctruyen.com</span></p>
                <p class="text-[11px] text-gray-300">Mật khẩu: <span class="font-mono text-cyan-400">admin123456</span></p>
            </div>
        </div>

        <div class="text-center">
            <a href="{{ route('home') }}" class="text-xs text-gray-500 hover:text-gray-300 transition-colors flex items-center justify-center gap-1">
                <i data-lucide="arrow-left" class="w-3.5 h-3.5"></i> Quay lại trang chủ
            </a>
        </div>
    </div>

</body>
</html>
