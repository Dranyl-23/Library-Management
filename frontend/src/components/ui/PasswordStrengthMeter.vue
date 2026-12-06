<script setup lang="ts">
import { computed } from 'vue';

const props = defineProps<{
  password: string;
  confirmPassword?: string;
}>();

const checks = computed(() => {
  const value = props.password || '';
  return {
    length: value.length >= 8,
    mixedCase: /[a-z]/.test(value) && /[A-Z]/.test(value),
    number: /\d/.test(value),
    symbolOrLong: /[^A-Za-z0-9]/.test(value) || value.length >= 12,
  };
});

const score = computed(() => {
  if (!props.password) return 0;
  let total = 0;
  if (checks.value.length) total += 1;
  if (checks.value.mixedCase) total += 1;
  if (checks.value.number) total += 1;
  if (checks.value.symbolOrLong) total += 1;
  return total;
});

const meta = computed(() => {
  if (score.value <= 1) {
    return { label: 'Weak', textClass: 'text-rose-700', barClass: 'bg-rose-500' };
  }
  if (score.value === 2) {
    return { label: 'Fair', textClass: 'text-amber-700', barClass: 'bg-amber-500' };
  }
  if (score.value === 3) {
    return { label: 'Good', textClass: 'text-teal-dark', barClass: 'bg-teal' };
  }
  return { label: 'Strong', textClass: 'text-forest', barClass: 'bg-forest' };
});

const hasConfirmMismatch = computed(
  () =>
    props.confirmPassword !== undefined &&
    props.confirmPassword.length > 0 &&
    props.password !== props.confirmPassword
);
</script>

<template>
  <div v-if="password.length > 0 || hasConfirmMismatch" class="mt-2 space-y-1.5" aria-live="polite">
    <template v-if="password.length > 0">
      <div class="flex items-center gap-1.5" role="presentation">
        <span
          v-for="segment in 4"
          :key="segment"
          class="h-1 flex-1 rounded-full transition-colors duration-200"
          :class="segment <= score ? meta.barClass : 'bg-black/10'"
        />
      </div>
      <div class="flex flex-wrap items-center justify-between gap-2 text-[11px]">
        <span class="font-semibold" :class="meta.textClass">
          Strength: {{ meta.label }}
        </span>
        <span class="text-ink-muted">
          {{ checks.length ? '8+ chars' : 'Min 8 chars' }}
          &middot;
          {{ checks.mixedCase ? 'Upper/lower' : 'Mix case' }}
          &middot;
          {{ checks.number ? 'Number' : 'Add number' }}
        </span>
      </div>
    </template>
    <p v-if="hasConfirmMismatch" class="text-xs font-medium text-rose-600" role="alert">
      Passwords do not match.
    </p>
  </div>
</template>
