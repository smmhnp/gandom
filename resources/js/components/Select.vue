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
    type: [String, Number],
    default: '',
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
const selectedValue = ref(props.modelValue ? String(props.modelValue) : '');

// Normalize options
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

const selectedOption = computed(() => {
  return parsedOptions.value.find((o) => o.value === String(selectedValue.value)) || null;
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

const selectOption = (opt) => {
  selectedValue.value = opt.value;
  emit('update:modelValue', opt.value);
  emit('change', opt.value);
  isOpen.value = false;
  searchQuery.value = '';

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

const clearSelection = (e) => {
  e.stopPropagation();
  selectedValue.value = '';
  emit('update:modelValue', '');
  emit('change', '');
  searchQuery.value = '';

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

const addCustomOption = () => {
  const q = searchQuery.value.trim();
  if (!q) return;
  const newOpt = { value: q, label: q };
  selectOption(newOpt);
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
      :value="selectedValue"
    />

    <!-- Trigger Button -->
    <div
      role="combobox"
      tabindex="0"
      :aria-expanded="isOpen"
      class="flex items-center justify-between px-3.5 py-2.5 rounded-xl border border-slate-200 bg-white text-slate-800 text-sm font-medium transition-all duration-150 cursor-pointer hover:border-slate-300 focus:outline-none focus:ring-2 focus:ring-emerald-500/20 focus:border-emerald-500 shadow-2xs"
      :class="{ 'ring-2 ring-emerald-500/20 border-emerald-500': isOpen }"
      @click="toggleDropdown"
      @keydown.enter.prevent="toggleDropdown"
      @keydown.space.prevent="toggleDropdown"
      @keydown.esc="isOpen = false"
    >
      <div class="flex-1 truncate">
        <span v-if="selectedOption" class="text-slate-900 font-medium">
          {{ selectedOption.label }}
        </span>
        <span v-else class="text-slate-400">
          {{ placeholder }}
        </span>
      </div>

      <div class="flex items-center gap-1.5 mr-2 text-slate-400">
        <button
          v-if="clearable && selectedValue"
          type="button"
          class="p-0.5 rounded-md hover:text-slate-600 hover:bg-slate-100 transition-colors"
          title="پاک کردن"
          @click="clearSelection"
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
            placeholder="جستجو..."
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
          :class="{ 'bg-emerald-50/80 text-emerald-800 font-bold': opt.value === selectedValue }"
          @click="selectOption(opt)"
        >
          <span>{{ opt.label }}</span>
          <i
            v-if="opt.value === selectedValue"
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
