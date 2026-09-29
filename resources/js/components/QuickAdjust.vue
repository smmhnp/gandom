<script setup>
import { ref } from 'vue';

const props = defineProps({
  actionUrl: {
    type: String,
    required: true,
  },
  csrfToken: {
    type: String,
    required: true,
  },
  amount: {
    type: [Number, String],
    default: 1,
  },
  displayUnit: {
    type: String,
    default: '1',
  },
});

const adjust = (action) => {
  const form = document.createElement('form');
  form.method = 'POST';
  form.action = props.actionUrl;
  
  const csrf = document.createElement('input');
  csrf.type = 'hidden';
  csrf.name = '_token';
  csrf.value = props.csrfToken;
  form.appendChild(csrf);

  const act = document.createElement('input');
  act.type = 'hidden';
  act.name = 'action';
  act.value = action;
  form.appendChild(act);

  const amt = document.createElement('input');
  amt.type = 'hidden';
  amt.name = 'amount';
  amt.value = String(props.amount);
  form.appendChild(amt);

  document.body.appendChild(form);
  form.submit();
};
</script>

<template>
  <div class="flex items-center border border-slate-200 rounded-xl overflow-hidden bg-slate-50 shadow-2xs">
    <button
      type="button"
      title="کاهش موجودی"
      class="px-2.5 py-1.5 text-slate-600 hover:text-slate-900 hover:bg-slate-200/60 font-bold transition-colors cursor-pointer"
      @click="adjust('decrease')"
    >
      <i class="fa-solid fa-minus text-xs"></i>
    </button>
    <span class="border-l border-r border-slate-200 px-1.5 text-[10px] text-slate-500 font-mono">
      {{ displayUnit }}
    </span>
    <button
      type="button"
      title="افزایش موجودی"
      class="px-2.5 py-1.5 text-slate-600 hover:text-slate-900 hover:bg-slate-200/60 font-bold transition-colors cursor-pointer"
      @click="adjust('increase')"
    >
      <i class="fa-solid fa-plus text-xs"></i>
    </button>
  </div>
</template>
