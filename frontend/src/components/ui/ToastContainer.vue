<script setup lang="ts">
import { useToastStore } from '@/stores/toast.store';

const toastStore = useToastStore();
</script>

<template>
  <div
    class="fixed bottom-4 sm:bottom-5 right-4 sm:right-5 z-60 flex flex-col gap-2.5 max-w-sm w-[calc(100vw-2rem)] sm:w-full pointer-events-none"
    aria-live="polite"
  >
    <TransitionGroup
      enter-active-class="transition duration-250 ease-out"
      enter-from-class="opacity-0 translate-y-2 scale-95"
      enter-to-class="opacity-100 translate-y-0 scale-100"
      leave-active-class="transition duration-150 ease-in"
      leave-from-class="opacity-100 translate-y-0 scale-100"
      leave-to-class="opacity-0 translate-x-4 scale-95"
      move-class="transition-transform duration-200 ease-out"
    >
      <div
        v-for="toast in toastStore.toasts"
        :key="toast.id"
        :role="toast.type === 'error' ? 'alert' : 'status'"
        :aria-live="toast.type === 'error' ? 'assertive' : 'polite'"
        class="pointer-events-auto flex items-center justify-between gap-3 rounded-2xl px-4 py-3 text-xs font-semibold shadow-[0_14px_36px_rgba(11,11,12,0.22)] border"
        :class="
          toast.type === 'error'
            ? 'bg-rose-600 text-white border-rose-700'
            : toast.type === 'success'
              ? 'bg-forest text-lime border-white/10'
              : 'bg-ink text-white border-white/10'
        "
      >
        <span>{{ toast.message }}</span>
        <button
          type="button"
          aria-label="Dismiss notification"
          class="opacity-80 hover:opacity-100 text-xs shrink-0 cursor-pointer p-0.5 rounded"
          @click="toastStore.remove(toast.id)"
        >
          ✕
        </button>
      </div>
    </TransitionGroup>
  </div>
</template>
