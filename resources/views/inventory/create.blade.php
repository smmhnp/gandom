<x-layout title="افزودن ماده اولیه به انبار">
    @php
        $categoryOptions = [];
        foreach ($categories as $cat) {
            $categoryOptions[] = [
                'value' => (string)$cat->id,
                'label' => ($cat->icon ?? '📁') . ' ' . $cat->persian_name,
            ];
            foreach ($cat->children as $sub) {
                $categoryOptions[] = [
                    'value' => (string)$sub->id,
                    'label' => '↳ ' . $sub->persian_name,
                ];
            }
        }

        $allFoodOptions = [];
        $foodDataMap = [];
        $foodsByCategory = [];

        foreach ($categories as $cat) {
            foreach ($cat->foodItems as $food) {
                $catLabel = $cat->persian_name ?? $cat->name;
                $opt = [
                    'value' => (string)$food->id,
                    'label' => "{$food->name} ({$catLabel})",
                    'category_id' => (string)$cat->id,
                ];
                $allFoodOptions[] = $opt;
                $foodsByCategory[$cat->id][] = $opt;
                $foodDataMap[$food->id] = [
                    'category_id' => (string)$cat->id,
                    'default_unit' => (string)$food->default_unit_id,
                    'allowed_units' => $food->allowedUnits->map(fn($u) => [
                        'value' => (string)$u->id,
                        'label' => ($u->persian_name ?? $u->name) . " ({$u->symbol})",
                    ])->values()->all(),
                ];
            }
            foreach ($cat->children as $sub) {
                foreach ($sub->foodItems as $food) {
                    $subLabel = $sub->persian_name ?? $sub->name;
                    $opt = [
                        'value' => (string)$food->id,
                        'label' => "{$food->name} ({$subLabel})",
                        'category_id' => (string)$sub->id,
                    ];
                    $allFoodOptions[] = $opt;
                    $foodsByCategory[$sub->id][] = $opt;
                    $foodDataMap[$food->id] = [
                        'category_id' => (string)$sub->id,
                        'default_unit' => (string)$food->default_unit_id,
                        'allowed_units' => $food->allowedUnits->map(fn($u) => [
                            'value' => (string)$u->id,
                            'label' => ($u->persian_name ?? $u->name) . " ({$u->symbol})",
                        ])->values()->all(),
                    ];
                }
            }
        }

        $unitOptions = $units->map(fn($u) => [
            'value' => (string)$u->id,
            'label' => ($u->persian_name ?? $u->name) . " ({$u->symbol})",
        ])->values()->all();
    @endphp

    <div class="max-w-2xl mx-auto">
        <div class="mb-6 flex items-center justify-between">
            <div>
                <a href="{{ route('inventory.index') }}" class="text-xs font-bold text-slate-500 hover:text-emerald-600 flex items-center mb-1">
                    <svg class="w-4 h-4 ml-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7" />
                    </svg>
                    بازگشت به انبار
                </a>
                <h1 class="text-2xl font-black text-slate-900 tracking-tight">افزودن ماده غذایی به انبار آشپزخانه</h1>
            </div>
        </div>

        <form action="{{ route('inventory.store') }}" method="POST" class="bg-white rounded-3xl border border-slate-200/80 shadow-xs p-6 sm:p-8 space-y-6">
            @csrf

            <!-- 1. Category Selection / Creation Dropdown -->
            <div>
                <label for="category_id" class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-2">
                    دسته‌بندی ماده غذایی (انتخاب یا تایپ دسته جدید)
                </label>
                <x-select name="category_id" id="category_id" :value="old('category_id')" :options="$categoryOptions" placeholder="انتخاب دسته‌بندی یا تایپ دسته جدید..." creatable="true" />
                <p class="text-xs text-slate-400 mt-1">می‌توانید دسته موجود را انتخاب کنید یا در صورت عدم وجود، همان چیزی که تایپ کردید را انتخاب و ثبت کنید.</p>
            </div>

            <!-- 2. Food Item Selection / Creation Dropdown -->
            <div>
                <label for="food_item_id" class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-2">
                    انتخاب یا ایجاد ماده غذایی <span class="text-rose-500">*</span>
                </label>
                <x-select name="food_item_id" id="food_item_id" :value="old('food_item_id')" :options="$allFoodOptions" placeholder="جستجو، انتخاب یا تایپ نام ماده جدید..." creatable="true" />
                <p class="text-xs text-slate-400 mt-1">اگر ماده غذایی در لیست نبود، نام دلخواه خود را تایپ کرده و گزینه «افزودن» را کلیک کنید.</p>
            </div>

            <!-- Quantity & Dynamic Unit Input -->
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label for="quantity" class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-2">
                        مقدار موجودی <span class="text-rose-500">*</span>
                    </label>
                    <input type="number" step="any" min="0.0001" id="quantity" name="quantity" required value="{{ old('quantity', 1) }}"
                           placeholder="مثلاً 500 یا 2"
                           class="w-full px-4 py-2.5 rounded-xl border border-slate-200 text-sm focus:outline-none focus:ring-2 focus:ring-emerald-500">
                </div>

                <div>
                    <label for="unit_id" class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-2">
                        واحد اندازه‌گیری <span class="text-rose-500">*</span>
                    </label>
                    <x-select name="unit_id" id="unit_id" :value="old('unit_id')" :options="$unitOptions" placeholder="-- انتخاب واحد --" />
                    <p id="unit_hint" class="text-[11px] text-emerald-600 font-semibold mt-1">
                        واحدهای مجاز بر اساس نوع ماده انتخابی هماهنگ می‌شوند.
                    </p>
                </div>
            </div>

            <!-- Minimum Alert Threshold & Expiration Date -->
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 pt-2 border-t border-slate-100">
                <div>
                    <label for="minimum_quantity" class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-2">
                        حداقل موجودی (آستانه هشدار کسری)
                    </label>
                    <input type="number" step="any" min="0" id="minimum_quantity" name="minimum_quantity" value="{{ old('minimum_quantity', 0) }}"
                           placeholder="مثلاً ۱ (وقتی موجودی به این مقدار رسید هشدار دهد)"
                           class="w-full px-4 py-2.5 rounded-xl border border-slate-200 text-sm focus:outline-none focus:ring-2 focus:ring-emerald-500">
                    <p class="text-[11px] text-slate-400 mt-1">برای غیرفعال بودن مقدار ۰ بگذارید.</p>
                </div>

                <div>
                    <label for="expiration_date" class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-2">
                        تاریخ انقضا (اختیاری)
                    </label>
                    <x-datepicker name="expiration_date" :value="old('expiration_date')" placeholder="انتخاب تاریخ انقضا..." />
                    <p class="text-[11px] text-slate-400 mt-1">به پیشنهاد غذاهای دارای مواد روبه‌انقضا کمک می‌کند (شمسی، میلادی، قمری).</p>
                </div>
            </div>

            <!-- Notes -->
            <div>
                <label for="notes" class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-2">
                    محل نگهداری / یادداشت (اختیاری)
                </label>
                <input type="text" id="notes" name="notes" value="{{ old('notes') }}"
                       placeholder="مثلاً طبقه بالای یخچال، قفسه انبار، برند محصول..."
                       class="w-full px-4 py-2.5 rounded-xl border border-slate-200 text-sm focus:outline-none focus:ring-2 focus:ring-emerald-500">
            </div>

            <!-- Submit -->
            <div class="pt-4 border-t border-slate-100 flex items-center justify-end space-x-3 space-x-reverse">
                <x-button variant="secondary" size="md" href="{{ route('inventory.index') }}">انصراف</x-button>
                <x-button type="submit" variant="primary" size="md">ثبت در انبار</x-button>
            </div>

        </form>
    </div>

    <!-- Client Script for Category/Food Linking and Dynamic Allowed Units Update -->
    <x-slot:scripts>
        <script>
            const allFoodOptions = {!! json_encode($allFoodOptions) !!};
            const foodsByCategory = {!! json_encode($foodsByCategory) !!};
            const foodDataMap = {!! json_encode($foodDataMap) !!};
            const allUnitOptions = {!! json_encode($unitOptions) !!};

            document.addEventListener('DOMContentLoaded', function () {
                const catWrapper = document.getElementById('category_id_wrapper');
                const foodWrapper = document.getElementById('food_item_id_wrapper');
                const unitWrapper = document.getElementById('unit_id_wrapper');

                // When Category changes: filter Food Items
                if (catWrapper) {
                    catWrapper.addEventListener('change', function (e) {
                        const catId = e.detail ? e.detail.value : catWrapper.querySelector('input[type="hidden"]')?.value;
                        if (foodWrapper && foodWrapper._hzSelect) {
                            if (catId && foodsByCategory[catId]) {
                                foodWrapper._hzSelect.setOptions(foodsByCategory[catId]);
                            } else if (!catId) {
                                foodWrapper._hzSelect.setOptions(allFoodOptions);
                            }
                        }
                    });
                }

                // When Food Item changes: select its category (if known) and update allowed units
                if (foodWrapper) {
                    foodWrapper.addEventListener('change', function (e) {
                        const foodVal = e.detail ? e.detail.value : foodWrapper.querySelector('input[type="hidden"]')?.value;
                        if (foodVal && foodDataMap[foodVal]) {
                            const data = foodDataMap[foodVal];
                            // Sync category
                            if (data.category_id && catWrapper && catWrapper._hzSelect) {
                                const currentCat = catWrapper.querySelector('input[type="hidden"]')?.value;
                                if (!currentCat || currentCat !== data.category_id) {
                                    catWrapper._hzSelect.setValue(data.category_id);
                                }
                            }
                            // Sync units
                            if (unitWrapper && unitWrapper._hzSelect) {
                                unitWrapper._hzSelect.setOptions(data.allowed_units);
                                if (data.default_unit) {
                                    unitWrapper._hzSelect.setValue(data.default_unit);
                                }
                            }
                        } else {
                            // If custom new food item: allow all units!
                            if (unitWrapper && unitWrapper._hzSelect) {
                                unitWrapper._hzSelect.setOptions(allUnitOptions);
                            }
                        }
                    });

                    // Trigger if initial value exists
                    const initialVal = foodWrapper.querySelector('input[type="hidden"]')?.value;
                    if (initialVal) {
                        setTimeout(() => {
                            foodWrapper.dispatchEvent(new CustomEvent('change', { detail: { value: initialVal } }));
                        }, 100);
                    }
                }
            });
        </script>
    </x-slot:scripts>
</x-layout>
