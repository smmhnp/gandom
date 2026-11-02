<x-layout title="ویرایش {{ $recipe->title }}">
    <div class="max-w-4xl mx-auto">
        <div class="mb-6 flex items-center justify-between">
            <div>
                <a href="{{ route('recipes.show', $recipe) }}" class="text-xs font-bold text-slate-500 hover:text-emerald-600 flex items-center mb-1">
                    <i class="fa-solid fa-arrow-right text-xs ml-1"></i>
                    بازگشت به جزئیات دستور
                </a>
                <h1 class="text-2xl font-black text-slate-900 tracking-tight">ویرایش دستور پخت: {{ $recipe->title }}</h1>
            </div>
        </div>

        <form action="{{ route('recipes.update', $recipe) }}" method="POST" id="recipe_form" class="space-y-8">
            @csrf
            @method('PUT')

            <!-- Section 1: Basic Recipe Details -->
            <div class="bg-white rounded-3xl border border-slate-200/80 shadow-xs p-6 sm:p-8 space-y-5">
                <h2 class="text-base font-bold text-slate-900 border-b border-slate-100 pb-3 flex items-center gap-2">
                    <span>۱. اطلاعات پایه دستور پخت</span>
                </h2>

                <div>
                    <label for="title" class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-2">
                        عنوان دستور پخت <span class="text-rose-500">*</span>
                    </label>
                    <input type="text" id="title" name="title" required value="{{ old('title', $recipe->title) }}" 
                           class="w-full px-4 py-2.5 rounded-xl border border-slate-200 text-sm focus:outline-none focus:ring-2 focus:ring-emerald-500">
                </div>

                <div>
                    <label for="description" class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-2">
                        توضیحات کوتاه
                    </label>
                    <textarea id="description" name="description" rows="2" 
                              class="w-full px-4 py-2.5 rounded-xl border border-slate-200 text-sm focus:outline-none focus:ring-2 focus:ring-emerald-500">{{ old('description', $recipe->description) }}</textarea>
                </div>

                <div class="grid grid-cols-2 sm:grid-cols-4 gap-4">
                    <div>
                        <label for="servings" class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-2">
                            تعداد نفرات پایه <span class="text-rose-500">*</span>
                        </label>
                        <input type="number" min="1" max="100" id="servings" name="servings" required value="{{ old('servings', $recipe->servings) }}"
                               class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 text-sm focus:outline-none focus:ring-2 focus:ring-emerald-500">
                    </div>

                    <div>
                        <label for="preparation_time" class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-2">
                            زمان آماده‌سازی (دقیقه) <span class="text-rose-500">*</span>
                        </label>
                        <input type="number" min="0" id="preparation_time" name="preparation_time" required value="{{ old('preparation_time', $recipe->preparation_time) }}"
                               class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 text-sm focus:outline-none focus:ring-2 focus:ring-emerald-500">
                    </div>

                    <div>
                        <label for="cooking_time" class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-2">
                            زمان پخت (دقیقه) <span class="text-rose-500">*</span>
                        </label>
                        <input type="number" min="0" id="cooking_time" name="cooking_time" required value="{{ old('cooking_time', $recipe->cooking_time) }}"
                               class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 text-sm focus:outline-none focus:ring-2 focus:ring-emerald-500">
                    </div>

                    <div>
                        <label for="difficulty" class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-2">
                            درجه سختی <span class="text-rose-500">*</span>
                        </label>
                        <x-select name="difficulty" :value="old('difficulty', $recipe->difficulty)" :options="[
                            'easy' => 'ساده',
                            'medium' => 'متوسط',
                            'hard' => 'سخت',
                        ]" placeholder="انتخاب درجه سختی..." />
                    </div>
                </div>
            </div>

            <!-- Dynamic Ingredients and Steps powered by Vue 3 Composition API -->
            @php
                $foodsData = $foodItems->map(function ($f) {
                    return [
                        'id' => $f->id,
                        'name' => $f->name,
                        'category' => $f->category ? ($f->category->persian_name ?? $f->category->name) : '',
                        'default_unit_id' => $f->default_unit_id,
                        'allowed_units' => $f->allowedUnits->map(function ($u) {
                            return ['id' => $u->id, 'symbol' => $u->symbol, 'name' => $u->persian_name ?? $u->name];
                        })->values()->all(),
                    ];
                })->values()->all();

                $unitsData = $units->map(function ($u) {
                    return ['id' => $u->id, 'symbol' => $u->symbol, 'name' => $u->persian_name ?? $u->name];
                })->values()->all();

                $initialIngredients = $recipe->ingredients->map(function ($i) {
                    return [
                        'food_item_id' => $i->food_item_id,
                        'quantity' => (float)$i->quantity,
                        'unit_id' => $i->unit_id,
                        'notes' => $i->notes,
                        'is_optional' => (bool)$i->is_optional,
                    ];
                })->values()->all();

                $initialSteps = $recipe->steps->map(function ($s) {
                    return [
                        'instruction' => $s->instruction ?? $s->description ?? '',
                    ];
                })->values()->all();
            @endphp

            <recipe-builder
                :available-foods='@json($foodsData)'
                :all-units='@json($unitsData)'
                :initial-ingredients='@json($initialIngredients)'
                :initial-steps='@json($initialSteps)'
            ></recipe-builder>

            <!-- Submit -->
            <div class="flex items-center justify-end space-x-3 space-x-reverse">
                <x-button variant="secondary" size="lg" href="{{ route('recipes.show', $recipe) }}">انصراف</x-button>
                <x-button type="submit" variant="primary" size="lg">ذخیره تغییرات</x-button>
            </div>

        </form>
    </div>
</x-layout>
