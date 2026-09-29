<script setup>
defineProps({
  title: {
    type: String,
    default: null,
  },
  subtitle: {
    type: String,
    default: null,
  },
  padding: {
    type: Boolean,
    default: true,
  },
});
</script>

<template>
  <div class="bg-white rounded-2xl border border-slate-200/80 shadow-xs overflow-hidden">
    <div
      v-if="title || subtitle || $slots.action"
      class="px-6 py-4.5 border-b border-slate-100 flex items-center justify-between flex-wrap gap-2"
    >
      <div>
        <h3 v-if="title" class="text-base font-bold text-slate-900 tracking-tight">
          {{ title }}
        </h3>
        <p v-if="subtitle" class="text-xs text-slate-500 mt-0.5">
          {{ subtitle }}
        </p>
      </div>
      <div v-if="$slots.action" class="flex items-center space-x-2">
        <slot name="action" />
      </div>
    </div>

    <div :class="padding ? 'p-6' : ''">
      <slot />
    </div>

    <div
      v-if="$slots.footer"
      class="px-6 py-3.5 bg-slate-50/70 border-t border-slate-100 flex items-center justify-between"
    >
      <slot name="footer" />
    </div>
  </div>
</template>
