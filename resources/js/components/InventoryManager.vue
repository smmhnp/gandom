<script setup>
import { ref, computed, reactive, watch } from 'vue';
import Select from './Select.vue';
import MultiSelect from './MultiSelect.vue';
import DatePicker from './DatePicker.vue';

const props = defineProps({
  initialItems: {
    type: [Array, String],
    default: () => [],
  },
  categories: {
    type: [Array, String],
    default: () => [],
  },
  categoryOptions: {
    type: [Array, String],
    default: () => [],
  },
  categoryDescendantMap: {
    type: [Object, String],
    default: () => ({}),
  },
  foodOptions: {
    type: [Array, String],
    default: () => [],
  },
  foodsByCategory: {
    type: [Object, String],
    default: () => ({}),
  },
  foodDataMap: {
    type: [Object, String],
    default: () => ({}),
  },
  unitOptions: {
    type: [Array, String],
    default: () => [],
  },
  availableFoods: {
    type: [Array, String],
    default: () => [],
  },
  allUnits: {
    type: [Array, String],
    default: () => [],
  },
  csrfToken: {
    type: String,
    required: true,
  },
  historyUrl: {
    type: String,
    default: '/inventory/history',
  },
});

// Helper to parse JSON props if passed as strings from Blade
const parseProp = (val, fallback = []) => {
  if (typeof val === 'string') {
    try {
      return JSON.parse(val);
    } catch {
      return fallback;
    }
  }
  return val ?? fallback;
};

// Normalized state data
const items = ref(parseProp(props.initialItems, []));
const categoriesList = computed(() => parseProp(props.categories, []));
const parsedCategoryOptions = computed(() => {
  const opts = parseProp(props.categoryOptions, []);
  if (opts.length > 0) return opts;
  return categoriesList.value.map((cat) => ({
    value: String(cat.id),
    label: cat.persian_name || cat.name,
  }));
});
const parsedCategoryDescendantMap = computed(() => {
  const map = parseProp(props.categoryDescendantMap, {});
  return typeof map === 'object' && map !== null ? map : {};
});
const parsedFoodOptions = computed(() => parseProp(props.foodOptions, []));
const parsedFoodsByCategory = computed(() => parseProp(props.foodsByCategory, {}));
const parsedFoodDataMap = computed(() => parseProp(props.foodDataMap, {}));
const parsedUnitOptions = computed(() => parseProp(props.unitOptions, []));

// Filter State
const searchQuery = ref('');
const selectedCategories = ref([]); // MultiSelect array of category IDs
const quickFilter = ref(''); // '' | 'low_stock' | 'expiring_soon'

// Toast Notification State
const toast = reactive({
  show: false,
  message: '',
  type: 'success', // 'success' | 'error'
  timeoutId: null,
});

const showToast = (message, type = 'success') => {
  if (toast.timeoutId) clearTimeout(toast.timeoutId);
  toast.message = message;
  toast.type = type;
  toast.show = true;
  toast.timeoutId = setTimeout(() => {
    toast.show = false;
  }, 3500);
};

// Modal State: Create Item (Exact form from inventory/create)
const isCreateModalOpen = ref(false);
const createLoading = ref(false);
const createForm = reactive({
  category_id: '',
  food_item_id: '',
  quantity: 1,
  unit_id: '',
  minimum_quantity: 0,
  expiration_date: '',
  notes: '',
});

// Dynamic options inside the Create Modal
const currentModalFoodOptions = ref([]);
const currentModalUnitOptions = ref([]);

const openCreateModal = () => {
  createForm.category_id = '';
  createForm.food_item_id = '';
  createForm.quantity = 1;
  createForm.unit_id = parsedUnitOptions.value[0]?.value ?? '';
  createForm.minimum_quantity = 0;
  createForm.expiration_date = '';
  createForm.notes = '';

  currentModalFoodOptions.value = [...parsedFoodOptions.value];
  currentModalUnitOptions.value = [...parsedUnitOptions.value];

  // If there's an active category filter, pre-select it
  if (selectedCategories.value.length === 1) {
    createForm.category_id = String(selectedCategories.value[0]);
    onModalCategoryChange(createForm.category_id);
  }

  isCreateModalOpen.value = true;
};

// When Category changes in Create Modal: filter Food Items
const onModalCategoryChange = (catVal) => {
  if (catVal && parsedFoodsByCategory.value[catVal]) {
    currentModalFoodOptions.value = parsedFoodsByCategory.value[catVal];
  } else {
    currentModalFoodOptions.value = [...parsedFoodOptions.value];
  }

  // If current selected food item does not belong to the selected category, reset it
  if (catVal && createForm.food_item_id) {
    const info = parsedFoodDataMap.value[createForm.food_item_id];
    if (info && String(info.category_id) !== String(catVal)) {
      createForm.food_item_id = '';
      currentModalUnitOptions.value = [...parsedUnitOptions.value];
      createForm.unit_id = parsedUnitOptions.value[0]?.value ?? '';
    }
  }
};

// When Food Item changes in Create Modal: select its category & update allowed units
const onModalFoodChange = (foodVal) => {
  if (!foodVal) return;

  const info = parsedFoodDataMap.value[foodVal];
  if (info) {
    // 1. Sync category if known
    if (info.category_id) {
      createForm.category_id = String(info.category_id);
    }
    // 2. Sync allowed units
    if (info.allowed_units && info.allowed_units.length > 0) {
      currentModalUnitOptions.value = info.allowed_units;
      if (info.default_unit) {
        createForm.unit_id = String(info.default_unit);
      } else {
        createForm.unit_id = String(info.allowed_units[0].value);
      }
    }
  } else {
    // Custom new food item: allow all units!
    currentModalUnitOptions.value = [...parsedUnitOptions.value];
    if (!createForm.unit_id && parsedUnitOptions.value.length > 0) {
      createForm.unit_id = String(parsedUnitOptions.value[0].value);
    }
  }
};

// Submit Create Modal (Dynamic AJAX to /inventory)
const submitCreateItem = async () => {
  if (!createForm.food_item_id) {
    showToast('لطفاً ماده غذایی را انتخاب یا نام آن را وارد کنید.', 'error');
    return;
  }
  if (!createForm.quantity || createForm.quantity <= 0) {
    showToast('مقدار موجودی باید بزرگتر از صفر باشد.', 'error');
    return;
  }
  if (!createForm.unit_id) {
    showToast('لطفاً واحد اندازه‌گیری را مشخص کنید.', 'error');
    return;
  }

  createLoading.value = true;

  try {
    const res = await fetch('/inventory', {
      method: 'POST',
      headers: {
        'Content-Type': 'application/json',
        Accept: 'application/json',
        'X-CSRF-TOKEN': props.csrfToken,
        'X-Requested-With': 'XMLHttpRequest',
      },
      body: JSON.stringify({
        category_id: createForm.category_id,
        food_item_id: createForm.food_item_id,
        quantity: createForm.quantity,
        unit_id: createForm.unit_id,
        minimum_quantity: createForm.minimum_quantity,
        expiration_date: createForm.expiration_date,
        notes: createForm.notes,
      }),
    });

    const data = await res.json();

    if (res.ok && data.success) {
      // If item already exists in inventory, update it; otherwise prepend new item
      const existingIdx = items.value.findIndex((i) => i.id === data.item.id);
      if (existingIdx > -1) {
        items.value[existingIdx] = data.item;
      } else {
        items.value.unshift(data.item);
      }

      isCreateModalOpen.value = false;
      showToast(data.message || 'ماده غذایی با موفقیت به انبار افزوده شد.');
    } else {
      showToast(data.message || 'خطا در ثبت ماده غذایی در انبار.', 'error');
    }
  } catch (err) {
    console.error('Error submitting inventory item:', err);
    showToast('خطای ارتباط با سرور. لطفاً مجدداً تلاش کنید.', 'error');
  } finally {
    createLoading.value = false;
  }
};

// Modal State: Edit Item
const isEditModalOpen = ref(false);
const editLoading = ref(false);
const editForm = reactive({
  id: null,
  food_name: '',
  quantity: 1,
  unit_id: '',
  minimum_quantity: 0,
  expiration_date: '',
  notes: '',
  allowed_units: [],
});

const openEditModal = (item) => {
  editForm.id = item.id;
  editForm.food_name = item.food_name;
  editForm.quantity = item.quantity;
  editForm.unit_id = String(item.unit_id);
  editForm.minimum_quantity = item.minimum_quantity;
  editForm.expiration_date = item.expiration_date || '';
  editForm.notes = item.notes || '';

  const foodInfo = parsedFoodDataMap.value[item.food_item_id];
  if (foodInfo && foodInfo.allowed_units && foodInfo.allowed_units.length > 0) {
    editForm.allowed_units = foodInfo.allowed_units;
  } else {
    editForm.allowed_units = parsedUnitOptions.value;
  }

  isEditModalOpen.value = true;
};

const submitEditItem = async () => {
  if (!editForm.id) return;
  editLoading.value = true;

  try {
    const res = await fetch(`/inventory/${editForm.id}`, {
      method: 'PUT',
      headers: {
        'Content-Type': 'application/json',
        Accept: 'application/json',
        'X-CSRF-TOKEN': props.csrfToken,
        'X-Requested-With': 'XMLHttpRequest',
      },
      body: JSON.stringify({
        quantity: editForm.quantity,
        unit_id: editForm.unit_id,
        minimum_quantity: editForm.minimum_quantity,
        expiration_date: editForm.expiration_date,
        notes: editForm.notes,
      }),
    });

    const data = await res.json();
    if (res.ok && data.success) {
      const idx = items.value.findIndex((i) => i.id === data.item.id);
      if (idx > -1) {
        items.value[idx] = data.item;
      }
      isEditModalOpen.value = false;
      showToast(data.message || 'مشخصات کالا با موفقیت به‌روزرسانی شد.');
    } else {
      showToast(data.message || 'خطا در ویرایش اطلاعات.', 'error');
    }
  } catch (err) {
    showToast('خطای ارتباط با سرور.', 'error');
  } finally {
    editLoading.value = false;
  }
};

// Dynamic Quick Adjust (+ / -)
const adjustingIds = ref(new Set());

const quickAdjust = async (item, action) => {
  if (adjustingIds.value.has(item.id)) return;
  adjustingIds.value.add(item.id);

  const amount = item.unit_symbol === 'g' ? 50 : 1;

  try {
    const res = await fetch(`/inventory/${item.id}/adjust`, {
      method: 'POST',
      headers: {
        'Content-Type': 'application/json',
        Accept: 'application/json',
        'X-CSRF-TOKEN': props.csrfToken,
        'X-Requested-With': 'XMLHttpRequest',
      },
      body: JSON.stringify({
        action,
        amount,
      }),
    });

    const data = await res.json();
    if (res.ok && data.success) {
      item.quantity = data.item.quantity;
      item.is_low_stock = data.item.is_low_stock;
      item.is_expired = data.item.is_expired;
      item.is_expiring_soon = data.item.is_expiring_soon;
      showToast(data.message || 'موجودی با موفقیت به‌روز شد.');
    } else {
      showToast(data.message || 'خطا در تغییر موجودی.', 'error');
    }
  } catch {
    showToast('خطای ارتباط با سرور.', 'error');
  } finally {
    adjustingIds.value.delete(item.id);
  }
};

// Dynamic Delete Item
const deleteItem = async (item) => {
  if (!confirm(`آیا از حذف «${item.food_name}» از انبار آشپزخانه اطمینان دارید؟`)) {
    return;
  }

  try {
    const res = await fetch(`/inventory/${item.id}`, {
      method: 'DELETE',
      headers: {
        Accept: 'application/json',
        'X-CSRF-TOKEN': props.csrfToken,
        'X-Requested-With': 'XMLHttpRequest',
      },
    });

    const data = await res.json();
    if (res.ok && data.success) {
      items.value = items.value.filter((i) => i.id !== item.id);
      showToast(data.message || 'کالا با موفقیت حذف شد.');
    } else {
      showToast(data.message || 'خطا در حذف کالا.', 'error');
    }
  } catch {
    showToast('خطای ارتباط با سرور.', 'error');
  }
};

// Dynamic Multi-Category & Search Filtering
const filteredItems = computed(() => {
  return items.value.filter((item) => {
    // 1. Search filter
    if (searchQuery.value.trim()) {
      const q = searchQuery.value.trim().toLowerCase();
      const matchName = item.food_name?.toLowerCase().includes(q);
      const matchCat = item.category_name?.toLowerCase().includes(q);
      const matchGroupCat = item.group_category_name?.toLowerCase().includes(q);
      const matchNotes = item.notes?.toLowerCase().includes(q);
      if (!matchName && !matchCat && !matchGroupCat && !matchNotes) return false;
    }

    // 2. Multi-Category Filter (Handles parent categories, subcategories & names)
    if (selectedCategories.value && selectedCategories.value.length > 0) {
      // Build set of target category IDs (including all subcategories)
      const targetCategoryIds = new Set();
      selectedCategories.value.forEach((catVal) => {
        const valStr = String(catVal);
        targetCategoryIds.add(valStr);

        // Include all subcategories/children of this category
        const subIds = parsedCategoryDescendantMap.value[valStr];
        if (Array.isArray(subIds)) {
          subIds.forEach((id) => targetCategoryIds.add(String(id)));
        }
      });

      // Collect item's category IDs
      const itemCategoryIds = new Set();
      if (item.category_id !== null && item.category_id !== undefined && item.category_id !== '') {
        itemCategoryIds.add(String(item.category_id));
      }
      if (item.parent_category_id !== null && item.parent_category_id !== undefined && item.parent_category_id !== '') {
        itemCategoryIds.add(String(item.parent_category_id));
      }
      if (Array.isArray(item.category_ids)) {
        item.category_ids.forEach((id) => itemCategoryIds.add(String(id)));
      }

      // Check for ID overlap
      let hasCatMatch = false;
      for (const id of itemCategoryIds) {
        if (targetCategoryIds.has(id)) {
          hasCatMatch = true;
          break;
        }
      }

      // Fallback match by category name or label
      if (!hasCatMatch) {
        const itemNames = [
          item.category_name ? String(item.category_name).toLowerCase() : '',
          item.group_category_name ? String(item.group_category_name).toLowerCase() : '',
        ];
        for (const selectedVal of selectedCategories.value) {
          const opt = parsedCategoryOptions.value.find((o) => String(o.value) === String(selectedVal));
          const optLabel = opt ? opt.label.replace('↳ ', '').trim().toLowerCase() : String(selectedVal).toLowerCase();
          if (itemNames.some((n) => n.includes(optLabel))) {
            hasCatMatch = true;
            break;
          }
        }
      }

      if (!hasCatMatch) {
        return false;
      }
    }

    // 3. Quick filter
    if (quickFilter.value === 'low_stock' && !item.is_low_stock) {
      return false;
    }
    if (quickFilter.value === 'expiring_soon' && !item.is_expiring_soon) {
      return false;
    }

    return true;
  });
});

// Group filtered items by category name
const groupedItems = computed(() => {
  const groups = {};
  filteredItems.value.forEach((item) => {
    const cat = item.group_category_name || item.category_name || 'سایر اقلام';
    if (!groups[cat]) {
      groups[cat] = [];
    }
    groups[cat].push(item);
  });
  return groups;
});

// Global inventory statistics
const computedStats = computed(() => {
  return {
    total_items: items.value.length,
    low_stock_count: items.value.filter((i) => i.is_low_stock).length,
    expiring_count: items.value.filter((i) => i.is_expiring_soon).length,
  };
});

const hasActiveFilters = computed(() => {
  return (
    searchQuery.value.trim() !== '' ||
    selectedCategories.value.length > 0 ||
    quickFilter.value !== ''
  );
});

const clearAllFilters = () => {
  searchQuery.value = '';
  selectedCategories.value = [];
  quickFilter.value = '';
};
</script>

<template>
  <div class="space-y-6" dir="rtl">
    <!-- Floating Toast Notification -->
    <div
      v-if="toast.show"
      class="fixed bottom-5 left-5 z-50 flex items-center gap-3 px-5 py-3 rounded-2xl shadow-xl transition-all duration-300 transform translate-y-0"
      :class="toast.type === 'error' ? 'bg-rose-900 text-rose-50 border border-rose-700' : 'bg-emerald-900 text-emerald-50 border border-emerald-700'"
    >
      <i :class="toast.type === 'error' ? 'fa-solid fa-circle-exclamation text-rose-400' : 'fa-solid fa-circle-check text-emerald-400'"></i>
      <span class="text-sm font-bold">{{ toast.message }}</span>
      <button
        type="button"
        class="mr-2 text-slate-400 hover:text-white"
        @click="toast.show = false"
      >
        <i class="fa-solid fa-xmark text-xs"></i>
      </button>
    </div>

    <!-- Header Section -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
      <div>
        <h1 class="text-2xl sm:text-3xl font-black text-slate-900 tracking-tight flex items-center gap-2">
          <span>موجودی انبار آشپزخانه</span>
          <i class="fa-solid fa-boxes-stacked text-emerald-600 text-xl"></i>
        </h1>
        <p class="text-sm text-slate-500 mt-1">مدیریت لحظه‌ای موجودی مواد غذایی، شارژ سریع، ثبت انقضا و رهگیری مصرف.</p>
      </div>

      <div class="flex items-center gap-2.5">
        <!-- History Link -->
        <a
          :href="historyUrl"
          class="inline-flex items-center justify-center font-bold tracking-tight rounded-xl border border-slate-200 bg-white hover:bg-slate-50 text-slate-700 shadow-2xs transition-all px-4 py-2 text-sm"
        >
          <i class="fa-solid fa-clock-rotate-left ml-1.5 text-slate-500"></i>
          تاریخچه و حسابرسی
        </a>

        <!-- Open Create Item Modal Button -->
        <button
          type="button"
          class="inline-flex items-center justify-center font-bold tracking-tight rounded-xl transition-all px-4 py-2 text-sm bg-emerald-600 hover:bg-emerald-700 text-white shadow-emerald-600/20 shadow-xs cursor-pointer active:scale-95"
          @click="openCreateModal"
        >
          <i class="fa-solid fa-plus ml-1.5"></i>
          افزودن ماده اولیه (مودال)
        </button>
      </div>
    </div>

    <!-- Filter & Search Toolbar -->
    <div class="bg-white p-4 rounded-2xl border border-slate-200/80 shadow-xs">
      <div class="flex flex-col md:flex-row md:items-center gap-3">
        <!-- Search Input -->
        <div class="relative flex-1">
          <div class="absolute inset-y-0 right-0 pr-3.5 flex items-center pointer-events-none text-slate-400">
            <i class="fa-solid fa-magnifying-glass text-sm"></i>
          </div>
          <input
            v-model="searchQuery"
            type="text"
            placeholder="جستجوی بلادرنگ مواد اولیه (مثلاً برنج، گوجه، شیر)..."
            class="w-full pr-10 pl-4 py-2 rounded-xl border border-slate-200 text-sm focus:outline-none focus:ring-2 focus:ring-emerald-500 text-slate-800 placeholder-slate-400"
          />
        </div>

        <!-- Multi-Category Filter using custom MultiSelect component -->
        <div class="w-full md:w-80">
          <MultiSelect
            v-model="selectedCategories"
            :options="parsedCategoryOptions"
            placeholder="فیلتر بر اساس دسته‌بندی‌ها..."
            :searchable="true"
            :clearable="true"
          />
        </div>

        <!-- Clear Search/Filter Button -->
        <div v-if="hasActiveFilters" class="flex items-center">
          <button
            type="button"
            class="p-2 text-slate-400 hover:text-slate-600 rounded-lg hover:bg-slate-100 cursor-pointer"
            title="پاکسازی فیلترها"
            @click="clearAllFilters"
          >
            <i class="fa-solid fa-xmark text-base"></i>
          </button>
        </div>
      </div>

      <!-- Quick Filter Pills -->
      <div class="mt-3 pt-3 border-t border-slate-100 flex items-center gap-2 flex-wrap text-xs">
        <span class="text-slate-500 font-semibold ml-1">دسترسی سریع:</span>

        <button
          type="button"
          class="px-2.5 py-1 rounded-lg font-semibold border transition-colors cursor-pointer"
          :class="quickFilter === '' ? 'bg-emerald-100 text-emerald-800 border-emerald-300' : 'bg-slate-50 text-slate-600 border-slate-200 hover:bg-slate-100'"
          @click="quickFilter = ''"
        >
          همه ({{ computedStats.total_items }})
        </button>

        <button
          type="button"
          class="px-2.5 py-1 rounded-lg font-semibold border transition-colors cursor-pointer flex items-center gap-1"
          :class="quickFilter === 'low_stock' ? 'bg-amber-100 text-amber-800 border-amber-300' : 'bg-slate-50 text-slate-600 border-slate-200 hover:bg-slate-100'"
          @click="quickFilter = quickFilter === 'low_stock' ? '' : 'low_stock'"
        >
          <i class="fa-solid fa-triangle-exclamation text-[11px] text-amber-500"></i>
          کسری موجودی ({{ computedStats.low_stock_count }})
        </button>

        <button
          type="button"
          class="px-2.5 py-1 rounded-lg font-semibold border transition-colors cursor-pointer flex items-center gap-1"
          :class="quickFilter === 'expiring_soon' ? 'bg-rose-100 text-rose-800 border-rose-300' : 'bg-slate-50 text-slate-600 border-slate-200 hover:bg-slate-100'"
          @click="quickFilter = quickFilter === 'expiring_soon' ? '' : 'expiring_soon'"
        >
          <i class="fa-solid fa-clock text-[11px] text-rose-500"></i>
          نزدیک به انقضا ({{ computedStats.expiring_count }})
        </button>

        <button
          v-if="hasActiveFilters"
          type="button"
          class="mr-auto text-emerald-700 font-bold hover:underline cursor-pointer"
          @click="clearAllFilters"
        >
          پاکسازی همه فیلترها
        </button>
      </div>
    </div>

    <!-- Inventory Categories & Items List -->
    <div v-if="filteredItems.length > 0" class="space-y-6">
      <div
        v-for="(catItems, catName) in groupedItems"
        :key="catName"
        class="bg-white rounded-2xl border border-slate-200/80 shadow-xs overflow-hidden"
      >
        <!-- Category Group Header -->
        <div class="px-6 py-3.5 bg-slate-50/80 border-b border-slate-100 flex items-center justify-between">
          <div class="flex items-center space-x-2.5 space-x-reverse">
            <span class="text-emerald-700 text-base">
              <i :class="catItems[0]?.category_icon || 'fa-solid fa-bowl-food'"></i>
            </span>
            <h2 class="text-sm font-bold text-slate-800">{{ catName }}</h2>
          </div>
          <span class="text-xs font-semibold px-2 py-0.5 rounded-md bg-white border border-slate-200 text-slate-600">
            {{ catItems.length }} قلم
          </span>
        </div>

        <!-- Items Table / List -->
        <div class="divide-y divide-slate-100">
          <div
            v-for="item in catItems"
            :key="item.id"
            class="p-4 sm:px-6 hover:bg-slate-50/70 transition-colors flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3"
          >
            <!-- Food Info & Status -->
            <div class="flex items-start sm:items-center space-x-3.5 space-x-reverse">
              <div class="w-10 h-10 rounded-xl bg-slate-100 flex items-center justify-center text-lg shrink-0 border border-slate-200/60 text-emerald-700">
                <i :class="item.category_icon || 'fa-solid fa-bowl-food'"></i>
              </div>
              <div>
                <div class="flex items-center gap-2 flex-wrap">
                  <span class="text-base font-bold text-slate-900">{{ item.food_name }}</span>
                  <span
                    v-if="item.is_low_stock"
                    class="inline-flex items-center px-2 py-0.5 text-[11px] font-semibold rounded-lg bg-amber-50 text-amber-700 border border-amber-200/80"
                  >
                    کسری موجودی
                  </span>
                  <span
                    v-if="item.is_expired"
                    class="inline-flex items-center px-2 py-0.5 text-[11px] font-semibold rounded-lg bg-rose-50 text-rose-700 border border-rose-200/80"
                  >
                    منقضی شده
                  </span>
                  <span
                    v-else-if="item.is_expiring_soon"
                    class="inline-flex items-center px-2 py-0.5 text-[11px] font-semibold rounded-lg bg-amber-50 text-amber-700 border border-amber-200/80"
                  >
                    انقضا: {{ item.formatted_expiration || item.expiration_date }}
                  </span>
                </div>

                <div class="text-xs text-slate-500 mt-0.5 flex items-center gap-3">
                  <span v-if="item.minimum_quantity > 0">
                    آستانه هشدار: {{ item.minimum_quantity }} {{ item.unit_symbol }}
                  </span>
                  <span v-if="item.expiration_date">
                    تاریخ انقضا: {{ item.formatted_expiration || item.expiration_date }}
                  </span>
                  <span v-if="item.notes" class="italic text-slate-400">
                    "{{ item.notes }}"
                  </span>
                </div>
              </div>
            </div>

            <!-- Dynamic Quantity & Action Controls -->
            <div class="flex items-center justify-between sm:justify-end gap-3 shrink-0 pt-2 sm:pt-0 border-t sm:border-0 border-slate-100">
              <!-- Current Quantity Display -->
              <div class="text-left sm:ml-2">
                <div class="text-lg font-black text-slate-900 tracking-tight">
                  {{ item.quantity }}
                  <span class="text-sm font-bold text-slate-500">{{ item.unit_symbol }}</span>
                </div>
              </div>

              <!-- Quick - / + Adjust Actions (Zero page refresh) -->
              <div class="flex items-center border border-slate-200 rounded-xl overflow-hidden bg-slate-50 shadow-2xs">
                <!-- Decrease Button -->
                <button
                  type="button"
                  title="کاهش موجودی (داینامیک)"
                  class="px-2.5 py-1.5 text-slate-600 hover:text-slate-900 hover:bg-slate-200/60 font-bold transition-colors cursor-pointer disabled:opacity-40"
                  :disabled="adjustingIds.has(item.id) || item.quantity <= 0"
                  @click="quickAdjust(item, 'decrease')"
                >
                  <i v-if="adjustingIds.has(item.id)" class="fa-solid fa-spinner fa-spin text-xs"></i>
                  <span v-else>−</span>
                </button>

                <span class="border-l border-r border-slate-200 px-1.5 text-[10px] text-slate-400 font-mono">
                  {{ item.unit_symbol === 'g' ? '50g' : '1' }}
                </span>

                <!-- Increase Button -->
                <button
                  type="button"
                  title="افزایش موجودی (داینامیک)"
                  class="px-2.5 py-1.5 text-slate-600 hover:text-slate-900 hover:bg-slate-200/60 font-bold transition-colors cursor-pointer disabled:opacity-40"
                  :disabled="adjustingIds.has(item.id)"
                  @click="quickAdjust(item, 'increase')"
                >
                  <i v-if="adjustingIds.has(item.id)" class="fa-solid fa-spinner fa-spin text-xs"></i>
                  <span v-else>+</span>
                </button>
              </div>

              <!-- Edit & Delete Action Buttons (Dynamic Modal triggers) -->
              <div class="flex items-center space-x-1 space-x-reverse pr-2 border-r border-slate-200">
                <button
                  type="button"
                  class="p-1.5 rounded-lg text-slate-400 hover:text-slate-700 hover:bg-slate-100 transition-colors cursor-pointer"
                  title="ویرایش در مودال"
                  @click="openEditModal(item)"
                >
                  <i class="fa-solid fa-pen-to-square"></i>
                </button>

                <button
                  type="button"
                  class="p-1.5 rounded-lg text-slate-400 hover:text-rose-600 hover:bg-rose-50 transition-colors cursor-pointer"
                  title="حذف فوری"
                  @click="deleteItem(item)"
                >
                  <i class="fa-solid fa-trash-can"></i>
                </button>
              </div>
            </div>
          </div>
        </div>
      </div>
    </div>

    <!-- Empty State -->
    <div
      v-else
      class="text-center py-12 px-4 rounded-2xl border-2 border-dashed border-slate-200 bg-white/50"
    >
      <div class="mx-auto w-14 h-14 rounded-2xl bg-emerald-50 text-emerald-600 flex items-center justify-center mb-4">
        <i class="fa-solid fa-kitchen-set text-2xl"></i>
      </div>
      <h3 class="text-base font-bold text-slate-800 tracking-tight">ماده غذایی یافت نشد</h3>
      <p class="text-sm text-slate-500 max-w-sm mx-auto mt-1 mb-6">موردی با جستجو یا فیلتر شما مطابقت نداشت یا انبار خالی است.</p>
      <button
        type="button"
        class="inline-flex items-center justify-center font-bold rounded-xl px-4 py-2 text-sm bg-emerald-600 hover:bg-emerald-700 text-white cursor-pointer shadow-xs"
        @click="openCreateModal"
      >
        افزودن اولین ماده غذایی
      </button>
    </div>

    <!-- MODAL 1: Create New Inventory Item (Exact Form from inventory/create) -->
    <div
      v-if="isCreateModalOpen"
      class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/50 backdrop-blur-xs overflow-y-auto"
      @click.self="isCreateModalOpen = false"
    >
      <div class="bg-white rounded-3xl border border-slate-200 shadow-2xl max-w-xl w-full p-6 sm:p-8 space-y-6 my-8 animate-in fade-in zoom-in duration-150">
        <!-- Modal Header -->
        <div class="flex items-center justify-between pb-4 border-b border-slate-100">
          <div>
            <h3 class="text-xl font-black text-slate-900 tracking-tight flex items-center gap-2">
              <span>افزودن ماده غذایی به انبار آشپزخانه</span>
              <i class="fa-solid fa-bowl-food text-emerald-600 text-lg"></i>
            </h3>
            <p class="text-xs text-slate-500 mt-1">
              ثبت بلادرنگ در انبار بدون نیاز به رفرش صفحه (داینامیک)
            </p>
          </div>
          <button
            type="button"
            class="w-8 h-8 rounded-xl text-slate-400 hover:text-slate-600 hover:bg-slate-100 flex items-center justify-center transition-colors cursor-pointer"
            @click="isCreateModalOpen = false"
          >
            <i class="fa-solid fa-xmark text-sm"></i>
          </button>
        </div>

        <form @submit.prevent="submitCreateItem" class="space-y-5">
          <!-- 1. Category Selection / Creation Dropdown -->
          <div>
            <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-2">
              دسته‌بندی ماده غذایی (انتخاب یا تایپ دسته جدید)
            </label>
            <Select
              v-model="createForm.category_id"
              :options="parsedCategoryOptions"
              placeholder="انتخاب دسته‌بندی یا تایپ دسته جدید..."
              :searchable="true"
              :creatable="true"
              @change="onModalCategoryChange"
            />
            <p class="text-[11px] text-slate-400 mt-1.5">
              می‌توانید دسته موجود را انتخاب کنید یا در صورت عدم وجود، همان چیزی که تایپ کردید را انتخاب و ثبت کنید.
            </p>
          </div>

          <!-- 2. Food Item Selection / Creation Dropdown -->
          <div>
            <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-2">
              انتخاب یا ایجاد ماده غذایی <span class="text-rose-500">*</span>
            </label>
            <Select
              v-model="createForm.food_item_id"
              :options="currentModalFoodOptions"
              placeholder="جستجو، انتخاب یا تایپ نام ماده جدید..."
              :searchable="true"
              :creatable="true"
              @change="onModalFoodChange"
            />
            <p class="text-[11px] text-slate-400 mt-1.5">
              اگر ماده غذایی در لیست نبود، نام دلخواه خود را تایپ کرده و گزینه «افزودن» را کلیک کنید.
            </p>
          </div>

          <!-- Quantity & Dynamic Unit Input -->
          <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div>
              <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-2">
                مقدار موجودی <span class="text-rose-500">*</span>
              </label>
              <input
                v-model.number="createForm.quantity"
                type="number"
                step="any"
                min="0.0001"
                required
                placeholder="مثلاً 500 یا 2"
                class="w-full px-4 py-2.5 rounded-xl border border-slate-200 text-sm focus:outline-none focus:ring-2 focus:ring-emerald-500 font-medium"
              />
            </div>

            <div>
              <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-2">
                واحد اندازه‌گیری <span class="text-rose-500">*</span>
              </label>
              <Select
                v-model="createForm.unit_id"
                :options="currentModalUnitOptions"
                placeholder="-- انتخاب واحد --"
                :searchable="true"
              />
              <p class="text-[11px] text-emerald-600 font-semibold mt-1">
                واحدهای مجاز بر اساس نوع ماده انتخابی هماهنگ می‌شوند.
              </p>
            </div>
          </div>

          <!-- Minimum Alert Threshold & Expiration Date -->
          <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 pt-2 border-t border-slate-100">
            <div>
              <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-2">
                حداقل موجودی (آستانه هشدار کسری)
              </label>
              <input
                v-model.number="createForm.minimum_quantity"
                type="number"
                step="any"
                min="0"
                placeholder="مثلاً ۱ (وقتی موجودی به این مقدار رسید هشدار دهد)"
                class="w-full px-4 py-2.5 rounded-xl border border-slate-200 text-sm focus:outline-none focus:ring-2 focus:ring-emerald-500"
              />
              <p class="text-[11px] text-slate-400 mt-1">برای غیرفعال بودن مقدار ۰ بگذارید.</p>
            </div>

            <div>
              <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-2">
                تاریخ انقضا (اختیاری)
              </label>
              <DatePicker
                v-model="createForm.expiration_date"
                placeholder="انتخاب تاریخ انقضا..."
                :clearable="true"
              />
              <p class="text-[11px] text-slate-400 mt-1">به پیشنهاد غذاهای دارای مواد روبه‌انقضا کمک می‌کند (شمسی، میلادی، قمری).</p>
            </div>
          </div>

          <!-- Notes -->
          <div>
            <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-2">
              محل نگهداری / یادداشت (اختیاری)
            </label>
            <input
              v-model="createForm.notes"
              type="text"
              placeholder="مثلاً طبقه بالای یخچال، قفسه انبار، برند محصول..."
              class="w-full px-4 py-2.5 rounded-xl border border-slate-200 text-sm focus:outline-none focus:ring-2 focus:ring-emerald-500"
            />
          </div>

          <!-- Modal Actions -->
          <div class="pt-4 border-t border-slate-100 flex items-center justify-end space-x-3 space-x-reverse">
            <button
              type="button"
              class="px-4 py-2.5 rounded-xl border border-slate-200 text-slate-700 text-xs font-bold hover:bg-slate-50 transition-colors cursor-pointer"
              @click="isCreateModalOpen = false"
            >
              انصراف
            </button>
            <button
              type="submit"
              :disabled="createLoading"
              class="inline-flex items-center justify-center gap-1.5 px-5 py-2.5 rounded-xl bg-emerald-600 text-white font-bold text-xs hover:bg-emerald-700 shadow-xs transition-colors cursor-pointer disabled:opacity-50"
            >
              <i v-if="createLoading" class="fa-solid fa-spinner fa-spin text-xs"></i>
              <span>ثبت در انبار</span>
            </button>
          </div>
        </form>
      </div>
    </div>

    <!-- MODAL 2: Edit Existing Inventory Item -->
    <div
      v-if="isEditModalOpen"
      class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/50 backdrop-blur-xs overflow-y-auto"
      @click.self="isEditModalOpen = false"
    >
      <div class="bg-white rounded-3xl border border-slate-200 shadow-2xl max-w-lg w-full p-6 sm:p-8 space-y-5 my-8 animate-in fade-in zoom-in duration-150">
        <div class="flex items-center justify-between pb-3 border-b border-slate-100">
          <div>
            <h3 class="text-base font-bold text-slate-900">ویرایش موجودی: {{ editForm.food_name }}</h3>
            <p class="text-xs text-slate-400">به‌روزرسانی بدون رفرش صفحه</p>
          </div>
          <button
            type="button"
            class="w-8 h-8 rounded-xl text-slate-400 hover:text-slate-600 hover:bg-slate-100 flex items-center justify-center transition-colors cursor-pointer"
            @click="isEditModalOpen = false"
          >
            <i class="fa-solid fa-xmark text-sm"></i>
          </button>
        </div>

        <form @submit.prevent="submitEditItem" class="space-y-4">
          <div class="grid grid-cols-2 gap-3">
            <div>
              <label class="block text-xs font-bold text-slate-700 mb-1">مقدار موجودی *</label>
              <input
                v-model.number="editForm.quantity"
                type="number"
                step="any"
                min="0"
                required
                class="w-full px-3.5 py-2 rounded-xl border border-slate-200 text-sm focus:ring-2 focus:ring-emerald-500"
              />
            </div>

            <div>
              <label class="block text-xs font-bold text-slate-700 mb-1">واحد اندازه‌گیری *</label>
              <Select
                v-model="editForm.unit_id"
                :options="editForm.allowed_units"
                placeholder="-- انتخاب واحد --"
                :searchable="true"
              />
            </div>
          </div>

          <div class="grid grid-cols-2 gap-3">
            <div>
              <label class="block text-xs font-bold text-slate-700 mb-1">آستانه هشدار اتمام</label>
              <input
                v-model.number="editForm.minimum_quantity"
                type="number"
                step="any"
                min="0"
                placeholder="۰"
                class="w-full px-3.5 py-2 rounded-xl border border-slate-200 text-sm focus:ring-2 focus:ring-emerald-500"
              />
            </div>

            <div>
              <label class="block text-xs font-bold text-slate-700 mb-1">تاریخ انقضا</label>
              <DatePicker
                v-model="editForm.expiration_date"
                placeholder="انتخاب تاریخ انقضا..."
                :clearable="true"
              />
            </div>
          </div>

          <div>
            <label class="block text-xs font-bold text-slate-700 mb-1">یادداشت و محل نگهداری</label>
            <input
              v-model="editForm.notes"
              type="text"
              placeholder="مثلاً قفسه وسط، کابینت مواد خشک..."
              class="w-full px-3.5 py-2 rounded-xl border border-slate-200 text-sm focus:ring-2 focus:ring-emerald-500"
            />
          </div>

          <div class="flex items-center justify-end gap-2.5 pt-3 border-t border-slate-100">
            <button
              type="button"
              class="px-4 py-2 rounded-xl text-xs font-bold text-slate-600 hover:bg-slate-100 transition-colors cursor-pointer"
              @click="isEditModalOpen = false"
            >
              انصراف
            </button>
            <button
              type="submit"
              :disabled="editLoading"
              class="px-5 py-2.5 rounded-xl text-xs font-bold text-white bg-emerald-600 hover:bg-emerald-700 shadow-xs cursor-pointer flex items-center gap-1.5 disabled:opacity-50"
            >
              <i v-if="editLoading" class="fa-solid fa-spinner fa-spin text-xs"></i>
              <span>ذخیره تغییرات</span>
            </button>
          </div>
        </form>
      </div>
    </div>
  </div>
</template>
