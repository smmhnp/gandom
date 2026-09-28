<x-layout title="ویرایش {{ $inventory->foodItem?->name }}">
    <div class="max-w-2xl mx-auto">
        <div class="mb-6 flex items-center justify-between">
            <div>
                <a href="{{ route('inventory.index') }}" class="text-xs font-bold text-slate-500 hover:text-emerald-600 flex items-center mb-1">
                    <svg class="w-4 h-4 ml-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7" />
                    </svg>
                    بازگشت به انبار
                </a>
                <h1 class="text-2xl font-black text-slate-900 tracking-tight">ویرایش موجودی انبار</h1>
            </div>
        </div>

        <form action="{{ route('inventory.update', $inventory) }}" method="POST" class="bg-white rounded-3xl border border-slate-200/80 shadow-xs p-6 sm:p-8 space-y-6">
            @csrf
            @method('PUT')

            <!-- Item Readonly Header -->
            <div class="p-4 rounded-2xl bg-slate-50 border border-slate-200/80 flex items-center space-x-3 space-x-reverse">
                <div class="w-12 h-12 rounded-xl bg-white flex items-center justify-center text-2xl border border-slate-200/80 shadow-xs">
                    {{ $inventory->foodItem?->category?->icon ?? '🥗' }}
                </div>
                <div>
                    <h2 class="text-lg font-bold text-slate-900">{{ $inventory->foodItem?->name }}</h2>
                    <p class="text-xs text-slate-500">{{ $inventory->foodItem?->category?->name }}</p>
                </div>
            </div>

            <!-- Quantity & Unit -->
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label for="quantity" class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-2">
                        موجودی در انبار <span class="text-rose-500">*</span>
                    </label>
                    <input type="number" step="any" min="0" id="quantity" name="quantity" required 
                           value="{{ old('quantity', (float)$inventory->quantity) }}"
                           class="w-full px-4 py-2.5 rounded-xl border border-slate-200 text-sm focus:outline-none focus:ring-2 focus:ring-emerald-500">
                </div>

                <div>
                    <label for="unit_id" class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-2">
                        واحد اندازه‌گیری <span class="text-rose-500">*</span>
                    </label>
                    <select id="unit_id" name="unit_id" required 
                            class="w-full px-4 py-2.5 rounded-xl border border-slate-200 text-sm focus:outline-none focus:ring-2 focus:ring-emerald-500 bg-white">
                        @foreach ($units as $unit)
                            <option value="{{ $unit->id }}" {{ old('unit_id', $inventory->unit_id) == $unit->id ? 'selected' : '' }}>
                                {{ $unit->persian_name ?? $unit->name }} ({{ $unit->symbol }})
                            </option>
                        @endforeach
                    </select>
                </div>
            </div>

            <!-- Minimum Alert Threshold & Expiration Date -->
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 pt-2 border-t border-slate-100">
                <div>
                    <label for="minimum_quantity" class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-2">
                        حداقل موجودی (آستانه هشدار)
                    </label>
                    <input type="number" step="any" min="0" id="minimum_quantity" name="minimum_quantity" 
                           value="{{ old('minimum_quantity', (float)$inventory->minimum_quantity) }}"
                           class="w-full px-4 py-2.5 rounded-xl border border-slate-200 text-sm focus:outline-none focus:ring-2 focus:ring-emerald-500">
                </div>

                <div>
                    <label for="expiration_date" class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-2">
                        تاریخ انقضا
                    </label>
                    <input type="date" id="expiration_date" name="expiration_date" 
                           value="{{ old('expiration_date', $inventory->expiration_date?->format('Y-m-d')) }}"
                           class="w-full px-4 py-2.5 rounded-xl border border-slate-200 text-sm focus:outline-none focus:ring-2 focus:ring-emerald-500">
                </div>
            </div>

            <!-- Notes -->
            <div>
                <label for="notes" class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-2">
                    محل نگهداری / یادداشت
                </label>
                <input type="text" id="notes" name="notes" value="{{ old('notes', $inventory->notes) }}"
                       placeholder="مثلاً درب یخچال، کابینت ادویه‌ها..."
                       class="w-full px-4 py-2.5 rounded-xl border border-slate-200 text-sm focus:outline-none focus:ring-2 focus:ring-emerald-500">
            </div>

            <!-- Submit -->
            <div class="pt-4 border-t border-slate-100 flex items-center justify-end space-x-3 space-x-reverse">
                <x-button variant="secondary" size="md" href="{{ route('inventory.index') }}">انصراف</x-button>
                <x-button type="submit" variant="primary" size="md">ذخیره تغییرات</x-button>
            </div>

        </form>
    </div>
</x-layout>
