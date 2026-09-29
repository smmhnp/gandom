<script setup>
import { computed } from 'vue';

const props = defineProps({
  variant: {
    type: String,
    default: 'primary',
    validator: (v) => ['primary', 'secondary', 'danger', 'success', 'ghost'].includes(v),
  },
  size: {
    type: String,
    default: 'md',
    validator: (s) => ['sm', 'md', 'lg'].includes(s),
  },
  href: {
    type: String,
    default: null,
  },
  type: {
    type: String,
    default: 'button',
  },
  disabled: {
    type: Boolean,
    default: false,
  },
  loading: {
    type: Boolean,
    default: false,
  },
  icon: {
    type: String,
    default: null,
  },
  text: {
    type: String,
    default: '',
  },
});

const emit = defineEmits(['click']);

const baseClasses =
  'inline-flex items-center justify-center font-bold tracking-tight rounded-xl transition-all duration-150 focus:outline-none focus:ring-2 focus:ring-offset-2 disabled:opacity-50 disabled:cursor-not-allowed cursor-pointer shadow-xs active:scale-[0.98]';

const variantClasses = computed(() => {
  const map = {
    primary: 'bg-emerald-600 hover:bg-emerald-700 text-white focus:ring-emerald-500 shadow-emerald-600/20',
    secondary: 'bg-white hover:bg-slate-50 text-slate-700 border border-slate-200 focus:ring-slate-400',
    danger: 'bg-rose-600 hover:bg-rose-700 text-white focus:ring-rose-500 shadow-rose-600/20',
    success: 'bg-teal-600 hover:bg-teal-700 text-white focus:ring-teal-500 shadow-teal-600/20',
    ghost: 'bg-transparent hover:bg-slate-100 text-slate-600 hover:text-slate-900 shadow-none',
  };
  return map[props.variant] || map.primary;
});

const sizeClasses = computed(() => {
  const map = {
    sm: 'px-3 py-1.5 text-xs',
    md: 'px-4 py-2 text-sm',
    lg: 'px-5 py-2.5 text-base',
  };
  return map[props.size] || map.md;
});

const handleClick = (e) => {
  if (props.disabled || props.loading) {
    e.preventDefault();
    return;
  }
  emit('click', e);
};
</script>

<template>
  <a
    v-if="href"
    :href="disabled || loading ? undefined : href"
    :class="[baseClasses, variantClasses, sizeClasses]"
    @click="handleClick"
  >
    <i v-if="loading" class="fa-solid fa-circle-notch fa-spin ml-2"></i>
    <i v-else-if="icon" :class="[icon, 'ml-2']"></i>
    <slot>{{ text }}</slot>
  </a>

  <button
    v-else
    :type="type"
    :disabled="disabled || loading"
    :class="[baseClasses, variantClasses, sizeClasses]"
    @click="handleClick"
  >
    <i v-if="loading" class="fa-solid fa-circle-notch fa-spin ml-2"></i>
    <i v-else-if="icon" :class="[icon, 'ml-2']"></i>
    <slot>{{ text }}</slot>
  </button>
</template>
