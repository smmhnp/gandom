<script setup>
import { ref, computed, watch, onBeforeUnmount } from 'vue';

const props = defineProps({
  initialCanCook: {
    type: Array,
    default: () => [],
  },
  initialAlmostAvailable: {
    type: Array,
    default: () => [],
  },
  initialFilters: {
    type: Object,
    default: () => ({}),
  },
  historyUrl: {
    type: String,
    default: '/meal-history',
  },
  createInventoryUrl: {
    type: String,
    default: '/inventory/create',
  },
});

const canCook = ref([...props.initialCanCook]);
const almostAvailable = ref([...props.initialAlmostAvailable]);
const mealType = ref(props.initialFilters?.meal_type || '');
const maxTime = ref(props.initialFilters?.max_time || '');
const sort = ref(props.initialFilters?.sort || 'smart_score');
const isLoading = ref(false);
const activeRequest = ref(null);

const diffMap = {
  easy: 'ساده',
  medium: 'متوسط',
  hard: 'سخت',
};

const hasActiveFilters = computed(() => {
  return Boolean(mealType.value) || Boolean(maxTime.value) || sort.value !== 'smart_score';
});

// Dynamic AJAX fetch to /what-can-i-cook
const fetchSuggestions = async () => {
  if (activeRequest.value) {
    activeRequest.value.abort();
  }

  const controller = new AbortController();
  activeRequest.value = controller;
  isLoading.value = true;

  try {
    const params = new URLSearchParams();
    if (mealType.value) params.append('meal_type', mealType.value);
    if (maxTime.value) params.append('max_time', maxTime.value);
    if (sort.value) params.append('sort', sort.value);

    const queryString = params.toString();
    const url = `/what-can-i-cook${queryString ? '?' + queryString : ''}`;

    const res = await fetch(url, {
      signal: controller.signal,
      headers: {
        Accept: 'application/json',
        'X-Requested-With': 'XMLHttpRequest',
      },
    });

    if (!res.ok) throw new Error('Failed to fetch suggestions');
    const data = await res.json();
    canCook.value = data.canCook || [];
    almostAvailable.value = data.almostAvailable || [];

    // Dynamically update address bar without reloading
    window.history.replaceState(null, '', url);
  } catch (err) {
    if (err.name !== 'AbortError') {
      console.error('Error fetching dynamic meal suggestions:', err);
    }
  } finally {
    if (activeRequest.value === controller) {
      isLoading.value = false;
      activeRequest.value = null;
    }
  }
};

watch([mealType, maxTime, sort], () => {
  fetchSuggestions();
});

const clearFilters = () => {
  mealType.value = '';
  maxTime.value = '';
  sort.value = 'smart_score';
};

onBeforeUnmount(() => {
  if (activeRequest.value) activeRequest.value.abort();
});
</script>

<template>
  <div class="space-y-8" dir="rtl">
    <!-- Header -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
      <div>
        <h1 class="text-2xl sm:text-3xl font-black text-slate-900 tracking-tight flex items-center gap-2">
          <span>پیشنهادهای هوشمند غذا (چی بپزم؟)</span>
          <i class="fa-solid fa-wand-magic-sparkles text-emerald-600 text-xl"></i>
        </h1>
        <p class="text-sm text-slate-500 mt-1">
          اولویت‌بندی خودکار دستورهای پخت بر پایه موجودی لحظه‌ای انبار، مواد نزدیک به انقضا و تنوع غذایی.
        </p>
      </div>
      <div class="flex items-center gap-2">
        <a
          :href="historyUrl"
          class="inline-flex items-center justify-center gap-1.5 px-4 py-2 rounded-xl border border-slate-200 bg-white hover:bg-slate-50 text-slate-700 text-sm font-bold shadow-2xs transition-colors"
        >
          <i class="fa-solid fa-clock-rotate-left text-xs text-slate-500"></i>
          <span>تاریخچه پخت غذاها</span>
        </a>
      </div>
    </div>

    <!-- Filter Bar (Dynamic without reload) -->
    <div class="bg-white p-4 rounded-2xl border border-slate-200/80 shadow-xs flex flex-col sm:flex-row items-stretch sm:items-center gap-3">
      <!-- Meal Type -->
      <div class="w-full sm:w-52">
        <select
          v-model="mealType"
          class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 text-sm bg-white text-slate-800 font-medium focus:outline-none focus:ring-2 focus:ring-emerald-500 focus:border-emerald-500 cursor-pointer shadow-2xs"
        >
          <option value="">همه وعده‌ها</option>
          <option value="breakfast">صبحانه</option>
          <option value="lunch">ناهار</option>
          <option value="dinner">شام</option>
          <option value="snack">میان‌وعده</option>
        </select>
      </div>

      <!-- Max Cooking Time -->
      <div class="w-full sm:w-52">
        <select
          v-model="maxTime"
          class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 text-sm bg-white text-slate-800 font-medium focus:outline-none focus:ring-2 focus:ring-emerald-500 focus:border-emerald-500 cursor-pointer shadow-2xs"
        >
          <option value="">هر مدت زمان</option>
          <option value="20">فوری (تا ۲۰ دقیقه)</option>
          <option value="35">کمتر از ۳۵ دقیقه</option>
          <option value="50">کمتر از ۵۰ دقیقه</option>
        </select>
      </div>

      <!-- Sort -->
      <div class="w-full sm:w-64">
        <select
          v-model="sort"
          class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 text-sm bg-white text-slate-800 font-medium focus:outline-none focus:ring-2 focus:ring-emerald-500 focus:border-emerald-500 cursor-pointer shadow-2xs"
        >
          <option value="smart_score">امتیاز هوشمند (موجودی و تازگی)</option>
          <option value="time">سریع‌ترین زمان پخت</option>
          <option value="difficulty">ساده‌ترین ابتدا</option>
        </select>
      </div>

      <!-- Loading / Clear Actions -->
      <div class="flex items-center gap-3 mr-auto pt-2 sm:pt-0">
        <div v-if="isLoading" class="flex items-center gap-1.5 text-xs text-emerald-600 font-bold">
          <i class="fa-solid fa-circle-notch fa-spin text-sm"></i>
          <span>در حال بروزرسانی...</span>
        </div>

        <button
          v-if="hasActiveFilters"
          type="button"
          class="text-xs font-bold text-slate-500 hover:text-emerald-700 transition-colors"
          @click="clearFilters"
        >
          پاک‌سازی فیلترها
        </button>
      </div>
    </div>

    <!-- Suggestions Container -->
    <div :class="{ 'opacity-60 pointer-events-none': isLoading }" class="transition-opacity duration-200 space-y-12">
      <!-- Section 1: Ready to Cook (100% Available) -->
      <div>
        <div class="flex items-center justify-between mb-4">
          <div>
            <h2 class="text-xl font-black text-slate-900 tracking-tight flex items-center gap-2">
              <span class="w-3 h-3 rounded-full bg-emerald-500"></span>
              <span>آماده پخت در همین لحظه (موجودی ۱۰۰٪)</span>
              <span class="text-xs font-bold px-2.5 py-0.5 rounded-full bg-emerald-100 text-emerald-800">
                {{ canCook.length }} دستور
              </span>
            </h2>
            <p class="text-xs text-slate-500 mt-0.5">
              تمامی مواد اولیه مورد نیاز در انبار آشپزخانه شما موجود و آماده پخت است.
            </p>
          </div>
        </div>

        <div v-if="canCook.length > 0" class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
          <div
            v-for="item in canCook"
            :key="item.recipe.id"
            class="bg-white rounded-3xl border border-slate-200/90 shadow-xs hover:shadow-md hover:border-emerald-300 transition-all flex flex-col justify-between overflow-hidden group"
          >
            <div class="p-6">
              <!-- Badges -->
              <div class="flex items-center justify-between gap-2 mb-3">
                <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-xs font-bold bg-emerald-100 text-emerald-800">
                  <i class="fa-solid fa-check text-[10px]"></i> موجودی کامل (۱۰۰٪)
                </span>
                <span
                  v-if="item.uses_expiring"
                  class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-xs font-bold bg-amber-100 text-amber-800"
                  title="مصرف اقلام در حال انقضا"
                >
                  <i class="fa-solid fa-hourglass-half text-[10px]"></i> مصرف مواد نزدیک به انقضا
                </span>
                <span
                  v-else-if="item.penalty > 0"
                  class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-xs font-medium bg-slate-100 text-slate-700"
                  :title="item.penalty_reason"
                >
                  {{ item.penalty_reason }}
                </span>
              </div>

              <h3 class="text-lg font-bold text-slate-900 group-hover:text-emerald-700 transition-colors">
                <a :href="item.recipe.show_url">{{ item.recipe.title }}</a>
              </h3>
              <p class="text-xs text-slate-500 mt-2 line-clamp-2 leading-relaxed">
                {{ item.recipe.description }}
              </p>

              <!-- Meta -->
              <div class="mt-4 pt-3 border-t border-slate-100 flex items-center justify-between text-xs text-slate-500">
                <span><i class="fa-solid fa-clock ml-1 text-slate-400"></i> {{ item.recipe.total_time_minutes }} دقیقه</span>
                <span><i class="fa-solid fa-users ml-1 text-slate-400"></i> {{ item.recipe.servings }} نفر</span>
                <span><i class="fa-solid fa-chart-simple ml-1 text-slate-400"></i> {{ diffMap[item.recipe.difficulty] || item.recipe.difficulty }}</span>
                <span class="font-mono text-emerald-700 font-bold" title="امتیاز هوشمند">
                  <i class="fa-solid fa-star ml-1 text-amber-400"></i> {{ Math.round(item.score) }}
                </span>
              </div>
            </div>

            <!-- Action Footer -->
            <div class="px-6 py-4 bg-slate-50/70 border-t border-slate-100 flex items-center justify-between">
              <a :href="item.recipe.show_url" class="text-xs font-bold text-slate-500 hover:text-slate-800 transition-colors">
                مشاهده جزئیات
              </a>
              <a
                :href="item.recipe.confirm_url"
                class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl bg-emerald-600 text-white font-bold text-xs hover:bg-emerald-700 transition-colors"
              >
                <span>ورود به پخت</span>
                <i class="fa-solid fa-arrow-left text-[10px]"></i>
              </a>
            </div>
          </div>
        </div>

        <div
          v-else
          class="bg-white rounded-3xl border border-dashed border-slate-300 p-8 text-center"
        >
          <div class="w-12 h-12 rounded-2xl bg-slate-100 text-slate-400 flex items-center justify-center text-xl mx-auto mb-3">
            <i class="fa-solid fa-kitchen-set"></i>
          </div>
          <h4 class="text-sm font-bold text-slate-800 mb-1">
            در حال حاضر دستوری با موجودی ۱۰۰٪ آماده پخت نیست
          </h4>
          <p class="text-xs text-slate-500">
            بخش «دستورهای با کسری اندک» را در پایین مشاهده کنید تا با تهیه ۱ یا ۲ قلم، غذای دلخواه خود را آماده کنید!
          </p>
        </div>
      </div>

      <!-- Section 2: Almost Available (Missing 1-2 Ingredients) -->
      <div>
        <div class="flex items-center justify-between mb-4">
          <div>
            <h2 class="text-xl font-black text-slate-900 tracking-tight flex items-center gap-2">
              <span class="w-3 h-3 rounded-full bg-amber-500"></span>
              <span>دستورهای با کسری کم (کسری ۱ تا ۲ قلم)</span>
              <span class="text-xs font-bold px-2.5 py-0.5 rounded-full bg-amber-100 text-amber-800">
                {{ almostAvailable.length }} دستور
              </span>
            </h2>
            <p class="text-xs text-slate-500 mt-0.5">
              بیشتر مواد لازم موجود است؛ تنها با خرید یا جایگزینی اندک آماده پخت می‌شود.
            </p>
          </div>
        </div>

        <div v-if="almostAvailable.length > 0" class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
          <div
            v-for="item in almostAvailable"
            :key="item.recipe.id"
            class="bg-white rounded-3xl border border-slate-200/90 shadow-xs hover:border-amber-300 transition-all flex flex-col justify-between overflow-hidden"
          >
            <div class="p-6">
              <div class="flex items-center justify-between gap-2 mb-3">
                <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-xs font-bold bg-amber-100 text-amber-800">
                  {{ item.availability.score }}٪ موجود • کسری {{ item.availability.missingCount }} قلم
                </span>
                <span class="text-xs font-semibold text-slate-500">
                  {{ diffMap[item.recipe.difficulty] || item.recipe.difficulty }}
                </span>
              </div>

              <h3 class="text-lg font-bold text-slate-900">
                <a :href="item.recipe.show_url">{{ item.recipe.title }}</a>
              </h3>
              <p class="text-xs text-slate-500 mt-1 line-clamp-2 leading-relaxed">
                {{ item.recipe.description }}
              </p>

              <!-- Shortages Breakdown -->
              <div class="mt-4 p-3 rounded-xl bg-amber-50/60 border border-amber-200/80 space-y-1">
                <div class="text-[11px] font-bold text-amber-900 uppercase tracking-wider mb-1">کسری در موجودی انبار:</div>
                <div
                  v-for="shortage in item.availability.shortages"
                  :key="shortage.food_item_id || shortage.food_name"
                  class="text-xs text-amber-800 flex items-center justify-between"
                >
                  <span>• {{ shortage.food_name }}</span>
                  <span class="font-bold">{{ shortage.needed_formatted }}</span>
                </div>
              </div>

              <div class="mt-4 pt-3 border-t border-slate-100 flex items-center justify-between text-xs text-slate-500">
                <span><i class="fa-solid fa-clock ml-1 text-slate-400"></i> {{ item.recipe.total_time_minutes }} دقیقه</span>
                <span><i class="fa-solid fa-users ml-1 text-slate-400"></i> {{ item.recipe.servings }} نفر</span>
              </div>
            </div>

            <div class="px-6 py-4 bg-slate-50/70 border-t border-slate-100 flex items-center justify-between">
              <a :href="item.recipe.show_url" class="text-xs font-bold text-slate-500 hover:text-slate-800 transition-colors">
                مشاهده دستور
              </a>
              <a
                :href="createInventoryUrl"
                class="inline-flex items-center gap-1 px-3 py-1.5 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-bold transition-colors"
              >
                <i class="fa-solid fa-plus text-[10px]"></i>
                <span>شارژ ماده کسری</span>
              </a>
            </div>
          </div>
        </div>

        <div
          v-else
          class="bg-white rounded-3xl border border-dashed border-slate-300 p-8 text-center"
        >
          <div class="w-12 h-12 rounded-2xl bg-slate-100 text-slate-400 flex items-center justify-center text-xl mx-auto mb-3">
            <i class="fa-solid fa-kitchen-set"></i>
          </div>
          <h4 class="text-sm font-bold text-slate-800 mb-1">
            دستوری با کسری اندک وجود ندارد
          </h4>
          <p class="text-xs text-slate-500">
            به کتابچه دستورها سر بزنید یا مواد اولیه انبار خود را گسترش دهید.
          </p>
        </div>
      </div>
    </div>
  </div>
</template>
