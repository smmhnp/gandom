<x-layout title="افزودن ماده اولیه به انبار">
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

            <!-- Food Item Selection with Search & Category Filter -->
            <div>
                <label for="food_item_id" class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-2">
                    انتخاب ماده غذایی <span class="text-rose-500">*</span>
                </label>

                <!-- Search helper filter -->
                <div class="mb-2">
                    <input type="text" id="food_search_filter" placeholder="فیلتر سریع (مثلاً پیاز، مرغ، تخم‌مرغ)..." 
                           class="w-full px-3.5 py-2 rounded-xl border border-slate-200 text-xs focus:outline-none focus:ring-2 focus:ring-emerald-500 bg-slate-50/50">
                </div>

                <select id="food_item_id" name="food_item_id" required 
                        class="w-full px-4 py-2.5 rounded-xl border border-slate-200 text-sm focus:outline-none focus:ring-2 focus:ring-emerald-500">
                    <option value="">-- یک ماده غذایی انتخاب کنید --</option>
                    @foreach ($categories as $cat)
                        <optgroup label="{{ $cat->icon ?? '📁' }} {{ $cat->persian_name }}">
                            @foreach ($cat->foodItems as $food)
                                <option value="{{ $food->id }}" 
                                        data-default-unit="{{ $food->default_unit_id }}"
                                        data-allowed-units="{{ json_encode($food->allowedUnits->map(fn($u) => ['id' => $u->id, 'symbol' => $u->symbol, 'name' => $u->persian_name ?? $u->name])) }}"
                                        {{ old('food_item_id') == $food->id ? 'selected' : '' }}>
                                    {{ $food->name }} ({{ $food->category?->persian_name ?? $food->category?->name }})
                                </option>
                            @endforeach
                        </optgroup>
                        @foreach ($cat->children as $sub)
                            <optgroup label="&nbsp;&nbsp;↳ {{ $sub->persian_name }}">
                                @foreach ($sub->foodItems as $food)
                                    <option value="{{ $food->id }}" 
                                            data-default-unit="{{ $food->default_unit_id }}"
                                            data-allowed-units="{{ json_encode($food->allowedUnits->map(fn($u) => ['id' => $u->id, 'symbol' => $u->symbol, 'name' => $u->persian_name ?? $u->name])) }}"
                                            {{ old('food_item_id') == $food->id ? 'selected' : '' }}>
                                        {{ $food->name }}
                                    </option>
                                @endforeach
                            </optgroup>
                        @endforeach
                    @endforeach
                </select>
                <p class="text-xs text-slate-400 mt-1">ماده مورد نظر را از بانک جامع مواد غذایی انتخاب کنید.</p>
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
                    <select id="unit_id" name="unit_id" required 
                            class="w-full px-4 py-2.5 rounded-xl border border-slate-200 text-sm focus:outline-none focus:ring-2 focus:ring-emerald-500 bg-white">
                        <option value="">-- انتخاب واحد --</option>
                        @foreach ($units as $unit)
                            <option value="{{ $unit->id }}" {{ old('unit_id') == $unit->id ? 'selected' : '' }}>
                                {{ $unit->name }} ({{ $unit->symbol }})
                            </option>
                        @endforeach
                    </select>
                    <p id="unit_hint" class="text-[11px] text-emerald-600 font-semibold mt-1">
                        واحدهای مجاز بر اساس نوع ماده انتخابی فیلتر می‌شوند.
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
                    <input type="date" id="expiration_date" name="expiration_date" value="{{ old('expiration_date') }}"
                           class="w-full px-4 py-2.5 rounded-xl border border-slate-200 text-sm focus:outline-none focus:ring-2 focus:ring-emerald-500">
                    <p class="text-[11px] text-slate-400 mt-1">به پیشنهاد غذاهای دارای مواد روبه‌انقضا کمک می‌کند.</p>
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

    <!-- Client Script for Food Search Filtering and Dynamic Allowed Units Update -->
    <x-slot:scripts>
        <script>
            document.addEventListener('DOMContentLoaded', function () {
                const foodSelect = document.getElementById('food_item_id');
                const unitSelect = document.getElementById('unit_id');
                const searchFilter = document.getElementById('food_search_filter');
                const allFoodOptions = Array.from(foodSelect.querySelectorAll('option:not([value=""])'));

                function updateAllowedUnits() {
                    const selected = foodSelect.selectedOptions[0];
                    if (!selected || !selected.value) return;

                    const allowedData = selected.getAttribute('data-allowed-units');
                    const defaultUnitId = selected.getAttribute('data-default-unit');

                    if (allowedData) {
                        try {
                            const allowedUnits = JSON.parse(allowedData);
                            unitSelect.innerHTML = '<option value="">-- انتخاب واحد --</option>';
                            allowedUnits.forEach(u => {
                                const opt = document.createElement('option');
                                opt.value = u.id;
                                opt.textContent = `${u.name} (${u.symbol})`;
                                if (u.id == defaultUnitId) {
                                    opt.selected = true;
                                }
                                unitSelect.appendChild(opt);
                            });
                        } catch (e) {
                            console.error('Error parsing allowed units', e);
                        }
                    }
                }

                foodSelect.addEventListener('change', updateAllowedUnits);
                if (foodSelect.value) {
                    updateAllowedUnits();
                }

                if (searchFilter) {
                    searchFilter.addEventListener('input', function (e) {
                        const term = e.target.value.toLowerCase().trim();
                        allFoodOptions.forEach(opt => {
                            const text = opt.textContent.toLowerCase();
                            if (text.includes(term)) {
                                opt.style.display = '';
                            } else {
                                opt.style.display = 'none';
                            }
                        });
                    });
                }
            });
        </script>
    </x-slot:scripts>
</x-layout>
