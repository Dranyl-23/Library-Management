<script setup lang="ts">
import { useToastStore } from '@/stores/toast.store';

const toastStore = useToastStore();
</script>

<template>
  <div
    class="fixed bottom-5 right-5 z-50 flex flex-col gap-2.5 max-w-sm w-full pointer-events-none"
    aria-live="polite"
  >
    <div
      v-for="toast in toastStore.toasts"
      :key="toast.id"
      class="pointer-events-auto flex items-center justify-between gap-3 rounded-2xl px-4 py-3 text-xs font-semibold shadow-[0_14px_36px_rgba(11,11,12,0.22)] border transition-all"
      :class="
        toast.type === 'error'
          ? 'bg-rose-600 text-white border-rose-700'
          : toast.type === 'success'
            ? 'bg-[#122020] text-[#9efc65] border-white/10'
            : 'bg-[#0b0b0c] text-white border-white/10'
      "
    >
      <span>{{ toast.message }}</span>
      <button
        type="button"
        class="opacity-75 hover:opacity-100 text-xs shrink-0 cursor-pointer"
        @click="toastStore.remove(toast.id)"
      >
        ✕
      </button>
    </div>
  </div>
</template>
