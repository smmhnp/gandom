<x-layout :title="$recipe->title">
    <!-- Header -->
    <div class="mb-6 flex flex-col md:flex-row md:items-center md:justify-between gap-4">
        <div>
            <a href="{{ route('recipes.index') }}" class="text-xs font-bold text-slate-500 hover:text-emerald-600 flex items-center mb-1">
                <svg class="w-4 h-4 ml-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7" />
                </svg>
                بازگشت به کتابچه دستورها
            </a>
            <div class="flex items-center gap-3 flex-wrap">
                <h1 class="text-2xl sm:text-3xl font-black text-slate-900 tracking-tight">{{ $recipe->title }}</h1>
                @if ($availability->isAvailable)
                    <x-badge variant="success" size="md">✓ آماده پخت کامل (۱۰۰٪)</x-badge>
                @elseif ($availability->status === 'almost_available')
                    <x-badge variant="warning" size="md">⚡ کسری {{ $availability->missingCount }} قلم ماده غذایی</x-badge>
                @else
                    <x-badge variant="danger" size="md">کسری {{ $availability->missingCount }} قلم</x-badge>
                @endif
            </div>
            @if ($recipe->description)
                <p class="text-sm text-slate-600 mt-1 max-w-2xl">{{ $recipe->description }}</p>
            @endif
        </div>

        <!-- Header Actions -->
        <div class="flex items-center gap-2 flex-wrap shrink-0">
            <form method="POST" action="{{ route('recipes.clone', $recipe) }}" class="inline">
                @csrf
                <x-button type="submit" variant="secondary" size="md" title="کپی کردن این دستور">
                    <svg class="w-4 h-4 ml-1.5 text-slate-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 16H6a2 2 0 01-2-2V6a2 2 0 012-2h8a2 2 0 012 2v2m-6 12h8a2 2 0 002-2v-8a2 2 0 00-2-2h-8a2 2 0 00-2 2v8a2 2 0 002 2z" />
                    </svg>
                    شبیه‌سازی دستور
                </x-button>
            </form>

            <x-button variant="secondary" size="md" href="{{ route('recipes.edit', $recipe) }}">
                ویرایش
            </x-button>

            <form method="POST" action="{{ route('recipes.destroy', $recipe) }}" onsubmit="return confirm('آیا از حذف دستور {{ $recipe->title }} اطمینان دارید؟');" class="inline">
                @csrf
                @method('DELETE')
                <x-button type="submit" variant="ghost" size="md" class="text-rose-600 hover:bg-rose-50">
                    حذف
                </x-button>
            </form>
        </div>
    </div>

    <!-- Quick Stats Cards Bar -->
    <div class="grid grid-cols-2 sm:grid-cols-4 gap-3.5 mb-8">
        <div class="bg-white p-4 rounded-2xl border border-slate-200/80 shadow-xs">
            <div class="text-[11px] font-bold text-slate-400">کل زمان پخت</div>
            <div class="text-xl font-black text-slate-900 mt-0.5">{{ $recipe->total_time_minutes }} دقیقه</div>
            <div class="text-xs text-slate-500 mt-0.5">آماده‌سازی {{ $recipe->preparation_time }} د • پخت {{ $recipe->cooking_time }} د</div>
        </div>

        @php
            $diffMap = ['easy' => 'ساده', 'medium' => 'متوسط', 'hard' => 'سخت'];
        @endphp
        <div class="bg-white p-4 rounded-2xl border border-slate-200/80 shadow-xs">
            <div class="text-[11px] font-bold text-slate-400">درجه سختی</div>
            <div class="text-xl font-black text-slate-900 mt-0.5">{{ $diffMap[$recipe->difficulty] ?? $recipe->difficulty }}</div>
            <div class="text-xs text-slate-500 mt-0.5">سطح مهارت آشپزی</div>
        </div>

        <div class="bg-white p-4 rounded-2xl border border-slate-200/80 shadow-xs">
            <div class="text-[11px] font-bold text-slate-400">درصد موجودی انبار</div>
            <div class="text-xl font-black {{ $availability->isAvailable ? 'text-emerald-600' : 'text-amber-600' }} mt-0.5">
                {{ $availability->score }}٪
            </div>
            <div class="text-xs text-slate-500 mt-0.5">{{ $availability->availableCount }} از {{ $availability->requiredCount }} قلم موجود</div>
        </div>

        <!-- Serving Scaler -->
        <div class="bg-emerald-50/60 p-4 rounded-2xl border border-emerald-200 shadow-xs">
            <div class="text-[11px] font-bold text-emerald-800">تعداد نفرات (مقیاس‌پذیر)</div>
            <form method="GET" action="{{ route('recipes.show', $recipe) }}" id="servings_form" class="mt-1 flex items-center space-x-2 space-x-reverse">
                <input type="number" min="1" max="100" name="servings" value="{{ $servings }}" onchange="document.getElementById('servings_form').submit()" 
                       class="w-20 px-2 py-1 text-base font-black text-emerald-950 bg-white rounded-lg border border-emerald-300 text-center focus:outline-none focus:ring-2 focus:ring-emerald-500">
                <span class="text-xs font-bold text-emerald-800">نفر</span>
            </form>
            @if ($servings != $recipe->servings)
                <div class="text-[10px] text-emerald-700 font-semibold mt-1">
                    (پایه: {{ $recipe->servings }} نفر • ضریب: {{ round($servings / $recipe->servings, 2) }} برابر)
                </div>
            @endif
        </div>
    </div>

    <!-- Main Content: Ingredients on Right, Steps on Left -->
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-8 mb-12">
        
        <!-- Ingredients & Pantry Comparison (2 Cols) -->
        <div class="lg:col-span-2 space-y-6">
            <div class="bg-white rounded-3xl border border-slate-200/80 shadow-xs overflow-hidden">
                <div class="p-6 border-b border-slate-100 flex items-center justify-between">
                    <div>
                        <h2 class="text-lg font-bold text-slate-900 tracking-tight">مواد اولیه (مقیاس‌شده برای {{ $servings }} نفر)</h2>
                        <p class="text-xs text-slate-500 mt-0.5">بررسی لحظه‌ای و دقیق در برابر موجودی انبار خانه.</p>
                    </div>
                </div>

                <div class="overflow-x-auto">
                    <table class="w-full text-right text-sm text-slate-600">
                        <thead class="bg-slate-50/80 text-[11px] font-bold text-slate-500 uppercase tracking-wider border-b border-slate-100">
                            <tr>
                                <th class="px-6 py-3.5">ماده غذایی</th>
                                <th class="px-4 py-3.5 text-left">نیاز دستور</th>
                                <th class="px-4 py-3.5 text-left">موجودی انبار</th>
                                <th class="px-4 py-3.5 text-left">مانده پس از پخت</th>
                                <th class="px-6 py-3.5 text-center">وضعیت</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @foreach ($availability->details as $item)
                                <tr class="hover:bg-slate-50/50 transition-colors {{ $item['status'] === 'missing' ? 'bg-rose-50/20' : '' }}">
                                    <!-- Name -->
                                    <td class="px-6 py-3.5 font-bold text-slate-900">
                                        <div class="flex items-center space-x-2 space-x-reverse">
                                            <span>{{ $item['food_name'] }}</span>
                                            @if ($item['is_optional'])
                                                <span class="text-[10px] font-normal px-1.5 py-0.5 rounded bg-slate-100 text-slate-500">اختیاری</span>
                                            @endif
                                        </div>
                                    </td>

                                    <!-- Needed -->
                                    <td class="px-4 py-3.5 text-left font-black text-slate-800 whitespace-nowrap">
                                        {{ $item['needed_formatted'] }}
                                    </td>

                                    <!-- In Kitchen Stock -->
                                    <td class="px-4 py-3.5 text-left whitespace-nowrap">
                                        @if ($item['in_stock_formatted'] !== '0')
                                            <span class="font-bold text-slate-700">{{ $item['in_stock_formatted'] }}</span>
                                        @else
                                            <span class="text-slate-400">ناموجود</span>
                                        @endif
                                    </td>

                                    <!-- Remaining After Cooking -->
                                    <td class="px-4 py-3.5 text-left whitespace-nowrap text-xs">
                                        @if ($item['status'] === 'ok')
                                            <span class="font-mono text-emerald-700 font-bold">{{ $item['remaining_formatted'] }}</span>
                                        @elseif ($item['status'] === 'shortage')
                                            <span class="font-mono text-amber-700 font-bold">کسری {{ $item['shortage_formatted'] }}</span>
                                        @else
                                            <span class="font-mono text-rose-600 font-bold">ناموجود</span>
                                        @endif
                                    </td>

                                    <!-- Status Badge -->
                                    <td class="px-6 py-3.5 text-center whitespace-nowrap">
                                        @if ($item['status'] === 'ok')
                                            <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[11px] font-bold bg-emerald-100 text-emerald-800">
                                                ✓ موجود
                                            </span>
                                        @elseif ($item['status'] === 'shortage')
                                            <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[11px] font-bold bg-amber-100 text-amber-800">
                                                ⚠️ کسری
                                            </span>
                                        @else
                                            <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[11px] font-bold bg-rose-100 text-rose-800">
                                                ✗ ناموجود
                                            </span>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                <!-- Cook CTA at bottom of table -->
                <div class="p-6 bg-slate-50/70 border-t border-slate-100 flex flex-col sm:flex-row items-center justify-between gap-4">
                    <div>
                        @if ($availability->isAvailable)
                            <p class="text-xs font-semibold text-emerald-700 flex items-center">
                                <svg class="w-4 h-4 ml-1 text-emerald-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" />
                                </svg>
                                تمام مواد اولیه در منزل موجود است؛ آماده برای تایید پخت و کسر خودکار از موجودی!
                            </p>
                        @else
                            <p class="text-xs font-semibold text-amber-700">
                                ⚠️ کسری در {{ $availability->missingCount }} قلم ماده غذایی. با این حال می‌توانید پخت را تایید کنید یا انبار را شارژ فرمایید.
                            </p>
                        @endif
                    </div>

                    <x-button variant="primary" size="lg" href="{{ route('meals.confirm', ['recipe' => $recipe->id, 'servings' => $servings]) }}">
                        ورود به مرحله پخت ({{ $servings }} نفر) ←
                    </x-button>
                </div>
            </div>
        </div>

        <!-- Cooking Steps & Instructions (1 Col) -->
        <div class="space-y-6">
            <div class="bg-white rounded-3xl border border-slate-200/80 shadow-xs p-6 space-y-6">
                <div>
                    <h2 class="text-lg font-bold text-slate-900 tracking-tight">مراحل گام‌به‌گام پخت</h2>
                    <p class="text-xs text-slate-500 mt-0.5">دستورالعمل آماده‌سازی و طبخ غذا</p>
                </div>

                @if ($recipe->steps->count() > 0)
                    <div class="space-y-4">
                        @foreach ($recipe->steps as $step)
                            <div class="p-4 rounded-2xl bg-slate-50 border border-slate-200/70 relative">
                                <div class="flex items-center justify-between mb-1.5">
                                    <span class="text-xs font-black uppercase text-emerald-700 tracking-wider">
                                        مرحله {{ $step->step_number }}
                                    </span>
                                    <div class="flex items-center space-x-2 space-x-reverse text-[11px] text-slate-500 font-semibold">
                                        @if ($step->duration_minutes)
                                            <span>⏱️ {{ $step->duration_minutes }} د</span>
                                        @endif
                                        @if ($step->temperature)
                                            <span>🌡️ {{ $step->temperature }}</span>
                                        @endif
                                    </div>
                                </div>
                                @if ($step->title)
                                    <h3 class="text-sm font-bold text-slate-900 mb-1">{{ $step->title }}</h3>
                                @endif
                                <p class="text-xs text-slate-600 leading-relaxed">{{ $step->description }}</p>
                            </div>
                        @endforeach
                    </div>
                @else
                    <p class="text-xs text-slate-400 italic">هنوز مرحله‌ای برای این دستور ثبت نشده است.</p>
                @endif
            </div>
        </div>

    </div>
</x-layout>
