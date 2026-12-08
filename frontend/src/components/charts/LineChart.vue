<script setup lang="ts">
import { computed } from 'vue';

export interface LineChartSeries {
  name: string;
  color: string;
  values: number[];
}

const props = withDefaults(
  defineProps<{
    title?: string;
    labels: string[];
    series: LineChartSeries[];
    emptyText?: string;
  }>(),
  {
    title: 'Trend chart',
    emptyText: 'No trend data available yet.',
  }
);

const width = 540;
const height = 210;
const padLeft = 40;
const padRight = 20;
const padTop = 18;
const padBottom = 34;
const plotW = width - padLeft - padRight;
const plotH = height - padTop - padBottom;

const maxVal = computed(() => {
  const all = props.series.flatMap((s) => s.values);
  return Math.max(4, ...all);
});

const yTicks = computed(() => {
  const step = Math.ceil(maxVal.value / 4);
  return [0, step, step * 2, step * 3, step * 4];
});

const yMax = computed(() => yTicks.value[yTicks.value.length - 1] || 4);

function xPos(idx: number): number {
  if (props.labels.length <= 1) return padLeft + plotW / 2;
  return padLeft + (idx / (props.labels.length - 1)) * plotW;
}

function yPos(val: number): number {
  return padTop + plotH - (val / yMax.value) * plotH;
}

function polylinePoints(values: number[]): string {
  return values.map((v, i) => `${xPos(i).toFixed(1)},${yPos(v).toFixed(1)}`).join(' ');
}
</script>

<template>
  <div class="w-full">
    <div v-if="!labels.length" class="py-10 text-center text-xs text-ink-muted">
      {{ emptyText }}
    </div>
    <template v-else>
      <div class="flex flex-wrap items-center gap-4 mb-2">
        <div v-for="s in series" :key="s.name" class="flex items-center gap-1.5 text-xs text-ink-muted font-medium">
          <span class="w-2.5 h-2.5 rounded-full inline-block" :style="{ backgroundColor: s.color }" />
          <span>{{ s.name }}</span>
        </div>
      </div>
      <div class="w-full overflow-x-auto custom-scrollbar">
        <svg
          :viewBox="`0 0 ${width} ${height}`"
          class="min-w-95 w-full h-auto"
          role="img"
          :aria-label="title"
        >
        <!-- Horizontal grid lines -->
        <g v-for="tick in yTicks" :key="tick">
          <line
            :x1="padLeft"
            :x2="width - padRight"
            :y1="yPos(tick)"
            :y2="yPos(tick)"
            stroke="#e2e8f0"
            stroke-dasharray="3,3"
          />
          <text
            :x="padLeft - 8"
            :y="yPos(tick) + 4"
            text-anchor="end"
            class="fill-ink-muted text-[10px]"
          >
            {{ tick }}
          </text>
        </g>

        <!-- Series Lines & Points -->
        <g v-for="s in series" :key="s.name">
          <polyline
            fill="none"
            :stroke="s.color"
            stroke-width="2.5"
            stroke-linecap="round"
            stroke-linejoin="round"
            :points="polylinePoints(s.values)"
          />
          <circle
            v-for="(v, i) in s.values"
            :key="`${s.name}-${i}`"
            :cx="xPos(i)"
            :cy="yPos(v)"
            r="4"
            fill="#ffffff"
            :stroke="s.color"
            stroke-width="2.2"
          >
            <title>{{ labels[i] }} — {{ s.name }}: {{ v }}</title>
          </circle>
        </g>

        <!-- X-axis labels -->
        <text
          v-for="(label, idx) in labels"
          :key="`${label}-${idx}`"
          :x="xPos(idx)"
          :y="height - 10"
          text-anchor="middle"
          class="fill-ink-muted text-[10px] font-medium"
        >
          {{ label }}
        </text>
        </svg>
      </div>
    </template>
  </div>
</template>
