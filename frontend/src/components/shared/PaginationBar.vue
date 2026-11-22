<script setup lang="ts">
import type { PaginationMeta } from '@/types/library';

defineProps<{
  meta?: PaginationMeta | null;
}>();

const emit = defineEmits<{
  (e: 'change', page: number): void;
}>();
</script>

<template>
  <div
    v-if="meta && meta.last_page > 1"
    class="flex flex-col sm:flex-row items-center justify-between gap-3 px-4 py-3 border-t border-slate-200 bg-slate-50/50 text-xs text-slate-600"
  >
    <div>
      Showing page <span class="font-semibold text-slate-900">{{ meta.current_page }}</span> of
      <span class="font-semibold text-slate-900">{{ meta.last_page }}</span>
      ({{ meta.total }} total records)
    </div>
    <div class="flex items-center gap-2">
      <button
        type="button"
        class="px-3 py-1.5 rounded-lg border border-slate-300 bg-white text-slate-700 font-medium hover:bg-slate-50 disabled:opacity-40 disabled:pointer-events-none"
        :disabled="meta.current_page <= 1"
        @click="emit('change', meta.current_page - 1)"
      >
        Previous
      </button>
      <button
        type="button"
        class="px-3 py-1.5 rounded-lg border border-slate-300 bg-white text-slate-700 font-medium hover:bg-slate-50 disabled:opacity-40 disabled:pointer-events-none"
        :disabled="meta.current_page >= meta.last_page"
        @click="emit('change', meta.current_page + 1)"
      >
        Next
      </button>
    </div>
  </div>
</template>
