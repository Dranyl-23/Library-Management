<script setup lang="ts">
import { nextTick, ref, watch } from 'vue';

const props = withDefaults(
  defineProps<{
    open?: boolean;
    title: string;
    maxWidth?: string;
  }>(),
  {
    open: false,
    maxWidth: 'max-w-lg',
  }
);

const emit = defineEmits<{
  (e: 'close'): void;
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
    role="dialog"
    aria-modal="true"
    :aria-label="title"
    @keydown.esc="emit('close')"
  >
    <div
      class="w-full bg-white rounded-xl shadow-xl border border-slate-200 overflow-hidden"
      :class="maxWidth"
    >
      <div class="flex items-center justify-between px-6 py-4 border-b border-slate-200 bg-slate-50/70">
        <h3 class="text-base font-semibold text-slate-900">{{ title }}</h3>
        <button
          type="button"
          class="text-slate-500 hover:text-slate-700 rounded-lg p-1 text-sm font-medium"
          aria-label="Close modal"
          @click="emit('close')"
        >
          ✕
        </button>
      </div>
      <div class="p-6 max-h-[80vh] overflow-y-auto">
        <slot />
      </div>
    </div>
  </div>
</template>
