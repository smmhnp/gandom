<x-layout title="Meal History">
    <div class="mb-6 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h1 class="text-2xl sm:text-3xl font-black text-slate-900 tracking-tight flex items-center gap-2">
                <span>Meal History & Log</span>
                <span class="text-xl">🍲</span>
            </h1>
            <p class="text-sm text-slate-500 mt-1">Track what you've cooked, when, and the exact ingredients consumed.</p>
        </div>
        <div>
            <x-button variant="primary" size="md" href="{{ route('meals.suggestions') }}">
                Plan Next Meal
            </x-button>
        </div>
    </div>

    <!-- Filter Bar -->
    <div class="bg-white p-4 rounded-2xl border border-slate-200/80 shadow-xs mb-6">
        <form method="GET" action="{{ route('meals.history') }}" class="flex flex-col sm:flex-row sm:items-center gap-3">
            <div class="w-full sm:w-48">
                <select name="meal_type" onchange="this.form.submit()" class="w-full px-3 py-2 rounded-xl border border-slate-200 text-sm focus:ring-2 focus:ring-emerald-500 bg-white">
                    <option value="">All Meal Types</option>
                    <option value="breakfast" {{ request('meal_type') === 'breakfast' ? 'selected' : '' }}>🍳 Breakfast</option>
                    <option value="lunch" {{ request('meal_type') === 'lunch' ? 'selected' : '' }}>🥗 Lunch</option>
                    <option value="dinner" {{ request('meal_type') === 'dinner' ? 'selected' : '' }}>🍲 Dinner</option>
                    <option value="snack" {{ request('meal_type') === 'snack' ? 'selected' : '' }}>🍎 Snack</option>
                </select>
            </div>

            <div class="w-full sm:w-48">
                <input type="date" name="from" value="{{ request('from') }}" placeholder="From date" onchange="this.form.submit()"
                       class="w-full px-3 py-2 rounded-xl border border-slate-200 text-sm focus:ring-2 focus:ring-emerald-500">
            </div>

            <div class="w-full sm:w-48">
                <input type="date" name="to" value="{{ request('to') }}" placeholder="To date" onchange="this.form.submit()"
                       class="w-full px-3 py-2 rounded-xl border border-slate-200 text-sm focus:ring-2 focus:ring-emerald-500">
            </div>

            @if (request()->hasAny(['meal_type', 'from', 'to']))
                <a href="{{ route('meals.history') }}" class="text-xs font-bold text-slate-500 hover:text-slate-800">Clear</a>
            @endif
        </form>
    </div>

    <!-- Meals Timeline List -->
    @if ($meals->count() > 0)
        <div class="space-y-4">
            @foreach ($meals as $meal)
                <div class="bg-white rounded-3xl border border-slate-200/80 shadow-xs p-6 hover:border-slate-300 transition-all">
                    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 pb-4 border-b border-slate-100">
                        <div class="flex items-center space-x-3.5">
                            <div class="w-12 h-12 rounded-2xl bg-emerald-50 text-emerald-700 flex items-center justify-center text-xl font-bold border border-emerald-100">
                                🍽️
                            </div>
                            <div>
                                <div class="flex items-center gap-2">
                                    <h3 class="text-base font-bold text-slate-900">
                                        @if ($meal->recipe)
                                            <a href="{{ route('recipes.show', $meal->recipe) }}" class="hover:text-emerald-600 transition-colors">
                                                {{ $meal->recipe->title }}
                                            </a>
                                        @else
                                            <span>{{ $meal->recipe_name_snapshot ?? 'Custom Meal' }}</span>
                                        @endif
                                    </h3>
                                    <x-badge variant="neutral" size="sm" class="capitalize">
                                        {{ $meal->meal_type }}
                                    </x-badge>
                                </div>
                                <div class="text-xs text-slate-500 mt-0.5 flex items-center gap-2">
                                    <span>{{ $meal->servings }} servings</span>
                                    <span>•</span>
                                    <span>{{ \Carbon\Carbon::parse($meal->eaten_at)->format('l, M d, Y - H:i') }}</span>
                                    <span>({{ \Carbon\Carbon::parse($meal->eaten_at)->diffForHumans() }})</span>
                                </div>
                            </div>
                        </div>

                        @if ($meal->recipe)
                            <div>
                                <x-button variant="secondary" size="sm" href="{{ route('meals.confirm', $meal->recipe) }}">
                                    Cook Again
                                </x-button>
                            </div>
                        @endif
                    </div>

                    @if ($meal->notes)
                        <div class="mt-3 text-xs text-slate-600 italic bg-slate-50 p-2.5 rounded-xl border border-slate-100">
                            "{{ $meal->notes }}"
                        </div>
                    @endif

                    <!-- Consumed Ingredients Breakdown -->
                    @if ($meal->items->count() > 0)
                        <div class="mt-4">
                            <h4 class="text-xs font-bold text-slate-400 uppercase tracking-wider mb-2">Ingredients Consumed:</h4>
                            <div class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 gap-2">
                                @foreach ($meal->items as $item)
                                    <div class="p-2 rounded-xl bg-slate-50/80 border border-slate-100 text-xs flex items-center justify-between">
                                        <span class="font-medium text-slate-700 truncate mr-2">{{ $item->foodItem?->name }}</span>
                                        <span class="font-mono font-bold text-slate-900 shrink-0">
                                            {{ (float)$item->quantity_used }} {{ $item->unit?->symbol }}
                                        </span>
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    @endif
                </div>
            @endforeach

            <div class="pt-4">
                {{ $meals->links() }}
            </div>
        </div>
    @else
        <x-empty-state 
            title="No meal history found" 
            description="When you cook and confirm meals, they will appear here with full consumption details." 
            icon="recipe">
            <x-slot:action>
                <x-button variant="primary" size="md" href="{{ route('meals.suggestions') }}">
                    Cook Your First Meal
                </x-button>
            </x-slot:action>
        </x-empty-state>
    @endif
</x-layout>
