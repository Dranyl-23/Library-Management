<script setup lang="ts">
import { nextTick, ref, watch } from 'vue';

const props = withDefaults(
  defineProps<{
    open?: boolean;
    title: string;
    message: string;
    confirmLabel?: string;
    cancelLabel?: string;
    variant?: 'danger' | 'primary';
    loading?: boolean;
  }>(),
  {
    open: false,
    confirmLabel: 'Confirm',
    cancelLabel: 'Cancel',
    variant: 'danger',
    loading: false,
  }
);

const emit = defineEmits<{
  (e: 'confirm'): void;
  (e: 'cancel'): void;
}>();

const dialogRef = ref<HTMLElement | null>(null);

watch(
  () => props.open,
  async (isOpen) => {
    if (isOpen) {
      await nextTick();
      dialogRef.value?.focus();
    }
  }
);
</script>

<template>
  <div
    v-if="open"
    ref="dialogRef"
    tabindex="-1"
    class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/50 backdrop-blur-xs focus:outline-none"
    role="alertdialog"
    aria-modal="true"
    :aria-label="title"
    @keydown.esc="emit('cancel')"
  >
    <div class="w-full max-w-md bg-white rounded-xl shadow-xl border border-slate-200 overflow-hidden">
      <div class="px-6 py-4 border-b border-slate-200 bg-slate-50/70">
        <h3 class="text-base font-semibold text-slate-900">{{ title }}</h3>
      </div>
      <div class="p-6 space-y-5">
        <p class="text-sm text-slate-600 leading-relaxed">{{ message }}</p>
        <div class="flex justify-end gap-2">
          <button
            type="button"
            :disabled="loading"
            class="rounded-lg border border-slate-300 bg-white hover:bg-slate-50 px-4 py-2 text-xs font-semibold text-slate-700 disabled:opacity-50"
            @click="emit('cancel')"
          >
            {{ cancelLabel }}
          </button>
          <button
            type="button"
            :disabled="loading"
            class="rounded-lg px-4 py-2 text-xs font-semibold text-white disabled:opacity-50"
            :class="
              variant === 'danger'
                ? 'bg-rose-600 hover:bg-rose-700'
                : 'bg-[#991B1B] hover:bg-[#7F1D1D]'
            "
            @click="emit('confirm')"
          >
            {{ loading ? 'Processing...' : confirmLabel }}
          </button>
        </div>
      </div>
    </div>
  </div>
</template>
