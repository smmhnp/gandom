<script setup>
import { ref } from 'vue';

const props = defineProps({
  userName: {
    type: String,
    default: 'کاربر گرامی',
  },
  activeRoute: {
    type: String,
    default: '',
  },
  csrfToken: {
    type: String,
    default: '',
  },
});

const isMobileMenuOpen = ref(false);
const isUserMenuOpen = ref(false);

const toggleMobileMenu = () => {
  isMobileMenuOpen.value = !isMobileMenuOpen.value;
};

const toggleUserMenu = () => {
  isUserMenuOpen.value = !isUserMenuOpen.value;
};
</script>

<template>
  <header class="sticky top-0 z-40 bg-white/95 backdrop-blur-md border-b border-slate-200 shadow-xs">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
      <div class="flex items-center justify-between h-16">
        <!-- Logo and Brand -->
        <div class="flex items-center space-x-reverse space-x-8">
          <a href="/dashboard" class="flex items-center gap-2.5 group">
            <div class="w-10 h-10 rounded-xl bg-gradient-to-tr from-emerald-600 to-teal-500 flex items-center justify-center text-white shadow-md shadow-emerald-500/20 group-hover:scale-105 transition-transform duration-200">
              <i class="fa-solid fa-kitchen-set text-lg"></i>
            </div>
            <div class="flex flex-col">
              <span class="text-base font-black tracking-tight text-slate-900 group-hover:text-emerald-600 transition-colors">
                آشپزخانه هوشمند
              </span>
              <span class="text-[10px] text-slate-400 font-medium">مدیریت انبار و برنامه‌ریز غذا</span>
            </div>
          </a>

          <!-- Desktop Navigation -->
          <nav class="hidden md:flex items-center gap-1">
            <a
              href="/dashboard"
              class="px-3 py-2 rounded-xl text-xs font-bold transition-colors flex items-center gap-2"
              :class="activeRoute === 'dashboard' ? 'bg-emerald-50 text-emerald-700' : 'text-slate-600 hover:text-slate-900 hover:bg-slate-50'"
            >
              <i class="fa-solid fa-chart-pie text-xs"></i>
              داشبورد
            </a>
            <a
              href="/inventory"
              class="px-3 py-2 rounded-xl text-xs font-bold transition-colors flex items-center gap-2"
              :class="activeRoute.startsWith('inventory') ? 'bg-emerald-50 text-emerald-700' : 'text-slate-600 hover:text-slate-900 hover:bg-slate-50'"
            >
              <i class="fa-solid fa-boxes-stacked text-xs"></i>
              انبار مواد اولیه
            </a>
            <a
              href="/recipes"
              class="px-3 py-2 rounded-xl text-xs font-bold transition-colors flex items-center gap-2"
              :class="activeRoute.startsWith('recipes') ? 'bg-emerald-50 text-emerald-700' : 'text-slate-600 hover:text-slate-900 hover:bg-slate-50'"
            >
              <i class="fa-solid fa-book-open text-xs"></i>
              دستورهای پخت
            </a>
            <a
              href="/meals/suggestions"
              class="px-3 py-2 rounded-xl text-xs font-bold transition-colors flex items-center gap-2"
              :class="activeRoute.startsWith('meals') ? 'bg-emerald-50 text-emerald-700' : 'text-slate-600 hover:text-slate-900 hover:bg-slate-50'"
            >
              <i class="fa-solid fa-utensils text-xs"></i>
              برنامه‌ریز غذا
            </a>
            <a
              href="/users"
              class="px-3 py-2 rounded-xl text-xs font-bold transition-colors flex items-center gap-2"
              :class="activeRoute.startsWith('users') ? 'bg-emerald-50 text-emerald-700' : 'text-slate-600 hover:text-slate-900 hover:bg-slate-50'"
            >
              <i class="fa-solid fa-users-gear text-xs"></i>
              کاربران
            </a>
          </nav>
        </div>

        <!-- User Controls / Actions -->
        <div class="flex items-center gap-3">
          <div class="relative">
            <button
              type="button"
              class="flex items-center gap-2 px-3 py-1.5 rounded-xl border border-slate-200 hover:bg-slate-50 text-xs font-bold text-slate-700 transition-colors"
              @click="toggleUserMenu"
            >
              <div class="w-6 h-6 rounded-lg bg-emerald-100 text-emerald-700 flex items-center justify-center font-bold text-xs">
                <i class="fa-solid fa-user text-xs"></i>
              </div>
              <span class="hidden sm:inline">{{ userName }}</span>
              <i class="fa-solid fa-chevron-down text-[10px] text-slate-400"></i>
            </button>

            <!-- User Dropdown Menu -->
            <div
              v-if="isUserMenuOpen"
              class="absolute left-0 mt-2 w-48 rounded-2xl bg-white border border-slate-200 shadow-xl py-1.5 z-50 text-right"
            >
              <div class="px-4 py-2 border-b border-slate-100">
                <p class="text-xs font-bold text-slate-900">{{ userName }}</p>
                <p class="text-[11px] text-slate-400">حساب کاربری فعال</p>
              </div>

              <form action="/logout" method="POST" class="px-1.5 pt-1">
                <input type="hidden" name="_token" :value="csrfToken" />
                <button
                  type="submit"
                  class="w-full flex items-center gap-2 px-3 py-2 text-xs font-semibold text-rose-600 rounded-xl hover:bg-rose-50 transition-colors text-right"
                >
                  <i class="fa-solid fa-arrow-right-from-bracket text-xs"></i>
                  خروج از حساب
                </button>
              </form>
            </div>
          </div>

          <!-- Mobile Menu Hamburger -->
          <button
            type="button"
            class="md:hidden p-2 rounded-xl text-slate-600 hover:bg-slate-100 focus:outline-none"
            @click="toggleMobileMenu"
          >
            <i :class="isMobileMenuOpen ? 'fa-solid fa-xmark text-lg' : 'fa-solid fa-bars text-lg'"></i>
          </button>
        </div>
      </div>

      <!-- Mobile Dropdown Navigation -->
      <div v-if="isMobileMenuOpen" class="md:hidden py-3 border-t border-slate-100 flex flex-col gap-1">
        <a
          href="/dashboard"
          class="px-3 py-2 rounded-xl text-xs font-bold flex items-center gap-2"
          :class="activeRoute === 'dashboard' ? 'bg-emerald-50 text-emerald-700' : 'text-slate-600'"
        >
          <i class="fa-solid fa-chart-pie"></i> داشبورد
        </a>
        <a
          href="/inventory"
          class="px-3 py-2 rounded-xl text-xs font-bold flex items-center gap-2"
          :class="activeRoute.startsWith('inventory') ? 'bg-emerald-50 text-emerald-700' : 'text-slate-600'"
        >
          <i class="fa-solid fa-boxes-stacked"></i> انبار مواد اولیه
        </a>
        <a
          href="/recipes"
          class="px-3 py-2 rounded-xl text-xs font-bold flex items-center gap-2"
          :class="activeRoute.startsWith('recipes') ? 'bg-emerald-50 text-emerald-700' : 'text-slate-600'"
        >
          <i class="fa-solid fa-book-open"></i> دستورهای پخت
        </a>
        <a
          href="/meals/suggestions"
          class="px-3 py-2 rounded-xl text-xs font-bold flex items-center gap-2"
          :class="activeRoute.startsWith('meals') ? 'bg-emerald-50 text-emerald-700' : 'text-slate-600'"
        >
          <i class="fa-solid fa-utensils"></i> برنامه‌ریز غذا
        </a>
        <a
          href="/users"
          class="px-3 py-2 rounded-xl text-xs font-bold flex items-center gap-2"
          :class="activeRoute.startsWith('users') ? 'bg-emerald-50 text-emerald-700' : 'text-slate-600'"
        >
          <i class="fa-solid fa-users-gear"></i> مدیریت کاربران
        </a>
      </div>
    </div>
  </header>
</template>
