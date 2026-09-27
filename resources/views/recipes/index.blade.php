<x-layout title="Recipes">
    <!-- Header -->
    <div class="mb-6 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h1 class="text-2xl sm:text-3xl font-black text-slate-900 tracking-tight flex items-center gap-2">
                <span>Cookbook Recipes</span>
                <span class="text-xl">📖</span>
            </h1>
            <p class="text-sm text-slate-500 mt-1">Browse, scale, and manage recipes with real-time pantry availability.</p>
        </div>
        <div class="flex items-center gap-2.5">
            <x-button variant="primary" size="md" href="{{ route('recipes.create') }}">
                <svg class="w-4 h-4 mr-1.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" />
                </svg>
                Create Recipe
            </x-button>
        </div>
    </div>

    <!-- Filters & Search Toolbar (Requirement 43) -->
    <div class="bg-white p-4 rounded-2xl border border-slate-200/80 shadow-xs mb-6">
        <form method="GET" action="{{ route('recipes.index') }}" class="flex flex-col md:flex-row md:items-center gap-3">
            <div class="relative flex-1">
                <div class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none text-slate-400">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                    </svg>
                </div>
                <input type="text" name="search" value="{{ $filters['search'] ?? '' }}" placeholder="Search recipes by title or description..."
                       class="w-full pl-10 pr-4 py-2 rounded-xl border border-slate-200 text-sm focus:outline-none focus:ring-2 focus:ring-emerald-500">
            </div>

            <!-- Difficulty -->
            <div class="w-full md:w-40">
                <select name="difficulty" onchange="this.form.submit()" class="w-full px-3 py-2 rounded-xl border border-slate-200 text-sm focus:outline-none focus:ring-2 focus:ring-emerald-500">
                    <option value="">All Difficulties</option>
                    <option value="easy" {{ ($filters['difficulty'] ?? '') === 'easy' ? 'selected' : '' }}>Easy</option>
                    <option value="medium" {{ ($filters['difficulty'] ?? '') === 'medium' ? 'selected' : '' }}>Medium</option>
                    <option value="hard" {{ ($filters['difficulty'] ?? '') === 'hard' ? 'selected' : '' }}>Hard</option>
                </select>
            </div>

            <!-- Max Time -->
            <div class="w-full md:w-44">
                <select name="max_time" onchange="this.form.submit()" class="w-full px-3 py-2 rounded-xl border border-slate-200 text-sm focus:outline-none focus:ring-2 focus:ring-emerald-500">
                    <option value="">Any Cook Time</option>
                    <option value="20" {{ ($filters['max_time'] ?? '') == '20' ? 'selected' : '' }}>Under 20 mins</option>
                    <option value="40" {{ ($filters['max_time'] ?? '') == '40' ? 'selected' : '' }}>Under 40 mins</option>
                    <option value="60" {{ ($filters['max_time'] ?? '') == '60' ? 'selected' : '' }}>Under 1 hour</option>
                </select>
            </div>

            <!-- Availability Status Filter -->
            <div class="w-full md:w-48">
                <select name="availability" onchange="this.form.submit()" class="w-full px-3 py-2 rounded-xl border border-slate-200 text-sm focus:outline-none focus:ring-2 focus:ring-emerald-500">
                    <option value="">All Availability</option>
                    <option value="can_cook" {{ ($filters['availability'] ?? '') === 'can_cook' ? 'selected' : '' }}>✓ Can Cook Now (100%)</option>
                    <option value="almost_available" {{ ($filters['availability'] ?? '') === 'almost_available' ? 'selected' : '' }}>⚡ Almost Available</option>
                </select>
            </div>

            <x-button type="submit" variant="secondary" size="md">Filter</x-button>
        </form>
    </div>

    <!-- Recipe Cards Grid -->
    @if ($recipes->count() > 0)
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
            @foreach ($recipes as $item)
                @php
                    $recipe = $item['recipe'];
                    $avail = $item['availability'];
                @endphp
                <div class="bg-white rounded-2xl border border-slate-200/90 shadow-xs hover:shadow-md hover:border-slate-300 transition-all flex flex-col justify-between overflow-hidden group">
                    <div class="p-6">
                        <!-- Top status badges -->
                        <div class="flex items-center justify-between gap-2 mb-3">
                            @if ($avail->isAvailable)
                                <x-badge variant="success" size="sm">
                                    ✓ Can Cook Now (100%)
                                </x-badge>
                            @elseif ($avail->status === 'almost_available')
                                <x-badge variant="warning" size="sm">
                                    {{ $avail->score }}% • Missing {{ $avail->missingCount }}
                                </x-badge>
                            @else
                                <x-badge variant="neutral" size="sm">
                                    Missing {{ $avail->missingCount }} items
                                </x-badge>
                            @endif

                            <span class="text-xs font-semibold capitalize text-slate-500 px-2 py-0.5 rounded bg-slate-100">
                                {{ $recipe->difficulty }}
                            </span>
                        </div>

                        <h2 class="text-lg font-bold text-slate-900 group-hover:text-emerald-700 transition-colors">
                            <a href="{{ route('recipes.show', $recipe) }}">{{ $recipe->title }}</a>
                        </h2>

                        <p class="text-xs text-slate-500 mt-2 line-clamp-2">{{ $recipe->description }}</p>

                        <!-- Meta Info -->
                        <div class="mt-4 pt-4 border-t border-slate-100 flex items-center justify-between text-xs text-slate-500">
                            <span>⏱️ {{ $recipe->total_time_minutes }}m (Prep: {{ $recipe->preparation_time }}m)</span>
                            <span>👥 {{ $recipe->servings }} servings</span>
                            <span>🥗 {{ $recipe->ingredients->count() }} ingr</span>
                        </div>
                    </div>

                    <!-- Footer with Actions -->
                    <div class="px-6 py-3.5 bg-slate-50/70 border-t border-slate-100 flex items-center justify-between">
                        <a href="{{ route('recipes.show', $recipe) }}" class="text-xs font-bold text-slate-600 hover:text-slate-900">
                            View Details →
                        </a>
                        
                        <div class="flex items-center space-x-2">
                            @if ($avail->isAvailable)
                                <x-button variant="primary" size="sm" href="{{ route('meals.confirm', $recipe) }}">
                                    Cook
                                </x-button>
                            @else
                                <x-button variant="secondary" size="sm" href="{{ route('recipes.show', $recipe) }}">
                                    Check Missing
                                </x-button>
                            @endif
                        </div>
                    </div>
                </div>
            @endforeach
        </div>
    @else
        <x-empty-state 
            title="No recipes found" 
            description="Create your first delicious recipe and let Smart Kitchen check your pantry for it." 
            icon="recipe">
            <x-slot:action>
                <x-button variant="primary" size="md" href="{{ route('recipes.create') }}">
                    Create First Recipe
                </x-button>
            </x-slot:action>
        </x-empty-state>
    @endif
</x-layout>
