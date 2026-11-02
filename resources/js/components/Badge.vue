<script setup>
import { computed } from 'vue';

const props = defineProps({
  variant: {
    type: String,
    default: 'neutral',
    validator: (v) => ['success', 'warning', 'danger', 'info', 'primary', 'neutral'].includes(v),
  },
  size: {
    type: String,
    default: 'md',
    validator: (s) => ['sm', 'md', 'lg'].includes(s),
  },
  text: {
    type: String,
    default: '',
  },
});

const variantClasses = computed(() => {
  const map = {
    success: 'bg-emerald-50 text-emerald-700 border-emerald-200/80',
    warning: 'bg-amber-50 text-amber-700 border-amber-200/80',
    danger: 'bg-rose-50 text-rose-700 border-rose-200/80',
    info: 'bg-sky-50 text-sky-700 border-sky-200/80',
    primary: 'bg-indigo-50 text-indigo-700 border-indigo-200/80',
    neutral: 'bg-slate-100 text-slate-700 border-slate-200',
  };
  return map[props.variant] || map.neutral;
});

const sizeClasses = computed(() => {
  const map = {
    sm: 'px-2 py-0.5 text-[11px]',
    md: 'px-2.5 py-1 text-xs',
    lg: 'px-3 py-1.5 text-sm',
  };
  return map[props.size] || map.md;
});
</script>

<template>
  <span
    :class="[
      'inline-flex items-center font-semibold rounded-lg border transition-colors',
      variantClasses,
      sizeClasses,
    ]"
  >
    <slot>{{ text }}</slot>
  </span>
</template>
