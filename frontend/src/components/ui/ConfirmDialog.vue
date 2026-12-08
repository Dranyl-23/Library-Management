<script setup lang="ts">
import { ref, useId } from 'vue';
import WavyText from '@/components/ui/WavyText.vue';
import LoadingSpinner from '@/components/ui/LoadingSpinner.vue';
import { useFocusTrap } from '@/composables/useFocusTrap';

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
const titleId = `confirm-title-${useId()}`;
const descId = `confirm-desc-${useId()}`;
const { handleKeydown } = useFocusTrap(dialogRef, () => props.open);

function onKeydown(event: KeyboardEvent) {
  if (event.key === 'Escape' && !props.loading) {
    event.preventDefault();
    emit('cancel');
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
        role="alertdialog"
        aria-modal="true"
        :aria-labelledby="titleId"
        :aria-describedby="descId"
        @keydown="onKeydown"
        @click.self="!loading && emit('cancel')"
      >
        <div class="w-full max-w-md bg-white rounded-3xl shadow-[0_24px_64px_rgba(11,11,12,0.28)] border border-black/8 overflow-hidden">
          <div class="px-4 sm:px-6 py-4 border-b border-black/[0.07] bg-[#f7f7f7]">
            <h3 :id="titleId" class="font-display text-base font-semibold text-ink">
              {{ title }}
            </h3>
          </div>
          <div class="p-4 sm:p-6 space-y-5">
            <p :id="descId" class="text-sm text-ink-muted leading-relaxed">
              {{ message }}
            </p>
            <div class="flex flex-wrap justify-end gap-2.5">
              <button
                type="button"
                :disabled="loading"
                class="btn-overtake-outline px-4 py-2 text-xs disabled:opacity-50"
                @click="emit('cancel')"
              >
                <WavyText :text="cancelLabel" />
              </button>
              <button
                type="button"
                :disabled="loading"
                class="inline-flex items-center justify-center gap-2 rounded-full px-5 py-2 text-xs font-semibold text-white whitespace-nowrap shrink-0 transition-colors disabled:opacity-50 cursor-pointer"
                :class="
                  variant === 'danger'
                    ? 'bg-rose-600 hover:bg-rose-700'
                    : 'bg-ink hover:bg-[#232326]'
                "
                @click="emit('confirm')"
              >
                <LoadingSpinner v-if="loading" size-class="w-3.5 h-3.5" />
                <WavyText :text="loading ? 'Processing...' : confirmLabel" />
              </button>
            </div>
          </div>
        </div>
      </div>
    </Transition>
  </Teleport>
</template>
