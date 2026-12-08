<script setup lang="ts">
import { computed } from 'vue';

export interface BarChartItem {
  label: string;
  value: number;
  color?: string;
}

const props = withDefaults(
  defineProps<{
    title?: string;
    items: BarChartItem[];
    color?: string;
    valueSuffix?: string;
    emptyText?: string;
  }>(),
  {
    title: 'Bar chart',
    color: '#122020',
    valueSuffix: '',
    emptyText: 'No data available yet.',
  }
);

const maxVal = computed(() => Math.max(1, ...props.items.map((i) => i.value)));
const barHeight = 24;
const rowGap = 14;
const leftPad = 145;
const rightPad = 68;
const chartWidth = 472;
const plotWidth = chartWidth - leftPad - rightPad;

const svgHeight = computed(() => Math.max(80, props.items.length * (barHeight + rowGap) + 16));

function truncate(text: string, max = 22): string {
  return text.length > max ? `${text.slice(0, max - 1)}…` : text;
}
</script>

<template>
  <div class="w-full">
    <div v-if="!items.length" class="py-10 text-center text-xs text-ink-muted">
      {{ emptyText }}
    </div>
    <div v-else class="w-full overflow-x-auto custom-scrollbar">
      <svg
        :viewBox="`0 0 ${chartWidth} ${svgHeight}`"
        class="min-w-95 w-full h-auto"
        role="img"
        :aria-label="title"
      >
      <g
        v-for="(item, idx) in items"
        :key="`${item.label}-${idx}`"
        :transform="`translate(0, ${idx * (barHeight + rowGap) + 8})`"
      >
        <text
          :x="leftPad - 10"
          :y="barHeight / 2 + 4"
          text-anchor="end"
          class="fill-ink-muted text-[11px] font-medium"
        >
          {{ truncate(item.label) }}
        </text>
        <rect
          :x="leftPad"
          y="0"
          :width="plotWidth"
          :height="barHeight"
          rx="6"
          class="fill-surface"
        />
        <rect
          :x="leftPad"
          y="0"
          :width="Math.max(4, (item.value / maxVal) * plotWidth)"
          :height="barHeight"
          rx="6"
          :fill="item.color || color"
          class="transition-opacity duration-200 hover:opacity-85"
        >
          <title>{{ item.label }}: {{ item.value }}{{ valueSuffix }}</title>
        </rect>
        <text
          :x="leftPad + plotWidth + 8"
          :y="barHeight / 2 + 4"
          class="fill-ink text-[11px] font-bold"
        >
          {{ item.value }}{{ valueSuffix }}
        </text>
      </g>
      </svg>
    </div>
  </div>
</template>
