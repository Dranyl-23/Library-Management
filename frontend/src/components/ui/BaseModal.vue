<script setup lang="ts">
import { ref, useId } from 'vue';
import { useFocusTrap } from '@/composables/useFocusTrap';

const props = withDefaults(
  defineProps<{
    open?: boolean;
    title: string;
    maxWidth?: string;
    closeOnBackdrop?: boolean;
  }>(),
  {
    open: false,
    maxWidth: 'max-w-lg',
    closeOnBackdrop: true,
  }
);

const emit = defineEmits<{
  (e: 'close'): void;
}>();

const dialogRef = ref<HTMLElement | null>(null);
const titleId = `modal-title-${useId()}`;
const { handleKeydown } = useFocusTrap(dialogRef, () => props.open);

function onKeydown(event: KeyboardEvent) {
  if (event.key === 'Escape') {
    event.preventDefault();
    emit('close');
    return;
  }
  handleKeydown(event);
}
</script>

<template>
  <Teleport to="body">
    <Transition
      enter-active-class="transition duration-200 ease-out"
      enter-from-class="opacity-0"
      enter-to-class="opacity-100"
      leave-active-class="transition duration-150 ease-in"
      leave-from-class="opacity-100"
      leave-to-class="opacity-0"
    >
      <div
        v-if="open"
        ref="dialogRef"
        tabindex="-1"
        class="fixed inset-0 z-50 flex items-center justify-center p-3 sm:p-4 bg-ink/60 backdrop-blur-sm focus:outline-none"
        role="dialog"
        aria-modal="true"
        :aria-labelledby="titleId"
        @keydown="onKeydown"
        @click.self="closeOnBackdrop && emit('close')"
      >
        <div
          class="w-full bg-white rounded-3xl shadow-[0_24px_64px_rgba(11,11,12,0.28)] border border-black/8 overflow-hidden transition-transform duration-200"
          :class="maxWidth"
        >
          <div class="flex items-center justify-between gap-3 px-4 sm:px-6 py-3.5 sm:py-4 border-b border-black/[0.07] bg-[#f7f7f7]">
            <h3 :id="titleId" class="font-display text-base font-semibold text-ink min-w-0 leading-snug">
              {{ title }}
            </h3>
            <button
              type="button"
              class="shrink-0 w-8 h-8 rounded-full bg-white border border-black/10 text-ink-muted hover:text-ink hover:bg-[#f0f0f0] inline-flex items-center justify-center text-xs font-bold transition-colors cursor-pointer"
              aria-label="Close modal"
              @click="emit('close')"
            >
              ✕
            </button>
          </div>
          <div class="p-4 sm:p-6 max-h-[85dvh] sm:max-h-[80dvh] overflow-y-auto custom-scrollbar">
            <slot />
          </div>
        </div>
      </div>
    </Transition>
  </Teleport>
</template>
