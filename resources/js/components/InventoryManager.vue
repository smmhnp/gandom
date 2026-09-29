<script setup>
import { ref, computed, reactive } from 'vue';

const props = defineProps({
  initialItems: {
    type: [Array, String],
    default: () => [],
  },
  categories: {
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

// Helpers to parse JSON props if passed as JSON strings from Blade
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

// Data State
const items = ref(parseProp(props.initialItems));
const categoriesList = computed(() => parseProp(props.categories));
const foodsList = computed(() => parseProp(props.availableFoods));
const unitsList = computed(() => parseProp(props.allUnits));

// Filter State
const searchQuery = ref('');
const selectedCategory = ref('');
const quickFilter = ref(''); // '' | 'low_stock' | 'expiring_soon'
const sortBy = ref('category');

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

// Modal State: Create Item
const isCreateModalOpen = ref(false);
const createLoading = ref(false);
const createForm = reactive({
  food_item_id: '',
  quantity: 1,
  unit_id: '',
  minimum_quantity: 0,
  expiration_date: '',
  notes: '',
});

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

// Allowed units for the create form based on selected food
const createAllowedUnits = computed(() => {
  if (!createForm.food_item_id) return unitsList.value;
  const food = foodsList.value.find((f) => String(f.id) === String(createForm.food_item_id));
  if (food && food.allowed_units && food.allowed_units.length > 0) {
    return food.allowed_units;
  }
  return unitsList.value;
});

const handleFoodSelectionChange = () => {
  const food = foodsList.value.find((f) => String(f.id) === String(createForm.food_item_id));
  if (food) {
    createForm.unit_id = food.default_unit_id || (food.allowed_units?.[0]?.id ?? '');
  }
};

const openCreateModal = () => {
  createForm.food_item_id = foodsList.value[0]?.id || '';
  handleFoodSelectionChange();
  createForm.quantity = 1;
  createForm.minimum_quantity = 0;
  createForm.expiration_date = '';
  createForm.notes = '';
  isCreateModalOpen.value = true;
};

const submitCreateItem = async () => {
  if (!createForm.food_item_id || !createForm.unit_id || createForm.quantity <= 0) {
    showToast('لطفاً ماده غذایی، واحد و مقدار معتبر را مشخص کنید.', 'error');
    return;
  }

  createLoading.value = true;
  try {
    const res = await fetch('/inventory', {
      method: 'POST',
      headers: {
        'Content-Type': 'application/json',
        'Accept': 'application/json',
        'X-CSRF-TOKEN': props.csrfToken,
      },
      body: JSON.stringify(createForm),
    });

    const data = await res.json();
    if (res.ok && data.success) {
      // Check if item already existed and was increased, or is new
      const existingIdx = items.value.findIndex((i) => i.id === data.item.id);
      if (existingIdx > -1) {
        items.value[existingIdx] = data.item;
      } else {
        items.value.unshift(data.item);
      }
      isCreateModalOpen.value = false;
      showToast(data.message || 'ماده اولیه با موفقیت ثبت شد.');
    } else {
      showToast(data.message || 'خطا در ثبت اطلاعات.', 'error');
    }
  } catch (err) {
    showToast('خطای ارتباط با سرور. لطفاً مجدداً تلاش کنید.', 'error');
  } finally {
    createLoading.value = false;
  }
};

const openEditModal = (item) => {
  editForm.id = item.id;
  editForm.food_name = item.food_name;
  editForm.quantity = item.quantity;
  editForm.unit_id = item.unit_id;
  editForm.minimum_quantity = item.minimum_quantity || 0;
  editForm.expiration_date = item.expiration_date || '';
  editForm.notes = item.notes || '';

  // Allowed units
  const food = foodsList.value.find((f) => String(f.id) === String(item.food_item_id));
  editForm.allowed_units = food?.allowed_units?.length ? food.allowed_units : unitsList.value;

  isEditModalOpen.value = true;
};

const submitEditItem = async () => {
  if (!editForm.id || editForm.quantity <= 0) {
    showToast('مقدار موجودی باید بزرگتر از صفر باشد.', 'error');
    return;
  }

  editLoading.value = true;
  try {
    const res = await fetch(`/inventory/${editForm.id}`, {
      method: 'PUT',
      headers: {
        'Content-Type': 'application/json',
        'Accept': 'application/json',
        'X-CSRF-TOKEN': props.csrfToken,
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
        'Accept': 'application/json',
        'X-CSRF-TOKEN': props.csrfToken,
      },
      body: JSON.stringify({
        action,
        amount,
      }),
    });

    const data = await res.json();
    if (res.ok && data.success) {
      // Update item in place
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
        'Accept': 'application/json',
        'X-CSRF-TOKEN': props.csrfToken,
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

// Filtering & Grouping
const filteredItems = computed(() => {
  return items.value.filter((item) => {
    // Search
    if (searchQuery.value.trim()) {
      const q = searchQuery.value.trim().toLowerCase();
      const matchName = item.food_name?.toLowerCase().includes(q);
      const matchCat = item.category_name?.toLowerCase().includes(q);
      const matchNotes = item.notes?.toLowerCase().includes(q);
      if (!matchName && !matchCat && !matchNotes) return false;
    }

    // Category
    if (selectedCategory.value) {
      if (String(item.category_id) !== String(selectedCategory.value)) {
        return false;
      }
    }

    // Quick filter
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
    const cat = item.category_name || 'سایر اقلام';
    if (!groups[cat]) {
      groups[cat] = [];
    }
    groups[cat].push(item);
  });
  return groups;
});

const stats = computed(() => {
  return {
    total: items.value.length,
    lowStock: items.value.filter((i) => i.is_low_stock).length,
    expiring: items.value.filter((i) => i.is_expiring_soon).length,
  };
});
</script>

<template>
  <div class="space-y-6" dir="rtl">
    <!-- Floating Toast Notification -->
    <transition
      enter-active-class="transform transition ease-out duration-300"
      enter-from-class="translate-y-2 opacity-0"
      enter-to-class="translate-y-0 opacity-100"
      leave-active-class="transition ease-in duration-200"
      leave-from-class="opacity-100"
      leave-to-class="opacity-0"
    >
      <div
        v-if="toast.show"
        class="fixed bottom-5 left-5 z-50 flex items-center gap-3 px-4 py-3 rounded-2xl shadow-xl text-sm font-bold border transition-all"
        :class="toast.type === 'error' ? 'bg-rose-50 text-rose-800 border-rose-200 shadow-rose-500/10' : 'bg-emerald-50 text-emerald-800 border-emerald-200 shadow-emerald-500/10'"
      >
        <i :class="toast.type === 'error' ? 'fa-solid fa-circle-exclamation text-rose-600' : 'fa-solid fa-circle-check text-emerald-600'"></i>
        <span>{{ toast.message }}</span>
      </div>
    </transition>

    <!-- Page Header & Action Bar -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
      <div>
        <h1 class="text-2xl sm:text-3xl font-black text-slate-900 tracking-tight flex items-center gap-2">
          <span>موجودی انبار آشپزخانه</span>
          <i class="fa-solid fa-boxes-stacked text-emerald-600 text-xl"></i>
        </h1>
        <p class="text-sm text-slate-500 mt-1">مدیریت بلادرنگ مواد اولیه بر اساس دسته‌بندی، مقدار و تاریخ انقضا.</p>
      </div>

      <div class="flex items-center gap-2.5">
        <a
          :href="historyUrl"
          class="inline-flex items-center justify-center font-bold tracking-tight rounded-xl transition-all px-4 py-2 text-sm bg-white hover:bg-slate-50 text-slate-700 border border-slate-200 shadow-xs cursor-pointer"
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
            class="w-full pr-10 pl-4 py-2 rounded-xl border border-slate-200 text-sm focus:outline-none focus:ring-2 focus:ring-emerald-500"
          />
        </div>

        <!-- Category Filter -->
        <div class="w-full md:w-64">
          <select
            v-model="selectedCategory"
            class="w-full px-3.5 py-2 rounded-xl border border-slate-200 text-sm focus:outline-none focus:ring-2 focus:ring-emerald-500 bg-white text-slate-800"
          >
            <option value="">همه دسته‌بندی‌ها</option>
            <option
              v-for="cat in categoriesList"
              :key="cat.id"
              :value="cat.id"
            >
              {{ cat.persian_name || cat.name }}
            </option>
          </select>
        </div>

        <!-- Clear Search/Filter Button -->
        <div v-if="searchQuery || selectedCategory || quickFilter" class="flex items-center">
          <button
            type="button"
            class="p-2 text-slate-400 hover:text-slate-600 rounded-lg hover:bg-slate-100 cursor-pointer"
            title="پاکسازی فیلترها"
            @click="searchQuery = ''; selectedCategory = ''; quickFilter = '';"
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
          همه اقلام ({{ stats.total }})
        </button>

        <button
          type="button"
          class="px-2.5 py-1 rounded-lg font-semibold border transition-colors cursor-pointer"
          :class="quickFilter === 'low_stock' ? 'bg-amber-100 text-amber-800 border-amber-300' : 'bg-slate-50 text-slate-600 border-slate-200 hover:bg-slate-100'"
          @click="quickFilter = quickFilter === 'low_stock' ? '' : 'low_stock'"
        >
          <i class="fa-solid fa-triangle-exclamation ml-1"></i> رو به اتمام ({{ stats.lowStock }})
        </button>

        <button
          type="button"
          class="px-2.5 py-1 rounded-lg font-semibold border transition-colors cursor-pointer"
          :class="quickFilter === 'expiring_soon' ? 'bg-rose-100 text-rose-800 border-rose-300' : 'bg-slate-50 text-slate-600 border-slate-200 hover:bg-slate-100'"
          @click="quickFilter = quickFilter === 'expiring_soon' ? '' : 'expiring_soon'"
        >
          <i class="fa-solid fa-hourglass-half ml-1"></i> در آستانه انقضا ({{ stats.expiring }})
        </button>
      </div>
    </div>

    <!-- Inventory List Grouped by Category -->
    <div v-if="Object.keys(groupedItems).length > 0" class="space-y-6">
      <div
        v-for="(catItems, catName) in groupedItems"
        :key="catName"
        class="bg-white rounded-2xl border border-slate-200/80 shadow-xs overflow-hidden"
      >
        <div class="px-6 py-3.5 bg-slate-50 border-b border-slate-200/80 flex items-center justify-between">
          <h2 class="text-sm font-bold text-slate-800 tracking-wider flex items-center gap-2">
            <span>{{ catName }}</span>
            <span class="text-xs px-2 py-0.5 rounded-full bg-slate-200 text-slate-700 font-bold">
              {{ catItems.length }} قلم
            </span>
          </h2>
        </div>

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

    <!-- MODAL 1: Create New Inventory Item -->
    <div
      v-if="isCreateModalOpen"
      class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/40 backdrop-blur-xs"
      @click.self="isCreateModalOpen = false"
    >
      <div class="bg-white rounded-3xl border border-slate-200 shadow-2xl max-w-lg w-full p-6 sm:p-8 space-y-5 animate-in fade-in zoom-in duration-150">
        <div class="flex items-center justify-between pb-3 border-b border-slate-100">
          <div class="flex items-center gap-2.5">
            <div class="w-9 h-9 rounded-xl bg-emerald-50 text-emerald-700 flex items-center justify-center text-base">
              <i class="fa-solid fa-plus"></i>
            </div>
            <div>
              <h3 class="text-base font-bold text-slate-900">افزودن ماده اولیه به انبار</h3>
              <p class="text-xs text-slate-400">ثبت بدون رفرش صفحه (داینامیک)</p>
            </div>
          </div>
          <button
            type="button"
            class="p-1 rounded-lg text-slate-400 hover:text-slate-600 hover:bg-slate-100 cursor-pointer"
            @click="isCreateModalOpen = false"
          >
            <i class="fa-solid fa-xmark text-sm"></i>
          </button>
        </div>

        <form @submit.prevent="submitCreateItem" class="space-y-4">
          <!-- Food Item Selection -->
          <div>
            <label class="block text-xs font-bold text-slate-700 mb-1">انتخاب ماده غذایی *</label>
            <select
              v-model="createForm.food_item_id"
              required
              class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 text-sm focus:ring-2 focus:ring-emerald-500 bg-white"
              @change="handleFoodSelectionChange"
            >
              <option
                v-for="food in foodsList"
                :key="food.id"
                :value="food.id"
              >
                {{ food.name }} ({{ food.category?.name || 'غذا' }})
              </option>
            </select>
          </div>

          <!-- Quantity and Unit Row -->
          <div class="grid grid-cols-2 gap-3">
            <div>
              <label class="block text-xs font-bold text-slate-700 mb-1">مقدار موجودی *</label>
              <input
                v-model.number="createForm.quantity"
                type="number"
                step="any"
                min="0.001"
                required
                class="w-full px-3.5 py-2 rounded-xl border border-slate-200 text-sm focus:ring-2 focus:ring-emerald-500"
              />
            </div>

            <div>
              <label class="block text-xs font-bold text-slate-700 mb-1">واحد اندازه‌گیری *</label>
              <select
                v-model="createForm.unit_id"
                required
                class="w-full px-3.5 py-2 rounded-xl border border-slate-200 text-sm focus:ring-2 focus:ring-emerald-500 bg-white"
              >
                <option
                  v-for="u in createAllowedUnits"
                  :key="u.id"
                  :value="u.id"
                >
                  {{ u.name || u.symbol }} ({{ u.symbol }})
                </option>
              </select>
            </div>
          </div>

          <!-- Minimum Stock Alert & Expiration Date -->
          <div class="grid grid-cols-2 gap-3">
            <div>
              <label class="block text-xs font-bold text-slate-700 mb-1">آستانه هشدار اتمام</label>
              <input
                v-model.number="createForm.minimum_quantity"
                type="number"
                step="any"
                min="0"
                placeholder="۰"
                class="w-full px-3.5 py-2 rounded-xl border border-slate-200 text-sm focus:ring-2 focus:ring-emerald-500"
              />
            </div>

            <div>
              <label class="block text-xs font-bold text-slate-700 mb-1">تاریخ انقضا</label>
              <input
                v-model="createForm.expiration_date"
                type="date"
                class="w-full px-3.5 py-2 rounded-xl border border-slate-200 text-sm focus:ring-2 focus:ring-emerald-500"
              />
            </div>
          </div>

          <!-- Notes -->
          <div>
            <label class="block text-xs font-bold text-slate-700 mb-1">یادداشت و محل نگهداری</label>
            <input
              v-model="createForm.notes"
              type="text"
              placeholder="مثلاً طبقه دوم یخچال یا کابینت ادویه‌ها"
              class="w-full px-3.5 py-2 rounded-xl border border-slate-200 text-sm focus:ring-2 focus:ring-emerald-500"
            />
          </div>

          <!-- Modal Actions -->
          <div class="flex items-center justify-end gap-2.5 pt-3 border-t border-slate-100">
            <button
              type="button"
              class="px-4 py-2 rounded-xl text-xs font-bold text-slate-600 hover:bg-slate-100 transition-colors cursor-pointer"
              @click="isCreateModalOpen = false"
            >
              انصراف
            </button>
            <button
              type="submit"
              :disabled="createLoading"
              class="px-5 py-2.5 rounded-xl text-xs font-bold text-white bg-emerald-600 hover:bg-emerald-700 shadow-xs cursor-pointer flex items-center gap-1.5 disabled:opacity-50"
            >
              <i v-if="createLoading" class="fa-solid fa-spinner fa-spin"></i>
              <span>ثبت در انبار</span>
            </button>
          </div>
        </form>
      </div>
    </div>

    <!-- MODAL 2: Edit Existing Inventory Item -->
    <div
      v-if="isEditModalOpen"
      class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/40 backdrop-blur-xs"
      @click.self="isEditModalOpen = false"
    >
      <div class="bg-white rounded-3xl border border-slate-200 shadow-2xl max-w-lg w-full p-6 sm:p-8 space-y-5 animate-in fade-in zoom-in duration-150">
        <div class="flex items-center justify-between pb-3 border-b border-slate-100">
          <div class="flex items-center gap-2.5">
            <div class="w-9 h-9 rounded-xl bg-amber-50 text-amber-700 flex items-center justify-center text-base">
              <i class="fa-solid fa-pen-to-square"></i>
            </div>
            <div>
              <h3 class="text-base font-bold text-slate-900">ویرایش موجودی: {{ editForm.food_name }}</h3>
              <p class="text-xs text-slate-400">به‌روزرسانی سریع مشخصات کالا در انبار</p>
            </div>
          </div>
          <button
            type="button"
            class="p-1 rounded-lg text-slate-400 hover:text-slate-600 hover:bg-slate-100 cursor-pointer"
            @click="isEditModalOpen = false"
          >
            <i class="fa-solid fa-xmark text-sm"></i>
          </button>
        </div>

        <form @submit.prevent="submitEditItem" class="space-y-4">
          <!-- Quantity and Unit -->
          <div class="grid grid-cols-2 gap-3">
            <div>
              <label class="block text-xs font-bold text-slate-700 mb-1">موجودی فعلی *</label>
              <input
                v-model.number="editForm.quantity"
                type="number"
                step="any"
                min="0.001"
                required
                class="w-full px-3.5 py-2 rounded-xl border border-slate-200 text-sm focus:ring-2 focus:ring-emerald-500"
              />
            </div>

            <div>
              <label class="block text-xs font-bold text-slate-700 mb-1">واحد اندازه‌گیری *</label>
              <select
                v-model="editForm.unit_id"
                required
                class="w-full px-3.5 py-2 rounded-xl border border-slate-200 text-sm focus:ring-2 focus:ring-emerald-500 bg-white"
              >
                <option
                  v-for="u in editForm.allowed_units"
                  :key="u.id"
                  :value="u.id"
                >
                  {{ u.name || u.symbol }} ({{ u.symbol }})
                </option>
              </select>
            </div>
          </div>

          <!-- Minimum Stock Alert & Expiration Date -->
          <div class="grid grid-cols-2 gap-3">
            <div>
              <label class="block text-xs font-bold text-slate-700 mb-1">آستانه هشدار کسری</label>
              <input
                v-model.number="editForm.minimum_quantity"
                type="number"
                step="any"
                min="0"
                class="w-full px-3.5 py-2 rounded-xl border border-slate-200 text-sm focus:ring-2 focus:ring-emerald-500"
              />
            </div>

            <div>
              <label class="block text-xs font-bold text-slate-700 mb-1">تاریخ انقضا</label>
              <input
                v-model="editForm.expiration_date"
                type="date"
                class="w-full px-3.5 py-2 rounded-xl border border-slate-200 text-sm focus:ring-2 focus:ring-emerald-500"
              />
            </div>
          </div>

          <!-- Notes -->
          <div>
            <label class="block text-xs font-bold text-slate-700 mb-1">یادداشت / محل نگهداری</label>
            <input
              v-model="editForm.notes"
              type="text"
              class="w-full px-3.5 py-2 rounded-xl border border-slate-200 text-sm focus:ring-2 focus:ring-emerald-500"
            />
          </div>

          <!-- Actions -->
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
              <i v-if="editLoading" class="fa-solid fa-spinner fa-spin"></i>
              <span>ذخیره تغییرات</span>
            </button>
          </div>
        </form>
      </div>
    </div>
  </div>
</template>
