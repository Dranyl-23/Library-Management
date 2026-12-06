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
    class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-[#0b0b0c]/60 backdrop-blur-sm focus:outline-none"
    role="dialog"
    aria-modal="true"
    :aria-label="title"
    @keydown.esc="emit('close')"
  >
    <div
      class="w-full bg-white rounded-[24px] shadow-[0_24px_64px_rgba(11,11,12,0.28)] border border-black/8 overflow-hidden"
      :class="maxWidth"
    >
      <div class="flex items-center justify-between px-6 py-4 border-b border-black/[0.07] bg-[#f7f7f7]">
        <h3 class="font-display text-base font-semibold text-[#0b0b0c]">{{ title }}</h3>
        <button
          type="button"
          class="w-8 h-8 rounded-full bg-white border border-black/10 text-[#6a6e6e] hover:text-[#0b0b0c] hover:bg-[#f0f0f0] inline-flex items-center justify-center text-xs font-bold transition-colors cursor-pointer"
          aria-label="Close modal"
          @click="emit('close')"
        >
          ✕
        </button>
      </div>
      <div class="p-6 max-h-[80vh] overflow-y-auto custom-scrollbar">
        <slot />
      </div>
    </div>
  </div>
</template>
