<script setup>
import { ref, computed } from 'vue';

const props = defineProps({
  type: {
    type: String,
    default: 'success', // success, error, warning, info
  },
  message: {
    type: String,
    required: true,
  },
  dismissible: {
    type: Boolean,
    default: true,
  },
});

const isVisible = ref(true);

const typeConfig = computed(() => {
  const configs = {
    success: {
      bg: 'bg-emerald-50 border-emerald-200 text-emerald-800',
      icon: 'fa-solid fa-circle-check text-emerald-600',
    },
    error: {
      bg: 'bg-rose-50 border-rose-200 text-rose-800',
      icon: 'fa-solid fa-circle-exclamation text-rose-600',
    },
    warning: {
      bg: 'bg-amber-50 border-amber-200 text-amber-800',
      icon: 'fa-solid fa-triangle-exclamation text-amber-600',
    },
    info: {
      bg: 'bg-sky-50 border-sky-200 text-sky-800',
      icon: 'fa-solid fa-circle-info text-sky-600',
    },
  };
  return configs[props.type] || configs.info;
});

const close = () => {
  isVisible.value = false;
};
</script>

<template>
  <div
    v-if="isVisible && message"
    :class="[
      'p-4 rounded-2xl border flex items-center justify-between mb-6 shadow-xs transition-all duration-300',
      typeConfig.bg,
    ]"
    role="alert"
  >
    <div class="flex items-center gap-3">
      <i :class="[typeConfig.icon, 'text-lg']"></i>
      <span class="text-xs font-bold">{{ message }}</span>
    </div>

    <button
      v-if="dismissible"
      type="button"
      class="p-1 rounded-lg hover:bg-black/5 text-current opacity-70 hover:opacity-100 transition-opacity"
      title="بستن"
      @click="close"
    >
      <i class="fa-solid fa-xmark text-xs"></i>
    </button>
  </div>
</template>
