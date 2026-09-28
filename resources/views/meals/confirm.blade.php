<x-layout title="تایید پخت: {{ $recipe->title }}">
    <div class="max-w-3xl mx-auto">
        <div class="mb-6">
            <a href="{{ route('recipes.show', ['recipe' => $recipe->id, 'servings' => $servings]) }}" class="text-xs font-bold text-slate-500 hover:text-emerald-600 flex items-center mb-1">
                <svg class="w-4 h-4 ml-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7" />
                </svg>
                بازگشت به دستور پخت
            </a>
            <h1 class="text-2xl sm:text-3xl font-black text-slate-900 tracking-tight flex items-center gap-2">
                <span>تایید پخت و مصرف مواد اولیه</span>
                <span class="text-xl">🍳</span>
            </h1>
            <p class="text-sm text-slate-500 mt-1">پیش‌نمایش کسر مقادیر از موجودی انبار و ثبت این وعده در تاریخچه آشپزخانه.</p>
        </div>

        <form action="{{ route('meals.store', $recipe) }}" method="POST" class="space-y-6">
            @csrf
            <input type="hidden" name="recipe_id" value="{{ $recipe->id }}">

            <!-- Meal Settings Card -->
            <div class="bg-white rounded-3xl border border-slate-200/80 shadow-xs p-6 space-y-4">
                <div class="flex items-center space-x-3.5 space-x-reverse pb-4 border-b border-slate-100">
                    <div class="w-12 h-12 rounded-2xl bg-emerald-100 text-emerald-700 flex items-center justify-center text-xl font-bold">
                        🍲
                    </div>
                    <div>
                        <h2 class="text-lg font-bold text-slate-900">{{ $recipe->title }}</h2>
                        <p class="text-xs text-slate-500">مجموع زمان آماده‌سازی و طبخ: {{ $recipe->total_time_minutes }} دقیقه</p>
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                    <!-- Servings Scaler -->
                    <div>
                        <label for="servings" class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-2">
                            تعداد نفرات برای پخت <span class="text-rose-500">*</span>
                        </label>
                        <input type="number" min="1" max="100" id="servings" name="servings" value="{{ $servings }}" required
                               onchange="window.location.href = '{{ route('meals.confirm', $recipe) }}?servings=' + this.value"
                               class="w-full px-4 py-2.5 rounded-xl border border-slate-200 text-sm focus:ring-2 focus:ring-emerald-500 font-bold text-slate-900">
                        <p class="text-[11px] text-slate-400 mt-1">مقیاس خودکار مقادیر مصرفی.</p>
                    </div>

                    <!-- Meal Type -->
                    <div>
                        <label for="meal_type" class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-2">
                            وعده غذایی <span class="text-rose-500">*</span>
                        </label>
                        <select id="meal_type" name="meal_type" required 
                                class="w-full px-4 py-2.5 rounded-xl border border-slate-200 text-sm focus:ring-2 focus:ring-emerald-500 bg-white">
                            <option value="dinner" {{ ($mealType ?? 'dinner') === 'dinner' ? 'selected' : '' }}>🍲 شام</option>
                            <option value="lunch" {{ ($mealType ?? 'dinner') === 'lunch' ? 'selected' : '' }}>🥗 ناهار</option>
                            <option value="breakfast" {{ ($mealType ?? 'dinner') === 'breakfast' ? 'selected' : '' }}>🍳 صبحانه</option>
                            <option value="snack" {{ ($mealType ?? 'dinner') === 'snack' ? 'selected' : '' }}>🍎 میان‌وعده</option>
                        </select>
                    </div>

                    <!-- Eaten At Timestamp -->
                    <div>
                        <label for="eaten_at" class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-2">
                            زمان پخت
                        </label>
                        <input type="datetime-local" id="eaten_at" name="eaten_at" 
                               value="{{ \Carbon\Carbon::now()->format('Y-m-d\TH:i') }}"
                               class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 text-sm focus:ring-2 focus:ring-emerald-500 text-slate-700">
                    </div>
                </div>

                <div>
                    <label for="notes" class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1">
                        یادداشت سرآشپز (اختیاری)
                    </label>
                    <input type="text" id="notes" name="notes" placeholder="مثلاً: مهمانی خانوادگی، زعفران و لیمو کمی بیشتر اضافه شد"
                           class="w-full px-4 py-2 rounded-xl border border-slate-200 text-sm focus:ring-2 focus:ring-emerald-500">
                </div>
            </div>

            <!-- Ingredients Deduction Review Card -->
            <div class="bg-white rounded-3xl border border-slate-200/80 shadow-xs overflow-hidden">
                <div class="p-6 border-b border-slate-100 flex items-center justify-between">
                    <div>
                        <h3 class="text-base font-bold text-slate-900">پیش‌نمایش کسر از موجودی انبار</h3>
                        <p class="text-xs text-slate-500 mt-0.5">مقادیری که پس از ثبت به شکل امن از موجودی شما کسر خواهد شد</p>
                    </div>
                    @if ($availability->isAvailable)
                        <x-badge variant="success" size="sm">✓ ۱۰۰٪ موجود</x-badge>
                    @else
                        <x-badge variant="warning" size="sm">⚠️ دارای کسری</x-badge>
                    @endif
                </div>

                <div class="overflow-x-auto">
                    <table class="w-full text-right text-sm text-slate-600">
                        <thead class="bg-slate-50 text-[11px] font-bold text-slate-500 uppercase tracking-wider border-b border-slate-100">
                            <tr>
                                <th class="px-6 py-3.5">ماده غذایی</th>
                                <th class="px-4 py-3.5 text-left">مقدار کسر</th>
                                <th class="px-4 py-3.5 text-left">موجودی فعلی</th>
                                <th class="px-4 py-3.5 text-left">مانده پس از پخت</th>
                                <th class="px-6 py-3.5 text-center">وضعیت</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @foreach ($availability->details as $item)
                                <tr class="hover:bg-slate-50/50 transition-colors {{ $item['status'] !== 'ok' ? 'bg-amber-50/20' : '' }}">
                                    <td class="px-6 py-3.5 font-bold text-slate-900">
                                        {{ $item['food_name'] }}
                                        @if ($item['is_optional'])
                                            <span class="text-[10px] font-normal text-slate-400">(اختیاری)</span>
                                        @endif
                                    </td>
                                    <td class="px-4 py-3.5 text-left font-black text-rose-600 whitespace-nowrap">
                                        -{{ $item['needed_formatted'] }}
                                    </td>
                                    <td class="px-4 py-3.5 text-left font-semibold text-slate-700 whitespace-nowrap">
                                        {{ $item['in_stock_formatted'] !== '0' ? $item['in_stock_formatted'] : 'ناموجود' }}
                                    </td>
                                    <td class="px-4 py-3.5 text-left whitespace-nowrap text-xs font-mono">
                                        @if ($item['status'] === 'ok')
                                            <strong class="text-emerald-700">{{ $item['remaining_formatted'] }}</strong>
                                        @elseif ($item['status'] === 'shortage')
                                            <strong class="text-amber-700">کسری {{ $item['shortage_formatted'] }}</strong>
                                        @else
                                            <strong class="text-rose-600">۰ باقی‌مانده (ناموجود)</strong>
                                        @endif
                                    </td>
                                    <td class="px-6 py-3.5 text-center whitespace-nowrap">
                                        @if ($item['status'] === 'ok')
                                            <span class="text-emerald-700 text-xs font-bold">✓ کافی</span>
                                        @else
                                            <span class="text-amber-700 text-xs font-bold">⚠️ ناکافی</span>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                <!-- Shortage Warning & Allow Shortage Toggle -->
                @if (!$availability->isAvailable)
                    <div class="p-6 bg-amber-50 border-t border-amber-200">
                        <div class="flex items-start space-x-3 space-x-reverse">
                            <span class="text-amber-600 text-lg">⚠️</span>
                            <div>
                                <h4 class="text-sm font-bold text-amber-900">هشدار کسری موجودی</h4>
                                <p class="text-xs text-amber-800 mt-0.5">
                                    برخی از اقلام مورد نیاز برای این غذا در انبار خانه شما به مقدار کافی موجود نیست. در صورت تمایل می‌توانید با تایید گزینه زیر، پخت را انجام داده و موجودی باقی‌مانده را تا صفر کسر کنید.
                                </p>
                                <label class="mt-3 flex items-center space-x-2 space-x-reverse cursor-pointer">
                                    <input type="checkbox" name="allow_shortage" value="1" class="rounded border-amber-400 text-amber-600 focus:ring-amber-500">
                                    <span class="text-xs font-bold text-amber-900">تایید پخت با وجود کسری (کسر تا سقف صفر)</span>
                                </label>
                            </div>
                        </div>
                    </div>
                @endif

                <!-- Bottom CTA -->
                <div class="p-6 bg-slate-50/70 border-t border-slate-100 flex items-center justify-between">
                    <x-button variant="secondary" size="md" href="{{ route('recipes.show', $recipe) }}">انصراف</x-button>
                    <x-button type="submit" variant="primary" size="lg" class="bg-emerald-600 hover:bg-emerald-700">
                        ✓ تایید نهایی پخت و کسر از انبار
                    </x-button>
                </div>
            </div>

        </form>
    </div>
</x-layout>
