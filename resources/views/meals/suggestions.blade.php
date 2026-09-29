<x-layout title="چی بپزم؟ | پیشنهادهای هوشمند غذا">
    <div class="mb-6 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h1 class="text-2xl sm:text-3xl font-black text-slate-900 tracking-tight flex items-center gap-2">
                <span>پیشنهادهای هوشمند غذا (چی بپزم؟)</span>
                <i class="fa-solid fa-wand-magic-sparkles text-emerald-600 text-xl"></i>
            </h1>
            <p class="text-sm text-slate-500 mt-1">
                اولویت‌بندی خودکار دستورهای پخت بر پایه موجودی لحظه‌ای انبار، مواد نزدیک به انقضا و تنوع غذایی.
            </p>
        </div>
        <div class="flex items-center gap-2">
            <x-button variant="secondary" size="md" href="{{ route('meals.history') }}">
                <i class="fa-solid fa-clock-rotate-left ml-1.5 text-slate-500"></i>
                تاریخچه پخت غذاها
            </x-button>
        </div>
    </div>

    <!-- Filter Bar -->
    <div class="bg-white p-4 rounded-2xl border border-slate-200/80 shadow-xs mb-8">
        <form method="GET" action="{{ route('meals.suggestions') }}" class="flex flex-col sm:flex-row sm:items-center gap-3">
            <div class="w-full sm:w-48">
                <x-select name="meal_type" :value="$filters['meal_type'] ?? ''" :options="[
                    '' => 'همه وعده‌ها',
                    'breakfast' => 'صبحانه',
                    'lunch' => 'ناهار',
                    'dinner' => 'شام',
                    'snack' => 'میان‌وعده',
                ]" placeholder="همه وعده‌ها" submit-on-change />
            </div>

            <div class="w-full sm:w-48">
                <x-select name="max_time" :value="$filters['max_time'] ?? ''" :options="[
                    '' => 'هر مدت زمان',
                    '20' => 'فوری (تا ۲۰ دقیقه)',
                    '35' => 'کمتر از ۳۵ دقیقه',
                    '50' => 'کمتر از ۵۰ دقیقه',
                ]" placeholder="هر مدت زمان" submit-on-change />
            </div>

            <div class="w-full sm:w-60">
                <x-select name="sort" :value="$filters['sort'] ?? 'smart_score'" :options="[
                    'smart_score' => 'امتیاز هوشمند (موجودی و تازگی)',
                    'time' => 'سریع‌ترین زمان پخت',
                    'difficulty' => 'ساده‌ترین ابتدا',
                ]" placeholder="مرتب‌سازی..." submit-on-change />
            </div>

            @if (!empty($filters['meal_type']) || !empty($filters['max_time']))
                <a href="{{ route('meals.suggestions') }}" class="text-xs font-bold text-slate-500 hover:text-slate-800 mr-auto">
                    پاک‌سازی فیلترها
                </a>
            @endif
        </form>
    </div>

    @php
        $diffMap = ['easy' => 'ساده', 'medium' => 'متوسط', 'hard' => 'سخت'];
    @endphp

    <!-- Section 1: Can Cook Now (100% Available) -->
    <div class="mb-12">
        <div class="flex items-center justify-between mb-4">
            <div>
                <h2 class="text-xl font-black text-slate-900 tracking-tight flex items-center gap-2">
                    <span class="w-3 h-3 rounded-full bg-emerald-500"></span>
                    <span>آماده پخت در همین لحظه (موجودی ۱۰۰٪)</span>
                    <span class="text-xs font-bold px-2.5 py-0.5 rounded-full bg-emerald-100 text-emerald-800">
                        {{ count($canCookSuggestions) }} دستور
                    </span>
                </h2>
                <p class="text-xs text-slate-500 mt-0.5">تمامی مواد اولیه مورد نیاز در انبار آشپزخانه شما موجود و آماده پخت است.</p>
            </div>
        </div>

        @if (count($canCookSuggestions) > 0)
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
                @foreach ($canCookSuggestions as $item)
                    @php
                        $recipe = $item['recipe'];
                        $avail = $item['availability'];
                    @endphp
                    <div class="bg-white rounded-3xl border border-slate-200/90 shadow-xs hover:shadow-md hover:border-emerald-300 transition-all flex flex-col justify-between overflow-hidden group">
                        <div class="p-6">
                            <!-- Badges -->
                            <div class="flex items-center justify-between gap-2 mb-3">
                                <x-badge variant="success" size="sm">
                                    <i class="fa-solid fa-check ml-1"></i> موجودی کامل (۱۰۰٪)
                                </x-badge>
                                @if ($item['uses_expiring'])
                                    <x-badge variant="warning" size="sm" title="مصرف اقلام در حال انقضا">
                                        <i class="fa-solid fa-hourglass-half ml-1"></i> مصرف مواد نزدیک به انقضا
                                    </x-badge>
                                @elseif ($item['penalty'] > 0)
                                    <x-badge variant="neutral" size="sm" title="{{ $item['penalty_reason'] }}">
                                        {{ $item['penalty_reason'] }}
                                    </x-badge>
                                @endif
                            </div>

                            <h3 class="text-lg font-bold text-slate-900 group-hover:text-emerald-700 transition-colors">
                                <a href="{{ route('recipes.show', $recipe) }}">{{ $recipe->title }}</a>
                            </h3>
                            <p class="text-xs text-slate-500 mt-2 line-clamp-2">{{ $recipe->description }}</p>

                            <!-- Meta -->
                            <div class="mt-4 pt-3 border-t border-slate-100 flex items-center justify-between text-xs text-slate-500">
                                <span><i class="fa-solid fa-clock ml-1"></i> {{ $recipe->total_time_minutes }} دقیقه</span>
                                <span><i class="fa-solid fa-users ml-1"></i> {{ $recipe->servings }} نفر</span>
                                <span><i class="fa-solid fa-chart-simple ml-1"></i> {{ $diffMap[$recipe->difficulty] ?? $recipe->difficulty }}</span>
                                <span class="font-mono text-emerald-700 font-bold" title="امتیاز اولویت پیشنهاد">
                                    <i class="fa-solid fa-star ml-1 text-amber-400"></i> {{ round($item['score']) }}
                                </span>
                            </div>
                        </div>

                        <!-- Action Footer -->
                        <div class="px-6 py-4 bg-slate-50/70 border-t border-slate-100 flex items-center justify-between">
                            <a href="{{ route('recipes.show', $recipe) }}" class="text-xs font-bold text-slate-500 hover:text-slate-800">
                                مشاهده جزئیات
                            </a>
                            <x-button variant="primary" size="md" href="{{ route('meals.confirm', $recipe) }}">
                                ورود به پخت <i class="fa-solid fa-arrow-left mr-1"></i>
                            </x-button>
                        </div>
                    </div>
                @endforeach
            </div>
        @else
            <x-empty-state 
                title="در حال حاضر دستوری با موجودی ۱۰۰٪ آماده پخت نیست" 
                description="بخش «دستورهای با کسری اندک» را در پایین مشاهده کنید تا با تهیه ۱ یا ۲ قلم، غذای دلخواه خود را آماده کنید!" 
                icon="kitchen" />
        @endif
    </div>

    <!-- Section 2: Almost Available (Missing 1-2 Ingredients) -->
    <div>
        <div class="flex items-center justify-between mb-4">
            <div>
                <h2 class="text-xl font-black text-slate-900 tracking-tight flex items-center gap-2">
                    <span class="w-3 h-3 rounded-full bg-amber-500"></span>
                    <span>دستورهای با کسری کم (کسری ۱ تا ۲ قلم)</span>
                    <span class="text-xs font-bold px-2.5 py-0.5 rounded-full bg-amber-100 text-amber-800">
                        {{ count($almostAvailableSuggestions) }} دستور
                    </span>
                </h2>
                <p class="text-xs text-slate-500 mt-0.5">بیشتر مواد لازم موجود است؛ تنها با خرید یا جایگزینی اندک آماده پخت می‌شود.</p>
            </div>
        </div>

        @if (count($almostAvailableSuggestions) > 0)
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
                @foreach ($almostAvailableSuggestions as $item)
                    @php
                        $recipe = $item['recipe'];
                        $avail = $item['availability'];
                    @endphp
                    <div class="bg-white rounded-3xl border border-slate-200/90 shadow-xs hover:border-amber-300 transition-all flex flex-col justify-between overflow-hidden">
                        <div class="p-6">
                            <div class="flex items-center justify-between gap-2 mb-3">
                                <x-badge variant="warning" size="sm">
                                    {{ $avail->score }}٪ موجود • کسری {{ $avail->missingCount }} قلم
                                </x-badge>
                                <span class="text-xs font-semibold text-slate-500">{{ $diffMap[$recipe->difficulty] ?? $recipe->difficulty }}</span>
                            </div>

                            <h3 class="text-lg font-bold text-slate-900">
                                <a href="{{ route('recipes.show', $recipe) }}">{{ $recipe->title }}</a>
                            </h3>
                            <p class="text-xs text-slate-500 mt-1 line-clamp-2">{{ $recipe->description }}</p>

                            <!-- Shortages & Missing List -->
                            <div class="mt-4 p-3 rounded-xl bg-amber-50/60 border border-amber-200/80 space-y-1">
                                <div class="text-[11px] font-bold text-amber-900 uppercase tracking-wider">کسری در موجودی انبار:</div>
                                @foreach ($avail->shortages as $shortage)
                                    <div class="text-xs text-amber-800 flex items-center justify-between">
                                        <span>• {{ $shortage['food_name'] }}</span>
                                        <span class="font-bold">{{ $shortage['needed_formatted'] }}</span>
                                    </div>
                                @endforeach
                            </div>

                            <div class="mt-4 pt-3 border-t border-slate-100 flex items-center justify-between text-xs text-slate-500">
                                <span><i class="fa-solid fa-clock ml-1"></i> {{ $recipe->total_time_minutes }} دقیقه</span>
                                <span><i class="fa-solid fa-users ml-1"></i> {{ $recipe->servings }} نفر</span>
                            </div>
                        </div>

                        <div class="px-6 py-4 bg-slate-50/70 border-t border-slate-100 flex items-center justify-between">
                            <a href="{{ route('recipes.show', $recipe) }}" class="text-xs font-bold text-slate-500 hover:text-slate-800">
                                مشاهده دستور
                            </a>
                            <x-button variant="secondary" size="sm" href="{{ route('inventory.create') }}">
                                <i class="fa-solid fa-plus ml-1"></i> شارژ ماده کسری
                            </x-button>
                        </div>
                    </div>
                @endforeach
            </div>
        @else
            <x-empty-state 
                title="دستوری با کسری اندک وجود ندارد" 
                description="به کتابچه دستورها سر بزنید یا مواد اولیه انبار خود را گسترش دهید." 
                icon="recipe" />
        @endif
    </div>
</x-layout>
