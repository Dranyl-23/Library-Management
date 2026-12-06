<script setup lang="ts">
import { nextTick, ref, watch } from 'vue';
import WavyText from '@/components/ui/WavyText.vue';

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
    class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-[#0b0b0c]/60 backdrop-blur-sm focus:outline-none"
    role="alertdialog"
    aria-modal="true"
    :aria-label="title"
    @keydown.esc="emit('cancel')"
    @click.self="!loading && emit('cancel')"
  >
    <div class="w-full max-w-md bg-white rounded-[24px] shadow-[0_24px_64px_rgba(11,11,12,0.28)] border border-black/8 overflow-hidden">
      <div class="px-6 py-4 border-b border-black/[0.07] bg-[#f7f7f7]">
        <h3 class="font-display text-base font-semibold text-[#0b0b0c]">{{ title }}</h3>
      </div>
      <div class="p-6 space-y-5">
        <p class="text-sm text-[#6a6e6e] leading-relaxed">{{ message }}</p>
        <div class="flex justify-end gap-2.5">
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
            class="rounded-full px-5 py-2 text-xs font-semibold text-white transition-colors disabled:opacity-50 cursor-pointer"
            :class="
              variant === 'danger'
                ? 'bg-rose-600 hover:bg-rose-700'
                : 'bg-[#0b0b0c] hover:bg-[#232326]'
            "
            @click="emit('confirm')"
          >
            <WavyText :text="loading ? 'Processing...' : confirmLabel" />
          </button>
        </div>
      </div>
    </div>
  </div>
</template>
