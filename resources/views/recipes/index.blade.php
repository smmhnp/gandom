<x-layout title="کتابچه دستورهای پخت">
    <!-- Header -->
    <div class="mb-6 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h1 class="text-2xl sm:text-3xl font-black text-slate-900 tracking-tight flex items-center gap-2">
                <span>دستورهای پخت غذا</span>
                <span class="text-xl">📖</span>
            </h1>
            <p class="text-sm text-slate-500 mt-1">مدیریت، تغییر نفرات و پخت دستورها بر اساس بررسی لحظه‌ای موجودی آشپزخانه.</p>
        </div>
        <div class="flex items-center gap-2.5">
            <x-button variant="primary" size="md" href="{{ route('recipes.create') }}">
                <svg class="w-4 h-4 ml-1.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" />
                </svg>
                ثبت دستور جدید
            </x-button>
        </div>
    </div>

    <!-- Filters & Search Toolbar -->
    <div class="bg-white p-4 rounded-2xl border border-slate-200/80 shadow-xs mb-6">
        <form method="GET" action="{{ route('recipes.index') }}" class="flex flex-col md:flex-row md:items-center gap-3">
            <div class="relative flex-1">
                <div class="absolute inset-y-0 right-0 pr-3.5 flex items-center pointer-events-none text-slate-400">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                    </svg>
                </div>
                <input type="text" name="search" value="{{ $filters['search'] ?? '' }}" placeholder="جستجو بر اساس عنوان یا توضیحات..."
                       class="w-full pr-10 pl-4 py-2 rounded-xl border border-slate-200 text-sm focus:outline-none focus:ring-2 focus:ring-emerald-500">
            </div>

            <!-- Difficulty -->
            <div class="w-full md:w-40">
                <select name="difficulty" onchange="this.form.submit()" class="w-full px-3 py-2 rounded-xl border border-slate-200 text-sm focus:outline-none focus:ring-2 focus:ring-emerald-500">
                    <option value="">همه درجه‌ها</option>
                    <option value="easy" {{ ($filters['difficulty'] ?? '') === 'easy' ? 'selected' : '' }}>ساده</option>
                    <option value="medium" {{ ($filters['difficulty'] ?? '') === 'medium' ? 'selected' : '' }}>متوسط</option>
                    <option value="hard" {{ ($filters['difficulty'] ?? '') === 'hard' ? 'selected' : '' }}>سخت</option>
                </select>
            </div>

            <!-- Max Time -->
            <div class="w-full md:w-44">
                <select name="max_time" onchange="this.form.submit()" class="w-full px-3 py-2 rounded-xl border border-slate-200 text-sm focus:outline-none focus:ring-2 focus:ring-emerald-500">
                    <option value="">مدت زمان پخت</option>
                    <option value="20" {{ ($filters['max_time'] ?? '') == '20' ? 'selected' : '' }}>کمتر از ۲۰ دقیقه</option>
                    <option value="40" {{ ($filters['max_time'] ?? '') == '40' ? 'selected' : '' }}>کمتر از ۴۰ دقیقه</option>
                    <option value="60" {{ ($filters['max_time'] ?? '') == '60' ? 'selected' : '' }}>کمتر از ۱ ساعت</option>
                </select>
            </div>

            <!-- Availability Status Filter -->
            <div class="w-full md:w-48">
                <select name="availability" onchange="this.form.submit()" class="w-full px-3 py-2 rounded-xl border border-slate-200 text-sm focus:outline-none focus:ring-2 focus:ring-emerald-500">
                    <option value="">همه وضعیت‌ها</option>
                    <option value="can_cook" {{ ($filters['availability'] ?? '') === 'can_cook' ? 'selected' : '' }}>✓ قابل پخت کامل (۱۰۰٪)</option>
                    <option value="almost_available" {{ ($filters['availability'] ?? '') === 'almost_available' ? 'selected' : '' }}>⚡ نزدیک به پخت</option>
                </select>
            </div>

            <x-button type="submit" variant="secondary" size="md">اعمال فیلتر</x-button>
        </form>
    </div>

    <!-- Recipe Cards Grid -->
    @if ($recipes->count() > 0)
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
            @foreach ($recipes as $item)
                @php
                    $recipe = $item['recipe'];
                    $avail = $item['availability'];
                    $diffMap = ['easy' => 'ساده', 'medium' => 'متوسط', 'hard' => 'سخت'];
                @endphp
                <div class="bg-white rounded-2xl border border-slate-200/90 shadow-xs hover:shadow-md hover:border-slate-300 transition-all flex flex-col justify-between overflow-hidden group">
                    <div class="p-6">
                        <!-- Top status badges -->
                        <div class="flex items-center justify-between gap-2 mb-3">
                            @if ($avail->isAvailable)
                                <x-badge variant="success" size="sm">
                                    ✓ آماده پخت کامل (۱۰۰٪)
                                </x-badge>
                            @elseif ($avail->status === 'almost_available')
                                <x-badge variant="warning" size="sm">
                                    {{ $avail->score }}٪ موجود • کسری {{ $avail->missingCount }} قلم
                                </x-badge>
                            @else
                                <x-badge variant="neutral" size="sm">
                                    کسری {{ $avail->missingCount }} قلم
                                </x-badge>
                            @endif

                            <span class="text-xs font-semibold text-slate-500 px-2 py-0.5 rounded bg-slate-100">
                                {{ $diffMap[$recipe->difficulty] ?? $recipe->difficulty }}
                            </span>
                        </div>

                        <h2 class="text-lg font-bold text-slate-900 group-hover:text-emerald-700 transition-colors">
                            <a href="{{ route('recipes.show', $recipe) }}">{{ $recipe->title }}</a>
                        </h2>

                        <p class="text-xs text-slate-500 mt-2 line-clamp-2">{{ $recipe->description }}</p>

                        <!-- Meta Info -->
                        <div class="mt-4 pt-4 border-t border-slate-100 flex items-center justify-between text-xs text-slate-500">
                            <span>⏱️ {{ $recipe->total_time_minutes }} دقیقه (آماده‌سازی: {{ $recipe->preparation_time }} د)</span>
                            <span>👥 {{ $recipe->servings }} نفر</span>
                            <span>🥗 {{ $recipe->ingredients->count() }} قلم</span>
                        </div>
                    </div>

                    <!-- Footer with Actions -->
                    <div class="px-6 py-3.5 bg-slate-50/70 border-t border-slate-100 flex items-center justify-between">
                        <a href="{{ route('recipes.show', $recipe) }}" class="text-xs font-bold text-slate-600 hover:text-slate-900">
                            مشاهده جزئیات ←
                        </a>
                        
                        <div class="flex items-center space-x-2 space-x-reverse">
                            @if ($avail->isAvailable)
                                <x-button variant="primary" size="sm" href="{{ route('meals.confirm', $recipe) }}">
                                    پخت غذا
                                </x-button>
                            @else
                                <x-button variant="secondary" size="sm" href="{{ route('recipes.show', $recipe) }}">
                                    بررسی کسری
                                </x-button>
                            @endif
                        </div>
                    </div>
                </div>
            @endforeach
        </div>
    @else
        <x-empty-state 
            title="هیچ دستور پختی یافت نشد" 
            description="اولین دستور غذای خوشمزه خود را ثبت کنید تا سیستم انبار وضعیت مواد اولیه آن را بررسی کند." 
            icon="recipe">
            <x-slot:action>
                <x-button variant="primary" size="md" href="{{ route('recipes.create') }}">
                    ثبت اولین دستور
                </x-button>
            </x-slot:action>
        </x-empty-state>
    @endif
</x-layout>
