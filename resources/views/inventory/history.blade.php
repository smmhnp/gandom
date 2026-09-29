<x-layout title="تاریخچه تغییرات و حسابرسی انبار">
    <div class="mb-6 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <a href="{{ route('inventory.index') }}" class="text-xs font-bold text-slate-500 hover:text-emerald-600 flex items-center mb-1">
                <i class="fa-solid fa-arrow-right text-xs ml-1"></i>
                بازگشت به انبار
            </a>
            <h1 class="text-2xl sm:text-3xl font-black text-slate-900 tracking-tight flex items-center gap-2">
                <span>گزارش و ردگیری تغییرات انبار</span>
                <i class="fa-solid fa-clock-rotate-left text-emerald-600 text-xl"></i>
            </h1>
            <p class="text-sm text-slate-500 mt-1">رهگیری کامل افزودن، مصرف وعده‌ها، کسر و ویرایش موجودی با ثبت زمان دقیق.</p>
        </div>
    </div>

    <!-- Filters (Dynamic AJAX) -->
    <div class="bg-white p-4 rounded-2xl border border-slate-200/80 shadow-xs mb-6">
        <form method="GET" action="{{ route('inventory.history') }}" data-ajax-filter="true" data-target="#ajax-history-container" class="flex flex-col sm:flex-row flex-wrap items-center gap-3">
            <div class="w-full sm:w-60">
                @php
                    $foodOptions = [['value' => '', 'label' => 'همه اقلام غذایی']];
                    foreach ($foodItems as $food) {
                        $foodOptions[] = ['value' => (string)$food->id, 'label' => $food->name];
                    }
                @endphp
                <x-select name="food_item_id" :value="request('food_item_id')" :options="$foodOptions" placeholder="همه اقلام غذایی" submit-on-change />
            </div>

            <div class="w-full sm:w-48">
                <x-select name="operation" :value="request('operation')" :options="[
                    '' => 'همه عملیات‌ها',
                    'manual_add' => 'افزودن جدید',
                    'increase' => 'افزایش موجودی (+)',
                    'decrease' => 'کاهش موجودی (−)',
                    'consume' => 'مصرف در وعده غذا',
                    'manual_update' => 'ویرایش دستی',
                    'delete' => 'حذف قلم',
                ]" placeholder="همه عملیات‌ها" submit-on-change />
            </div>

            <div class="w-full sm:w-48">
                <x-datepicker name="from" :value="request('from')" placeholder="از تاریخ..." submit-on-change />
            </div>

            <div class="w-full sm:w-48">
                <x-datepicker name="to" :value="request('to')" placeholder="تا تاریخ..." submit-on-change />
            </div>

            @if (request()->hasAny(['food_item_id', 'operation', 'from', 'to']))
                <a href="{{ route('inventory.history') }}" class="text-xs font-bold text-slate-500 hover:text-slate-800 mr-auto">پاکسازی فیلتر</a>
            @endif
        </form>
    </div>

    <!-- Dynamic AJAX Container -->
    <div id="ajax-history-container" class="transition-opacity duration-200">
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
                                        <span class="ml-1.5 text-emerald-700">{!! $tx->foodItem?->category?->icon_html ?? '<i class="fa-solid fa-bowl-food"></i>' !!}</span>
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
    </div>
</x-layout>
