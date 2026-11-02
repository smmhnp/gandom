<script setup>
import { computed } from 'vue';

const props = defineProps({
  title: {
    type: String,
    default: 'موردی یافت نشد',
  },
  description: {
    type: String,
    default: 'برای شروع اولین مورد را اضافه کنید.',
  },
  icon: {
    type: String,
    default: 'box',
  },
});

const iconClass = computed(() => {
  if (props.icon === 'kitchen') return 'fa-solid fa-kitchen-set';
  if (props.icon === 'recipe') return 'fa-solid fa-book-open';
  if (props.icon === 'folder-open') return 'fa-regular fa-folder-open';
  if (props.icon === 'utensils') return 'fa-solid fa-utensils';
  if (props.icon.startsWith('fa-')) return props.icon;
  return 'fa-solid fa-box-open';
});
</script>

<template>
  <div class="text-center py-12 px-4 rounded-2xl border-2 border-dashed border-slate-200 bg-white/50">
    <div class="mx-auto w-14 h-14 rounded-2xl bg-emerald-50 text-emerald-600 flex items-center justify-center mb-4">
      <i :class="[iconClass, 'text-2xl']"></i>
    </div>
    <h3 class="text-base font-bold text-slate-800 tracking-tight">
      {{ title }}
    </h3>
    <p class="text-sm text-slate-500 max-w-sm mx-auto mt-1 mb-6">
      {{ description }}
    </p>
    <div v-if="$slots.action" class="flex justify-center">
      <slot name="action" />
    </div>
    <slot />
  </div>
</template>
