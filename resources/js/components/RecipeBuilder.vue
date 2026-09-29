<script setup>
import { ref, reactive, computed } from 'vue';

const props = defineProps({
  availableFoods: {
    type: [Array, String],
    default: () => [],
  },
  allUnits: {
    type: [Array, String],
    default: () => [],
  },
  initialIngredients: {
    type: [Array, String],
    default: () => [],
  },
  initialSteps: {
    type: [Array, String],
    default: () => [],
  },
});

const parseProp = (val) => {
  if (typeof val === 'string') {
    try {
      return JSON.parse(val);
    } catch {
      return [];
    }
  }
  return Array.isArray(val) ? val : [];
};

const foods = computed(() => parseProp(props.availableFoods));
const units = computed(() => parseProp(props.allUnits));

// Ingredients State
const ingredients = ref([]);
const rawInitialIngs = parseProp(props.initialIngredients);

if (rawInitialIngs.length > 0) {
  ingredients.value = rawInitialIngs.map((ing) => ({
    food_item_id: String(ing.food_item_id || ''),
    quantity: ing.quantity || 1,
    unit_id: String(ing.unit_id || ''),
    notes: ing.notes || '',
    is_optional: Boolean(ing.is_optional),
  }));
} else {
  // 3 initial empty rows
  ingredients.value = [
    { food_item_id: '', quantity: 1, unit_id: '', notes: '', is_optional: false },
    { food_item_id: '', quantity: 1, unit_id: '', notes: '', is_optional: false },
    { food_item_id: '', quantity: 1, unit_id: '', notes: '', is_optional: false },
  ];
}

// Steps State
const steps = ref([]);
const rawInitialSteps = parseProp(props.initialSteps);

if (rawInitialSteps.length > 0) {
  steps.value = rawInitialSteps.map((s) => ({
    instruction: typeof s === 'string' ? s : (s.instruction || ''),
  }));
} else {
  steps.value = [
    { instruction: '' },
    { instruction: '' },
  ];
}

const getUnitsForFood = (foodId) => {
  if (!foodId) return units.value;
  const food = foods.value.find((f) => String(f.id) === String(foodId));
  if (food && food.allowed_units && food.allowed_units.length > 0) {
    return food.allowed_units;
  }
  return units.value;
};

const onFoodChange = (ing) => {
  const food = foods.value.find((f) => String(f.id) === String(ing.food_item_id));
  if (food) {
    ing.unit_id = String(food.default_unit_id || (food.allowed_units?.[0]?.id ?? ''));
  }
};

const addIngredient = () => {
  ingredients.value.push({
    food_item_id: '',
    quantity: 1,
    unit_id: '',
    notes: '',
    is_optional: false,
  });
};

const removeIngredient = (idx) => {
  if (ingredients.value.length > 1) {
    ingredients.value.splice(idx, 1);
  }
};

const addStep = () => {
  steps.value.push({ instruction: '' });
};

const removeStep = (idx) => {
  if (steps.value.length > 1) {
    steps.value.splice(idx, 1);
  }
};
</script>

<template>
  <div class="space-y-8" dir="rtl">
    <!-- Section: Ingredients -->
    <div class="bg-white rounded-3xl border border-slate-200/80 shadow-xs p-6 sm:p-8 space-y-4">
      <div class="flex items-center justify-between border-b border-slate-100 pb-3">
        <div>
          <h2 class="text-base font-bold text-slate-900">۲. مواد اولیه</h2>
          <p class="text-xs text-slate-400">اقلام مورد نیاز و مقدار لازم برای هر وعده را مشخص کنید.</p>
        </div>
        <button
          type="button"
          class="px-3 py-1.5 rounded-xl bg-emerald-50 text-emerald-700 border border-emerald-200 text-xs font-bold hover:bg-emerald-100 transition-colors flex items-center cursor-pointer active:scale-95"
          @click="addIngredient"
        >
          <i class="fa-solid fa-plus ml-1"></i>
          افزودن ماده اولیه
        </button>
      </div>

      <div class="space-y-3">
        <div
          v-for="(ing, idx) in ingredients"
          :key="idx"
          class="p-4 rounded-2xl bg-slate-50 border border-slate-200/80 flex flex-col md:flex-row items-start md:items-center gap-3"
        >
          <!-- Food Item Selection -->
          <div class="flex-1 w-full md:w-auto">
            <select
              :name="`ingredients[${idx}][food_item_id]`"
              v-model="ing.food_item_id"
              required
              class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 text-xs focus:ring-2 focus:ring-emerald-500 bg-white"
              @change="onFoodChange(ing)"
            >
              <option value="" disabled>انتخاب ماده غذایی...</option>
              <option
                v-for="food in foods"
                :key="food.id"
                :value="String(food.id)"
              >
                {{ food.name }} ({{ food.category || 'مواد غذایی' }})
              </option>
            </select>
          </div>

          <!-- Quantity -->
          <div class="w-full md:w-28 flex items-center">
            <input
              :name="`ingredients[${idx}][quantity]`"
              v-model.number="ing.quantity"
              type="number"
              step="any"
              min="0.0001"
              required
              placeholder="مقدار"
              class="w-full px-3 py-2.5 rounded-xl border border-slate-200 text-xs focus:ring-2 focus:ring-emerald-500 bg-white"
            />
          </div>

          <!-- Unit Selection -->
          <div class="w-full md:w-44">
            <select
              :name="`ingredients[${idx}][unit_id]`"
              v-model="ing.unit_id"
              required
              class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 text-xs focus:ring-2 focus:ring-emerald-500 bg-white"
            >
              <option value="" disabled>انتخاب واحد...</option>
              <option
                v-for="u in getUnitsForFood(ing.food_item_id)"
                :key="u.id"
                :value="String(u.id)"
              >
                {{ u.name || u.symbol }} ({{ u.symbol }})
              </option>
            </select>
          </div>

          <!-- Notes -->
          <div class="flex-1 w-full md:w-auto">
            <input
              :name="`ingredients[${idx}][notes]`"
              v-model="ing.notes"
              type="text"
              placeholder="توضیحات (مثلاً نگینی خرد شده)"
              class="w-full px-3 py-2.5 rounded-xl border border-slate-200 text-xs focus:ring-2 focus:ring-emerald-500 bg-white"
            />
          </div>

          <!-- Optional and Delete Controls -->
          <div class="flex items-center space-x-2 space-x-reverse shrink-0">
            <label class="flex items-center space-x-1.5 space-x-reverse text-xs text-slate-600 cursor-pointer">
              <input
                :name="`ingredients[${idx}][is_optional]`"
                v-model="ing.is_optional"
                type="checkbox"
                value="1"
                class="rounded border-slate-300 text-emerald-600 focus:ring-emerald-500"
              />
              <span class="text-[11px] font-semibold">اختیاری</span>
            </label>

            <button
              type="button"
              class="p-1.5 text-slate-400 hover:text-rose-600 rounded-lg hover:bg-rose-50 transition-colors cursor-pointer"
              title="حذف این ردیف"
              @click="removeIngredient(idx)"
            >
              <i class="fa-solid fa-trash-can"></i>
            </button>
          </div>
        </div>
      </div>
    </div>

    <!-- Section: Cooking Steps -->
    <div class="bg-white rounded-3xl border border-slate-200/80 shadow-xs p-6 sm:p-8 space-y-4">
      <div class="flex items-center justify-between border-b border-slate-100 pb-3">
        <div>
          <h2 class="text-base font-bold text-slate-900">۳. مراحل آماده‌سازی و طبخ</h2>
          <p class="text-xs text-slate-400">مراحل پخت را به ترتیب و شفاف شرح دهید.</p>
        </div>
        <button
          type="button"
          class="px-3 py-1.5 rounded-xl bg-emerald-50 text-emerald-700 border border-emerald-200 text-xs font-bold hover:bg-emerald-100 transition-colors flex items-center cursor-pointer active:scale-95"
          @click="addStep"
        >
          <i class="fa-solid fa-plus ml-1"></i>
          افزودن مرحله
        </button>
      </div>

      <div class="space-y-3">
        <div
          v-for="(st, idx) in steps"
          :key="idx"
          class="p-4 rounded-2xl bg-slate-50 border border-slate-200/80 flex items-start gap-3"
        >
          <span class="w-20 text-xs font-bold text-emerald-700 mt-2.5 shrink-0">
            مرحله {{ idx + 1 }}
          </span>

          <div class="flex-1">
            <textarea
              :name="`steps[${idx}][instruction]`"
              v-model="st.instruction"
              rows="2"
              required
              :placeholder="`شرح کار مرحله ${idx + 1}...`"
              class="w-full px-3.5 py-2 rounded-xl border border-slate-200 text-xs focus:ring-2 focus:ring-emerald-500 bg-white"
            ></textarea>
          </div>

          <button
            type="button"
            class="p-1.5 text-slate-400 hover:text-rose-600 rounded-lg hover:bg-rose-50 transition-colors mt-2 cursor-pointer"
            title="حذف این مرحله"
            @click="removeStep(idx)"
          >
            <i class="fa-solid fa-trash-can"></i>
          </button>
        </div>
      </div>
    </div>
  </div>
</template>
