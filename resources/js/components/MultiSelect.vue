<script setup>
import { ref, computed, watch, onMounted, onBeforeUnmount } from 'vue';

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
    type: [Array, String],
    default: () => [],
  },
  options: {
    type: [Array, String],
    default: () => [],
  },
  placeholder: {
    type: String,
    default: 'انتخاب کنید...',
  },
  searchable: {
    type: Boolean,
    default: true,
  },
  clearable: {
    type: Boolean,
    default: true,
  },
  creatable: {
    type: Boolean,
    default: false,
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
const searchQuery = ref('');
const rootRef = ref(null);
const searchInputRef = ref(null);

const initValues = () => {
  let val = props.modelValue;
  if (typeof val === 'string') {
    try {
      val = JSON.parse(val);
    } catch {
      val = val ? [val] : [];
    }
  }
  return Array.isArray(val) ? val.map(String) : [];
};

const selectedValues = ref(initValues());

// Keep selectedValues in sync with external modelValue changes
watch(
  () => props.modelValue,
  () => {
    selectedValues.value = initValues();
  },
  { deep: true }
);

// Parse options safely into uniform string-based objects
const parsedOptions = computed(() => {
  let opts = props.options;
  if (typeof opts === 'string') {
    try {
      opts = JSON.parse(opts);
    } catch {
      opts = [];
    }
  }
  if (!Array.isArray(opts)) return [];
  return opts.map((opt, idx) => {
    if (typeof opt === 'object' && opt !== null) {
      return {
        value: String(opt.value ?? opt.id ?? idx),
        label: String(opt.label ?? opt.name ?? opt.title ?? opt.value ?? ''),
      };
    }
    return {
      value: String(opt),
      label: String(opt),
    };
  });
});

const selectedOptions = computed(() => {
  return selectedValues.value.map((val) => {
    const found = parsedOptions.value.find((o) => String(o.value) === String(val));
    return found || { value: String(val), label: String(val) };
  });
});

const filteredOptions = computed(() => {
  const q = searchQuery.value.trim().toLowerCase();
  if (!q) return parsedOptions.value;
  return parsedOptions.value.filter((o) => o.label.toLowerCase().includes(q));
});

const toggleDropdown = () => {
  if (props.disabled) return;
  isOpen.value = !isOpen.value;
  if (isOpen.value && props.searchable) {
    setTimeout(() => {
      searchInputRef.value?.focus();
    }, 50);
  }
};

const triggerSubmit = () => {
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

const toggleOption = (opt) => {
  const optVal = String(opt.value);
  const idx = selectedValues.value.indexOf(optVal);
  if (idx > -1) {
    selectedValues.value.splice(idx, 1);
  } else {
    selectedValues.value.push(optVal);
  }
  emit('update:modelValue', [...selectedValues.value]);
  emit('change', [...selectedValues.value]);
  triggerSubmit();
};

const removeTag = (val, e) => {
  e.stopPropagation();
  const strVal = String(val);
  const idx = selectedValues.value.indexOf(strVal);
  if (idx > -1) {
    selectedValues.value.splice(idx, 1);
    emit('update:modelValue', [...selectedValues.value]);
    emit('change', [...selectedValues.value]);
    triggerSubmit();
  }
};

const clearAll = (e) => {
  if (e) e.stopPropagation();
  selectedValues.value = [];
  emit('update:modelValue', []);
  emit('change', []);
  searchQuery.value = '';
  triggerSubmit();
};

const addCustomOption = () => {
  const q = searchQuery.value.trim();
  if (!q) return;
  if (!selectedValues.value.includes(q)) {
    selectedValues.value.push(q);
    emit('update:modelValue', [...selectedValues.value]);
    emit('change', [...selectedValues.value]);
    triggerSubmit();
  }
  searchQuery.value = '';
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
    <!-- Hidden inputs for traditional form POST -->
    <template v-if="name">
      <input
        v-for="val in selectedValues"
        :key="val"
        type="hidden"
        :name="`${name}[]`"
        :value="val"
      />
    </template>

    <!-- Trigger with Tag Pills -->
    <div
      role="combobox"
      tabindex="0"
      :aria-expanded="isOpen"
      class="flex items-center justify-between min-h-[42px] px-3 py-1.5 rounded-xl border border-slate-200 bg-white text-slate-800 text-sm font-medium transition-all duration-150 cursor-pointer hover:border-slate-300 focus:outline-none focus:ring-2 focus:ring-emerald-500/20 focus:border-emerald-500 shadow-2xs flex-wrap gap-1.5"
      :class="{ 'ring-2 ring-emerald-500/20 border-emerald-500': isOpen }"
      @click="toggleDropdown"
      @keydown.enter.prevent="toggleDropdown"
      @keydown.space.prevent="toggleDropdown"
      @keydown.esc="isOpen = false"
    >
      <div class="flex-1 flex flex-wrap items-center gap-1.5 min-w-0">
        <template v-if="selectedOptions.length > 0">
          <span
            v-for="item in selectedOptions"
            :key="item.value"
            class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-lg bg-emerald-50 text-emerald-800 border border-emerald-200/60 text-xs font-semibold"
          >
            <span>{{ item.label }}</span>
            <button
              type="button"
              class="p-0.5 hover:text-emerald-950 transition-colors"
              @click="removeTag(item.value, $event)"
            >
              <i class="fa-solid fa-xmark text-[10px]"></i>
            </button>
          </span>
        </template>
        <span v-else class="text-slate-400 text-sm">
          {{ placeholder }}
        </span>
      </div>

      <div class="flex items-center gap-1.5 mr-auto text-slate-400">
        <button
          v-if="clearable && selectedValues.length > 0"
          type="button"
          class="p-0.5 rounded-md hover:text-slate-600 hover:bg-slate-100 transition-colors"
          title="پاک کردن همه"
          @click="clearAll"
        >
          <i class="fa-solid fa-xmark text-xs"></i>
        </button>
        <i
          class="fa-solid fa-chevron-down text-xs transition-transform duration-200"
          :class="{ 'rotate-180': isOpen }"
        ></i>
      </div>
    </div>

    <!-- Dropdown Menu -->
    <div
      v-if="isOpen"
      class="absolute z-50 mt-1.5 w-full rounded-xl bg-white border border-slate-200 shadow-xl overflow-hidden py-1 max-h-64 flex flex-col transition-all"
    >
      <!-- Search Input -->
      <div v-if="searchable" class="px-2.5 py-1.5 border-b border-slate-100">
        <div class="relative flex items-center">
          <i class="fa-solid fa-magnifying-glass absolute right-2.5 text-xs text-slate-400"></i>
          <input
            ref="searchInputRef"
            v-model="searchQuery"
            type="text"
            class="w-full pr-8 pl-3 py-1.5 text-xs rounded-lg border border-slate-200 focus:outline-none focus:border-emerald-500 focus:ring-1 focus:ring-emerald-500 text-slate-800 placeholder-slate-400"
            placeholder="جستجو یا افزودن..."
            @click.stop
          />
        </div>
      </div>

      <!-- Options List -->
      <ul class="flex-1 overflow-y-auto divide-y divide-slate-50 py-1">
        <li
          v-for="opt in filteredOptions"
          :key="opt.value"
          class="px-3 py-2 text-xs font-medium cursor-pointer flex items-center justify-between transition-colors hover:bg-emerald-50 hover:text-emerald-900"
          :class="{ 'bg-emerald-50/70 text-emerald-800 font-bold': selectedValues.includes(String(opt.value)) }"
          @click="toggleOption(opt)"
        >
          <span>{{ opt.label }}</span>
          <i
            v-if="selectedValues.includes(String(opt.value))"
            class="fa-solid fa-check text-emerald-600 text-xs"
          ></i>
        </li>

        <!-- Creatable new option -->
        <li
          v-if="creatable && searchQuery.trim() && !filteredOptions.some(o => o.label.toLowerCase() === searchQuery.trim().toLowerCase())"
          class="px-3 py-2 text-xs font-semibold text-emerald-700 bg-emerald-50/50 hover:bg-emerald-100 cursor-pointer flex items-center gap-2"
          @click="addCustomOption"
        >
          <i class="fa-solid fa-circle-plus text-xs"></i>
          <span>افزودن «{{ searchQuery.trim() }}»</span>
        </li>

        <li
          v-if="filteredOptions.length === 0 && (!creatable || !searchQuery.trim())"
          class="px-3 py-4 text-center text-xs text-slate-400"
        >
          موردی یافت نشد
        </li>
      </ul>
    </div>
  </div>
</template>
