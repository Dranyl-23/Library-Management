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
    class="inline-flex items-center gap-2 select-none transition-all"
    :class="[
      disabled ? 'opacity-50 cursor-not-allowed' : 'cursor-pointer',
      pill
        ? modelValue
          ? 'rounded-full bg-[#122020] text-white px-3.5 py-1.5 text-xs font-semibold border border-[#122020]'
          : 'rounded-full bg-[#f5f5f5] hover:bg-[#ebebeb] text-[#0b0b0c] px-3.5 py-1.5 text-xs font-medium border border-black/[0.08]'
        : 'text-xs font-medium text-[#0b0b0c]',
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
      class="w-4 h-4 rounded-[6px] border flex items-center justify-center shrink-0 transition-all peer-focus-visible:ring-2 peer-focus-visible:ring-[#9efc65] peer-focus-visible:ring-offset-1"
      :class="
        modelValue
          ? pill
            ? 'bg-[#9efc65] border-[#9efc65] text-[#0b0b0c]'
            : 'bg-[#122020] border-[#122020] text-[#9efc65]'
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
