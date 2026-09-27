<x-layout title="Inventory History & Audit Log">
    <div class="mb-6 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <a href="{{ route('inventory.index') }}" class="text-xs font-bold text-slate-500 hover:text-emerald-600 flex items-center mb-1">
                <svg class="w-4 h-4 mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7" />
                </svg>
                Back to Inventory
            </a>
            <h1 class="text-2xl sm:text-3xl font-black text-slate-900 tracking-tight flex items-center gap-2">
                <span>Inventory Audit Trail</span>
                <span class="text-xl">📜</span>
            </h1>
            <p class="text-sm text-slate-500 mt-1">Trace all additions, reductions, meal deductions, and adjustments with full timestamps.</p>
        </div>
    </div>

    <!-- Filters -->
    <div class="bg-white p-4 rounded-2xl border border-slate-200/80 shadow-xs mb-6">
        <form method="GET" action="{{ route('inventory.history') }}" class="flex flex-col sm:flex-row items-center gap-3">
            <div class="w-full sm:w-64">
                <select name="food_item_id" onchange="this.form.submit()" class="w-full px-3 py-2 rounded-xl border border-slate-200 text-sm focus:outline-none focus:ring-2 focus:ring-emerald-500">
                    <option value="">All Food Items</option>
                    @foreach ($foodItems as $food)
                        <option value="{{ $food->id }}" {{ request('food_item_id') == $food->id ? 'selected' : '' }}>
                            {{ $food->name }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div class="w-full sm:w-48">
                <select name="operation" onchange="this.form.submit()" class="w-full px-3 py-2 rounded-xl border border-slate-200 text-sm focus:outline-none focus:ring-2 focus:ring-emerald-500">
                    <option value="">All Operations</option>
                    <option value="manual_add" {{ request('operation') === 'manual_add' ? 'selected' : '' }}>New Addition</option>
                    <option value="increase" {{ request('operation') === 'increase' ? 'selected' : '' }}>Quantity Increase</option>
                    <option value="decrease" {{ request('operation') === 'decrease' ? 'selected' : '' }}>Quantity Decrease</option>
                    <option value="consume" {{ request('operation') === 'consume' ? 'selected' : '' }}>Meal Consumption</option>
                    <option value="manual_update" {{ request('operation') === 'manual_update' ? 'selected' : '' }}>Manual Edit</option>
                    <option value="delete" {{ request('operation') === 'delete' ? 'selected' : '' }}>Item Deletion</option>
                </select>
            </div>

            @if (request()->hasAny(['food_item_id', 'operation']))
                <a href="{{ route('inventory.history') }}" class="text-xs font-bold text-slate-500 hover:text-slate-800">Clear filter</a>
            @endif
        </form>
    </div>

    <!-- Transactions Table (Requirement 9 & 58) -->
    @if ($transactions->count() > 0)
        <div class="bg-white rounded-2xl border border-slate-200/80 shadow-xs overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm text-slate-600">
                    <thead class="bg-slate-50/80 text-[11px] font-bold text-slate-500 uppercase tracking-wider border-b border-slate-200/80">
                        <tr>
                            <th class="px-6 py-3.5">Food Item</th>
                            <th class="px-4 py-3.5">Operation</th>
                            <th class="px-4 py-3.5 text-right">Change</th>
                            <th class="px-4 py-3.5 text-right">Previous → New</th>
                            <th class="px-6 py-3.5">Reason / Reference</th>
                            <th class="px-6 py-3.5 text-right">Date & Time</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach ($transactions as $tx)
                            <tr class="hover:bg-slate-50/50 transition-colors">
                                <td class="px-6 py-4 font-bold text-slate-900 whitespace-nowrap">
                                    <span class="mr-1.5">{{ $tx->foodItem?->category?->icon ?? '🥗' }}</span>
                                    {{ $tx->foodItem?->name ?? 'Unknown' }}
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
                                            'manual_add' => 'Added',
                                            'increase' => 'Restocked (+)',
                                            'consume' => 'Meal Cooked',
                                            'decrease' => 'Deducted (-)',
                                            'manual_update' => 'Edited',
                                            'delete' => 'Removed',
                                            default => $tx->operation,
                                        };
                                    @endphp
                                    <x-badge :variant="$opVariant" size="sm">
                                        {{ $opLabel }}
                                    </x-badge>
                                </td>
                                <td class="px-4 py-4 text-right font-black whitespace-nowrap {{ $tx->changed_quantity > 0 ? 'text-emerald-600' : ($tx->changed_quantity < 0 ? 'text-rose-600' : 'text-slate-500') }}">
                                    {{ $tx->changed_quantity > 0 ? '+' : '' }}{{ (float)$tx->changed_quantity }} {{ $tx->unit?->symbol }}
                                </td>
                                <td class="px-4 py-4 text-right font-mono text-xs text-slate-500 whitespace-nowrap">
                                    {{ (float)$tx->previous_quantity }} → <strong class="text-slate-800">{{ (float)$tx->new_quantity }}</strong> {{ $tx->unit?->symbol }}
                                </td>
                                <td class="px-6 py-4 text-xs text-slate-600 max-w-xs truncate">
                                    {{ $tx->reason ?? '—' }}
                                </td>
                                <td class="px-6 py-4 text-right text-xs text-slate-400 whitespace-nowrap">
                                    {{ $tx->created_at->format('M d, Y H:i:s') }}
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
            title="No inventory history recorded yet" 
            description="All additions, changes, and meal deductions will be tracked here." 
            icon="folder-open" />
    @endif
</x-layout>
