<x-layout title="موجودی انبار آشپزخانه">
    <!-- Header & Top Actions -->
    <div class="mb-6 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h1 class="text-2xl sm:text-3xl font-black text-slate-900 tracking-tight flex items-center gap-2">
                <span>موجودی انبار آشپزخانه</span>
                <i class="fa-solid fa-boxes-stacked text-emerald-600 text-xl"></i>
            </h1>
            <p class="text-sm text-slate-500 mt-1">مدیریت مواد اولیه موجود در منزل بر اساس دسته‌بندی، مقدار و تاریخ انقضا.</p>
        </div>
        <div class="flex items-center gap-2.5">
            <x-button variant="secondary" size="md" href="{{ route('inventory.history') }}">
                <i class="fa-solid fa-clock-rotate-left ml-1.5 text-slate-500"></i>
                تاریخچه و حسابرسی
            </x-button>
            <x-button variant="primary" size="md" href="{{ route('inventory.create') }}">
                <i class="fa-solid fa-plus ml-1.5"></i>
                افزودن ماده اولیه
            </x-button>
        </div>
    </div>

    <!-- Filter & Search Toolbar -->
    <div class="bg-white p-4 rounded-2xl border border-slate-200/80 shadow-xs mb-6">
        <form method="GET" action="{{ route('inventory.index') }}" class="flex flex-col md:flex-row md:items-center gap-3">
            
            <!-- Search Input -->
            <div class="relative flex-1">
                <div class="absolute inset-y-0 right-0 pr-3.5 flex items-center pointer-events-none text-slate-400">
                    <i class="fa-solid fa-magnifying-glass text-sm"></i>
                </div>
                <input type="text" name="search" value="{{ $filters['search'] ?? '' }}" placeholder="جستجوی مواد غذایی (مثلاً برنج، گوجه، شیر)..."
                       class="w-full pr-10 pl-4 py-2 rounded-xl border border-slate-200 text-sm focus:outline-none focus:ring-2 focus:ring-emerald-500">
            </div>

            <!-- Category Filter Multi-Select -->
            <div class="w-full md:w-64">
                @php
                    $catOptions = [];
                    foreach ($categories as $cat) {
                        $catOptions[] = [
                            'value' => (string)$cat->id,
                            'label' => $cat->persian_name,
                        ];
                        foreach ($cat->children as $child) {
                            $catOptions[] = [
                                'value' => (string)$child->id,
                                'label' => '↳ ' . $child->persian_name,
                            ];
                        }
                    }
                @endphp
                <x-multi-select name="categories" :value="$filters['categories'] ?? ($filters['category'] ? [$filters['category']] : [])" :options="$catOptions" placeholder="انتخاب دسته‌بندی‌ها..." />
            </div>

            <!-- Sort By -->
            <div class="w-full md:w-52">
                <x-select name="sort" :value="$filters['sort'] ?? 'category'" :options="[
                    'category' => 'گروه‌بندی بر اساس دسته',
                    'name_asc' => 'نام (الف → ی)',
                    'name_desc' => 'نام (ی → الف)',
                    'quantity_desc' => 'بیشترین موجودی',
                    'quantity_asc' => 'کمترین موجودی',
                    'expiring_first' => 'نزدیک‌ترین به انقضا',
                ]" placeholder="مرتب‌سازی..." submit-on-change />
            </div>

            <!-- Submit & Reset -->
            <div class="flex items-center gap-2">
                <x-button type="submit" variant="secondary" size="md">فیلتر</x-button>
                @if (!empty($filters['search']) || !empty($filters['category']) || !empty($filters['low_stock']) || !empty($filters['expiring_soon']))
                    <a href="{{ route('inventory.index') }}" class="p-2 text-slate-400 hover:text-slate-600 rounded-lg hover:bg-slate-100" title="پاکسازی فیلترها">
                        <i class="fa-solid fa-xmark text-base"></i>
                    </a>
                @endif
            </div>

        </form>

        <!-- Quick Filter Pills -->
        <div class="mt-3 pt-3 border-t border-slate-100 flex items-center gap-2 flex-wrap text-xs">
            <span class="text-slate-500 font-semibold ml-1">دسترسی سریع:</span>
            
            <a href="{{ route('inventory.index', array_merge($filters, ['low_stock' => empty($filters['low_stock']) ? 1 : null])) }}" 
               class="px-2.5 py-1 rounded-lg font-semibold border transition-colors {{ !empty($filters['low_stock']) ? 'bg-amber-100 text-amber-800 border-amber-300' : 'bg-slate-50 text-slate-600 border-slate-200 hover:bg-slate-100' }}">
                <i class="fa-solid fa-triangle-exclamation ml-1"></i> رو به اتمام ({{ $stats['low_stock_count'] }})
            </a>

            <a href="{{ route('inventory.index', array_merge($filters, ['expiring_soon' => empty($filters['expiring_soon']) ? 1 : null])) }}" 
               class="px-2.5 py-1 rounded-lg font-semibold border transition-colors {{ !empty($filters['expiring_soon']) ? 'bg-rose-100 text-rose-800 border-rose-300' : 'bg-slate-50 text-slate-600 border-slate-200 hover:bg-slate-100' }}">
                <i class="fa-solid fa-hourglass-half ml-1"></i> در آستانه انقضا ({{ $stats['expiring_count'] }})
            </a>
        </div>
    </div>

    <!-- Inventory Display Grouped by Category -->
    @if ($items->count() > 0)
        <div class="space-y-6">
            @foreach ($groupedItems as $categoryName => $catItems)
                @php
                    $firstItem = collect($catItems)->first();
                    $displayCatName = $firstItem?->foodItem?->category?->persian_name ?? $categoryName;
                @endphp
                <div class="bg-white rounded-2xl border border-slate-200/80 shadow-xs overflow-hidden">
                    <div class="px-6 py-3.5 bg-slate-50 border-b border-slate-200/80 flex items-center justify-between">
                        <h2 class="text-sm font-bold text-slate-800 tracking-wider flex items-center gap-2">
                            <span>{{ $displayCatName }}</span>
                            <span class="text-xs px-2 py-0.5 rounded-full bg-slate-200 text-slate-700 font-bold">
                                {{ count($catItems) }} قلم
                            </span>
                        </h2>
                    </div>

                    <div class="divide-y divide-slate-100">
                        @foreach ($catItems as $item)
                            <div class="p-4 sm:px-6 hover:bg-slate-50/70 transition-colors flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                                
                                <!-- Food Info & Status -->
                                <div class="flex items-start sm:items-center space-x-3.5 space-x-reverse">
                                    <div class="w-10 h-10 rounded-xl bg-slate-100 flex items-center justify-center text-lg shrink-0 border border-slate-200/60 text-emerald-700">
                                        {!! $item->foodItem?->category?->icon_html ?? '<i class="fa-solid fa-bowl-food"></i>' !!}
                                    </div>
                                    <div>
                                        <div class="flex items-center gap-2 flex-wrap">
                                            <span class="text-base font-bold text-slate-900">{{ $item->foodItem?->name }}</span>
                                            @if ($item->isLowStock())
                                                <x-badge variant="warning" size="sm">کسری موجودی</x-badge>
                                            @endif
                                            @if ($item->isExpired())
                                                <x-badge variant="danger" size="sm">منقضی شده</x-badge>
                                            @elseif ($item->isExpiringSoon(7))
                                                <x-badge variant="warning" size="sm">
                                                    انقضا: {{ $item->expiration_date->format('Y/m/d') }}
                                                </x-badge>
                                            @endif
                                        </div>
                                        <div class="text-xs text-slate-500 mt-0.5 flex items-center gap-3">
                                            @if ($item->minimum_quantity > 0)
                                                <span>آستانه هشدار: {{ (float)$item->minimum_quantity }} {{ $item->unit?->symbol }}</span>
                                            @endif
                                            @if ($item->expiration_date)
                                                <span>تاریخ انقضا: {{ $item->expiration_date->format('Y/m/d') }}</span>
                                            @endif
                                            @if ($item->notes)
                                                <span class="italic text-slate-400">"{{ $item->notes }}"</span>
                                            @endif
                                        </div>
                                    </div>
                                </div>

                                <!-- Quantity Display & Quick Adjust Actions -->
                                <div class="flex items-center justify-between sm:justify-end gap-3 shrink-0 pt-2 sm:pt-0 border-t sm:border-0 border-slate-100">
                                    
                                    <!-- Current Quantity Badge -->
                                    <div class="text-left sm:ml-2">
                                        <div class="text-lg font-black text-slate-900 tracking-tight">
                                            {{ (float)$item->quantity }}
                                            <span class="text-sm font-bold text-slate-500">{{ $item->unit?->symbol }}</span>
                                        </div>
                                    </div>

                                    <!-- Quick - / + Adjust Actions -->
                                    <div class="flex items-center border border-slate-200 rounded-xl overflow-hidden bg-slate-50">
                                        <!-- Quick Decrease Form -->
                                        <form method="POST" action="{{ route('inventory.adjust', $item) }}" class="inline">
                                            @csrf
                                            <input type="hidden" name="action" value="decrease">
                                            <input type="hidden" name="amount" value="{{ $item->unit->isWeight() && $item->unit->symbol === 'g' ? '50' : '1' }}">
                                            <button type="submit" title="کاهش موجودی" 
                                                    class="px-2.5 py-1.5 text-slate-600 hover:text-slate-900 hover:bg-slate-200/60 font-bold transition-colors">
                                                −
                                            </button>
                                        </form>

                                        <span class="border-l border-r border-slate-200 px-1 text-[10px] text-slate-400 font-mono">
                                            {{ $item->unit->isWeight() && $item->unit->symbol === 'g' ? '50g' : '1' }}
                                        </span>

                                        <!-- Quick Increase Form -->
                                        <form method="POST" action="{{ route('inventory.adjust', $item) }}" class="inline">
                                            @csrf
                                            <input type="hidden" name="action" value="increase">
                                            <input type="hidden" name="amount" value="{{ $item->unit->isWeight() && $item->unit->symbol === 'g' ? '50' : '1' }}">
                                            <button type="submit" title="افزایش موجودی" 
                                                    class="px-2.5 py-1.5 text-slate-600 hover:text-slate-900 hover:bg-slate-200/60 font-bold transition-colors">
                                                +
                                            </button>
                                        </form>
                                    </div>

                                    <!-- Edit & Delete Menu -->
                                    <div class="flex items-center space-x-1 space-x-reverse pr-2 border-r border-slate-200">
                                        <a href="{{ route('inventory.edit', $item) }}" class="p-1.5 rounded-lg text-slate-400 hover:text-slate-700 hover:bg-slate-100 transition-colors" title="ویرایش">
                                            <i class="fa-solid fa-pen-to-square"></i>
                                        </a>

                                        <form method="POST" action="{{ route('inventory.destroy', $item) }}" onsubmit="return confirm('آیا از حذف {{ $item->foodItem?->name }} از انبار اطمینان دارید؟');" class="inline">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="p-1.5 rounded-lg text-slate-400 hover:text-rose-600 hover:bg-rose-50 transition-colors" title="حذف">
                                                <i class="fa-solid fa-trash-can"></i>
                                            </button>
                                        </form>
                                    </div>

                                </div>

                            </div>
                        @endforeach
                    </div>
                </div>
            @endforeach
        </div>
    @else
        <x-empty-state 
            title="ماده غذایی یافت نشد" 
            description="موردی با فیلتر یا جستجوی انتخابی شما مطابقت نداشت یا انبار خالی است." 
            icon="kitchen">
            <x-slot:action>
                <x-button variant="primary" size="md" href="{{ route('inventory.create') }}">
                    افزودن اولین ماده غذایی
                </x-button>
            </x-slot:action>
        </x-empty-state>
    @endif
</x-layout>
