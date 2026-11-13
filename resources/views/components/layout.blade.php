<!DOCTYPE html>
<html lang="fa" dir="rtl" class="h-full bg-slate-50">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <link rel="icon" type="image/png" href="{{ asset(config('app.icon', 'images/gandom-logo.png')) }}">

    <title>{{ $title ?? 'مدیریت هوشمند آشپزخانه' }} | {{ config('app.name', 'گندم') }}</title>

    <!-- Persian Font: Vazirmatn -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://cdn.jsdelivr.net/gh/rastikerdar/vazirmatn@v33.003/Vazirmatn-font-face.css" rel="stylesheet" type="text/css" />

    <!-- Font Awesome 7 Free Icons (CSS & Webfonts) -->
    <link rel="stylesheet" href="/vendor/fontawesome/css/all.min.css">

    <!-- HZ Components Styles (hz-select & hz-datepicker) -->
    <link rel="stylesheet" href="/css/hz-components.css">

    <!-- Application CSS & JS (Vite Manifest / Fallback) -->
    @if (file_exists(public_path('build/manifest.json')))
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    @else
        <link rel="stylesheet" href="/css/app.css">
        <script src="/js/app.js" defer></script>
    @endif

    <!-- Fallback Tailwind engine in case Vite assets are blocked by proxy/port -->
    <script src="https://cdn.jsdelivr.net/npm/@tailwindcss/browser@4"></script>

    <style>
        @font-face {
            font-family: 'Font Awesome 7 Free';
            font-style: normal;
            font-weight: 900;
            font-display: block;
            src: url('/vendor/fontawesome/webfonts/fa-solid-900.woff2') format('woff2'),
                 url('/webfonts/fa-solid-900.woff2') format('woff2');
        }
        @font-face {
            font-family: 'Font Awesome 7 Free';
            font-style: normal;
            font-weight: 400;
            font-display: block;
            src: url('/vendor/fontawesome/webfonts/fa-regular-400.woff2') format('woff2'),
                 url('/webfonts/fa-regular-400.woff2') format('woff2');
        }
        @font-face {
            font-family: 'Font Awesome 7 Brands';
            font-style: normal;
            font-weight: 400;
            font-display: block;
            src: url('/vendor/fontawesome/webfonts/fa-brands-400.woff2') format('woff2'),
                 url('/webfonts/fa-brands-400.woff2') format('woff2');
        }

        html, body, button, input, select, textarea {
            font-family: 'Vazirmatn', system-ui, -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
        }

        /* Ensure Font Awesome webfont icons ALWAYS render properly */
        .fa,
        .fa-solid,
        .fa-regular,
        .fa-brands,
        .fa-classic,
        .fas,
        .far,
        .fab {
            font-family: 'Font Awesome 7 Free', 'Font Awesome 6 Free', 'FontAwesome' !important;
            display: inline-block;
            font-style: normal;
            font-variant: normal;
            text-rendering: auto;
            line-height: 1;
        }

        .fa-solid, .fas {
            font-weight: 900 !important;
        }

        .fa-regular, .far {
            font-weight: 400 !important;
        }

        .fa-brands,
        .fab {
            font-family: 'Font Awesome 7 Brands', 'Font Awesome 6 Brands', 'FontAwesome' !important;
            font-weight: 400 !important;
        }

        /* Font Awesome SVG rendering styles */
        .svg-inline--fa {
            display: inline-block;
            height: 1em;
            overflow: visible;
            vertical-align: -0.125em;
        }

        [x-cloak] { display: none !important; }
        svg:not(.svg-inline--fa) { max-width: 100%; display: inline-block; vertical-align: middle; }
    </style>
</head>
<body class="h-full text-slate-800 antialiased font-sans selection:bg-emerald-500 selection:text-white">
<div id="app" class="h-full flex flex-col">

    <!-- Top Navigation Bar -->
    <header class="sticky top-0 z-40 bg-white/95 backdrop-blur-md border-b border-slate-200 shadow-xs">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex items-center justify-between h-16">

                <!-- Logo & Brand -->
                <div class="flex items-center space-x-3 space-x-reverse">
                    <a href="{{ route('dashboard') }}" class="flex items-center space-x-2.5 space-x-reverse group">
                        <img src="{{ asset(config('app.logo', 'images/gandom-logo.png')) }}" alt="نشان {{ config('app.name', 'گندم') }}" class="w-11 h-11 object-contain group-hover:scale-105 transition-transform duration-200">
                        <div>
                            <span class="text-lg font-black tracking-tight text-slate-900 group-hover:text-emerald-600 transition-colors">{{ config('app.name', 'گندم') }}</span>
                            <span class="hidden sm:inline-block mr-1.5 px-1.5 py-0.5 text-[10px] font-bold tracking-wider bg-emerald-100 text-emerald-800 rounded">آشپزخانه هوشمند</span>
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
                        <i class="fa-solid fa-bolt ml-1.5 -mr-0.5"></i>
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
                    @can('viewAny', App\Models\User::class)
                        <a href="{{ route('users.index') }}"
                           class="px-3 py-2 rounded-lg text-sm font-semibold transition-colors {{ request()->routeIs('users.*') ? 'bg-emerald-50 text-emerald-700 font-bold' : 'text-slate-600 hover:text-slate-900 hover:bg-slate-100' }}">
                            <i class="fa-solid fa-users-gear ml-1 text-xs"></i>
                            کاربران
                        </a>
                    @endcan
                    @can('viewAny', App\Models\User::class)
                        <a href="{{ route('admin.audit-logs.index') }}" class="px-3 py-2 rounded-lg text-sm font-semibold text-slate-600 hover:text-slate-900 hover:bg-slate-100">
                            گزارش امنیتی
                        </a>
                    @endcan
                </nav>

                <!-- User Profile & Action Menu -->
                <div class="hidden md:flex items-center space-x-3 space-x-reverse">
                    @auth
                        <div class="flex items-center space-x-2 space-x-reverse pr-3 border-r border-slate-200">
                            <div class="w-8 h-8 rounded-full bg-emerald-100 text-emerald-800 font-bold text-xs flex items-center justify-center border border-emerald-300">
                                <i class="fa-solid fa-user text-xs"></i>
                            </div>
                            <span class="text-xs font-semibold text-slate-700">{{ Auth::user()->name ?? 'سرآشپز' }}</span>
                            <form method="POST" action="{{ route('logout') }}" class="inline">
                                @csrf
                                <button type="submit" title="خروج" class="p-1.5 rounded-lg text-slate-400 hover:text-rose-600 hover:bg-rose-50 transition-colors">
                                    <i class="fa-solid fa-right-from-bracket text-sm"></i>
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
                        <i id="menu-icon-bars" class="fa-solid fa-bars text-lg"></i>
                        <i id="menu-icon-close" class="hidden fa-solid fa-xmark text-lg"></i>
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
                <i class="fa-solid fa-bolt ml-1.5"></i> چی بپزم؟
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
            @can('viewAny', App\Models\User::class)
                <a href="{{ route('users.index') }}" class="block px-3 py-2.5 rounded-lg text-base font-semibold {{ request()->routeIs('users.*') ? 'bg-emerald-50 text-emerald-700' : 'text-slate-700' }}">
                    <i class="fa-solid fa-users-gear ml-1.5 text-xs"></i> مدیریت کاربران
                </a>
            @endcan
            @can('viewAny', App\Models\User::class)
                <a href="{{ route('admin.audit-logs.index') }}" class="block px-3 py-2.5 rounded-lg text-base font-semibold text-slate-700">
                    گزارش امنیتی
                </a>
            @endcan

            <div class="pt-4 border-t border-slate-200 flex items-center justify-between">
                @auth
                    <div class="flex items-center space-x-2 space-x-reverse">
                        <div class="w-8 h-8 rounded-full bg-emerald-100 text-emerald-800 font-bold text-xs flex items-center justify-center">
                            <i class="fa-solid fa-user text-xs"></i>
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
                <i class="fa-solid fa-circle-check text-emerald-600 text-lg ml-2.5 shrink-0"></i>
                <span>{{ session('success') }}</span>
            </div>
        @endif

        @if (session('error'))
            <div class="mb-4 p-4 rounded-2xl bg-rose-50 border border-rose-200 text-rose-800 text-sm font-medium flex items-center shadow-xs">
                <i class="fa-solid fa-circle-xmark text-rose-600 text-lg ml-2.5 shrink-0"></i>
                <span>{{ session('error') }}</span>
            </div>
        @endif

        @if ($errors->any())
            <div class="mb-4 p-4 rounded-2xl bg-amber-50 border border-amber-200 text-amber-900 text-sm shadow-xs">
                <div class="font-bold mb-1 flex items-center">
                    <i class="fa-solid fa-triangle-exclamation text-amber-600 text-lg ml-2 shrink-0"></i>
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
                <span><img src="{{ asset(config('app.logo', 'images/gandom-logo.png')) }}" alt="" class="inline-block w-5 h-5 object-contain ml-1 align-middle"> {{ config('app.name', 'گندم') }} · دستیار هوشمند آشپزخانه و برنامه‌ریزی وعده‌های غذایی</span>
            </div>
            <div>
                آشپزی آگاهانه، کاهش ضایعات غذا و پیشنهاد سریع غذاهای خوشمزه
            </div>
        </div>
    </footer>
</div>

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
