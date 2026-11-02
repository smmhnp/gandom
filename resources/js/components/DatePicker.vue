<script setup>
import { ref, computed, onMounted, onBeforeUnmount } from 'vue';

const props = defineProps({
  name: {
    type: String,
    default: '',
  },
  id: {
    type: String,
    default: null,
  },
  modelValue: {
    type: String,
    default: '',
  },
  placeholder: {
    type: String,
    default: 'انتخاب تاریخ...',
  },
  withTime: {
    type: Boolean,
    default: false,
  },
  clearable: {
    type: Boolean,
    default: true,
  },
  defaultCalendar: {
    type: String,
    default: 'jalali', // 'jalali' | 'gregorian'
  },
  submitOnChange: {
    type: Boolean,
    default: false,
  },
  disabled: {
    type: Boolean,
    default: false,
  },
});

const emit = defineEmits(['update:modelValue', 'change']);

const isOpen = ref(false);
const rootRef = ref(null);
const calendarType = ref(props.defaultCalendar); // 'jalali' or 'gregorian'

// Current selected Gregorian value (e.g. "2026-09-29" or "2026-09-29 14:30:00")
const rawValue = ref(props.modelValue ? String(props.modelValue) : '');
const selectedHour = ref('12');
const selectedMinute = ref('00');

// Persian months list
const jalaliMonths = [
  'فروردین', 'اردیبهشت', 'خرداد', 'تیر', 'مرداد', 'شهریور',
  'مهر', 'آبان', 'آذر', 'دی', 'بهمن', 'اسفند'
];

const gregorianMonths = [
  'January', 'February', 'March', 'April', 'May', 'June',
  'July', 'August', 'September', 'October', 'November', 'December'
];

// Simple accurate Jalali-Gregorian conversion algorithms
function gregorianToJalali(gy, gm, gd) {
  const g_d_m = [0, 31, 59, 90, 120, 151, 181, 212, 243, 273, 304, 334];
  let jy = (gy <= 1600) ? 0 : 979;
  gy -= (gy <= 1600) ? 621 : 1600;
  let gy2 = (gm > 2) ? (gy + 1) : gy;
  let days = (365 * gy) + Math.floor((gy2 + 3) / 4) - Math.floor((gy2 + 99) / 100) +
    Math.floor((gy2 + 399) / 400) - 80 + gd + g_d_m[gm - 1];
  jy += 33 * Math.floor(days / 12053);
  days %= 12053;
  jy += 4 * Math.floor(days / 1461);
  days %= 1461;
  jy += Math.floor((days - 1) / 365);
  if (days > 0) days = (days - 1) % 365;
  let jm = (days < 186) ? 1 + Math.floor(days / 31) : 7 + Math.floor((days - 186) / 30);
  let jd = 1 + ((days < 186) ? (days % 31) : ((days - 186) % 30));
  return [jy, jm, jd];
}

function jalaliToGregorian(jy, jm, jd) {
  let gy = (jy <= 979) ? 621 : 1600;
  jy -= (jy <= 979) ? 0 : 979;
  let days = (365 * jy) + ((Math.floor(jy / 33)) * 8) + Math.floor(((jy % 33) + 3) / 4) +
    78 + jd + ((jm < 7) ? (jm - 1) * 31 : ((jm - 7) * 30) + 186);
  gy += 400 * Math.floor(days / 146097);
  days %= 146097;
  if (days > 36524) {
    gy += 100 * Math.floor(--days / 36524);
    days %= 36524;
    if (days >= 365) days++;
  }
  gy += 4 * Math.floor(days / 1461);
  days %= 1461;
  gy += Math.floor((days - 1) / 365);
  if (days > 0) days = (days - 1) % 365;
  let gd = days + 1;
  const sal_a = [0, 31, ((gy % 4 === 0 && gy % 100 !== 0) || (gy % 400 === 0)) ? 29 : 28, 31, 30, 31, 30, 31, 31, 30, 31, 30, 31];
  let gm;
  for (gm = 0; gm < 13; gm++) {
    const v = sal_a[gm];
    if (gd <= v) break;
    gd -= v;
  }
  return [gy, gm, gd];
}

// Convert numbers to Persian digits
function toPersianDigits(n) {
  const farsiDigits = ['۰', '۱', '۲', '۳', '۴', '۵', '۶', '۷', '۸', '۹'];
  return String(n).replace(/[0-9]/g, (w) => farsiDigits[+w]);
}

// Initialize view calendar year & month
const today = new Date();
const [currentJalaliYear, currentJalaliMonth, currentJalaliDay] = gregorianToJalali(
  today.getFullYear(),
  today.getMonth() + 1,
  today.getDate()
);

const viewYear = ref(currentJalaliYear);
const viewMonth = ref(currentJalaliMonth); // 1-indexed

// Compute days in Jalali month
const daysInJalaliMonth = computed(() => {
  if (viewMonth.value <= 6) return 31;
  if (viewMonth.value <= 11) return 30;
  // Esfand leap check
  const g = jalaliToGregorian(viewYear.value, 12, 30);
  const back = gregorianToJalali(g[0], g[1], g[2]);
  return back[1] === 12 && back[2] === 30 ? 30 : 29;
});

// Month start day of week (0 = شنبه, 6 = جمعه)
const startDayOfWeek = computed(() => {
  const [gy, gm, gd] = jalaliToGregorian(viewYear.value, viewMonth.value, 1);
  const date = new Date(gy, gm - 1, gd);
  const gDay = date.getDay(); // 0 is Sunday, 6 is Saturday
  return (gDay + 1) % 7; // شنبه is 0
});

const monthDays = computed(() => {
  const days = [];
  for (let i = 0; i < startDayOfWeek.value; i++) {
    days.push(null);
  }
  for (let d = 1; d <= daysInJalaliMonth.value; d++) {
    days.push(d);
  }
  return days;
});

// Display representation
const displayValue = computed(() => {
  if (!rawValue.value) return '';
  const parts = rawValue.value.split(' ');
  const [gy, gm, gd] = parts[0].split('-').map(Number);
  if (!gy || !gm || !gd) return rawValue.value;

  const [jy, jm, jd] = gregorianToJalali(gy, gm, gd);
  const jStr = `${toPersianDigits(jy)}/${toPersianDigits(String(jm).padStart(2, '0'))}/${toPersianDigits(String(jd).padStart(2, '0'))}`;
  if (props.withTime && parts[1]) {
    return `${jStr} ${parts[1].substring(0, 5)}`;
  }
  return jStr;
});

const selectDay = (day) => {
  if (!day) return;
  const [gy, gm, gd] = jalaliToGregorian(viewYear.value, viewMonth.value, day);
  const isoDate = `${gy}-${String(gm).padStart(2, '0')}-${String(gd).padStart(2, '0')}`;
  
  let finalVal = isoDate;
  if (props.withTime) {
    finalVal = `${isoDate} ${String(selectedHour.value).padStart(2, '0')}:${String(selectedMinute.value).padStart(2, '0')}:00`;
  }
  
  rawValue.value = finalVal;
  emit('update:modelValue', finalVal);
  emit('change', finalVal);
  isOpen.value = false;

  if (props.submitOnChange && rootRef.value) {
    const form = rootRef.value.closest('form');
    if (form) {
      if (typeof form.requestSubmit === 'function') {
        form.requestSubmit();
      } else {
        form.dispatchEvent(new Event('submit', { cancelable: true, bubbles: true }));
      }
    }
  }
};

const setPreset = (daysOffset) => {
  const d = new Date();
  d.setDate(d.getDate() + daysOffset);
  const gy = d.getFullYear();
  const gm = d.getMonth() + 1;
  const gd = d.getDate();
  const isoDate = `${gy}-${String(gm).padStart(2, '0')}-${String(gd).padStart(2, '0')}`;

  let finalVal = isoDate;
  if (props.withTime) {
    finalVal = `${isoDate} ${String(selectedHour.value).padStart(2, '0')}:${String(selectedMinute.value).padStart(2, '0')}:00`;
  }

  rawValue.value = finalVal;
  emit('update:modelValue', finalVal);
  emit('change', finalVal);
  isOpen.value = false;

  if (props.submitOnChange && rootRef.value) {
    const form = rootRef.value.closest('form');
    if (form) {
      if (typeof form.requestSubmit === 'function') {
        form.requestSubmit();
      } else {
        form.dispatchEvent(new Event('submit', { cancelable: true, bubbles: true }));
      }
    }
  }
};

const clearValue = (e) => {
  e.stopPropagation();
  rawValue.value = '';
  emit('update:modelValue', '');
  emit('change', '');

  if (props.submitOnChange && rootRef.value) {
    const form = rootRef.value.closest('form');
    if (form) {
      if (typeof form.requestSubmit === 'function') {
        form.requestSubmit();
      } else {
        form.dispatchEvent(new Event('submit', { cancelable: true, bubbles: true }));
      }
    }
  }
};

const prevMonth = () => {
  if (viewMonth.value === 1) {
    viewMonth.value = 12;
    viewYear.value--;
  } else {
    viewMonth.value--;
  }
};

const nextMonth = () => {
  if (viewMonth.value === 12) {
    viewMonth.value = 1;
    viewYear.value++;
  } else {
    viewMonth.value++;
  }
};

const handleClickOutside = (e) => {
  if (rootRef.value && !rootRef.value.contains(e.target)) {
    isOpen.value = false;
  }
};

onMounted(() => {
  document.addEventListener('click', handleClickOutside);
});

onBeforeUnmount(() => {
  document.removeEventListener('click', handleClickOutside);
});
</script>

<template>
  <div
    ref="rootRef"
    class="relative w-full text-right"
    :class="{ 'opacity-60 cursor-not-allowed': disabled }"
    dir="rtl"
  >
    <input
      type="hidden"
      :name="name"
      :id="id"
      :value="rawValue"
    />

    <!-- Trigger Box -->
    <div
      role="button"
      tabindex="0"
      :aria-expanded="isOpen"
      class="flex items-center justify-between px-3.5 py-2.5 rounded-xl border border-slate-200 bg-white text-slate-800 text-sm font-medium transition-all duration-150 cursor-pointer hover:border-slate-300 focus:outline-none focus:ring-2 focus:ring-emerald-500/20 focus:border-emerald-500 shadow-2xs"
      :class="{ 'ring-2 ring-emerald-500/20 border-emerald-500': isOpen }"
      @click="disabled ? null : (isOpen = !isOpen)"
      @keydown.enter.prevent="disabled ? null : (isOpen = !isOpen)"
    >
      <div class="flex items-center gap-2.5 truncate">
        <i class="fa-regular fa-calendar text-emerald-600 text-sm"></i>
        <span v-if="displayValue" class="text-slate-900 font-semibold">
          {{ displayValue }}
        </span>
        <span v-else class="text-slate-400">
          {{ placeholder }}
        </span>
      </div>

      <div class="flex items-center gap-1.5 mr-2 text-slate-400">
        <button
          v-if="clearable && rawValue"
          type="button"
          class="p-0.5 rounded-md hover:text-slate-600 hover:bg-slate-100 transition-colors"
          title="پاک کردن تاریخ"
          @click="clearValue"
        >
          <i class="fa-solid fa-xmark text-xs"></i>
        </button>
        <i class="fa-solid fa-chevron-down text-xs transition-transform duration-200" :class="{ 'rotate-180': isOpen }"></i>
      </div>
    </div>

    <!-- Calendar Popover Modal -->
    <div
      v-if="isOpen"
      class="absolute z-50 mt-1.5 right-0 w-80 rounded-2xl bg-white border border-slate-200 shadow-2xl p-4 transition-all"
    >
      <!-- Quick Presets -->
      <div class="flex items-center justify-between gap-1 mb-3 pb-3 border-b border-slate-100 text-xs">
        <button
          type="button"
          class="px-2 py-1 rounded-lg bg-slate-50 hover:bg-emerald-50 hover:text-emerald-700 text-slate-600 font-medium transition-colors"
          @click="setPreset(0)"
        >
          امروز
        </button>
        <button
          type="button"
          class="px-2 py-1 rounded-lg bg-slate-50 hover:bg-emerald-50 hover:text-emerald-700 text-slate-600 font-medium transition-colors"
          @click="setPreset(1)"
        >
          فردا
        </button>
        <button
          type="button"
          class="px-2 py-1 rounded-lg bg-slate-50 hover:bg-emerald-50 hover:text-emerald-700 text-slate-600 font-medium transition-colors"
          @click="setPreset(7)"
        >
          ۱ هفته بعد
        </button>
        <button
          type="button"
          class="px-2 py-1 rounded-lg bg-slate-50 hover:bg-emerald-50 hover:text-emerald-700 text-slate-600 font-medium transition-colors"
          @click="setPreset(30)"
        >
          ۱ ماه بعد
        </button>
      </div>

      <!-- Header: Month & Year Navigator -->
      <div class="flex items-center justify-between mb-3 px-1">
        <button
          type="button"
          class="w-7 h-7 flex items-center justify-center rounded-lg hover:bg-slate-100 text-slate-600 transition-colors"
          title="ماه بعد"
          @click="nextMonth"
        >
          <i class="fa-solid fa-chevron-right text-xs"></i>
        </button>

        <div class="text-sm font-bold text-slate-800">
          {{ jalaliMonths[viewMonth - 1] }} {{ toPersianDigits(viewYear) }}
        </div>

        <button
          type="button"
          class="w-7 h-7 flex items-center justify-center rounded-lg hover:bg-slate-100 text-slate-600 transition-colors"
          title="ماه قبل"
          @click="prevMonth"
        >
          <i class="fa-solid fa-chevron-left text-xs"></i>
        </button>
      </div>

      <!-- Day of Week Headers -->
      <div class="grid grid-cols-7 gap-1 text-center text-[11px] font-bold text-slate-400 mb-2">
        <span>ش</span>
        <span>ی</span>
        <span>د</span>
        <span>س</span>
        <span>چ</span>
        <span>پ</span>
        <span class="text-rose-500">ج</span>
      </div>

      <!-- Days Grid -->
      <div class="grid grid-cols-7 gap-1 text-center">
        <template v-for="(day, idx) in monthDays" :key="idx">
          <div v-if="day === null" class="h-8"></div>
          <button
            v-else
            type="button"
            class="h-8 text-xs font-semibold rounded-lg flex items-center justify-center transition-colors"
            :class="[
              (idx % 7 === 6) ? 'text-rose-600' : 'text-slate-700',
              'hover:bg-emerald-100 hover:text-emerald-900',
              (day === currentJalaliDay && viewMonth === currentJalaliMonth && viewYear === currentJalaliYear)
                ? 'border border-emerald-500 text-emerald-700'
                : ''
            ]"
            @click="selectDay(day)"
          >
            {{ toPersianDigits(day) }}
          </button>
        </template>
      </div>

      <!-- Optional Time Picker -->
      <div v-if="withTime" class="mt-3 pt-3 border-t border-slate-100 flex items-center justify-center gap-2 text-xs">
        <i class="fa-regular fa-clock text-slate-400"></i>
        <div class="flex items-center gap-1 font-mono" dir="ltr">
          <input
            v-model="selectedHour"
            type="number"
            min="0"
            max="23"
            class="w-12 px-1.5 py-1 text-center text-xs rounded-md border border-slate-200"
          />
          <span>:</span>
          <input
            v-model="selectedMinute"
            type="number"
            min="0"
            max="59"
            class="w-12 px-1.5 py-1 text-center text-xs rounded-md border border-slate-200"
          />
        </div>
      </div>
    </div>
  </div>
</template>
