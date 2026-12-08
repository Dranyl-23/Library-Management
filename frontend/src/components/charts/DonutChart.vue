<script setup lang="ts">
import { computed } from 'vue';

export interface DonutSlice {
  label: string;
  value: number;
  color: string;
}

const props = withDefaults(
  defineProps<{
    title?: string;
    slices: DonutSlice[];
    centerLabel?: string;
  }>(),
  {
    title: 'Distribution chart',
    centerLabel: 'Total',
  }
);

const total = computed(() => props.slices.reduce((acc, s) => acc + Math.max(0, s.value), 0));
const radius = 58;
const circumference = 2 * Math.PI * radius;

const segments = computed(() => {
  if (total.value <= 0) return [];
  let offset = 0;
  return props.slices
    .filter((s) => s.value > 0)
    .map((s) => {
      const ratio = s.value / total.value;
      const length = ratio * circumference;
      const seg = {
        ...s,
        percent: Math.round(ratio * 100),
        dasharray: `${length} ${circumference - length}`,
        dashoffset: -offset,
      };
      offset += length;
      return seg;
    });
});
</script>

<template>
  <div class="@container w-full">
    <div class="flex flex-col @sm:flex-row items-center gap-5">
      <div class="relative w-36 h-36 @sm:w-40 @sm:h-40 shrink-0">
        <svg viewBox="0 0 160 160" class="w-full h-full -rotate-90" role="img" :aria-label="title">
          <circle cx="80" cy="80" :r="radius" fill="none" stroke="#e2e8f0" stroke-width="20" />
          <circle
            v-for="seg in segments"
            :key="seg.label"
            cx="80"
            cy="80"
            :r="radius"
            fill="none"
            :stroke="seg.color"
            stroke-width="20"
            :stroke-dasharray="seg.dasharray"
            :stroke-dashoffset="seg.dashoffset"
          >
            <title>{{ seg.label }}: {{ seg.value }} ({{ seg.percent }}%)</title>
          </circle>
        </svg>
        <div class="absolute inset-0 flex flex-col items-center justify-center text-center pointer-events-none">
          <span class="text-xl font-extrabold text-ink">{{ total }}</span>
          <span class="text-[10px] font-semibold uppercase tracking-wider text-ink-muted">{{ centerLabel }}</span>
        </div>
      </div>

      <div class="flex-1 w-full min-w-0 space-y-2">
        <div v-for="slice in slices" :key="slice.label" class="flex items-center justify-between gap-2 text-xs">
          <div class="flex items-center gap-2 min-w-0">
            <span class="w-2.5 h-2.5 rounded-full shrink-0" :style="{ backgroundColor: slice.color }" />
            <span class="text-ink font-medium truncate">{{ slice.label }}</span>
          </div>
          <span class="font-bold text-ink shrink-0 whitespace-nowrap">
            {{ slice.value }}
            <span v-if="total > 0" class="text-ink-muted font-normal">
              ({{ Math.round((slice.value / total) * 100) }}%)
            </span>
          </span>
        </div>
      </div>
    </div>
  </div>
</template>
