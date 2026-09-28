<x-layout title="تاریخچه پخت غذاها">
    <div class="mb-6 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h1 class="text-2xl sm:text-3xl font-black text-slate-900 tracking-tight flex items-center gap-2">
                <span>تاریخچه و لاگ غذاهای طبخ‌شده</span>
                <span class="text-xl">🍲</span>
            </h1>
            <p class="text-sm text-slate-500 mt-1">مشاهده وعده‌های پخته‌شده، زمان دقیق طبخ و ریز مقادیر مواد مصرف‌شده.</p>
        </div>
        <div>
            <x-button variant="primary" size="md" href="{{ route('meals.suggestions') }}">
                برنامه‌ریزی وعده بعدی
            </x-button>
        </div>
    </div>

    <!-- Filter Bar -->
    <div class="bg-white p-4 rounded-2xl border border-slate-200/80 shadow-xs mb-6">
        <form method="GET" action="{{ route('meals.history') }}" class="flex flex-col sm:flex-row sm:items-center gap-3">
            <div class="w-full sm:w-48">
                <select name="meal_type" onchange="this.form.submit()" class="w-full px-3 py-2 rounded-xl border border-slate-200 text-sm focus:ring-2 focus:ring-emerald-500 bg-white">
                    <option value="">همه وعده‌ها</option>
                    <option value="breakfast" {{ request('meal_type') === 'breakfast' ? 'selected' : '' }}>🍳 صبحانه</option>
                    <option value="lunch" {{ request('meal_type') === 'lunch' ? 'selected' : '' }}>🥗 ناهار</option>
                    <option value="dinner" {{ request('meal_type') === 'dinner' ? 'selected' : '' }}>🍲 شام</option>
                    <option value="snack" {{ request('meal_type') === 'snack' ? 'selected' : '' }}>🍎 میان‌وعده</option>
                </select>
            </div>

            <div class="w-full sm:w-48">
                <input type="date" name="from" value="{{ request('from') }}" placeholder="از تاریخ" onchange="this.form.submit()"
                       class="w-full px-3 py-2 rounded-xl border border-slate-200 text-sm focus:ring-2 focus:ring-emerald-500">
            </div>

            <div class="w-full sm:w-48">
                <input type="date" name="to" value="{{ request('to') }}" placeholder="تا تاریخ" onchange="this.form.submit()"
                       class="w-full px-3 py-2 rounded-xl border border-slate-200 text-sm focus:ring-2 focus:ring-emerald-500">
            </div>

            @if (request()->hasAny(['meal_type', 'from', 'to']))
                <a href="{{ route('meals.history') }}" class="text-xs font-bold text-slate-500 hover:text-slate-800 mr-auto">پاک‌سازی فیلتر</a>
            @endif
        </form>
    </div>

    @php
        $mealTypeMap = [
            'breakfast' => 'صبحانه',
            'lunch' => 'ناهار',
            'dinner' => 'شام',
            'snack' => 'میان‌وعده',
        ];
    @endphp

    <!-- Meals Timeline List -->
    @if ($meals->count() > 0)
        <div class="space-y-4">
            @foreach ($meals as $meal)
                <div class="bg-white rounded-3xl border border-slate-200/80 shadow-xs p-6 hover:border-slate-300 transition-all">
                    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 pb-4 border-b border-slate-100">
                        <div class="flex items-center space-x-3.5 space-x-reverse">
                            <div class="w-12 h-12 rounded-2xl bg-emerald-50 text-emerald-700 flex items-center justify-center text-xl font-bold border border-emerald-100 shrink-0">
                                🍽️
                            </div>
                            <div>
                                <div class="flex items-center gap-2">
                                    <h3 class="text-base font-bold text-slate-900">
                                        @if ($meal->recipe)
                                            <a href="{{ route('recipes.show', $meal->recipe) }}" class="hover:text-emerald-600 transition-colors">
                                                {{ $meal->recipe->title }}
                                            </a>
                                        @else
                                            <span>{{ $meal->recipe_name_snapshot ?? 'وعده سفارشی' }}</span>
                                        @endif
                                    </h3>
                                    <x-badge variant="neutral" size="sm">
                                        {{ $mealTypeMap[$meal->meal_type] ?? $meal->meal_type }}
                                    </x-badge>
                                </div>
                                <div class="text-xs text-slate-500 mt-0.5 flex items-center gap-2 flex-wrap">
                                    <span>{{ $meal->servings }} نفر</span>
                                    <span>•</span>
                                    <span>{{ \Carbon\Carbon::parse($meal->eaten_at)->format('Y/m/d - H:i') }}</span>
                                    <span>({{ \Carbon\Carbon::parse($meal->eaten_at)->diffForHumans() }})</span>
                                </div>
                            </div>
                        </div>

                        @if ($meal->recipe)
                            <div>
                                <x-button variant="secondary" size="sm" href="{{ route('meals.confirm', $meal->recipe) }}">
                                    پخت مجدد
                                </x-button>
                            </div>
                        @endif
                    </div>

                    @if ($meal->notes)
                        <div class="mt-3 text-xs text-slate-600 italic bg-slate-50 p-2.5 rounded-xl border border-slate-100">
                            «{{ $meal->notes }}»
                        </div>
                    @endif

                    <!-- Consumed Ingredients Breakdown -->
                    @if ($meal->items->count() > 0)
                        <div class="mt-4">
                            <h4 class="text-xs font-bold text-slate-400 uppercase tracking-wider mb-2">مواد اولیه مصرف‌شده:</h4>
                            <div class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 gap-2">
                                @foreach ($meal->items as $item)
                                    <div class="p-2 rounded-xl bg-slate-50/80 border border-slate-100 text-xs flex items-center justify-between">
                                        <span class="font-medium text-slate-700 truncate ml-2">{{ $item->foodItem?->name }}</span>
                                        <span class="font-mono font-bold text-slate-900 shrink-0">
                                            {{ (float)$item->quantity_used }} {{ $item->unit?->symbol }}
                                        </span>
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    @endif
                </div>
            @endforeach

            <div class="pt-4">
                {{ $meals->links() }}
            </div>
        </div>
    @else
        <x-empty-state 
            title="هیچ سابقه‌ای از پخت غذا ثبت نشده است" 
            description="هنگامی که دستوری را انتخاب و پخت آن را تایید کنید، تاریخچه و مقادیر مصرفی مواد اولیه در این بخش ثبت می‌شود." 
            icon="recipe">
            <x-slot:action>
                <x-button variant="primary" size="md" href="{{ route('meals.suggestions') }}">
                    پخت اولین وعده غذایی
                </x-button>
            </x-slot:action>
        </x-empty-state>
    @endif
</x-layout>
