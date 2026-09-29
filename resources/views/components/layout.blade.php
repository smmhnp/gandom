<!DOCTYPE html>
<html lang="fa" dir="rtl" class="h-full bg-slate-50">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>{{ $title ?? 'مدیریت انبار آشپزخانه و برنامه‌ریز هوشمند غذا' }} - آشپزخانه هوشمند</title>

    <!-- Persian Font: Vazirmatn -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://cdn.jsdelivr.net/gh/rastikerdar/vazirmatn@v33.003/Vazirmatn-font-face.css" rel="stylesheet" type="text/css" />

    <!-- Font Awesome 6 Icons -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css" integrity="sha512-DTOQO9RWCH3ppGqcWaEA1BIZOC6xxalwEsw9c2QQeAIftl+Vegovlnee1c9QX4TctnWMn13TZye+giMm8e2LwA==" crossorigin="anonymous" referrerpolicy="no-referrer" />

    <!-- HZ Components Styles (hz-select & hz-datepicker) -->
    <link rel="stylesheet" href="/css/hz-components.css">

    <!-- Tailwind CSS (Direct root-relative asset for universal port/proxy compatibility) -->
    <link rel="stylesheet" href="/build/assets/app-CM4bejBQ.css">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    
    <!-- Fallback Tailwind engine in case Vite assets are blocked by proxy/port -->
    <script src="https://cdn.jsdelivr.net/npm/@tailwindcss/browser@4"></script>
    
    <style>
        * {
            font-family: 'Vazirmatn', system-ui, -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif !important;
        }
        [x-cloak] { display: none !important; }
        svg { max-width: 100%; display: inline-block; vertical-align: middle; }
        svg.w-4 { width: 1rem !important; height: 1rem !important; }
        svg.w-5 { width: 1.25rem !important; height: 1.25rem !important; }
        svg.w-6 { width: 1.5rem !important; height: 1.5rem !important; }
        svg.w-7 { width: 1.75rem !important; height: 1.75rem !important; }
        svg.w-8 { width: 2rem !important; height: 2rem !important; }
        svg.w-9 { width: 2.25rem !important; height: 2.25rem !important; }
        svg.w-10 { width: 2.5rem !important; height: 2.5rem !important; }
        svg.w-12 { width: 3rem !important; height: 3rem !important; }
        svg.w-14 { width: 3.5rem !important; height: 3.5rem !important; }
    </style>
</head>
<body class="h-full flex flex-col text-slate-800 antialiased font-sans selection:bg-emerald-500 selection:text-white">

    <!-- Top Navigation Bar -->
    <header class="sticky top-0 z-40 bg-white/95 backdrop-blur-md border-b border-slate-200 shadow-xs">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex items-center justify-between h-16">
                
                <!-- Logo & Brand -->
                <div class="flex items-center space-x-3 space-x-reverse">
                    <a href="{{ route('dashboard') }}" class="flex items-center space-x-2.5 space-x-reverse group">
                        <div class="w-10 h-10 rounded-xl bg-gradient-to-tr from-emerald-600 to-teal-500 flex items-center justify-center text-white shadow-md shadow-emerald-500/20 group-hover:scale-105 transition-transform duration-200">
                            <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253" />
                            </svg>
                        </div>
                        <div>
                            <span class="text-lg font-black tracking-tight text-slate-900 group-hover:text-emerald-600 transition-colors">آشپزخانه هوشمند</span>
                            <span class="hidden sm:inline-block mr-1.5 px-1.5 py-0.5 text-[10px] font-bold tracking-wider bg-emerald-100 text-emerald-800 rounded">مدیریت و پخت</span>
                        </div>
                    </a>
                </div>

                <!-- Desktop Navigation Links -->
                <nav class="hidden md:flex items-center space-x-1 space-x-reverse">
                    <a href="{{ route('dashboard') }}" 
                       class="px-3.5 py-2 rounded-lg text-sm font-semibold transition-colors {{ request()->routeIs('dashboard') ? 'bg-emerald-50 text-emerald-700 font-bold' : 'text-slate-600 hover:text-slate-900 hover:bg-slate-100' }}">
                        داشبورد
                    </a>
                    <a href="{{ route('inventory.index') }}" 
                       class="px-3.5 py-2 rounded-lg text-sm font-semibold transition-colors {{ request()->routeIs('inventory.*') && !request()->routeIs('inventory.history*') ? 'bg-emerald-50 text-emerald-700 font-bold' : 'text-slate-600 hover:text-slate-900 hover:bg-slate-100' }}">
                        موجودی انبار
                    </a>
                    <a href="{{ route('recipes.index') }}" 
                       class="px-3.5 py-2 rounded-lg text-sm font-semibold transition-colors {{ request()->routeIs('recipes.*') ? 'bg-emerald-50 text-emerald-700 font-bold' : 'text-slate-600 hover:text-slate-900 hover:bg-slate-100' }}">
                        دستورهای پخت
                    </a>
                    <a href="{{ route('meals.suggestions') }}" 
                       class="relative inline-flex items-center px-4 py-2 rounded-lg text-sm font-bold transition-all shadow-xs {{ request()->routeIs('meals.suggestions') ? 'bg-emerald-700 text-white' : 'bg-emerald-600 hover:bg-emerald-700 text-white' }}">
                        <svg class="w-4 h-4 ml-1.5 -mr-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z" />
                        </svg>
                        چی بپزم؟
                    </a>
                    <a href="{{ route('meals.history') }}" 
                       class="px-3 py-2 rounded-lg text-sm font-semibold transition-colors {{ request()->routeIs('meals.history') ? 'bg-emerald-50 text-emerald-700 font-bold' : 'text-slate-600 hover:text-slate-900 hover:bg-slate-100' }}">
                        تاریخچه وعده‌ها
                    </a>
                    <a href="{{ route('inventory.history') }}" 
                       class="px-3 py-2 rounded-lg text-sm font-semibold transition-colors {{ request()->routeIs('inventory.history*') ? 'bg-emerald-50 text-emerald-700 font-bold' : 'text-slate-600 hover:text-slate-900 hover:bg-slate-100' }}">
                        گزارش انبار
                    </a>
                </nav>

                <!-- User Profile & Action Menu -->
                <div class="hidden md:flex items-center space-x-3 space-x-reverse">
                    @auth
                        <div class="flex items-center space-x-2 space-x-reverse pr-3 border-r border-slate-200">
                            <div class="w-8 h-8 rounded-full bg-emerald-100 text-emerald-800 font-bold text-xs flex items-center justify-center border border-emerald-300">
                                👩‍🍳
                            </div>
                            <span class="text-xs font-semibold text-slate-700">{{ Auth::user()->name ?? 'سرآشپز' }}</span>
                            <form method="POST" action="{{ route('logout') }}" class="inline">
                                @csrf
                                <button type="submit" title="خروج" class="p-1.5 rounded-lg text-slate-400 hover:text-rose-600 hover:bg-rose-50 transition-colors">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1" />
                                    </svg>
                                </button>
                            </form>
                        </div>
                    @else
                        <a href="{{ route('login') }}" class="text-xs font-bold text-emerald-600 hover:text-emerald-700">ورود</a>
                    @endauth
                </div>

                <!-- Mobile Hamburger Button -->
                <div class="flex md:hidden items-center">
                    <button id="mobile-menu-btn" type="button" class="p-2 rounded-lg text-slate-500 hover:text-slate-900 hover:bg-slate-100 focus:outline-none" aria-label="منو">
                        <svg id="menu-icon-bars" class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16" />
                        </svg>
                        <svg id="menu-icon-close" class="hidden w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                        </svg>
                    </button>
                </div>

            </div>
        </div>

        <!-- Mobile Menu Drawer -->
        <div id="mobile-menu" class="hidden md:hidden border-b border-slate-200 bg-white px-4 pt-2 pb-4 space-y-1">
            <a href="{{ route('dashboard') }}" class="block px-3 py-2.5 rounded-lg text-base font-semibold {{ request()->routeIs('dashboard') ? 'bg-emerald-50 text-emerald-700' : 'text-slate-700' }}">
                داشبورد
            </a>
            <a href="{{ route('meals.suggestions') }}" class="block px-3 py-2.5 rounded-lg text-base font-bold bg-emerald-600 text-white shadow-xs">
                ⚡ چی بپزم؟
            </a>
            <a href="{{ route('inventory.index') }}" class="block px-3 py-2.5 rounded-lg text-base font-semibold text-slate-700">
                موجودی انبار
            </a>
            <a href="{{ route('recipes.index') }}" class="block px-3 py-2.5 rounded-lg text-base font-semibold text-slate-700">
                دستورهای پخت
            </a>
            <a href="{{ route('meals.history') }}" class="block px-3 py-2.5 rounded-lg text-base font-semibold text-slate-700">
                تاریخچه وعده‌ها
            </a>
            <a href="{{ route('inventory.history') }}" class="block px-3 py-2.5 rounded-lg text-base font-semibold text-slate-700">
                گزارش انبار
            </a>

            <div class="pt-4 border-t border-slate-200 flex items-center justify-between">
                @auth
                    <div class="flex items-center space-x-2 space-x-reverse">
                        <div class="w-8 h-8 rounded-full bg-emerald-100 text-emerald-800 font-bold text-xs flex items-center justify-center">
                            👩‍🍳
                        </div>
                        <span class="text-sm font-semibold text-slate-800">{{ Auth::user()->name ?? 'سرآشپز' }}</span>
                    </div>
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button type="submit" class="text-sm font-bold text-rose-600 hover:underline">خروج از حساب</button>
                    </form>
                @else
                    <a href="{{ route('login') }}" class="text-sm font-bold text-emerald-600">ورود به سیستم</a>
                @endauth
            </div>
        </div>
    </header>

    <!-- Notification Banners -->
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 mt-4 w-full">
        @if (session('success'))
            <div class="mb-4 p-4 rounded-2xl bg-emerald-50 border border-emerald-200 text-emerald-800 text-sm font-medium flex items-center shadow-xs">
                <svg class="w-5 h-5 ml-2.5 text-emerald-600 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                </svg>
                <span>{{ session('success') }}</span>
            </div>
        @endif

        @if (session('error'))
            <div class="mb-4 p-4 rounded-2xl bg-rose-50 border border-rose-200 text-rose-800 text-sm font-medium flex items-center shadow-xs">
                <svg class="w-5 h-5 ml-2.5 text-rose-600 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                </svg>
                <span>{{ session('error') }}</span>
            </div>
        @endif

        @if ($errors->any())
            <div class="mb-4 p-4 rounded-2xl bg-amber-50 border border-amber-200 text-amber-900 text-sm shadow-xs">
                <div class="font-bold mb-1 flex items-center">
                    <svg class="w-5 h-5 ml-2 text-amber-600 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
                    </svg>
                    <span>لطفاً خطاهای زیر را اصلاح فرمایید:</span>
                </div>
                <ul class="list-disc list-inside text-xs space-y-0.5 pr-6 text-amber-800">
                    @foreach ($errors->all() as $err)
                        <li>{{ $err }}</li>
                    @endforeach
                </ul>
            </div>
        @endif
    </div>

    <!-- Main Content Slot -->
    <main class="flex-1 max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-6 w-full">
        {{ $slot }}
    </main>

    <!-- Footer -->
    <footer class="mt-auto bg-white border-t border-slate-200 py-6">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 flex flex-col sm:flex-row items-center justify-between text-xs text-slate-500 space-y-2 sm:space-y-0">
            <div class="flex items-center space-x-2 space-x-reverse">
                <span>🍳 سیستم هوشمند انبار آشپزخانه و برنامه‌ریزی وعده‌های غذایی</span>
                <span>•</span>
                <span>توسعه‌یافته با لاراول ۱۳</span>
            </div>
            <div>
                آشپزی آگاهانه، کاهش ضایعات غذا و پیشنهاد سریع غذاهای خوشمزه
            </div>
        </div>
    </footer>

    <!-- Vanilla JS for Mobile Menu Toggle -->
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const btn = document.getElementById('mobile-menu-btn');
            const menu = document.getElementById('mobile-menu');
            const iconBars = document.getElementById('menu-icon-bars');
            const iconClose = document.getElementById('menu-icon-close');

            if (btn && menu) {
                btn.addEventListener('click', function () {
                    const isHidden = menu.classList.contains('hidden');
                    menu.classList.toggle('hidden');
                    iconBars.classList.toggle('hidden');
                    iconClose.classList.toggle('hidden');
                });
            }
        });
    </script>
    <!-- HZ Components Engine -->
    <script src="/js/hz-components.js"></script>
    {{ $scripts ?? '' }}
</body>
</html>
