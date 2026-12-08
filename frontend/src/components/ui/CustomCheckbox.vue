<script setup lang="ts">
const props = withDefaults(
  defineProps<{
    modelValue: boolean;
    label?: string;
    pill?: boolean;
    disabled?: boolean;
  }>(),
  {
    label: '',
    pill: false,
    disabled: false,
  }
);

const emit = defineEmits<{
  (e: 'update:modelValue', value: boolean): void;
  (e: 'change', value: boolean): void;
}>();

function onToggle(event: Event) {
  const checked = (event.target as HTMLInputElement).checked;
  emit('update:modelValue', checked);
  emit('change', checked);
}
</script>

<template>
  <label
    class="inline-flex items-center gap-2 max-w-full select-none transition-all"
    :class="[
      disabled ? 'opacity-50 cursor-not-allowed' : 'cursor-pointer',
      pill
        ? modelValue
          ? 'rounded-full bg-forest text-white px-3.5 py-1.5 text-xs font-semibold border border-forest whitespace-nowrap shrink-0'
          : 'rounded-full bg-surface hover:bg-[#ebebeb] text-ink px-3.5 py-1.5 text-xs font-medium border border-black/8 whitespace-nowrap shrink-0'
        : 'text-xs font-medium text-ink',
    ]"
  >
    <input
      type="checkbox"
      class="sr-only peer"
      :checked="modelValue"
      :disabled="disabled"
      @change="onToggle"
    />
    <span
      class="w-4 h-4 rounded-md border flex items-center justify-center shrink-0 transition-all peer-focus-visible:ring-2 peer-focus-visible:ring-lime peer-focus-visible:ring-offset-1"
      :class="
        modelValue
          ? pill
            ? 'bg-lime border-lime text-ink'
            : 'bg-forest border-forest text-lime'
          : 'bg-white border-black/25'
      "
    >
      <svg
        v-if="modelValue"
        class="w-2.5 h-2.5"
        viewBox="0 0 16 16"
        fill="none"
        stroke="currentColor"
        stroke-width="2.8"
      >
        <path stroke-linecap="round" stroke-linejoin="round" d="M3.2 8.4l3.1 3.1 6.5-6.8" />
      </svg>
    </span>
    <span v-if="label">{{ label }}</span>
    <slot />
  </label>
</template>
