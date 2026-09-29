<script setup>
import { ref, computed, watch, onBeforeUnmount } from 'vue';

const props = defineProps({
  initialRecipes: {
    type: Array,
    default: () => [],
  },
  initialFilters: {
    type: Object,
    default: () => ({}),
  },
  createUrl: {
    type: String,
    default: '/recipes/create',
  },
});

const recipes = ref([...props.initialRecipes]);
const searchQuery = ref(props.initialFilters?.search || '');
const selectedDifficulties = ref(
  props.initialFilters?.difficulties?.length
    ? [...props.initialFilters.difficulties]
    : (props.initialFilters?.difficulty ? [props.initialFilters.difficulty] : [])
);
const selectedMaxTime = ref(props.initialFilters?.max_time || '');
const selectedAvailability = ref(props.initialFilters?.availability || '');
const isLoading = ref(false);
const activeRequest = ref(null);

const diffMap = {
  easy: 'ساده',
  medium: 'متوسط',
  hard: 'سخت',
};

const hasActiveFilters = computed(() => {
  return (
    Boolean(searchQuery.value.trim()) ||
    selectedDifficulties.value.length > 0 ||
    Boolean(selectedMaxTime.value) ||
    Boolean(selectedAvailability.value)
  );
});

// Dynamic AJAX fetch to /recipes
const fetchRecipes = async () => {
  if (activeRequest.value) {
    activeRequest.value.abort();
  }

  const controller = new AbortController();
  activeRequest.value = controller;
  isLoading.value = true;

  try {
    const params = new URLSearchParams();
    if (searchQuery.value.trim()) {
      params.append('search', searchQuery.value.trim());
    }
    selectedDifficulties.value.forEach((d) => {
      params.append('difficulties[]', d);
    });
    if (selectedMaxTime.value) {
      params.append('max_time', selectedMaxTime.value);
    }
    if (selectedAvailability.value) {
      params.append('availability', selectedAvailability.value);
    }

    const queryString = params.toString();
    const url = `/recipes${queryString ? '?' + queryString : ''}`;

    const res = await fetch(url, {
      signal: controller.signal,
      headers: {
        Accept: 'application/json',
        'X-Requested-With': 'XMLHttpRequest',
      },
    });

    if (!res.ok) throw new Error('Failed to fetch recipes');
    const data = await res.json();
    recipes.value = data.recipes || [];

    // Dynamically synchronize URL query without page reload
    window.history.replaceState(null, '', url);
  } catch (err) {
    if (err.name !== 'AbortError') {
      console.error('Error fetching recipes dynamically:', err);
    }
  } finally {
    if (activeRequest.value === controller) {
      isLoading.value = false;
      activeRequest.value = null;
    }
  }
};

// Debounced live search
let debounceTimeout = null;
watch(searchQuery, () => {
  if (debounceTimeout) clearTimeout(debounceTimeout);
  debounceTimeout = setTimeout(() => {
    fetchRecipes();
  }, 280);
});

// Immediate filter change watchers
watch(selectedDifficulties, () => {
  fetchRecipes();
}, { deep: true });

watch([selectedMaxTime, selectedAvailability], () => {
  fetchRecipes();
});

const toggleDifficulty = (level) => {
  const idx = selectedDifficulties.value.indexOf(level);
  if (idx > -1) {
    selectedDifficulties.value.splice(idx, 1);
  } else {
    selectedDifficulties.value.push(level);
  }
};

const clearSearch = () => {
  searchQuery.value = '';
};

const clearAllFilters = () => {
  searchQuery.value = '';
  selectedDifficulties.value = [];
  selectedMaxTime.value = '';
  selectedAvailability.value = '';
  fetchRecipes();
};

onBeforeUnmount(() => {
  if (debounceTimeout) clearTimeout(debounceTimeout);
  if (activeRequest.value) activeRequest.value.abort();
});
</script>

<template>
  <div class="space-y-6" dir="rtl">
    <!-- Header -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
      <div>
        <h1 class="text-2xl sm:text-3xl font-black text-slate-900 tracking-tight flex items-center gap-2">
          <span>دستورهای پخت غذا</span>
          <i class="fa-solid fa-book-open text-emerald-600 text-xl"></i>
        </h1>
        <p class="text-sm text-slate-500 mt-1">
          مدیریت، تغییر نفرات و پخت دستورها بر اساس بررسی لحظه‌ای موجودی آشپزخانه.
        </p>
      </div>
      <div class="flex items-center gap-2.5">
        <a
          :href="createUrl"
          class="inline-flex items-center justify-center gap-1.5 px-4 py-2.5 rounded-xl bg-emerald-600 text-white font-bold text-sm shadow-sm hover:bg-emerald-700 transition-colors"
        >
          <i class="fa-solid fa-plus text-xs"></i>
          <span>ثبت دستور جدید</span>
        </a>
      </div>
    </div>

    <!-- Dynamic Filters Toolbar -->
    <div class="bg-white p-4 sm:p-5 rounded-2xl border border-slate-200/80 shadow-xs space-y-4">
      <div class="flex flex-col md:flex-row items-stretch md:items-center gap-3">
        <!-- Live Search Box with Debounce & Loader -->
        <div class="relative flex-1">
          <div class="absolute inset-y-0 right-0 pr-3.5 flex items-center pointer-events-none text-slate-400">
            <i v-if="!isLoading" class="fa-solid fa-magnifying-glass text-sm"></i>
            <i v-else class="fa-solid fa-circle-notch fa-spin text-sm text-emerald-600"></i>
          </div>
          <input
            v-model="searchQuery"
            type="text"
            placeholder="جستجوی آنی در دستورها بر اساس عنوان یا توضیحات..."
            class="w-full pr-10 pl-10 py-2.5 rounded-xl border border-slate-200 text-sm focus:outline-none focus:ring-2 focus:ring-emerald-500 focus:border-emerald-500 transition-all text-slate-800 placeholder-slate-400"
          />
          <button
            v-if="searchQuery"
            type="button"
            class="absolute inset-y-0 left-0 pl-3.5 flex items-center text-slate-400 hover:text-slate-600 transition-colors"
            title="پاک کردن متن جستجو"
            @click="clearSearch"
          >
            <i class="fa-solid fa-xmark text-sm"></i>
          </button>
        </div>

        <!-- Max Cooking Time Dropdown -->
        <div class="w-full md:w-52">
          <select
            v-model="selectedMaxTime"
            class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 text-sm bg-white text-slate-800 font-medium focus:outline-none focus:ring-2 focus:ring-emerald-500 focus:border-emerald-500 cursor-pointer shadow-2xs"
          >
            <option value="">مدت زمان پخت (همه)</option>
            <option value="20">کمتر از ۲۰ دقیقه</option>
            <option value="40">کمتر از ۴۰ دقیقه</option>
            <option value="60">کمتر از ۱ ساعت</option>
          </select>
        </div>

        <!-- Availability Filter Dropdown -->
        <div class="w-full md:w-56">
          <select
            v-model="selectedAvailability"
            class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 text-sm bg-white text-slate-800 font-medium focus:outline-none focus:ring-2 focus:ring-emerald-500 focus:border-emerald-500 cursor-pointer shadow-2xs"
          >
            <option value="">همه وضعیت‌ها</option>
            <option value="can_cook">آماده پخت کامل (۱۰۰٪)</option>
            <option value="almost_available">نزدیک به پخت (کسری کم)</option>
          </select>
        </div>
      </div>

      <!-- Difficulties Pills & Active Reset Button -->
      <div class="flex flex-wrap items-center justify-between gap-3 pt-3 border-t border-slate-100 text-xs">
        <div class="flex flex-wrap items-center gap-2">
          <span class="text-slate-500 font-semibold ml-1">درجه سختی:</span>
          <button
            type="button"
            class="px-3 py-1.5 rounded-lg border font-medium transition-colors flex items-center gap-1.5"
            :class="selectedDifficulties.includes('easy') ? 'bg-emerald-50 border-emerald-500 text-emerald-800 font-bold' : 'bg-slate-50 border-slate-200 text-slate-600 hover:bg-slate-100'"
            @click="toggleDifficulty('easy')"
          >
            <i v-if="selectedDifficulties.includes('easy')" class="fa-solid fa-check text-[10px]"></i>
            ساده
          </button>
          <button
            type="button"
            class="px-3 py-1.5 rounded-lg border font-medium transition-colors flex items-center gap-1.5"
            :class="selectedDifficulties.includes('medium') ? 'bg-amber-50 border-amber-500 text-amber-800 font-bold' : 'bg-slate-50 border-slate-200 text-slate-600 hover:bg-slate-100'"
            @click="toggleDifficulty('medium')"
          >
            <i v-if="selectedDifficulties.includes('medium')" class="fa-solid fa-check text-[10px]"></i>
            متوسط
          </button>
          <button
            type="button"
            class="px-3 py-1.5 rounded-lg border font-medium transition-colors flex items-center gap-1.5"
            :class="selectedDifficulties.includes('hard') ? 'bg-rose-50 border-rose-500 text-rose-800 font-bold' : 'bg-slate-50 border-slate-200 text-slate-600 hover:bg-slate-100'"
            @click="toggleDifficulty('hard')"
          >
            <i v-if="selectedDifficulties.includes('hard')" class="fa-solid fa-check text-[10px]"></i>
            سخت
          </button>
        </div>

        <div class="flex items-center gap-3 mr-auto">
          <span class="text-slate-500">
            نمایش <strong class="text-slate-900 font-bold">{{ recipes.length }}</strong> دستور پخت
          </span>

          <button
            v-if="hasActiveFilters"
            type="button"
            class="text-emerald-700 hover:text-emerald-900 font-bold flex items-center gap-1 hover:underline transition-all"
            @click="clearAllFilters"
          >
            <i class="fa-solid fa-rotate-left text-[11px]"></i>
            پاک‌سازی فیلترها
          </button>
        </div>
      </div>
    </div>

    <!-- Recipe Cards Grid with Smooth Transition & Loading State -->
    <div
      class="relative transition-opacity duration-200"
      :class="{ 'opacity-60 pointer-events-none': isLoading }"
    >
      <div v-if="recipes.length > 0" class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
        <div
          v-for="item in recipes"
          :key="item.recipe.id"
          class="bg-white rounded-2xl border border-slate-200/90 shadow-xs hover:shadow-md hover:border-slate-300 transition-all flex flex-col justify-between overflow-hidden group"
        >
          <div class="p-6">
            <!-- Top Badges -->
            <div class="flex items-center justify-between gap-2 mb-3">
              <span
                v-if="item.availability.isAvailable"
                class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-xs font-bold bg-emerald-100 text-emerald-800"
              >
                <i class="fa-solid fa-check text-[10px]"></i> آماده پخت کامل (۱۰۰٪)
              </span>
              <span
                v-else-if="item.availability.status === 'almost_available'"
                class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-xs font-bold bg-amber-100 text-amber-800"
              >
                {{ item.availability.score }}٪ موجود • کسری {{ item.availability.missingCount }} قلم
              </span>
              <span
                v-else
                class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-xs font-bold bg-slate-100 text-slate-700"
              >
                کسری {{ item.availability.missingCount }} قلم
              </span>

              <span class="text-xs font-semibold text-slate-500 px-2 py-0.5 rounded bg-slate-100">
                {{ diffMap[item.recipe.difficulty] || item.recipe.difficulty }}
              </span>
            </div>

            <!-- Title -->
            <h2 class="text-lg font-bold text-slate-900 group-hover:text-emerald-700 transition-colors">
              <a :href="item.recipe.show_url">{{ item.recipe.title }}</a>
            </h2>

            <p class="text-xs text-slate-500 mt-2 line-clamp-2 leading-relaxed">
              {{ item.recipe.description }}
            </p>

            <!-- Meta Info -->
            <div class="mt-4 pt-4 border-t border-slate-100 flex items-center justify-between text-xs text-slate-500">
              <span>
                <i class="fa-solid fa-clock ml-1 text-slate-400"></i>
                {{ item.recipe.total_time_minutes }} دقیقه
              </span>
              <span>
                <i class="fa-solid fa-users ml-1 text-slate-400"></i>
                {{ item.recipe.servings }} نفر
              </span>
              <span>
                <i class="fa-solid fa-carrot ml-1 text-slate-400"></i>
                {{ item.recipe.ingredients_count }} قلم ماده
              </span>
            </div>
          </div>

          <!-- Card Actions Footer -->
          <div class="px-6 py-3.5 bg-slate-50/70 border-t border-slate-100 flex items-center justify-between">
            <a
              :href="item.recipe.show_url"
              class="text-xs font-bold text-slate-600 hover:text-slate-900 flex items-center gap-1 transition-colors"
            >
              <span>مشاهده جزئیات</span>
              <i class="fa-solid fa-arrow-left text-[10px]"></i>
            </a>

            <div class="flex items-center gap-2">
              <a
                v-if="item.availability.isAvailable"
                :href="item.recipe.confirm_url"
                class="inline-flex items-center justify-center px-3 py-1.5 rounded-lg bg-emerald-600 text-white text-xs font-bold hover:bg-emerald-700 transition-colors"
              >
                پخت غذا
              </a>
              <a
                v-else
                :href="item.recipe.show_url"
                class="inline-flex items-center justify-center px-3 py-1.5 rounded-lg bg-slate-200/80 text-slate-800 text-xs font-bold hover:bg-slate-300 transition-colors"
              >
                بررسی کسری
              </a>
            </div>
          </div>
        </div>
      </div>

      <!-- Empty State -->
      <div
        v-else
        class="bg-white rounded-3xl border border-dashed border-slate-300 p-12 text-center my-6"
      >
        <div class="w-16 h-16 rounded-2xl bg-slate-100 text-slate-400 flex items-center justify-center text-2xl mx-auto mb-4">
          <i class="fa-solid fa-book-open"></i>
        </div>
        <h3 class="text-lg font-bold text-slate-900 mb-1">
          {{ hasActiveFilters ? 'دستور پختی با این فیلترها یافت نشد' : 'هنوز هیچ دستور پختی ثبت نشده است' }}
        </h3>
        <p class="text-sm text-slate-500 max-w-md mx-auto mb-6">
          {{ hasActiveFilters ? 'عبارت جستجو یا فیلترهای اعمال‌شده را تغییر دهید یا دکمه زیر را برای مشاهده همه دستورها فشار دهید.' : 'اولین دستور غذای دلخواه خود را ثبت کنید تا انبار آشپزخانه وضعیت موجودی آن را بسنجد.' }}
        </p>

        <div class="flex items-center justify-center gap-3">
          <button
            v-if="hasActiveFilters"
            type="button"
            class="px-4 py-2 rounded-xl bg-slate-100 text-slate-700 text-xs font-bold hover:bg-slate-200 transition-colors"
            @click="clearAllFilters"
          >
            پاک‌سازی فیلترها و نمایش همه
          </button>
          <a
            :href="createUrl"
            class="px-4 py-2 rounded-xl bg-emerald-600 text-white text-xs font-bold hover:bg-emerald-700 transition-colors"
          >
            ثبت اولین دستور پخت
          </a>
        </div>
      </div>
    </div>
  </div>
</template>
