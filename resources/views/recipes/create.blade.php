<x-layout title="ایجاد دستور پخت جدید">
    <div class="max-w-4xl mx-auto">
        <div class="mb-6 flex items-center justify-between">
            <div>
                <a href="{{ route('recipes.index') }}" class="text-xs font-bold text-slate-500 hover:text-emerald-600 flex items-center mb-1">
                    <i class="fa-solid fa-arrow-right text-xs ml-1"></i>
                    بازگشت به فهرست دستورها
                </a>
                <h1 class="text-2xl font-black text-slate-900 tracking-tight">ایجاد دستور پخت جدید</h1>
            </div>
        </div>

        <form action="{{ route('recipes.store') }}" method="POST" id="recipe_form" class="space-y-8">
            @csrf

            <!-- Section 1: Basic Recipe Details -->
            <div class="bg-white rounded-3xl border border-slate-200/80 shadow-xs p-6 sm:p-8 space-y-5">
                <h2 class="text-base font-bold text-slate-900 border-b border-slate-100 pb-3 flex items-center gap-2">
                    <span>۱. اطلاعات پایه دستور</span>
                    <span class="text-xs font-normal text-slate-400">عنوان، زمان‌بندی و تعداد پیش‌فرض نفرات</span>
                </h2>

                <div>
                    <label for="title" class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-2">
                        عنوان دستور پخت <span class="text-rose-500">*</span>
                    </label>
                    <input type="text" id="title" name="title" required value="{{ old('title') }}" 
                           placeholder="مثلاً: زرشک پلو با مرغ، قرمه سبزی، پاستا آلفردو"
                           class="w-full px-4 py-2.5 rounded-xl border border-slate-200 text-sm focus:outline-none focus:ring-2 focus:ring-emerald-500">
                </div>

                <div>
                    <label for="description" class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-2">
                        توضیحات کوتاه
                    </label>
                    <textarea id="description" name="description" rows="2" 
                              placeholder="توضیح کوتاه درباره طعم، مناسبت یا ویژگی‌های این غذا..."
                              class="w-full px-4 py-2.5 rounded-xl border border-slate-200 text-sm focus:outline-none focus:ring-2 focus:ring-emerald-500">{{ old('description') }}</textarea>
                </div>

                <div class="grid grid-cols-2 sm:grid-cols-4 gap-4">
                    <div>
                        <label for="servings" class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-2">
                            تعداد نفرات پایه <span class="text-rose-500">*</span>
                        </label>
                        <input type="number" min="1" max="100" id="servings" name="servings" required value="{{ old('servings', 4) }}"
                               class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 text-sm focus:outline-none focus:ring-2 focus:ring-emerald-500">
                    </div>

                    <div>
                        <label for="preparation_time" class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-2">
                            زمان آماده‌سازی (دقیقه) <span class="text-rose-500">*</span>
                        </label>
                        <input type="number" min="0" id="preparation_time" name="preparation_time" required value="{{ old('preparation_time', 15) }}"
                               class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 text-sm focus:outline-none focus:ring-2 focus:ring-emerald-500">
                    </div>

                    <div>
                        <label for="cooking_time" class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-2">
                            زمان پخت (دقیقه) <span class="text-rose-500">*</span>
                        </label>
                        <input type="number" min="0" id="cooking_time" name="cooking_time" required value="{{ old('cooking_time', 45) }}"
                               class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 text-sm focus:outline-none focus:ring-2 focus:ring-emerald-500">
                    </div>

                    <div>
                        <label for="difficulty" class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-2">
                            درجه سختی <span class="text-rose-500">*</span>
                        </label>
                        <select id="difficulty" name="difficulty" required 
                                class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 text-sm focus:outline-none focus:ring-2 focus:ring-emerald-500 bg-white">
                            <option value="easy" {{ old('difficulty') === 'easy' ? 'selected' : '' }}>آسان</option>
                            <option value="medium" {{ old('difficulty', 'medium') === 'medium' ? 'selected' : '' }}>متوسط</option>
                            <option value="hard" {{ old('difficulty') === 'hard' ? 'selected' : '' }}>دشوار / حرفه‌ای</option>
                        </select>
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
            @endphp

            <recipe-builder
                :available-foods='@json($foodsData)'
                :all-units='@json($unitsData)'
            ></recipe-builder>

            <!-- Submit -->
            <div class="flex items-center justify-end space-x-3 space-x-reverse">
                <x-button variant="secondary" size="lg" href="{{ route('recipes.index') }}">انصراف</x-button>
                <x-button type="submit" variant="primary" size="lg">ذخیره دستور پخت</x-button>
            </div>

        </form>
    </div>
</x-layout>
