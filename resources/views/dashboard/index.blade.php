<x-layout title="داشبورد - نمای کلی آشپزخانه">
    <!-- Header Welcome & Quick Actions -->
    <div class="mb-8 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h1 class="text-2xl sm:text-3xl font-black text-slate-900 tracking-tight flex items-center gap-2">
                <span>نمای کلی آشپزخانه</span>
                <span class="text-xl">👩‍🍳</span>
            </h1>
            <p class="text-sm text-slate-500 mt-1">مدیریت هوشمند مواد اولیه و پیشنهاد غذا بر اساس موجودی فعلی در منزل.</p>
        </div>
        <div class="flex items-center gap-2.5 flex-wrap">
            <x-button variant="secondary" size="md" href="{{ route('inventory.create') }}">
                <svg class="w-4 h-4 ml-1.5 text-slate-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" />
                </svg>
                افزودن ماده اولیه
            </x-button>
            <x-button variant="secondary" size="md" href="{{ route('recipes.create') }}">
                <svg class="w-4 h-4 ml-1.5 text-slate-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 13h6m-3-3v6m5 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                </svg>
                دستور پخت جدید
            </x-button>
            <x-button variant="primary" size="md" href="{{ route('meals.suggestions') }}">
                <svg class="w-4 h-4 ml-1.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z" />
                </svg>
                چی می‌تونم بپزم؟
            </x-button>
        </div>
    </div>

    <!-- KPI Metric Cards Grid -->
    <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-6 gap-3.5 sm:gap-4 mb-8">
        
        <!-- Total Ingredients -->
        <a href="{{ route('inventory.index') }}" class="block p-4 sm:p-5 rounded-2xl bg-white border border-slate-200/80 shadow-xs hover:border-emerald-300 hover:shadow-sm transition-all group">
            <div class="text-xs font-bold text-slate-500 uppercase tracking-wider mb-2 flex items-center justify-between">
                <span>موجودی در منزل</span>
                <span class="text-slate-400 group-hover:text-emerald-500 transition-colors">📦</span>
            </div>
            <div class="text-2xl sm:text-3xl font-black text-slate-900 group-hover:text-emerald-600 transition-colors">
                {{ $totalIngredients }}
            </div>
            <div class="text-[11px] text-slate-500 mt-1">قلم ماده غذایی</div>
        </a>

        <!-- Ready to Cook (100%) -->
        <a href="{{ route('meals.suggestions') }}" class="block p-4 sm:p-5 rounded-2xl bg-emerald-50/70 border border-emerald-200 shadow-xs hover:border-emerald-400 hover:shadow-sm transition-all group">
            <div class="text-xs font-bold text-emerald-800 uppercase tracking-wider mb-2 flex items-center justify-between">
                <span>آماده پخت</span>
                <span class="text-emerald-600">⚡</span>
            </div>
            <div class="text-2xl sm:text-3xl font-black text-emerald-700">
                {{ $canCookCount }}
            </div>
            <div class="text-[11px] text-emerald-800 font-semibold mt-1">۱۰۰٪ موجودی کامل</div>
        </a>

        <!-- Almost Available -->
        <a href="{{ route('meals.suggestions') }}" class="block p-4 sm:p-5 rounded-2xl bg-amber-50/70 border border-amber-200 shadow-xs hover:border-amber-400 hover:shadow-sm transition-all group">
            <div class="text-xs font-bold text-amber-800 uppercase tracking-wider mb-2 flex items-center justify-between">
                <span>نزدیک به پخت</span>
                <span class="text-amber-600">🛒</span>
            </div>
            <div class="text-2xl sm:text-3xl font-black text-amber-700">
                {{ $almostAvailableCount }}
            </div>
            <div class="text-[11px] text-amber-800 font-semibold mt-1">کسری ۱ یا ۲ قلم</div>
        </a>

        <!-- Total Recipes -->
        <a href="{{ route('recipes.index') }}" class="block p-4 sm:p-5 rounded-2xl bg-white border border-slate-200/80 shadow-xs hover:border-slate-300 hover:shadow-sm transition-all group">
            <div class="text-xs font-bold text-slate-500 uppercase tracking-wider mb-2 flex items-center justify-between">
                <span>کتابچه دستورها</span>
                <span class="text-slate-400 group-hover:text-slate-700 transition-colors">📖</span>
            </div>
            <div class="text-2xl sm:text-3xl font-black text-slate-900 group-hover:text-slate-700 transition-colors">
                {{ $totalRecipes }}
            </div>
            <div class="text-[11px] text-slate-500 mt-1">دستور ثبت‌شده</div>
        </a>

        <!-- Low Stock -->
        <a href="{{ route('inventory.index', ['low_stock' => 1]) }}" class="block p-4 sm:p-5 rounded-2xl bg-white border {{ $lowStockItems->count() > 0 ? 'border-amber-300 bg-amber-50/30' : 'border-slate-200/80' }} shadow-xs hover:border-amber-400 transition-all group">
            <div class="text-xs font-bold text-slate-500 uppercase tracking-wider mb-2 flex items-center justify-between">
                <span>رو به اتمام</span>
                <span class="{{ $lowStockItems->count() > 0 ? 'text-amber-500' : 'text-slate-400' }}">⚠️</span>
            </div>
            <div class="text-2xl sm:text-3xl font-black {{ $lowStockItems->count() > 0 ? 'text-amber-600' : 'text-slate-900' }}">
                {{ $lowStockItems->count() }}
            </div>
            <div class="text-[11px] text-slate-500 mt-1">نیاز به خرید مجدد</div>
        </a>

        <!-- Expiring Soon -->
        <a href="{{ route('inventory.index', ['expiring_soon' => 1]) }}" class="block p-4 sm:p-5 rounded-2xl bg-white border {{ $expiringSoonItems->count() > 0 ? 'border-rose-300 bg-rose-50/30' : 'border-slate-200/80' }} shadow-xs hover:border-rose-400 transition-all group">
            <div class="text-xs font-bold text-slate-500 uppercase tracking-wider mb-2 flex items-center justify-between">
                <span>در آستانه انقضا</span>
                <span class="{{ $expiringSoonItems->count() > 0 ? 'text-rose-500' : 'text-slate-400' }}">⏳</span>
            </div>
            <div class="text-2xl sm:text-3xl font-black {{ $expiringSoonItems->count() > 0 ? 'text-rose-600' : 'text-slate-900' }}">
                {{ $expiringSoonItems->count() }}
            </div>
            <div class="text-[11px] text-slate-500 mt-1">طی ۷ روز آینده</div>
        </a>

    </div>

    <!-- Today's Smart Suggestions Section -->
    <div class="mb-10">
        <div class="flex items-center justify-between mb-4">
            <div>
                <h2 class="text-xl font-bold text-slate-900 tracking-tight flex items-center gap-2">
                    <span>پیشنهادهای امروز</span>
                    <span class="text-xs font-bold px-2.5 py-0.5 rounded-full bg-emerald-100 text-emerald-800 border border-emerald-200">
                        رتبه‌بندی هوشمند
                    </span>
                </h2>
                <p class="text-xs text-slate-500 mt-0.5">رتبه‌بندی بر اساس موجودی منزل، تازگی مواد و جلوگیری از تکرار وعده‌های اخیر.</p>
            </div>
            <a href="{{ route('meals.suggestions') }}" class="text-xs font-bold text-emerald-600 hover:text-emerald-700 flex items-center group">
                مشاهده همه پیشنهادها
                <svg class="w-4 h-4 mr-1 group-hover:-translate-x-0.5 transition-transform" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7" />
                </svg>
            </a>
        </div>

        @if (count($topSuggestions) > 0)
            <div class="grid grid-cols-1 md:grid-cols-3 gap-5">
                @foreach ($topSuggestions as $item)
                    @php
                        $recipe = $item['recipe'];
                        $avail = $item['availability'];
                    @endphp
                    <div class="bg-white rounded-2xl border border-slate-200/90 shadow-xs hover:shadow-md hover:border-emerald-300 transition-all flex flex-col overflow-hidden group">
                        <div class="p-5 flex-1 flex flex-col justify-between">
                            <div>
                                <div class="flex items-start justify-between gap-2 mb-2">
                                    <x-badge variant="success" size="sm">
                                        ✓ ۱۰۰٪ مواد موجود است
                                    </x-badge>
                                    @if ($item['uses_expiring'])
                                        <x-badge variant="warning" size="sm" title="استفاده از مواد در آستانه انقضا!">
                                            ⏳ مصرف روبه‌انقضا
                                        </x-badge>
                                    @elseif ($item['penalty'] > 0)
                                        <x-badge variant="neutral" size="sm" title="{{ $item['penalty_reason'] }}">
                                            اخیراً مصرف شده
                                        </x-badge>
                                    @endif
                                </div>

                                <h3 class="text-base font-bold text-slate-900 group-hover:text-emerald-700 transition-colors">
                                    <a href="{{ route('recipes.show', $recipe) }}">{{ $recipe->title }}</a>
                                </h3>
                                <p class="text-xs text-slate-500 mt-1 line-clamp-2">{{ $recipe->description }}</p>
                            </div>

                            <div class="mt-4 pt-3 border-t border-slate-100 flex items-center justify-between text-xs text-slate-500">
                                <div class="flex items-center gap-3">
                                    <span>⏱️ {{ $recipe->total_time_minutes }} دقیقه</span>
                                    <span>👥 {{ $recipe->servings }} نفر</span>
                                    @php
                                        $diffMap = ['easy' => 'ساده', 'medium' => 'متوسط', 'hard' => 'سخت'];
                                    @endphp
                                    <span>📊 {{ $diffMap[$recipe->difficulty] ?? $recipe->difficulty }}</span>
                                </div>
                            </div>
                        </div>

                        <div class="px-5 py-3 bg-slate-50/70 border-t border-slate-100 flex items-center justify-between">
                            <span class="text-[11px] font-semibold text-emerald-700">تمام {{ $avail->requiredCount }} قلم آماده پخت</span>
                            <x-button variant="primary" size="sm" href="{{ route('meals.confirm', $recipe) }}">
                                پخت این غذا
                            </x-button>
                        </div>
                    </div>
                @endforeach
            </div>
        @else
            <x-empty-state 
                title="هنوز دستور غذایی با ۱۰۰٪ موجودی کامل آماده نیست" 
                description="چند قلم ماده غذایی به انبار اضافه کنید یا بخش «نزدیک به پخت» را در صفحه چی بپزم مشاهده فرمایید!"
                icon="kitchen">
                <x-slot:action>
                    <x-button variant="primary" size="sm" href="{{ route('inventory.create') }}">
                        افزودن مواد اولیه
                    </x-button>
                </x-slot:action>
            </x-empty-state>
        @endif
    </div>

    <!-- Split Two Columns: Inventory Alerts & Recent Activity -->
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        
        <!-- Left: Low Stock & Expiring Soon Alerts -->
        <div class="space-y-6">
            
            <!-- Low Stock Box -->
            <x-card title="هشدار کسری موجودی" subtitle="اقلامی که به حد آستانه یا کمتر رسیده‌اند">
                <x-slot:action>
                    <a href="{{ route('inventory.index', ['low_stock' => 1]) }}" class="text-xs font-bold text-emerald-600 hover:underline">
                        مشاهده همه
                    </a>
                </x-slot:action>

                @if ($lowStockItems->count() > 0)
                    <div class="divide-y divide-slate-100 -mx-6 -my-4">
                        @foreach ($lowStockItems->take(4) as $item)
                            <div class="px-6 py-3 flex items-center justify-between hover:bg-slate-50/60 transition-colors">
                                <div class="flex items-center space-x-3 space-x-reverse">
                                    <div class="w-8 h-8 rounded-lg bg-amber-50 text-amber-600 flex items-center justify-center font-bold text-xs border border-amber-200">
                                        ⚠️
                                    </div>
                                    <div>
                                        <div class="text-sm font-bold text-slate-800">{{ $item->foodItem?->name }}</div>
                                        <div class="text-xs text-slate-500">
                                            موجودی فعلی: <strong class="text-amber-700">{{ (float)$item->quantity }} {{ $item->unit?->symbol }}</strong> 
                                            (حداقل: {{ (float)$item->minimum_quantity }} {{ $item->unit?->symbol }})
                                        </div>
                                    </div>
                                </div>
                                <x-button variant="secondary" size="sm" href="{{ route('inventory.edit', $item) }}">
                                    ویرایش
                                </x-button>
                            </div>
                        @endforeach
                    </div>
                @else
                    <div class="text-center py-6 text-xs text-slate-400">
                        ✓ تمام موجودی‌های انبار در حال حاضر بالاتر از حد هشدار هستند.
                    </div>
                @endif
            </x-card>

            <!-- Expiring Soon Box -->
            <x-card title="در آستانه انقضا" subtitle="موادی که اولویت با مصرف سریع آن‌هاست">
                <x-slot:action>
                    <a href="{{ route('inventory.index', ['expiring_soon' => 1]) }}" class="text-xs font-bold text-rose-600 hover:underline">
                        مشاهده همه
                    </a>
                </x-slot:action>

                @if ($expiringSoonItems->count() > 0)
                    <div class="divide-y divide-slate-100 -mx-6 -my-4">
                        @foreach ($expiringSoonItems->take(4) as $item)
                            @php
                                $daysLeft = $item->daysUntilExpiration();
                            @endphp
                            <div class="px-6 py-3 flex items-center justify-between hover:bg-slate-50/60 transition-colors">
                                <div class="flex items-center space-x-3 space-x-reverse">
                                    <div class="w-8 h-8 rounded-lg bg-rose-50 text-rose-600 flex items-center justify-center font-bold text-xs border border-rose-200">
                                        ⏳
                                    </div>
                                    <div>
                                        <div class="text-sm font-bold text-slate-800">{{ $item->foodItem?->name }}</div>
                                        <div class="text-xs text-slate-500">
                                            {{ (float)$item->quantity }} {{ $item->unit?->symbol }} موجود است
                                        </div>
                                    </div>
                                </div>
                                <div>
                                    @if ($daysLeft !== null && $daysLeft < 0)
                                        <x-badge variant="danger" size="sm">منقضی شده</x-badge>
                                    @elseif ($daysLeft === 0)
                                        <x-badge variant="danger" size="sm">انقضا: امروز!</x-badge>
                                    @elseif ($daysLeft === 1)
                                        <x-badge variant="warning" size="sm">انقضا: فردا</x-badge>
                                    @elseif ($daysLeft !== null)
                                        <x-badge variant="warning" size="sm">تا {{ (int) $daysLeft }} روز دیگر</x-badge>
                                    @endif
                                </div>
                            </div>
                        @endforeach
                    </div>
                @else
                    <div class="text-center py-6 text-xs text-slate-400">
                        ✓ موردی برای انقضا طی ۷ روز آینده ثبت نشده است.
                    </div>
                @endif
            </x-card>

        </div>

        <!-- Right: Recent Meals History -->
        <div>
            <x-card title="وعده‌های اخیر" subtitle="غذاهای پخته شده و مواد مصرفی ثبت‌شده">
                <x-slot:action>
                    <a href="{{ route('meals.history') }}" class="text-xs font-bold text-emerald-600 hover:underline">
                        مشاهده کامل
                    </a>
                </x-slot:action>

                @if ($recentMeals->count() > 0)
                    <div class="divide-y divide-slate-100 -mx-6 -my-4">
                        @foreach ($recentMeals as $meal)
                            <div class="px-6 py-3.5 hover:bg-slate-50/60 transition-colors flex items-center justify-between">
                                <div class="flex items-center space-x-3 space-x-reverse">
                                    <div class="w-9 h-9 rounded-xl bg-slate-100 text-slate-700 flex items-center justify-center font-bold text-sm">
                                        🍽️
                                    </div>
                                    <div>
                                        <div class="text-sm font-bold text-slate-900">{{ $meal->recipe?->title ?? 'وعده سفارشی' }}</div>
                                        <div class="text-xs text-slate-500 mt-0.5">
                                            @php
                                                $mealTypeMap = ['breakfast' => 'صبحانه', 'lunch' => 'ناهار', 'dinner' => 'شام', 'snack' => 'میان‌وعده'];
                                            @endphp
                                            <span class="font-semibold text-slate-700">{{ $mealTypeMap[$meal->meal_type] ?? $meal->meal_type }}</span>
                                            <span>•</span>
                                            <span>{{ $meal->servings }} نفر</span>
                                            <span>•</span>
                                            <span>{{ \Carbon\Carbon::parse($meal->eaten_at)->diffForHumans() }}</span>
                                        </div>
                                    </div>
                                </div>
                                <span class="text-xs text-slate-400">
                                    {{ \Carbon\Carbon::parse($meal->eaten_at)->format('Y/m/d H:i') }}
                                </span>
                            </div>
                        @endforeach
                    </div>
                @else
                    <x-empty-state 
                        title="هنوز وعده‌ای ثبت نشده است" 
                        description="وقتی غذایی را بپزید و تایید کنید، تاریخچه و کسر انبار در این قسمت نمایش داده می‌شود." 
                        icon="recipe">
                        <x-slot:action>
                            <x-button variant="primary" size="sm" href="{{ route('meals.suggestions') }}">
                                برنامه‌ریزی اولین وعده
                            </x-button>
                        </x-slot:action>
                    </x-empty-state>
                @endif
            </x-card>
        </div>

    </div>
</x-layout>
