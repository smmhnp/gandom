<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="h-full bg-slate-50">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>{{ $title ?? 'Kitchen Inventory & Smart Meal Planner' }} - SmartKitchen</title>

    <!-- Tailwind CSS (Direct root-relative asset for universal port/proxy compatibility) -->
    <link rel="stylesheet" href="/build/assets/app-CM4bejBQ.css">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    
    <!-- Fallback Tailwind engine in case Vite assets are blocked by proxy/port -->
    <script src="https://cdn.jsdelivr.net/npm/@tailwindcss/browser@4"></script>
    
    <style>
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
                <div class="flex items-center space-x-3">
                    <a href="{{ route('dashboard') }}" class="flex items-center space-x-2.5 group">
                        <div class="w-10 h-10 rounded-xl bg-gradient-to-tr from-emerald-600 to-teal-500 flex items-center justify-center text-white shadow-md shadow-emerald-500/20 group-hover:scale-105 transition-transform duration-200">
                            <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253" />
                            </svg>
                        </div>
                        <div>
                            <span class="text-lg font-black tracking-tight text-slate-900 group-hover:text-emerald-600 transition-colors">SmartKitchen</span>
                            <span class="hidden sm:inline-block ml-1.5 px-1.5 py-0.5 text-[10px] font-bold uppercase tracking-wider bg-emerald-100 text-emerald-800 rounded">Planner</span>
                        </div>
                    </a>
                </div>

                <!-- Desktop Navigation Links -->
                <nav class="hidden md:flex items-center space-x-1">
                    <a href="{{ route('dashboard') }}" 
                       class="px-3.5 py-2 rounded-lg text-sm font-semibold transition-colors {{ request()->routeIs('dashboard') ? 'bg-emerald-50 text-emerald-700 font-bold' : 'text-slate-600 hover:text-slate-900 hover:bg-slate-100' }}">
                        Dashboard
                    </a>
                    <a href="{{ route('inventory.index') }}" 
                       class="px-3.5 py-2 rounded-lg text-sm font-semibold transition-colors {{ request()->routeIs('inventory.*') ? 'bg-emerald-50 text-emerald-700 font-bold' : 'text-slate-600 hover:text-slate-900 hover:bg-slate-100' }}">
                        Kitchen Inventory
                    </a>
                    <a href="{{ route('recipes.index') }}" 
                       class="px-3.5 py-2 rounded-lg text-sm font-semibold transition-colors {{ request()->routeIs('recipes.*') ? 'bg-emerald-50 text-emerald-700 font-bold' : 'text-slate-600 hover:text-slate-900 hover:bg-slate-100' }}">
                        Recipes
                    </a>
                    <a href="{{ route('meals.suggestions') }}" 
                       class="relative inline-flex items-center px-4 py-2 rounded-lg text-sm font-bold transition-all shadow-xs {{ request()->routeIs('meals.suggestions') ? 'bg-gradient-to-r from-emerald-600 to-teal-600 text-white shadow-emerald-500/20' : 'bg-emerald-600 hover:bg-emerald-700 text-white' }}">
                        <svg class="w-4 h-4 mr-1.5 -ml-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z" />
                        </svg>
                        What Can I Cook?
                    </a>
                    <a href="{{ route('meals.history') }}" 
                       class="px-3 py-2 rounded-lg text-sm font-semibold transition-colors {{ request()->routeIs('meals.history') ? 'bg-emerald-50 text-emerald-700 font-bold' : 'text-slate-600 hover:text-slate-900 hover:bg-slate-100' }}">
                        Meal History
                    </a>
                    <a href="{{ route('inventory.history') }}" 
                       class="px-3 py-2 rounded-lg text-sm font-semibold transition-colors {{ request()->routeIs('inventory.history') ? 'bg-emerald-50 text-emerald-700 font-bold' : 'text-slate-600 hover:text-slate-900 hover:bg-slate-100' }}">
                        Audit Log
                    </a>
                </nav>

                <!-- User Profile & Action Menu -->
                <div class="hidden md:flex items-center space-x-3">
                    @auth
                        <div class="flex items-center space-x-2 pl-3 border-l border-slate-200">
                            <div class="w-8 h-8 rounded-full bg-emerald-100 text-emerald-800 font-bold text-xs flex items-center justify-center border border-emerald-300">
                                {{ strtoupper(substr(Auth::user()->name, 0, 2)) }}
                            </div>
                            <span class="text-xs font-semibold text-slate-700">{{ Auth::user()->name }}</span>
                            <form method="POST" action="{{ route('logout') }}" class="inline">
                                @csrf
                                <button type="submit" title="Logout" class="p-1.5 rounded-lg text-slate-400 hover:text-rose-600 hover:bg-rose-50 transition-colors">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1" />
                                    </svg>
                                </button>
                            </form>
                        </div>
                    @else
                        <a href="{{ route('login') }}" class="text-sm font-semibold text-slate-700 hover:text-emerald-600">Log In</a>
                        <form method="POST" action="{{ route('login.demo') }}">
                            @csrf
                            <button type="submit" class="text-xs font-bold px-3 py-1.5 bg-slate-900 text-white rounded-lg hover:bg-slate-800">
                                Demo User
                            </button>
                        </form>
                    @endauth
                </div>

                <!-- Mobile Hamburger Button -->
                <div class="flex md:hidden items-center">
                    <button id="mobile-menu-btn" type="button" class="p-2 rounded-lg text-slate-500 hover:text-slate-900 hover:bg-slate-100 focus:outline-none" aria-label="Toggle menu">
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
                Dashboard
            </a>
            <a href="{{ route('meals.suggestions') }}" class="block px-3 py-2.5 rounded-lg text-base font-bold bg-emerald-600 text-white shadow-xs">
                ⚡ What Can I Cook?
            </a>
            <a href="{{ route('inventory.index') }}" class="block px-3 py-2.5 rounded-lg text-base font-semibold {{ request()->routeIs('inventory.*') ? 'bg-emerald-50 text-emerald-700' : 'text-slate-700' }}">
                Kitchen Inventory
            </a>
            <a href="{{ route('recipes.index') }}" class="block px-3 py-2.5 rounded-lg text-base font-semibold {{ request()->routeIs('recipes.*') ? 'bg-emerald-50 text-emerald-700' : 'text-slate-700' }}">
                Recipes
            </a>
            <a href="{{ route('meals.history') }}" class="block px-3 py-2.5 rounded-lg text-base font-semibold {{ request()->routeIs('meals.history') ? 'bg-emerald-50 text-emerald-700' : 'text-slate-700' }}">
                Meal History
            </a>
            <a href="{{ route('inventory.history') }}" class="block px-3 py-2.5 rounded-lg text-base font-semibold {{ request()->routeIs('inventory.history') ? 'bg-emerald-50 text-emerald-700' : 'text-slate-700' }}">
                Audit Log
            </a>

            <div class="pt-4 border-t border-slate-200 flex items-center justify-between">
                @auth
                    <div class="flex items-center space-x-2">
                        <div class="w-8 h-8 rounded-full bg-emerald-100 text-emerald-800 font-bold text-xs flex items-center justify-center">
                            {{ strtoupper(substr(Auth::user()->name, 0, 2)) }}
                        </div>
                        <span class="text-sm font-semibold text-slate-800">{{ Auth::user()->name }}</span>
                    </div>
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button type="submit" class="text-sm font-bold text-rose-600 hover:underline">Log Out</button>
                    </form>
                @else
                    <a href="{{ route('login') }}" class="text-sm font-bold text-emerald-600">Log In</a>
                @endauth
            </div>
        </div>
    </header>

    <!-- Global Flash Alerts Container -->
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 w-full pt-4">
        @if (session('success'))
            <div class="mb-4 flex items-center p-4 text-emerald-800 bg-emerald-50 border border-emerald-200 rounded-xl shadow-xs" role="alert">
                <svg class="shrink-0 w-5 h-5 mr-3 text-emerald-600" fill="currentColor" viewBox="0 0 20 20">
                    <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"/>
                </svg>
                <div class="text-sm font-semibold">{{ session('success') }}</div>
            </div>
        @endif

        @if (session('error'))
            <div class="mb-4 flex items-center p-4 text-rose-800 bg-rose-50 border border-rose-200 rounded-xl shadow-xs" role="alert">
                <svg class="shrink-0 w-5 h-5 mr-3 text-rose-600" fill="currentColor" viewBox="0 0 20 20">
                    <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zM8.707 7.293a1 1 0 00-1.414 1.414L8.586 10l-1.293 1.293a1 1 0 101.414 1.414L10 11.414l1.293 1.293a1 1 0 001.414-1.414L11.414 10l1.293-1.293a1 1 0 00-1.414-1.414L10 8.586 8.707 7.293z" clip-rule="evenodd"/>
                </svg>
                <div class="text-sm font-semibold">{{ session('error') }}</div>
            </div>
        @endif

        @if (session('insufficient_error'))
            <div class="mb-4 p-5 text-rose-900 bg-rose-50 border-2 border-rose-300 rounded-2xl shadow-sm" role="alert">
                <div class="flex items-start">
                    <svg class="shrink-0 w-6 h-6 mr-3 text-rose-600 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/>
                    </svg>
                    <div class="flex-1">
                        <h4 class="text-base font-bold text-rose-900 mb-1">
                            {{ session('insufficient_error')['message'] }}
                        </h4>
                        <p class="text-sm text-rose-700 mb-3">You do not have enough inventory in stock to complete this meal:</p>
                        <div class="bg-white/80 rounded-xl p-3 border border-rose-200 divide-y divide-rose-100">
                            @foreach (session('insufficient_error')['shortages'] as $shortage)
                                <div class="py-2 first:pt-0 last:pb-0 flex items-center justify-between text-xs sm:text-sm">
                                    <span class="font-bold text-slate-800">{{ $shortage['food_item_name'] }}</span>
                                    <div class="text-right">
                                        <span class="text-slate-500">Need: <strong class="text-slate-700">{{ $shortage['needed'] }}</strong></span>
                                        <span class="mx-1 text-slate-300">|</span>
                                        <span class="text-slate-500">Have: <strong class="text-slate-700">{{ $shortage['available'] }}</strong></span>
                                        <span class="mx-1 text-slate-300">|</span>
                                        <span class="text-rose-600 font-bold">Short: {{ $shortage['shortage'] }}</span>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </div>
                </div>
            </div>
        @endif

        @if ($errors->any())
            <div class="mb-4 p-4 text-rose-800 bg-rose-50 border border-rose-200 rounded-xl shadow-xs">
                <div class="flex items-start">
                    <svg class="shrink-0 w-5 h-5 mr-3 text-rose-600 mt-0.5" fill="currentColor" viewBox="0 0 20 20">
                        <path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7 4a1 1 0 11-2 0 1 1 0 012 0zm-1-9a1 1 0 00-1 1v4a1 1 0 102 0V6a1 1 0 00-1-1z" clip-rule="evenodd"/>
                    </svg>
                    <div>
                        <h4 class="text-sm font-bold text-rose-900 mb-1">Please fix the following errors:</h4>
                        <ul class="list-disc list-inside text-xs text-rose-700 space-y-0.5">
                            @foreach ($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                </div>
            </div>
        @endif
    </div>

    <!-- Main Content Area -->
    <main class="flex-1 max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-6 w-full">
        {{ $slot }}
    </main>

    <!-- Footer -->
    <footer class="mt-auto bg-white border-t border-slate-200 py-6">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 flex flex-col sm:flex-row items-center justify-between text-xs text-slate-500 space-y-2 sm:space-y-0">
            <div class="flex items-center space-x-2">
                <span>🍳 Smart Kitchen Inventory & Meal Planner</span>
                <span>•</span>
                <span>Laravel 13 Architecture</span>
            </div>
            <div>
                Crafted for zero-waste smart cooking & delicious meals
            </div>
        </div>
    </footer>

    <!-- Vanilla JS for Mobile Menu Toggle & Modals -->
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
    {{ $scripts ?? '' }}
</body>
</html>
