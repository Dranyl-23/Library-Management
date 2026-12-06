<script setup lang="ts">
withDefaults(
  defineProps<{
    title: string;
    description?: string;
    actionLabel?: string;
    variant?: 'empty' | 'error';
    compact?: boolean;
  }>(),
  {
    description: '',
    actionLabel: '',
    variant: 'empty',
    compact: false,
  }
);

const emit = defineEmits<{
  (e: 'action'): void;
}>();
</script>

<template>
  <div
    class="flex flex-col items-center justify-center text-center px-6"
    :class="compact ? 'py-6' : 'py-10'"
    :role="variant === 'error' ? 'alert' : 'status'"
  >
    <div
      class="w-11 h-11 rounded-2xl flex items-center justify-center mb-3 border"
      :class="
        variant === 'error'
          ? 'bg-rose-50 text-rose-700 border-rose-200'
          : 'bg-surface text-ink-muted border-black/8'
      "
      aria-hidden="true"
    >
      <svg
        v-if="variant === 'error'"
        class="w-5 h-5"
        fill="none"
        viewBox="0 0 24 24"
        stroke="currentColor"
        stroke-width="1.8"
      >
        <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m9-.75a9 9 0 1 1-18 0 9 9 0 0 1 18 0Zm-9 3.75h.008v.008H12v-.008Z" />
      </svg>
      <svg
        v-else
        class="w-5 h-5"
        fill="none"
        viewBox="0 0 24 24"
        stroke="currentColor"
        stroke-width="1.8"
      >
        <path stroke-linecap="round" stroke-linejoin="round" d="M20.25 7.5l-.625 10.632a2.25 2.25 0 0 1-2.247 2.118H6.622a2.25 2.25 0 0 1-2.247-2.118L3.75 7.5m8.25 3v6.75m0 0-3-3m3 3 3-3M3.375 7.5h17.25c.621 0 1.125-.504 1.125-1.125v-1.5c0-.621-.504-1.125-1.125-1.125H3.375c-.621 0-1.125.504-1.125 1.125v1.5c0 .621.504 1.125 1.125 1.125Z" />
      </svg>
    </div>
    <p class="font-display text-sm font-semibold text-ink">{{ title }}</p>
    <p v-if="description" class="text-xs text-ink-muted mt-1 max-w-sm leading-relaxed">
      {{ description }}
    </p>
    <button
      v-if="actionLabel"
      type="button"
      class="mt-4 px-4 py-2 text-xs"
      :class="variant === 'error' ? 'btn-overtake-dark' : 'btn-overtake-outline'"
      @click="emit('action')"
    >
      {{ actionLabel }}
    </button>
  </div>
</template>
