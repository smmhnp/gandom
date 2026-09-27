<x-layout title="Confirm Cooking: {{ $recipe->title }}">
    <div class="max-w-3xl mx-auto">
        <div class="mb-6">
            <a href="{{ route('recipes.show', ['recipe' => $recipe->id, 'servings' => $servings]) }}" class="text-xs font-bold text-slate-500 hover:text-emerald-600 flex items-center mb-1">
                <svg class="w-4 h-4 mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7" />
                </svg>
                Back to Recipe
            </a>
            <h1 class="text-2xl sm:text-3xl font-black text-slate-900 tracking-tight flex items-center gap-2">
                <span>Confirm & Cook Meal</span>
                <span class="text-xl">🍳</span>
            </h1>
            <p class="text-sm text-slate-500 mt-1">Review ingredient deductions and record this meal in your kitchen log.</p>
        </div>

        <form action="{{ route('meals.store', $recipe) }}" method="POST" class="space-y-6">
            @csrf
            <input type="hidden" name="recipe_id" value="{{ $recipe->id }}">

            <!-- Meal Settings Card -->
            <div class="bg-white rounded-3xl border border-slate-200/80 shadow-xs p-6 space-y-4">
                <div class="flex items-center space-x-3.5 pb-4 border-b border-slate-100">
                    <div class="w-12 h-12 rounded-2xl bg-emerald-100 text-emerald-700 flex items-center justify-center text-xl font-bold">
                        🍲
                    </div>
                    <div>
                        <h2 class="text-lg font-bold text-slate-900">{{ $recipe->title }}</h2>
                        <p class="text-xs text-slate-500">Total preparation and cooking: {{ $recipe->total_time_minutes }} mins</p>
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                    <!-- Servings Scaler -->
                    <div>
                        <label for="servings" class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-2">
                            Servings to Cook <span class="text-rose-500">*</span>
                        </label>
                        <input type="number" min="1" max="100" id="servings" name="servings" value="{{ $servings }}" required
                               onchange="window.location.href = '{{ route('meals.confirm', $recipe) }}?servings=' + this.value"
                               class="w-full px-4 py-2.5 rounded-xl border border-slate-200 text-sm focus:ring-2 focus:ring-emerald-500 font-bold text-slate-900">
                        <p class="text-[11px] text-slate-400 mt-1">Auto-scales ingredients.</p>
                    </div>

                    <!-- Meal Type -->
                    <div>
                        <label for="meal_type" class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-2">
                            Meal Type <span class="text-rose-500">*</span>
                        </label>
                        <select id="meal_type" name="meal_type" required 
                                class="w-full px-4 py-2.5 rounded-xl border border-slate-200 text-sm focus:ring-2 focus:ring-emerald-500 bg-white capitalize">
                            <option value="dinner" {{ ($mealType ?? 'dinner') === 'dinner' ? 'selected' : '' }}>🍲 Dinner</option>
                            <option value="lunch" {{ ($mealType ?? 'dinner') === 'lunch' ? 'selected' : '' }}>🥗 Lunch</option>
                            <option value="breakfast" {{ ($mealType ?? 'dinner') === 'breakfast' ? 'selected' : '' }}>🍳 Breakfast</option>
                            <option value="snack" {{ ($mealType ?? 'dinner') === 'snack' ? 'selected' : '' }}>🍎 Snack</option>
                        </select>
                    </div>

                    <!-- Eaten At Timestamp -->
                    <div>
                        <label for="eaten_at" class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-2">
                            Cooked At
                        </label>
                        <input type="datetime-local" id="eaten_at" name="eaten_at" 
                               value="{{ \Carbon\Carbon::now()->format('Y-m-d\TH:i') }}"
                               class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 text-sm focus:ring-2 focus:ring-emerald-500 text-slate-700">
                    </div>
                </div>

                <div>
                    <label for="notes" class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1">
                        Chef Notes (Optional)
                    </label>
                    <input type="text" id="notes" name="notes" placeholder="e.g. Delicious family dinner, added a pinch of extra saffron"
                           class="w-full px-4 py-2 rounded-xl border border-slate-200 text-sm focus:ring-2 focus:ring-emerald-500">
                </div>
            </div>

            <!-- Ingredients Deduction Review Card (Requirement 19 & 57) -->
            <div class="bg-white rounded-3xl border border-slate-200/80 shadow-xs overflow-hidden">
                <div class="p-6 border-b border-slate-100 flex items-center justify-between">
                    <div>
                        <h3 class="text-base font-bold text-slate-900">Inventory Deduction Preview</h3>
                        <p class="text-xs text-slate-500 mt-0.5">Quantities to be safely deducted upon confirmation</p>
                    </div>
                    @if ($availability->isAvailable)
                        <x-badge variant="success" size="sm">✓ 100% In Stock</x-badge>
                    @else
                        <x-badge variant="warning" size="sm">⚠️ Shortage Detected</x-badge>
                    @endif
                </div>

                <div class="overflow-x-auto">
                    <table class="w-full text-left text-sm text-slate-600">
                        <thead class="bg-slate-50 text-[11px] font-bold text-slate-500 uppercase tracking-wider border-b border-slate-100">
                            <tr>
                                <th class="px-6 py-3.5">Ingredient</th>
                                <th class="px-4 py-3.5 text-right">To Deduct</th>
                                <th class="px-4 py-3.5 text-right">In Kitchen</th>
                                <th class="px-4 py-3.5 text-right">After Cooking</th>
                                <th class="px-6 py-3.5 text-center">Status</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @foreach ($availability->details as $item)
                                <tr class="hover:bg-slate-50/50 transition-colors {{ $item['status'] !== 'ok' ? 'bg-amber-50/20' : '' }}">
                                    <td class="px-6 py-3.5 font-bold text-slate-900">
                                        {{ $item['food_name'] }}
                                        @if ($item['is_optional'])
                                            <span class="text-[10px] font-normal text-slate-400">(Optional)</span>
                                        @endif
                                    </td>
                                    <td class="px-4 py-3.5 text-right font-black text-rose-600 whitespace-nowrap">
                                        -{{ $item['needed_formatted'] }}
                                    </td>
                                    <td class="px-4 py-3.5 text-right font-semibold text-slate-700 whitespace-nowrap">
                                        {{ $item['in_stock_formatted'] !== '0' ? $item['in_stock_formatted'] : 'None' }}
                                    </td>
                                    <td class="px-4 py-3.5 text-right whitespace-nowrap text-xs font-mono">
                                        @if ($item['status'] === 'ok')
                                            <strong class="text-emerald-700">{{ $item['remaining_formatted'] }}</strong>
                                        @elseif ($item['status'] === 'shortage')
                                            <strong class="text-amber-700">Short by {{ $item['shortage_formatted'] }}</strong>
                                        @else
                                            <strong class="text-rose-600">0 remaining (missing)</strong>
                                        @endif
                                    </td>
                                    <td class="px-6 py-3.5 text-center whitespace-nowrap">
                                        @if ($item['status'] === 'ok')
                                            <span class="text-emerald-700 text-xs font-bold">✓ Sufficient</span>
                                        @else
                                            <span class="text-amber-700 text-xs font-bold">⚠️ Insufficient</span>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                <!-- Shortage Warning & Allow Shortage Toggle (Requirement 21) -->
                @if (!$availability->isAvailable)
                    <div class="p-6 bg-amber-50 border-t border-amber-200">
                        <div class="flex items-start space-x-3">
                            <span class="text-amber-600 text-lg">⚠️</span>
                            <div>
                                <h4 class="text-sm font-bold text-amber-900">Stock Shortage Warning</h4>
                                <p class="text-xs text-amber-800 mt-0.5">
                                    Your kitchen stock does not have enough of some ingredients. You can still confirm cooking if you want to deduct whatever stock you have down to 0.
                                </p>
                                <label class="mt-3 flex items-center space-x-2 cursor-pointer">
                                    <input type="checkbox" name="allow_shortage" value="1" class="rounded border-amber-400 text-amber-600 focus:ring-amber-500">
                                    <span class="text-xs font-bold text-amber-900">Proceed anyway (deduct available inventory to 0)</span>
                                </label>
                            </div>
                        </div>
                    </div>
                @endif

                <!-- Bottom CTA -->
                <div class="p-6 bg-slate-50/70 border-t border-slate-100 flex items-center justify-between">
                    <x-button variant="secondary" size="md" href="{{ route('recipes.show', $recipe) }}">Cancel</x-button>
                    <x-button type="submit" variant="primary" size="lg" class="bg-emerald-600 hover:bg-emerald-700">
                        ✓ Confirm & Deduct Stock
                    </x-button>
                </div>
            </div>

        </form>
    </div>
</x-layout>
