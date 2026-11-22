<script setup lang="ts">
import { useToastStore } from '@/stores/toast.store';

const toastStore = useToastStore();
</script>

<template>
  <div
    class="fixed bottom-4 right-4 z-50 flex flex-col gap-2 max-w-sm w-full pointer-events-none"
    aria-live="polite"
  >
    <div
      v-for="toast in toastStore.toasts"
      :key="toast.id"
      class="pointer-events-auto flex items-start justify-between gap-3 rounded-lg px-4 py-3 text-sm font-medium shadow-lg border transition-all"
      :class="
        toast.type === 'error'
          ? 'bg-rose-600 text-white border-rose-700'
          : toast.type === 'success'
            ? 'bg-emerald-600 text-white border-emerald-700'
            : 'bg-slate-900 text-white border-slate-800'
      "
    >
      <span>{{ toast.message }}</span>
      <button
        type="button"
        class="opacity-80 hover:opacity-100 text-xs"
        @click="toastStore.remove(toast.id)"
      >
        ✕
      </button>
    </div>
  </div>
</template>
