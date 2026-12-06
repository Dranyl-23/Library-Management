<script setup lang="ts">
import { computed } from 'vue';

const props = withDefaults(
  defineProps<{
    size?: 'xs' | 'sm' | 'md';
    sizeClass?: string;
  }>(),
  {
    size: 'xs',
    sizeClass: undefined,
  }
);

const resolvedSizeClass = computed(() => {
  if (props.sizeClass) return props.sizeClass;
  if (props.size === 'md') return 'w-5 h-5';
  if (props.size === 'sm') return 'w-4 h-4';
  return 'w-3.5 h-3.5';
});
</script>

<template>
  <svg
    :class="['animate-spin shrink-0', resolvedSizeClass]"
    viewBox="0 0 24 24"
    fill="none"
    aria-hidden="true"
  >
    <circle
      class="opacity-25"
      cx="12"
      cy="12"
      r="10"
      stroke="currentColor"
      stroke-width="3.5"
    />
    <path
      class="opacity-90"
      fill="currentColor"
      d="M4 12a8 8 0 0 1 8-8V0C5.373 0 0 5.373 0 12h4Z"
    />
  </svg>
</template>
