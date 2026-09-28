<x-layout title="تاریخچه تغییرات و حسابرسی انبار">
    <div class="mb-6 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <a href="{{ route('inventory.index') }}" class="text-xs font-bold text-slate-500 hover:text-emerald-600 flex items-center mb-1">
                <svg class="w-4 h-4 ml-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7" />
                </svg>
                بازگشت به انبار
            </a>
            <h1 class="text-2xl sm:text-3xl font-black text-slate-900 tracking-tight flex items-center gap-2">
                <span>گزارش و ردگیری تغییرات انبار</span>
                <span class="text-xl">📜</span>
            </h1>
            <p class="text-sm text-slate-500 mt-1">رهگیری کامل افزودن، مصرف وعده‌ها، کسر و ویرایش موجودی با ثبت زمان دقیق.</p>
        </div>
    </div>

    <!-- Filters -->
    <div class="bg-white p-4 rounded-2xl border border-slate-200/80 shadow-xs mb-6">
        <form method="GET" action="{{ route('inventory.history') }}" class="flex flex-col sm:flex-row items-center gap-3">
            <div class="w-full sm:w-64">
                <select name="food_item_id" onchange="this.form.submit()" class="w-full px-3 py-2 rounded-xl border border-slate-200 text-sm focus:outline-none focus:ring-2 focus:ring-emerald-500">
                    <option value="">همه اقلام غذایی</option>
                    @foreach ($foodItems as $food)
                        <option value="{{ $food->id }}" {{ request('food_item_id') == $food->id ? 'selected' : '' }}>
                            {{ $food->name }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div class="w-full sm:w-48">
                <select name="operation" onchange="this.form.submit()" class="w-full px-3 py-2 rounded-xl border border-slate-200 text-sm focus:outline-none focus:ring-2 focus:ring-emerald-500">
                    <option value="">همه عملیات‌ها</option>
                    <option value="manual_add" {{ request('operation') === 'manual_add' ? 'selected' : '' }}>افزودن جدید</option>
                    <option value="increase" {{ request('operation') === 'increase' ? 'selected' : '' }}>افزایش موجودی (+)</option>
                    <option value="decrease" {{ request('operation') === 'decrease' ? 'selected' : '' }}>کاهش موجودی (−)</option>
                    <option value="consume" {{ request('operation') === 'consume' ? 'selected' : '' }}>مصرف در وعده غذا</option>
                    <option value="manual_update" {{ request('operation') === 'manual_update' ? 'selected' : '' }}>ویرایش دستی</option>
                    <option value="delete" {{ request('operation') === 'delete' ? 'selected' : '' }}>حذف قلم</option>
                </select>
            </div>

            @if (request()->hasAny(['food_item_id', 'operation']))
                <a href="{{ route('inventory.history') }}" class="text-xs font-bold text-slate-500 hover:text-slate-800">پاکسازی فیلتر</a>
            @endif
        </form>
    </div>

    <!-- Transactions Table -->
    @if ($transactions->count() > 0)
        <div class="bg-white rounded-2xl border border-slate-200/80 shadow-xs overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full text-right text-sm text-slate-600">
                    <thead class="bg-slate-50/80 text-[11px] font-bold text-slate-500 uppercase tracking-wider border-b border-slate-200/80">
                        <tr>
                            <th class="px-6 py-3.5">ماده غذایی</th>
                            <th class="px-4 py-3.5">نوع عملیات</th>
                            <th class="px-4 py-3.5 text-left">میزان تغییر</th>
                            <th class="px-4 py-3.5 text-left">قبلی → جدید</th>
                            <th class="px-6 py-3.5">علت / مرجع</th>
                            <th class="px-6 py-3.5 text-left">تاریخ و ساعت</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach ($transactions as $tx)
                            <tr class="hover:bg-slate-50/50 transition-colors">
                                <td class="px-6 py-4 font-bold text-slate-900 whitespace-nowrap">
                                    <span class="ml-1.5">{{ $tx->foodItem?->category?->icon ?? '🥗' }}</span>
                                    {{ $tx->foodItem?->name ?? 'نامشخص' }}
                                </td>
                                <td class="px-4 py-4 whitespace-nowrap">
                                    @php
                                        $opVariant = match($tx->operation) {
                                            'manual_add', 'increase' => 'success',
                                            'consume' => 'primary',
                                            'decrease' => 'warning',
                                            'delete' => 'danger',
                                            default => 'neutral',
                                        };
                                        $opLabel = match($tx->operation) {
                                            'manual_add' => 'افزوده شد',
                                            'increase' => 'شارژ مجدد (+)',
                                            'consume' => 'پخت غذا',
                                            'decrease' => 'کسر موجودی (−)',
                                            'manual_update' => 'ویرایش دستی',
                                            'delete' => 'حذف از انبار',
                                            default => $tx->operation,
                                        };
                                    @endphp
                                    <x-badge :variant="$opVariant" size="sm">
                                        {{ $opLabel }}
                                    </x-badge>
                                </td>
                                <td class="px-4 py-4 text-left font-black whitespace-nowrap {{ $tx->changed_quantity > 0 ? 'text-emerald-600' : ($tx->changed_quantity < 0 ? 'text-rose-600' : 'text-slate-500') }}">
                                    {{ $tx->changed_quantity > 0 ? '+' : '' }}{{ (float)$tx->changed_quantity }} {{ $tx->unit?->symbol }}
                                </td>
                                <td class="px-4 py-4 text-left font-mono text-xs text-slate-500 whitespace-nowrap">
                                    {{ (float)$tx->previous_quantity }} → <strong class="text-slate-800">{{ (float)$tx->new_quantity }}</strong> {{ $tx->unit?->symbol }}
                                </td>
                                <td class="px-6 py-4 text-xs text-slate-600 max-w-xs truncate">
                                    {{ $tx->reason ?? '—' }}
                                </td>
                                <td class="px-6 py-4 text-left text-xs text-slate-400 whitespace-nowrap">
                                    {{ $tx->created_at->format('Y/m/d H:i:s') }}
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div class="px-6 py-4 border-t border-slate-100 bg-slate-50/50">
                {{ $transactions->links() }}
            </div>
        </div>
    @else
        <x-empty-state 
            title="هیچ تاریخچه‌ای ثبت نشده است" 
            description="کلیه تراکنش‌های افزودن، ویرایش و مصرف غذا در این جدول ذخیره می‌شوند." 
            icon="folder-open" />
    @endif
</x-layout>
