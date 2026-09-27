<x-layout title="Kitchen Inventory">
    <!-- Header & Top Actions -->
    <div class="mb-6 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h1 class="text-2xl sm:text-3xl font-black text-slate-900 tracking-tight flex items-center gap-2">
                <span>Kitchen Inventory</span>
                <span class="text-xl">🥫</span>
            </h1>
            <p class="text-sm text-slate-500 mt-1">Track what you have at home by category, quantities, and expiration dates.</p>
        </div>
        <div class="flex items-center gap-2.5">
            <x-button variant="secondary" size="md" href="{{ route('inventory.history') }}">
                <svg class="w-4 h-4 mr-1.5 text-slate-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
                </svg>
                History & Audit
            </x-button>
            <x-button variant="primary" size="md" href="{{ route('inventory.create') }}">
                <svg class="w-4 h-4 mr-1.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" />
                </svg>
                Add Ingredient
            </x-button>
        </div>
    </div>

    <!-- Filter & Search Toolbar (Requirement 8 & 43) -->
    <div class="bg-white p-4 rounded-2xl border border-slate-200/80 shadow-xs mb-6">
        <form method="GET" action="{{ route('inventory.index') }}" class="flex flex-col md:flex-row md:items-center gap-3">
            
            <!-- Search Input -->
            <div class="relative flex-1">
                <div class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none text-slate-400">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                    </svg>
                </div>
                <input type="text" name="search" value="{{ $filters['search'] ?? '' }}" placeholder="Search ingredients (e.g. tomato, rice, beef)..."
                       class="w-full pl-10 pr-4 py-2 rounded-xl border border-slate-200 text-sm focus:outline-none focus:ring-2 focus:ring-emerald-500">
            </div>

            <!-- Category Filter Dropdown -->
            <div class="w-full md:w-56">
                <select name="category" onchange="this.form.submit()" class="w-full px-3 py-2 rounded-xl border border-slate-200 text-sm focus:outline-none focus:ring-2 focus:ring-emerald-500">
                    <option value="">All Categories</option>
                    @foreach ($categories as $cat)
                        <option value="{{ $cat->id }}" {{ ($filters['category'] ?? '') == $cat->id ? 'selected' : '' }}>
                            {{ $cat->icon ?? '📁' }} {{ $cat->name }}
                        </option>
                        @foreach ($cat->children as $child)
                            <option value="{{ $child->id }}" {{ ($filters['category'] ?? '') == $child->id ? 'selected' : '' }}>
                                &nbsp;&nbsp;↳ {{ $child->name }}
                            </option>
                        @endforeach
                    @endforeach
                </select>
            </div>

            <!-- Sort By -->
            <div class="w-full md:w-48">
                <select name="sort" onchange="this.form.submit()" class="w-full px-3 py-2 rounded-xl border border-slate-200 text-sm focus:outline-none focus:ring-2 focus:ring-emerald-500">
                    <option value="category" {{ ($filters['sort'] ?? '') === 'category' ? 'selected' : '' }}>Group by Category</option>
                    <option value="name_asc" {{ ($filters['sort'] ?? '') === 'name_asc' ? 'selected' : '' }}>Name (A → Z)</option>
                    <option value="name_desc" {{ ($filters['sort'] ?? '') === 'name_desc' ? 'selected' : '' }}>Name (Z → A)</option>
                    <option value="quantity_desc" {{ ($filters['sort'] ?? '') === 'quantity_desc' ? 'selected' : '' }}>Highest Quantity</option>
                    <option value="quantity_asc" {{ ($filters['sort'] ?? '') === 'quantity_asc' ? 'selected' : '' }}>Lowest Quantity</option>
                    <option value="expiring_first" {{ ($filters['sort'] ?? '') === 'expiring_first' ? 'selected' : '' }}>Expiring First</option>
                </select>
            </div>

            <!-- Submit & Reset -->
            <div class="flex items-center gap-2">
                <x-button type="submit" variant="secondary" size="md">Filter</x-button>
                @if (!empty($filters['search']) || !empty($filters['category']) || !empty($filters['low_stock']) || !empty($filters['expiring_soon']))
                    <a href="{{ route('inventory.index') }}" class="p-2 text-slate-400 hover:text-slate-600 rounded-lg hover:bg-slate-100" title="Clear Filters">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                        </svg>
                    </a>
                @endif
            </div>

        </form>

        <!-- Quick Filter Pills -->
        <div class="mt-3 pt-3 border-t border-slate-100 flex items-center gap-2 flex-wrap text-xs">
            <span class="text-slate-500 font-semibold mr-1">Quick Filters:</span>
            
            <a href="{{ route('inventory.index', array_merge($filters, ['low_stock' => empty($filters['low_stock']) ? 1 : null])) }}" 
               class="px-2.5 py-1 rounded-lg font-semibold border transition-colors {{ !empty($filters['low_stock']) ? 'bg-amber-100 text-amber-800 border-amber-300' : 'bg-slate-50 text-slate-600 border-slate-200 hover:bg-slate-100' }}">
                ⚠️ Low Stock ({{ $stats['low_stock_count'] }})
            </a>

            <a href="{{ route('inventory.index', array_merge($filters, ['expiring_soon' => empty($filters['expiring_soon']) ? 1 : null])) }}" 
               class="px-2.5 py-1 rounded-lg font-semibold border transition-colors {{ !empty($filters['expiring_soon']) ? 'bg-rose-100 text-rose-800 border-rose-300' : 'bg-slate-50 text-slate-600 border-slate-200 hover:bg-slate-100' }}">
                ⏳ Expiring Soon ({{ $stats['expiring_count'] }})
            </a>
        </div>
    </div>

    <!-- Inventory Display Grouped by Category (Requirement 8) -->
    @if ($items->count() > 0)
        <div class="space-y-6">
            @foreach ($groupedItems as $categoryName => $catItems)
                <div class="bg-white rounded-2xl border border-slate-200/80 shadow-xs overflow-hidden">
                    <div class="px-6 py-3.5 bg-slate-50 border-b border-slate-200/80 flex items-center justify-between">
                        <h2 class="text-sm font-bold text-slate-800 uppercase tracking-wider flex items-center gap-2">
                            <span>{{ $categoryName }}</span>
                            <span class="text-xs px-2 py-0.5 rounded-full bg-slate-200 text-slate-700 font-bold">
                                {{ count($catItems) }}
                            </span>
                        </h2>
                    </div>

                    <div class="divide-y divide-slate-100">
                        @foreach ($catItems as $item)
                            <div class="p-4 sm:px-6 hover:bg-slate-50/70 transition-colors flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                                
                                <!-- Food Info & Status -->
                                <div class="flex items-start sm:items-center space-x-3.5">
                                    <div class="w-10 h-10 rounded-xl bg-slate-100 flex items-center justify-center text-lg shrink-0 border border-slate-200/60">
                                        {{ $item->foodItem?->category?->icon ?? '🥗' }}
                                    </div>
                                    <div>
                                        <div class="flex items-center gap-2 flex-wrap">
                                            <span class="text-base font-bold text-slate-900">{{ $item->foodItem?->name }}</span>
                                            @if ($item->isLowStock())
                                                <x-badge variant="warning" size="sm">Low Stock</x-badge>
                                            @endif
                                            @if ($item->isExpired())
                                                <x-badge variant="danger" size="sm">Expired</x-badge>
                                            @elseif ($item->isExpiringSoon(7))
                                                <x-badge variant="warning" size="sm">
                                                    Expires {{ $item->expiration_date->format('M d') }}
                                                </x-badge>
                                            @endif
                                        </div>
                                        <div class="text-xs text-slate-500 mt-0.5 flex items-center gap-3">
                                            @if ($item->minimum_quantity > 0)
                                                <span>Min alert: {{ (float)$item->minimum_quantity }} {{ $item->unit?->symbol }}</span>
                                            @endif
                                            @if ($item->expiration_date)
                                                <span>Best before: {{ $item->expiration_date->format('Y-m-d') }}</span>
                                            @endif
                                            @if ($item->notes)
                                                <span class="italic text-slate-400">"{{ $item->notes }}"</span>
                                            @endif
                                        </div>
                                    </div>
                                </div>

                                <!-- Quantity Display & Quick Adjust Actions (Requirement 7) -->
                                <div class="flex items-center justify-between sm:justify-end gap-3 shrink-0 pt-2 sm:pt-0 border-t sm:border-0 border-slate-100">
                                    
                                    <!-- Current Quantity Badge -->
                                    <div class="text-right sm:mr-2">
                                        <div class="text-lg font-black text-slate-900 tracking-tight">
                                            {{ (float)$item->quantity }}
                                            <span class="text-sm font-bold text-slate-500">{{ $item->unit?->symbol }}</span>
                                        </div>
                                    </div>

                                    <!-- Quick - 1 / + 1 Adjust Actions -->
                                    <div class="flex items-center border border-slate-200 rounded-xl overflow-hidden bg-slate-50">
                                        <!-- Quick Decrease Form -->
                                        <form method="POST" action="{{ route('inventory.adjust', $item) }}" class="inline">
                                            @csrf
                                            <input type="hidden" name="action" value="decrease">
                                            <input type="hidden" name="amount" value="{{ $item->unit->isWeight() && $item->unit->symbol === 'g' ? '50' : '1' }}">
                                            <button type="submit" title="Decrease {{ $item->unit->isWeight() && $item->unit->symbol === 'g' ? '50g' : '1 ' . $item->unit->symbol }}" 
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
                                            <button type="submit" title="Increase {{ $item->unit->isWeight() && $item->unit->symbol === 'g' ? '50g' : '1 ' . $item->unit->symbol }}" 
                                                    class="px-2.5 py-1.5 text-slate-600 hover:text-slate-900 hover:bg-slate-200/60 font-bold transition-colors">
                                                +
                                            </button>
                                        </form>
                                    </div>

                                    <!-- Edit & Delete Menu -->
                                    <div class="flex items-center space-x-1 pl-2 border-l border-slate-200">
                                        <a href="{{ route('inventory.edit', $item) }}" class="p-1.5 rounded-lg text-slate-400 hover:text-slate-700 hover:bg-slate-100 transition-colors" title="Edit Item">
                                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z" />
                                            </svg>
                                        </a>

                                        <form method="POST" action="{{ route('inventory.destroy', $item) }}" onsubmit="return confirm('Remove {{ $item->foodItem?->name }} from inventory?');" class="inline">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="p-1.5 rounded-lg text-slate-400 hover:text-rose-600 hover:bg-rose-50 transition-colors" title="Delete Item">
                                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
                                                </svg>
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
            title="No ingredients found" 
            description="Your search or filter didn't match any items, or your pantry is empty." 
            icon="kitchen">
            <x-slot:action>
                <x-button variant="primary" size="md" href="{{ route('inventory.create') }}">
                    Add Ingredient Now
                </x-button>
            </x-slot:action>
        </x-empty-state>
    @endif
</x-layout>
