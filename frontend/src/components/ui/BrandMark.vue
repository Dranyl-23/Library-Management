<script setup lang="ts">
withDefaults(
  defineProps<{
    sizeClass?: string;
  }>(),
  {
    sizeClass: 'w-9 h-9',
  }
);
</script>

<template>
  <svg
    :class="sizeClass"
    viewBox="0 0 64 64"
    fill="none"
    xmlns="http://www.w3.org/2000/svg"
    aria-hidden="true"
  >
    <rect width="64" height="64" rx="16" fill="#122020" />
    <rect x="12.5" y="14" width="9" height="36" rx="2.2" fill="#FFFFFF" />
    <rect x="24.5" y="22" width="9" height="28" rx="2.2" fill="#FFFFFF" />
    <rect x="43" y="18" width="9" height="32" rx="2.2" fill="#9EFC65" transform="rotate(-14 43 50)" />
  </svg>
</template>
