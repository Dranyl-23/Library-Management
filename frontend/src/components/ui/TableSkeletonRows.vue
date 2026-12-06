<script setup lang="ts">
withDefaults(
  defineProps<{
    columns: number;
    rows?: number;
  }>(),
  {
    rows: 5,
  }
);

function widthClass(rowIdx: number, colIdx: number): string {
  const widths = ['w-3/4', 'w-2/3', 'w-4/5', 'w-1/2', 'w-5/6'];
  return widths[(rowIdx + colIdx) % widths.length] ?? 'w-3/4';
}
</script>

<template>
  <tr
    v-for="rowIdx in rows"
    :key="`sk-row-${rowIdx}`"
    class="border-b border-black/5 last:border-b-0"
    aria-hidden="true"
  >
    <td v-for="colIdx in columns" :key="`sk-cell-${rowIdx}-${colIdx}`" class="px-4 py-3.5">
      <div
        class="h-3.5 rounded-full skeleton-shimmer"
        :class="[
          widthClass(rowIdx, colIdx),
          colIdx === columns ? 'ml-auto w-20' : '',
        ]"
      />
      <div
        v-if="colIdx === 1"
        class="mt-1.5 h-2.5 w-1/2 rounded-full skeleton-shimmer opacity-70"
      />
    </td>
  </tr>
</template>
