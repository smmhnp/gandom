<script setup>
import { ref, computed, reactive } from 'vue';

const props = defineProps({
  initialUsers: {
    type: [Array, String],
    default: () => [],
  },
  currentUserId: {
    type: [Number, String],
    default: null,
  },
  csrfToken: {
    type: String,
    required: true,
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

// Users data state
const users = ref(parseProp(props.initialUsers));

// Filter & Search state
const searchQuery = ref('');
const selectedStatus = ref('');
const selectedRole = ref('');

// Toast notification state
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

// Modal 1: Create User
const isCreateModalOpen = ref(false);
const createLoading = ref(false);
const createForm = reactive({
  name: '',
  email: '',
  password: '',
  password_confirmation: '',
  role: 'user',
  is_active: true,
});

const openCreateModal = () => {
  createForm.name = '';
  createForm.email = '';
  createForm.password = '';
  createForm.password_confirmation = '';
  createForm.role = 'user';
  createForm.is_active = true;
  isCreateModalOpen.value = true;
};

const submitCreateUser = async () => {
  if (!createForm.name.trim() || !createForm.email.trim() || !createForm.password) {
    showToast('لطفاً تمامی فیلدهای الزامی را تکمیل کنید.', 'error');
    return;
  }

  if (createForm.password.length < 12) {
    showToast('رمز عبور باید دست‌کم ۱۲ نویسه داشته باشد.', 'error');
    return;
  }

  if (createForm.password !== createForm.password_confirmation) {
    showToast('رمز عبور با تکرار آن مطابقت ندارد.', 'error');
    return;
  }

  createLoading.value = true;

  try {
    const res = await fetch('/users', {
      method: 'POST',
      headers: {
        'Content-Type': 'application/json',
        Accept: 'application/json',
        'X-CSRF-TOKEN': props.csrfToken,
        'X-Requested-With': 'XMLHttpRequest',
      },
      body: JSON.stringify({
        name: createForm.name.trim(),
        email: createForm.email.trim(),
        password: createForm.password,
        password_confirmation: createForm.password_confirmation,
        role: createForm.role,
        is_active: createForm.is_active,
      }),
    });

    const data = await res.json();
    if (res.ok && data.success) {
      users.value.unshift(data.user);
      isCreateModalOpen.value = false;
      showToast(data.message || 'کاربر جدید با موفقیت ثبت شد.');
    } else {
      showToast(data.message || (data.errors ? Object.values(data.errors)[0][0] : 'خطا در ثبت کاربر.'), 'error');
    }
  } catch (err) {
    showToast('خطای ارتباط با سرور.', 'error');
  } finally {
    createLoading.value = false;
  }
};

// Modal 2: Edit User
const isEditModalOpen = ref(false);
const editLoading = ref(false);
const editForm = reactive({
  id: null,
  name: '',
  email: '',
  password: '',
  role: 'user',
  is_active: true,
});

const openEditModal = (u) => {
  editForm.id = u.id;
  editForm.name = u.name;
  editForm.email = u.email;
  editForm.password = '';
  editForm.role = u.role || 'user';
  editForm.is_active = Boolean(u.is_active);
  isEditModalOpen.value = true;
};

const submitEditUser = async () => {
  if (!editForm.id) return;
  if (editForm.password.trim() && editForm.password.length < 12) {
    showToast('رمز عبور باید دست‌کم ۱۲ نویسه داشته باشد.', 'error');
    return;
  }
  editLoading.value = true;

  try {
    const payload = {
      name: editForm.name.trim(),
      email: editForm.email.trim(),
      role: editForm.role,
      is_active: editForm.is_active,
    };
    if (editForm.password.trim()) {
      payload.password = editForm.password;
    }

    const res = await fetch(`/users/${editForm.id}`, {
      method: 'PUT',
      headers: {
        'Content-Type': 'application/json',
        Accept: 'application/json',
        'X-CSRF-TOKEN': props.csrfToken,
        'X-Requested-With': 'XMLHttpRequest',
      },
      body: JSON.stringify(payload),
    });

    const data = await res.json();
    if (res.ok && data.success) {
      const idx = users.value.findIndex((u) => u.id === data.user.id);
      if (idx > -1) {
        users.value[idx] = data.user;
      }
      isEditModalOpen.value = false;
      showToast(data.message || 'اطلاعات کاربر با موفقیت به‌روزرسانی شد.');
    } else {
      showToast(data.message || (data.errors ? Object.values(data.errors)[0][0] : 'خطا در ویرایش اطلاعات.'), 'error');
    }
  } catch (err) {
    showToast('خطای ارتباط با سرور.', 'error');
  } finally {
    editLoading.value = false;
  }
};

// Quick Toggle Active / Inactive
const togglingIds = ref(new Set());

const toggleUserActive = async (u) => {
  if (u.is_current_user || String(u.id) === String(props.currentUserId)) {
    showToast('امکان غیرفعال کردن حساب کاربری خودتان وجود ندارد.', 'error');
    return;
  }

  if (togglingIds.value.has(u.id)) return;
  togglingIds.value.add(u.id);

  try {
    const res = await fetch(`/users/${u.id}/toggle-active`, {
      method: 'POST',
      headers: {
        'Content-Type': 'application/json',
        Accept: 'application/json',
        'X-CSRF-TOKEN': props.csrfToken,
        'X-Requested-With': 'XMLHttpRequest',
      },
      body: JSON.stringify({ is_active: !u.is_active }),
    });

    const data = await res.json();
    if (res.ok && data.success) {
      u.is_active = data.is_active;
      showToast(data.message);
    } else {
      showToast(data.message || 'خطا در تغییر وضعیت کاربر.', 'error');
    }
  } catch (err) {
    showToast('خطای ارتباط با سرور.', 'error');
  } finally {
    togglingIds.value.delete(u.id);
  }
};

// Delete User
const deleteUser = async (u) => {
  if (u.is_current_user || String(u.id) === String(props.currentUserId)) {
    showToast('شما نمی‌توانید حساب کاربری جاری خود را حذف کنید.', 'error');
    return;
  }

  if (!confirm(`آیا از حذف حساب کاربری «${u.name}» اطمینان دارید؟ این عمل غیرقابل بازگشت است.`)) {
    return;
  }

  try {
    const res = await fetch(`/users/${u.id}`, {
      method: 'DELETE',
      headers: {
        Accept: 'application/json',
        'X-CSRF-TOKEN': props.csrfToken,
        'X-Requested-With': 'XMLHttpRequest',
      },
    });

    const data = await res.json();
    if (res.ok && data.success) {
      users.value = users.value.filter((user) => user.id !== u.id);
      showToast(data.message || 'کاربر با موفقیت حذف شد.');
    } else {
      showToast(data.message || 'خطا در حذف کاربر.', 'error');
    }
  } catch (err) {
    showToast('خطای ارتباط با سرور.', 'error');
  }
};

// Statistics
const stats = computed(() => {
  return {
    total: users.value.length,
    active: users.value.filter((u) => u.is_active).length,
    inactive: users.value.filter((u) => !u.is_active).length,
  };
});

// Filtered list
const filteredUsers = computed(() => {
  return users.value.filter((u) => {
    // Search
    if (searchQuery.value.trim()) {
      const q = searchQuery.value.trim().toLowerCase();
      const matchName = u.name?.toLowerCase().includes(q);
      const matchEmail = u.email?.toLowerCase().includes(q);
      if (!matchName && !matchEmail) return false;
    }

    // Status filter
    if (selectedStatus.value === 'active' && !u.is_active) return false;
    if (selectedStatus.value === 'inactive' && u.is_active) return false;

    // Role filter
    if (selectedRole.value && u.role !== selectedRole.value) return false;

    return true;
  });
});

const hasActiveFilters = computed(() => {
  return Boolean(searchQuery.value.trim()) || Boolean(selectedStatus.value) || Boolean(selectedRole.value);
});

const clearFilters = () => {
  searchQuery.value = '';
  selectedStatus.value = '';
  selectedRole.value = '';
};
</script>

<template>
  <div class="space-y-6" dir="rtl">
    <!-- Floating Toast Notification -->
    <div
      v-if="toast.show"
      class="fixed bottom-5 left-5 z-50 flex items-center gap-3 px-5 py-3 rounded-2xl shadow-xl transition-all duration-300"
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
          <span>مدیریت کاربران سامانه</span>
          <i class="fa-solid fa-users-gear text-emerald-600 text-xl"></i>
        </h1>
        <p class="text-sm text-slate-500 mt-1">
          ایجاد، ویرایش، مدیریت نقش‌ها و فعال یا غیرفعال‌سازی دسترسی کاربران بدون نیاز به رفرش صفحه.
        </p>
      </div>

      <div class="flex items-center gap-2.5">
        <button
          type="button"
          class="inline-flex items-center justify-center font-bold rounded-xl px-4 py-2 text-sm bg-emerald-600 hover:bg-emerald-700 text-white shadow-emerald-600/20 shadow-xs cursor-pointer transition-colors active:scale-95"
          @click="openCreateModal"
        >
          <i class="fa-solid fa-user-plus ml-1.5"></i>
          تعریف کاربر جدید
        </button>
      </div>
    </div>

    <!-- Stats Bar -->
    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
      <div class="bg-white p-5 rounded-2xl border border-slate-200/80 shadow-xs flex items-center justify-between">
        <div>
          <p class="text-xs font-bold text-slate-400 uppercase tracking-wider">کل کاربران</p>
          <p class="text-2xl font-black text-slate-900 mt-1">{{ stats.total }} نفر</p>
        </div>
        <div class="w-12 h-12 rounded-xl bg-slate-100 text-slate-600 flex items-center justify-center text-xl">
          <i class="fa-solid fa-users"></i>
        </div>
      </div>

      <div class="bg-white p-5 rounded-2xl border border-slate-200/80 shadow-xs flex items-center justify-between">
        <div>
          <p class="text-xs font-bold text-emerald-600 uppercase tracking-wider">کاربران فعال</p>
          <p class="text-2xl font-black text-emerald-700 mt-1">{{ stats.active }} نفر</p>
        </div>
        <div class="w-12 h-12 rounded-xl bg-emerald-50 text-emerald-600 flex items-center justify-center text-xl">
          <i class="fa-solid fa-user-check"></i>
        </div>
      </div>

      <div class="bg-white p-5 rounded-2xl border border-slate-200/80 shadow-xs flex items-center justify-between">
        <div>
          <p class="text-xs font-bold text-rose-500 uppercase tracking-wider">کاربران غیرفعال</p>
          <p class="text-2xl font-black text-rose-600 mt-1">{{ stats.inactive }} نفر</p>
        </div>
        <div class="w-12 h-12 rounded-xl bg-rose-50 text-rose-500 flex items-center justify-center text-xl">
          <i class="fa-solid fa-user-slash"></i>
        </div>
      </div>
    </div>

    <!-- Search & Filter Toolbar -->
    <div class="bg-white p-4 rounded-2xl border border-slate-200/80 shadow-xs">
      <div class="flex flex-col md:flex-row md:items-center gap-3">
        <!-- Search -->
        <div class="relative flex-1">
          <div class="absolute inset-y-0 right-0 pr-3.5 flex items-center pointer-events-none text-slate-400">
            <i class="fa-solid fa-magnifying-glass text-sm"></i>
          </div>
          <input
            v-model="searchQuery"
            type="text"
            placeholder="جستجوی کاربر بر اساس نام یا نشانی ایمیل..."
            class="w-full pr-10 pl-4 py-2.5 rounded-xl border border-slate-200 text-sm focus:outline-none focus:ring-2 focus:ring-emerald-500 text-slate-800 placeholder-slate-400"
          />
        </div>

        <!-- Status Filter -->
        <div class="w-full md:w-48">
          <select
            v-model="selectedStatus"
            class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 text-sm bg-white text-slate-800 font-medium focus:outline-none focus:ring-2 focus:ring-emerald-500 cursor-pointer shadow-2xs"
          >
            <option value="">همه وضعیت‌ها</option>
            <option value="active">فقط فعال</option>
            <option value="inactive">فقط غیرفعال</option>
          </select>
        </div>

        <!-- Role Filter -->
        <div class="w-full md:w-48">
          <select
            v-model="selectedRole"
            class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 text-sm bg-white text-slate-800 font-medium focus:outline-none focus:ring-2 focus:ring-emerald-500 cursor-pointer shadow-2xs"
          >
            <option value="">همه نقش‌ها</option>
            <option value="admin">مدیر سیستم</option>
            <option value="chef">سرآشپز</option>
            <option value="user">کاربر عادی</option>
          </select>
        </div>

        <!-- Clear Filter -->
        <div v-if="hasActiveFilters" class="flex items-center">
          <button
            type="button"
            class="px-3 py-2 text-xs font-bold text-slate-500 hover:text-emerald-700 transition-colors"
            @click="clearFilters"
          >
            پاک‌سازی فیلترها
          </button>
        </div>
      </div>
    </div>

    <!-- Users Table -->
    <div v-if="filteredUsers.length > 0" class="bg-white rounded-2xl border border-slate-200/80 shadow-xs overflow-hidden">
      <div class="overflow-x-auto">
        <table class="w-full text-right text-sm text-slate-600">
          <thead class="bg-slate-50/80 text-[11px] font-bold text-slate-500 uppercase tracking-wider border-b border-slate-200/80">
            <tr>
              <th class="px-6 py-3.5">نام کاربر</th>
              <th class="px-6 py-3.5">نشانی ایمیل</th>
              <th class="px-4 py-3.5">نقش کاربری</th>
              <th class="px-4 py-3.5 text-center">وضعیت دسترسی</th>
              <th class="px-6 py-3.5">تاریخ ثبت</th>
              <th class="px-6 py-3.5 text-left">عملیات</th>
            </tr>
          </thead>
          <tbody class="divide-y divide-slate-100">
            <tr
              v-for="u in filteredUsers"
              :key="u.id"
              class="hover:bg-slate-50/60 transition-colors"
            >
              <!-- Name -->
              <td class="px-6 py-4 whitespace-nowrap">
                <div class="flex items-center gap-3">
                  <div
                    class="w-9 h-9 rounded-xl flex items-center justify-center font-bold text-xs"
                    :class="u.is_active ? 'bg-emerald-100 text-emerald-800' : 'bg-slate-100 text-slate-400'"
                  >
                    <i class="fa-solid fa-user"></i>
                  </div>
                  <div>
                    <span class="font-bold text-slate-900 block">{{ u.name }}</span>
                    <span
                      v-if="u.is_current_user || String(u.id) === String(currentUserId)"
                      class="text-[10px] font-bold text-emerald-600 bg-emerald-50 px-1.5 py-0.2 rounded"
                    >
                      (شما)
                    </span>
                  </div>
                </div>
              </td>

              <!-- Email -->
              <td class="px-6 py-4 font-mono text-xs text-slate-600 whitespace-nowrap" dir="ltr">
                {{ u.email }}
              </td>

              <!-- Role -->
              <td class="px-4 py-4 whitespace-nowrap">
                <span
                  class="inline-flex items-center px-2.5 py-0.5 rounded-lg text-xs font-bold"
                  :class="{
                    'bg-purple-100 text-purple-800': u.role === 'admin',
                    'bg-amber-100 text-amber-800': u.role === 'chef',
                    'bg-slate-100 text-slate-700': u.role !== 'admin' && u.role !== 'chef',
                  }"
                >
                  {{ u.role_label }}
                </span>
              </td>

              <!-- Active/Inactive Status Toggle -->
              <td class="px-4 py-4 text-center whitespace-nowrap">
                <button
                  type="button"
                  class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-bold transition-all cursor-pointer disabled:opacity-50 disabled:cursor-not-allowed"
                  :class="u.is_active ? 'bg-emerald-100 text-emerald-800 hover:bg-emerald-200' : 'bg-rose-100 text-rose-800 hover:bg-rose-200'"
                  :disabled="u.is_current_user || String(u.id) === String(currentUserId) || togglingIds.has(u.id)"
                  :title="u.is_current_user ? 'امکان تغییر وضعیت حساب خودتان وجود ندارد' : 'برای تغییر وضعیت کلیک کنید'"
                  @click="toggleUserActive(u)"
                >
                  <i v-if="togglingIds.has(u.id)" class="fa-solid fa-spinner fa-spin text-[10px]"></i>
                  <i v-else-if="u.is_active" class="fa-solid fa-check text-[10px]"></i>
                  <i v-else class="fa-solid fa-xmark text-[10px]"></i>
                  <span>{{ u.is_active ? 'فعال' : 'غیرفعال' }}</span>
                </button>
              </td>

              <!-- Created At -->
              <td class="px-6 py-4 text-xs text-slate-400 whitespace-nowrap">
                {{ u.created_at }}
              </td>

              <!-- Actions -->
              <td class="px-6 py-4 text-left whitespace-nowrap">
                <div class="flex items-center justify-end gap-1.5">
                  <button
                    type="button"
                    class="p-1.5 rounded-lg text-slate-400 hover:text-emerald-700 hover:bg-emerald-50 transition-colors cursor-pointer"
                    title="ویرایش مشخصات"
                    @click="openEditModal(u)"
                  >
                    <i class="fa-solid fa-pen-to-square"></i>
                  </button>

                  <button
                    type="button"
                    class="p-1.5 rounded-lg transition-colors cursor-pointer"
                    :class="u.is_current_user || String(u.id) === String(currentUserId) ? 'text-slate-200 cursor-not-allowed' : 'text-slate-400 hover:text-rose-600 hover:bg-rose-50'"
                    :disabled="u.is_current_user || String(u.id) === String(currentUserId)"
                    :title="u.is_current_user ? 'نمی‌توانید حساب خود را حذف کنید' : 'حذف کاربر'"
                    @click="deleteUser(u)"
                  >
                    <i class="fa-solid fa-trash-can"></i>
                  </button>
                </div>
              </td>
            </tr>
          </tbody>
        </table>
      </div>
    </div>

    <!-- Empty State -->
    <div
      v-else
      class="bg-white rounded-3xl border border-dashed border-slate-300 p-12 text-center my-6"
    >
      <div class="w-14 h-14 rounded-2xl bg-slate-100 text-slate-400 flex items-center justify-center text-2xl mx-auto mb-3">
        <i class="fa-solid fa-users"></i>
      </div>
      <h3 class="text-base font-bold text-slate-800 mb-1">کاربری یافت نشد</h3>
      <p class="text-xs text-slate-500 max-w-sm mx-auto mb-5">
        {{ hasActiveFilters ? 'موردی با جستجو یا فیلتر شما مطابقت نداشت.' : 'هنوز کاربری به جز کاربر پیش‌فرض ثبت نشده است.' }}
      </p>
      <button
        type="button"
        class="px-4 py-2 rounded-xl bg-emerald-600 text-white text-xs font-bold hover:bg-emerald-700 transition-colors cursor-pointer"
        @click="openCreateModal"
      >
        تعریف کاربر جدید
      </button>
    </div>

    <!-- MODAL 1: Create New User -->
    <div
      v-if="isCreateModalOpen"
      class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/50 backdrop-blur-xs overflow-y-auto"
      @click.self="isCreateModalOpen = false"
    >
      <div class="bg-white rounded-3xl border border-slate-200 shadow-2xl max-w-lg w-full p-6 sm:p-8 space-y-6 my-8 animate-in fade-in zoom-in duration-150">
        <div class="flex items-center justify-between pb-3 border-b border-slate-100">
          <div>
            <h3 class="text-xl font-black text-slate-900 tracking-tight flex items-center gap-2">
              <span>تعریف کاربر جدید</span>
              <i class="fa-solid fa-user-plus text-emerald-600 text-lg"></i>
            </h3>
            <p class="text-xs text-slate-400 mt-1">ایجاد حساب کاربری با دسترسی دلخواه (بدون رفرش صفحه)</p>
          </div>
          <button
            type="button"
            class="w-8 h-8 rounded-xl text-slate-400 hover:text-slate-600 hover:bg-slate-100 flex items-center justify-center transition-colors cursor-pointer"
            @click="isCreateModalOpen = false"
          >
            <i class="fa-solid fa-xmark text-sm"></i>
          </button>
        </div>

        <form @submit.prevent="submitCreateUser" class="space-y-4">
          <div>
            <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1">
              نام و نام‌خانوادگی <span class="text-rose-500">*</span>
            </label>
            <input
              v-model="createForm.name"
              type="text"
              required
              placeholder="مثلاً علی رضایی"
              class="w-full px-4 py-2.5 rounded-xl border border-slate-200 text-sm focus:outline-none focus:ring-2 focus:ring-emerald-500"
            />
          </div>

          <div>
            <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1">
              نشانی ایمیل <span class="text-rose-500">*</span>
            </label>
            <input
              v-model="createForm.email"
              type="email"
              required
              dir="ltr"
              placeholder="user@example.com"
              class="w-full px-4 py-2.5 rounded-xl border border-slate-200 text-sm focus:outline-none focus:ring-2 focus:ring-emerald-500 text-left"
            />
          </div>

          <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
            <div>
              <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1">
                رمز عبور <span class="text-rose-500">*</span>
              </label>
              <input
                v-model="createForm.password"
                type="password"
                required
                minlength="12"
                placeholder="حداقل ۱۲ نویسه"
                class="w-full px-4 py-2.5 rounded-xl border border-slate-200 text-sm focus:outline-none focus:ring-2 focus:ring-emerald-500 text-left"
                dir="ltr"
              />
            </div>

            <div>
              <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1">
                تکرار رمز عبور <span class="text-rose-500">*</span>
              </label>
              <input
                v-model="createForm.password_confirmation"
                type="password"
                required
                minlength="12"
                placeholder="تکرار همان رمز"
                class="w-full px-4 py-2.5 rounded-xl border border-slate-200 text-sm focus:outline-none focus:ring-2 focus:ring-emerald-500 text-left"
                dir="ltr"
              />
            </div>
          </div>

          <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
            <div>
              <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1">
                نقش کاربری
              </label>
              <select
                v-model="createForm.role"
                class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 text-sm bg-white font-medium focus:outline-none focus:ring-2 focus:ring-emerald-500 cursor-pointer"
              >
                <option value="user">کاربر عادی</option>
                <option value="chef">سرآشپز</option>
                <option value="admin">مدیر سیستم</option>
              </select>
            </div>

            <div>
              <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1">
                وضعیت حساب
              </label>
              <select
                v-model="createForm.is_active"
                class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 text-sm bg-white font-medium focus:outline-none focus:ring-2 focus:ring-emerald-500 cursor-pointer"
              >
                <option :value="true">فعال (امکان ورود)</option>
                <option :value="false">غیرفعال (مسدود)</option>
              </select>
            </div>
          </div>

          <div class="flex items-center justify-end gap-2.5 pt-4 border-t border-slate-100">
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
              class="inline-flex items-center gap-1.5 px-5 py-2.5 rounded-xl bg-emerald-600 text-white font-bold text-xs hover:bg-emerald-700 shadow-xs transition-colors cursor-pointer disabled:opacity-50"
            >
              <i v-if="createLoading" class="fa-solid fa-spinner fa-spin text-xs"></i>
              <span>ثبت کاربر</span>
            </button>
          </div>
        </form>
      </div>
    </div>

    <!-- MODAL 2: Edit User -->
    <div
      v-if="isEditModalOpen"
      class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/50 backdrop-blur-xs overflow-y-auto"
      @click.self="isEditModalOpen = false"
    >
      <div class="bg-white rounded-3xl border border-slate-200 shadow-2xl max-w-lg w-full p-6 sm:p-8 space-y-6 my-8 animate-in fade-in zoom-in duration-150">
        <div class="flex items-center justify-between pb-3 border-b border-slate-100">
          <div>
            <h3 class="text-xl font-black text-slate-900 tracking-tight flex items-center gap-2">
              <span>ویرایش مشخصات کاربر</span>
              <i class="fa-solid fa-user-pen text-emerald-600 text-lg"></i>
            </h3>
            <p class="text-xs text-slate-400 mt-1">تغییر نام، ایمیل، کلمه عبور یا وضعیت دسترسی</p>
          </div>
          <button
            type="button"
            class="w-8 h-8 rounded-xl text-slate-400 hover:text-slate-600 hover:bg-slate-100 flex items-center justify-center transition-colors cursor-pointer"
            @click="isEditModalOpen = false"
          >
            <i class="fa-solid fa-xmark text-sm"></i>
          </button>
        </div>

        <form @submit.prevent="submitEditUser" class="space-y-4">
          <div>
            <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1">
              نام و نام‌خانوادگی *
            </label>
            <input
              v-model="editForm.name"
              type="text"
              required
              class="w-full px-4 py-2.5 rounded-xl border border-slate-200 text-sm focus:outline-none focus:ring-2 focus:ring-emerald-500"
            />
          </div>

          <div>
            <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1">
              نشانی ایمیل *
            </label>
            <input
              v-model="editForm.email"
              type="email"
              required
              dir="ltr"
              class="w-full px-4 py-2.5 rounded-xl border border-slate-200 text-sm focus:outline-none focus:ring-2 focus:ring-emerald-500 text-left"
            />
          </div>

          <div>
            <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1">
              تغییر کلمه عبور (اختیاری)
            </label>
            <input
              v-model="editForm.password"
              type="password"
              placeholder="در صورت عدم تمایل به تغییر، خالی بگذارید"
              minlength="12"
              class="w-full px-4 py-2.5 rounded-xl border border-slate-200 text-sm focus:outline-none focus:ring-2 focus:ring-emerald-500 text-left"
              dir="ltr"
            />
          </div>

          <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
            <div>
              <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1">
                نقش کاربری
              </label>
              <select
                v-model="editForm.role"
                class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 text-sm bg-white font-medium focus:outline-none focus:ring-2 focus:ring-emerald-500 cursor-pointer"
              >
                <option value="user">کاربر عادی</option>
                <option value="chef">سرآشپز</option>
                <option value="admin">مدیر سیستم</option>
              </select>
            </div>

            <div>
              <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1">
                وضعیت حساب
              </label>
              <select
                v-model="editForm.is_active"
                :disabled="editForm.id === currentUserId"
                class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 text-sm bg-white font-medium focus:outline-none focus:ring-2 focus:ring-emerald-500 cursor-pointer disabled:opacity-50"
              >
                <option :value="true">فعال (امکان ورود)</option>
                <option :value="false">غیرفعال (مسدود)</option>
              </select>
              <p v-if="editForm.id === currentUserId" class="text-[10px] text-amber-600 mt-1">
                امکان غیرفعال کردن حساب جاری خودتان وجود ندارد.
              </p>
            </div>
          </div>

          <div class="flex items-center justify-end gap-2.5 pt-4 border-t border-slate-100">
            <button
              type="button"
              class="px-4 py-2.5 rounded-xl border border-slate-200 text-slate-700 text-xs font-bold hover:bg-slate-50 transition-colors cursor-pointer"
              @click="isEditModalOpen = false"
            >
              انصراف
            </button>
            <button
              type="submit"
              :disabled="editLoading"
              class="inline-flex items-center gap-1.5 px-5 py-2.5 rounded-xl bg-emerald-600 text-white font-bold text-xs hover:bg-emerald-700 shadow-xs transition-colors cursor-pointer disabled:opacity-50"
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
