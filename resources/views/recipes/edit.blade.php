<x-layout title="ویرایش {{ $recipe->title }}">
    <div class="max-w-4xl mx-auto">
        <div class="mb-6 flex items-center justify-between">
            <div>
                <a href="{{ route('recipes.show', $recipe) }}" class="text-xs font-bold text-slate-500 hover:text-emerald-600 flex items-center mb-1">
                    <svg class="w-4 h-4 ml-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7" />
                    </svg>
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
                        <select id="difficulty" name="difficulty" required 
                                class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 text-sm focus:outline-none focus:ring-2 focus:ring-emerald-500 bg-white">
                            <option value="easy" {{ old('difficulty', $recipe->difficulty) === 'easy' ? 'selected' : '' }}>ساده</option>
                            <option value="medium" {{ old('difficulty', $recipe->difficulty) === 'medium' ? 'selected' : '' }}>متوسط</option>
                            <option value="hard" {{ old('difficulty', $recipe->difficulty) === 'hard' ? 'selected' : '' }}>سخت</option>
                        </select>
                    </div>
                </div>
            </div>

            <!-- Section 2: Recipe Ingredients -->
            <div class="bg-white rounded-3xl border border-slate-200/80 shadow-xs p-6 sm:p-8 space-y-4">
                <div class="flex items-center justify-between border-b border-slate-100 pb-3">
                    <div>
                        <h2 class="text-base font-bold text-slate-900">۲. مواد اولیه</h2>
                        <p class="text-xs text-slate-400">ویرایش یا افزودن مواد غذایی و مقادیر مورد نیاز.</p>
                    </div>
                    <button type="button" id="add_ingredient_btn" 
                            class="px-3 py-1.5 rounded-xl bg-emerald-50 text-emerald-700 border border-emerald-200 text-xs font-bold hover:bg-emerald-100 transition-colors flex items-center">
                        <svg class="w-4 h-4 ml-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" />
                        </svg>
                        افزودن ماده اولیه
                    </button>
                </div>

                <div id="ingredients_container" class="space-y-3">
                    <!-- Dynamic ingredient rows -->
                </div>
            </div>

            <!-- Section 3: Cooking Steps -->
            <div class="bg-white rounded-3xl border border-slate-200/80 shadow-xs p-6 sm:p-8 space-y-4">
                <div class="flex items-center justify-between border-b border-slate-100 pb-3">
                    <div>
                        <h2 class="text-base font-bold text-slate-900">۳. مراحل آماده‌سازی و طبخ</h2>
                        <p class="text-xs text-slate-400">دستورالعمل‌ها و زمان‌بندی مراحل پخت غذا.</p>
                    </div>
                    <button type="button" id="add_step_btn" 
                            class="px-3 py-1.5 rounded-xl bg-slate-100 text-slate-700 border border-slate-200 text-xs font-bold hover:bg-slate-200 transition-colors flex items-center">
                        <svg class="w-4 h-4 ml-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" />
                        </svg>
                        افزودن مرحله
                    </button>
                </div>

                <div id="steps_container" class="space-y-3">
                    <!-- Dynamic step rows -->
                </div>
            </div>

            <!-- Submit -->
            <div class="flex items-center justify-end space-x-3 space-x-reverse">
                <x-button variant="secondary" size="lg" href="{{ route('recipes.show', $recipe) }}">انصراف</x-button>
                <x-button type="submit" variant="primary" size="lg">ذخیره تغییرات</x-button>
            </div>

        </form>
    </div>

    <!-- Hidden Raw Data & JS Templates for Dynamic Form Fields -->
    <x-slot:scripts>
        <script>
            const availableFoods = {!! json_encode($foodItems->map(function ($f) {
                return [
                    'id' => $f->id,
                    'name' => $f->name,
                    'category' => $f->category ? ($f->category->persian_name ?? $f->category->name) : '',
                    'default_unit_id' => $f->default_unit_id,
                    'allowed_units' => $f->allowedUnits->map(function ($u) {
                        return ['id' => $u->id, 'symbol' => $u->symbol, 'name' => $u->persian_name ?? $u->name];
                    })->values()->all(),
                ];
            })->values()->all()) !!};

            const initialIngredients = {!! json_encode($recipe->ingredients->map(function ($i) {
                return [
                    'food_item_id' => $i->food_item_id,
                    'quantity' => (float)$i->quantity,
                    'unit_id' => $i->unit_id,
                    'notes' => $i->notes,
                    'is_optional' => (bool)$i->is_optional,
                ];
            })->values()->all()) !!};

            const initialSteps = {!! json_encode($recipe->steps->map(function ($s) {
                return [
                    'title' => $s->title,
                    'duration_minutes' => $s->duration_minutes,
                    'temperature' => $s->temperature,
                    'description' => $s->description,
                ];
            })->values()->all()) !!};

            let ingredientCounter = 0;
            let stepCounter = 0;

            function addIngredientRow(initial = {}) {
                const container = document.getElementById('ingredients_container');
                const index = ingredientCounter++;

                const row = document.createElement('div');
                row.className = 'ingredient-row p-4 rounded-2xl bg-slate-50 border border-slate-200/80 flex flex-col md:flex-row items-start md:items-center gap-3';
                row.dataset.index = index;

                let foodOptions = '<option value="">-- انتخاب ماده غذایی --</option>';
                availableFoods.forEach(f => {
                    const sel = (initial.food_item_id == f.id) ? 'selected' : '';
                    foodOptions += `<option value="${f.id}" ${sel}>${f.name} (${f.category})</option>`;
                });

                row.innerHTML = `
                    <div class="flex-1 w-full md:w-auto">
                        <select name="ingredients[${index}][food_item_id]" required class="food-select w-full px-3 py-2 rounded-xl border border-slate-200 text-xs focus:ring-2 focus:ring-emerald-500 bg-white">
                            ${foodOptions}
                        </select>
                    </div>

                    <div class="w-full md:w-28 flex items-center">
                        <input type="number" step="any" min="0.0001" name="ingredients[${index}][quantity]" required 
                               value="${initial.quantity || ''}" placeholder="مقدار" 
                               class="w-full px-3 py-2 rounded-xl border border-slate-200 text-xs focus:ring-2 focus:ring-emerald-500 bg-white">
                    </div>

                    <div class="w-full md:w-36">
                        <select name="ingredients[${index}][unit_id]" required class="unit-select w-full px-3 py-2 rounded-xl border border-slate-200 text-xs focus:ring-2 focus:ring-emerald-500 bg-white">
                            <option value="">واحد</option>
                        </select>
                    </div>

                    <div class="flex-1 w-full md:w-auto">
                        <input type="text" name="ingredients[${index}][notes]" value="${initial.notes || ''}" placeholder="توضیحات (مثلاً نگینی خرد شده)"
                               class="w-full px-3 py-2 rounded-xl border border-slate-200 text-xs focus:ring-2 focus:ring-emerald-500 bg-white">
                    </div>

                    <div class="flex items-center space-x-2 space-x-reverse shrink-0">
                        <label class="flex items-center space-x-1.5 space-x-reverse text-xs text-slate-600 cursor-pointer">
                            <input type="checkbox" name="ingredients[${index}][is_optional]" value="1" ${initial.is_optional ? 'checked' : ''} class="rounded border-slate-300 text-emerald-600 focus:ring-emerald-500">
                            <span class="text-[11px] font-semibold">اختیاری</span>
                        </label>
                        <button type="button" class="remove-btn p-1.5 text-slate-400 hover:text-rose-600 rounded-lg hover:bg-rose-50" title="حذف">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
                            </svg>
                        </button>
                    </div>
                `;

                container.appendChild(row);

                const foodSelect = row.querySelector('.food-select');
                const unitSelect = row.querySelector('.unit-select');
                const removeBtn = row.querySelector('.remove-btn');

                function updateUnits() {
                    const foodId = foodSelect.value;
                    const food = availableFoods.find(f => f.id == foodId);
                    unitSelect.innerHTML = '<option value="">واحد</option>';
                    if (food) {
                        food.allowed_units.forEach(u => {
                            const opt = document.createElement('option');
                            opt.value = u.id;
                            opt.textContent = `${u.name} (${u.symbol})`;
                            if (initial.unit_id == u.id || (!initial.unit_id && u.id == food.default_unit_id)) {
                                opt.selected = true;
                            }
                            unitSelect.appendChild(opt);
                        });
                    }
                }

                foodSelect.addEventListener('change', updateUnits);
                if (initial.food_item_id) {
                    updateUnits();
                }

                removeBtn.addEventListener('click', () => row.remove());
            }

            function addStepRow(initial = {}) {
                const container = document.getElementById('steps_container');
                const index = stepCounter++;

                const row = document.createElement('div');
                row.className = 'step-row p-4 rounded-2xl bg-slate-50 border border-slate-200/80 space-y-3';
                row.dataset.index = index;

                row.innerHTML = `
                    <div class="flex items-center justify-between">
                        <span class="step-num text-xs font-black uppercase text-slate-500 tracking-wider">مرحله ${container.children.length + 1}</span>
                        <button type="button" class="remove-btn p-1 text-slate-400 hover:text-rose-600 rounded" title="حذف مرحله">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                            </svg>
                        </button>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                        <input type="text" name="steps[${index}][title]" value="${initial.title || ''}" placeholder="عنوان مرحله"
                               class="w-full px-3 py-2 rounded-xl border border-slate-200 text-xs focus:ring-2 focus:ring-emerald-500 bg-white">
                        
                        <input type="number" min="0" name="steps[${index}][duration_minutes]" value="${initial.duration_minutes || ''}" placeholder="مدت زمان (دقیقه)"
                               class="w-full px-3 py-2 rounded-xl border border-slate-200 text-xs focus:ring-2 focus:ring-emerald-500 bg-white">
                        
                        <input type="text" name="steps[${index}][temperature]" value="${initial.temperature || ''}" placeholder="دما یا حرارت"
                               class="w-full px-3 py-2 rounded-xl border border-slate-200 text-xs focus:ring-2 focus:ring-emerald-500 bg-white">
                    </div>

                    <textarea name="steps[${index}][description]" required rows="2" placeholder="توضیحات و دستورالعمل این مرحله..."
                              class="w-full px-3 py-2 rounded-xl border border-slate-200 text-xs focus:ring-2 focus:ring-emerald-500 bg-white">${initial.description || ''}</textarea>
                `;

                container.appendChild(row);

                row.querySelector('.remove-btn').addEventListener('click', () => {
                    row.remove();
                    renumberSteps();
                });
            }

            function renumberSteps() {
                const steps = document.querySelectorAll('.step-row');
                steps.forEach((st, idx) => {
                    st.querySelector('.step-num').textContent = `مرحله ${idx + 1}`;
                });
            }

            document.getElementById('add_ingredient_btn').addEventListener('click', () => addIngredientRow());
            document.getElementById('add_step_btn').addEventListener('click', () => addStepRow());

            if (initialIngredients.length > 0) {
                initialIngredients.forEach(ing => addIngredientRow(ing));
            } else {
                addIngredientRow();
            }

            if (initialSteps.length > 0) {
                initialSteps.forEach(st => addStepRow(st));
            } else {
                addStepRow();
            }
        </script>
    </x-slot:scripts>
</x-layout>
