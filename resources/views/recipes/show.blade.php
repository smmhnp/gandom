<x-layout :title="$recipe->title">
    <!-- Header -->
    <div class="mb-6 flex flex-col md:flex-row md:items-center md:justify-between gap-4">
        <div>
            <a href="{{ route('recipes.index') }}" class="text-xs font-bold text-slate-500 hover:text-emerald-600 flex items-center mb-1">
                <svg class="w-4 h-4 mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7" />
                </svg>
                Back to Cookbook
            </a>
            <div class="flex items-center gap-3 flex-wrap">
                <h1 class="text-2xl sm:text-3xl font-black text-slate-900 tracking-tight">{{ $recipe->title }}</h1>
                @if ($availability->isAvailable)
                    <x-badge variant="success" size="md">✓ Ready to Cook (100%)</x-badge>
                @elseif ($availability->status === 'almost_available')
                    <x-badge variant="warning" size="md">⚡ Missing {{ $availability->missingCount }} item(s)</x-badge>
                @else
                    <x-badge variant="danger" size="md">Missing {{ $availability->missingCount }} items</x-badge>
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
                <x-button type="submit" variant="secondary" size="md" title="Duplicate this recipe as a template">
                    <svg class="w-4 h-4 mr-1.5 text-slate-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 16H6a2 2 0 01-2-2V6a2 2 0 012-2h8a2 2 0 012 2v2m-6 12h8a2 2 0 002-2v-8a2 2 0 00-2-2h-8a2 2 0 00-2 2v8a2 2 0 002 2z" />
                    </svg>
                    Clone
                </x-button>
            </form>

            <x-button variant="secondary" size="md" href="{{ route('recipes.edit', $recipe) }}">
                Edit
            </x-button>

            <form method="POST" action="{{ route('recipes.destroy', $recipe) }}" onsubmit="return confirm('Delete recipe {{ $recipe->title }}?');" class="inline">
                @csrf
                @method('DELETE')
                <x-button type="submit" variant="ghost" size="md" class="text-rose-600 hover:bg-rose-50">
                    Delete
                </x-button>
            </form>
        </div>
    </div>

    <!-- Quick Stats Cards Bar -->
    <div class="grid grid-cols-2 sm:grid-cols-4 gap-3.5 mb-8">
        <div class="bg-white p-4 rounded-2xl border border-slate-200/80 shadow-xs">
            <div class="text-[11px] font-bold uppercase text-slate-400">Total Time</div>
            <div class="text-xl font-black text-slate-900 mt-0.5">{{ $recipe->total_time_minutes }} mins</div>
            <div class="text-xs text-slate-500 mt-0.5">Prep {{ $recipe->preparation_time }}m • Cook {{ $recipe->cooking_time }}m</div>
        </div>

        <div class="bg-white p-4 rounded-2xl border border-slate-200/80 shadow-xs">
            <div class="text-[11px] font-bold uppercase text-slate-400">Difficulty</div>
            <div class="text-xl font-black text-slate-900 mt-0.5 capitalize">{{ $recipe->difficulty }}</div>
            <div class="text-xs text-slate-500 mt-0.5">Skill level</div>
        </div>

        <div class="bg-white p-4 rounded-2xl border border-slate-200/80 shadow-xs">
            <div class="text-[11px] font-bold uppercase text-slate-400">Pantry Availability</div>
            <div class="text-xl font-black {{ $availability->isAvailable ? 'text-emerald-600' : 'text-amber-600' }} mt-0.5">
                {{ $availability->score }}%
            </div>
            <div class="text-xs text-slate-500 mt-0.5">{{ $availability->availableCount }} of {{ $availability->requiredCount }} ready</div>
        </div>

        <!-- Serving Scaler (Requirement 12) -->
        <div class="bg-emerald-50/60 p-4 rounded-2xl border border-emerald-200 shadow-xs">
            <div class="text-[11px] font-bold uppercase text-emerald-800">Servings (Scale)</div>
            <form method="GET" action="{{ route('recipes.show', $recipe) }}" id="servings_form" class="mt-1 flex items-center space-x-2">
                <input type="number" min="1" max="100" name="servings" value="{{ $servings }}" onchange="document.getElementById('servings_form').submit()" 
                       class="w-20 px-2 py-1 text-base font-black text-emerald-950 bg-white rounded-lg border border-emerald-300 text-center focus:outline-none focus:ring-2 focus:ring-emerald-500">
                <span class="text-xs font-bold text-emerald-800">persons</span>
            </form>
            @if ($servings != $recipe->servings)
                <div class="text-[10px] text-emerald-700 font-semibold mt-1">
                    (Base: {{ $recipe->servings }} • Factor: {{ round($servings / $recipe->servings, 2) }}x)
                </div>
            @endif
        </div>
    </div>

    <!-- Main Content: Ingredients on Left, Steps on Right -->
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-8 mb-12">
        
        <!-- Left: Ingredients & Pantry Comparison (2 Cols) -->
        <div class="lg:col-span-2 space-y-6">
            <div class="bg-white rounded-3xl border border-slate-200/80 shadow-xs overflow-hidden">
                <div class="p-6 border-b border-slate-100 flex items-center justify-between">
                    <div>
                        <h2 class="text-lg font-bold text-slate-900 tracking-tight">Ingredients (Scaled for {{ $servings }} Servings)</h2>
                        <p class="text-xs text-slate-500 mt-0.5">Checked in real-time against your home kitchen stock.</p>
                    </div>
                </div>

                <div class="overflow-x-auto">
                    <table class="w-full text-left text-sm text-slate-600">
                        <thead class="bg-slate-50/80 text-[11px] font-bold text-slate-500 uppercase tracking-wider border-b border-slate-100">
                            <tr>
                                <th class="px-6 py-3.5">Ingredient</th>
                                <th class="px-4 py-3.5 text-right">Needed</th>
                                <th class="px-4 py-3.5 text-right">In Kitchen</th>
                                <th class="px-4 py-3.5 text-right">After Cooking</th>
                                <th class="px-6 py-3.5 text-center">Status</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @foreach ($availability->details as $item)
                                <tr class="hover:bg-slate-50/50 transition-colors {{ $item['status'] === 'missing' ? 'bg-rose-50/20' : '' }}">
                                    <!-- Name -->
                                    <td class="px-6 py-3.5 font-bold text-slate-900">
                                        <div class="flex items-center space-x-2">
                                            <span>{{ $item['food_name'] }}</span>
                                            @if ($item['is_optional'])
                                                <span class="text-[10px] font-normal px-1.5 py-0.5 rounded bg-slate-100 text-slate-500">Optional</span>
                                            @endif
                                        </div>
                                    </td>

                                    <!-- Needed -->
                                    <td class="px-4 py-3.5 text-right font-black text-slate-800 whitespace-nowrap">
                                        {{ $item['needed_formatted'] }}
                                    </td>

                                    <!-- In Kitchen Stock -->
                                    <td class="px-4 py-3.5 text-right whitespace-nowrap">
                                        @if ($item['in_stock_formatted'] !== '0')
                                            <span class="font-bold text-slate-700">{{ $item['in_stock_formatted'] }}</span>
                                        @else
                                            <span class="text-slate-400">None</span>
                                        @endif
                                    </td>

                                    <!-- Remaining After Cooking -->
                                    <td class="px-4 py-3.5 text-right whitespace-nowrap text-xs">
                                        @if ($item['status'] === 'ok')
                                            <span class="font-mono text-emerald-700 font-bold">{{ $item['remaining_formatted'] }}</span>
                                        @elseif ($item['status'] === 'shortage')
                                            <span class="font-mono text-amber-700 font-bold">Needs {{ $item['shortage_formatted'] }} more</span>
                                        @else
                                            <span class="font-mono text-rose-600 font-bold">Missing</span>
                                        @endif
                                    </td>

                                    <!-- Status Badge -->
                                    <td class="px-6 py-3.5 text-center whitespace-nowrap">
                                        @if ($item['status'] === 'ok')
                                            <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[11px] font-bold bg-emerald-100 text-emerald-800">
                                                ✓ In Stock
                                            </span>
                                        @elseif ($item['status'] === 'shortage')
                                            <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[11px] font-bold bg-amber-100 text-amber-800">
                                                ⚠️ Shortage
                                            </span>
                                        @else
                                            <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[11px] font-bold bg-rose-100 text-rose-800">
                                                ✗ Missing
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
                                <svg class="w-4 h-4 mr-1 text-emerald-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" />
                                </svg>
                                All required ingredients are in your kitchen. Ready to deduct from stock!
                            </p>
                        @else
                            <p class="text-xs font-semibold text-amber-700">
                                ⚠️ Missing or short on {{ $availability->missingCount }} ingredient(s). You can still proceed or update your pantry.
                            </p>
                        @endif
                    </div>

                    <x-button variant="primary" size="lg" href="{{ route('meals.confirm', ['recipe' => $recipe->id, 'servings' => $servings]) }}">
                        Proceed to Cook ({{ $servings }} Servings) →
                    </x-button>
                </div>
            </div>
        </div>

        <!-- Right: Cooking Steps & Instructions (1 Col) -->
        <div class="space-y-6">
            <div class="bg-white rounded-3xl border border-slate-200/80 shadow-xs p-6 space-y-6">
                <div>
                    <h2 class="text-lg font-bold text-slate-900 tracking-tight">Step-by-Step Directions</h2>
                    <p class="text-xs text-slate-500 mt-0.5">Follow the chef's method</p>
                </div>

                @if ($recipe->steps->count() > 0)
                    <div class="space-y-4">
                        @foreach ($recipe->steps as $step)
                            <div class="p-4 rounded-2xl bg-slate-50 border border-slate-200/70 relative">
                                <div class="flex items-center justify-between mb-1.5">
                                    <span class="text-xs font-black uppercase text-emerald-700 tracking-wider">
                                        Step {{ $step->step_number }}
                                    </span>
                                    <div class="flex items-center space-x-2 text-[11px] text-slate-500 font-semibold">
                                        @if ($step->duration_minutes)
                                            <span>⏱️ {{ $step->duration_minutes }}m</span>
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
                    <p class="text-xs text-slate-400 italic">No formal steps recorded for this recipe yet.</p>
                @endif
            </div>
        </div>

    </div>
</x-layout>
