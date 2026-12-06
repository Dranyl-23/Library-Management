<script setup lang="ts">
import { computed } from 'vue';

const props = withDefaults(
  defineProps<{
    text: string;
    staggerMs?: number;
  }>(),
  {
    staggerMs: 18,
  }
);

const chars = computed(() => Array.from(props.text));
</script>

<template>
  <span class="wavy-text">
    <span class="sr-only">{{ text }}</span>
    <span class="wavy-text-track" aria-hidden="true">
      <span
        v-for="(char, idx) in chars"
        :key="`${idx}-${char}`"
        class="wavy-char-slot"
        :style="{ '--wavy-delay': `${idx * staggerMs}ms` }"
      >
        <span class="wavy-char-top">{{ char === ' ' ? '\u00A0' : char }}</span>
        <span class="wavy-char-bottom">{{ char === ' ' ? '\u00A0' : char }}</span>
      </span>
    </span>
  </span>
</template>
