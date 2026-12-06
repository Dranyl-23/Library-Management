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
    class="flex flex-col sm:flex-row items-center justify-between gap-3 px-5 py-3.5 border-t border-black/[0.06] bg-[#fafafa] text-xs text-[#6a6e6e]"
  >
    <div>
      Showing page <span class="font-semibold text-[#0b0b0c]">{{ meta.current_page }}</span> of
      <span class="font-semibold text-[#0b0b0c]">{{ meta.last_page }}</span>
      ({{ meta.total }} total records)
    </div>
    <div class="flex items-center gap-2">
      <button
        type="button"
        class="px-4 py-1.5 rounded-full border border-black/12 bg-white text-[#0b0b0c] font-semibold hover:bg-[#f0f0f0] disabled:opacity-40 disabled:pointer-events-none transition-colors cursor-pointer"
        :disabled="meta.current_page <= 1"
        @click="emit('change', meta.current_page - 1)"
      >
        Previous
      </button>
      <button
        type="button"
        class="px-4 py-1.5 rounded-full border border-black/12 bg-white text-[#0b0b0c] font-semibold hover:bg-[#f0f0f0] disabled:opacity-40 disabled:pointer-events-none transition-colors cursor-pointer"
        :disabled="meta.current_page >= meta.last_page"
        @click="emit('change', meta.current_page + 1)"
      >
        Next
      </button>
    </div>
  </div>
</template>
