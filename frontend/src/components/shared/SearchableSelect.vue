<script setup lang="ts">
import { onBeforeUnmount, onMounted, ref, watch } from 'vue';

export interface SelectOption {
  value: string | number;
  label: string;
  sublabel?: string;
}

const props = withDefaults(
  defineProps<{
    modelValue: string | number;
    fetcher: (query: string) => Promise<SelectOption[]>;
    placeholder?: string;
    selectedLabel?: string;
    emptyText?: string;
    inputId?: string;
  }>(),
  {
    placeholder: 'Search...',
    selectedLabel: '',
    emptyText: 'No matching items found.',
    inputId: undefined,
  }
);

const emit = defineEmits<{
  (e: 'update:modelValue', value: string | number): void;
  (e: 'select', option: SelectOption | null): void;
}>();

const query = ref(props.selectedLabel || '');
const open = ref(false);
const loading = ref(false);
const options = ref<SelectOption[]>([]);
const containerRef = ref<HTMLElement | null>(null);
let debounceTimer: number | null = null;

watch(
  () => props.selectedLabel,
  (val) => {
    if (val) query.value = val;
  }
);

watch(
  () => props.modelValue,
  (val) => {
    if (!val && !open.value) {
      query.value = '';
    }
  }
);

async function runFetch(term: string) {
  loading.value = true;
  try {
    options.value = await props.fetcher(term);
  } catch {
    options.value = [];
  } finally {
    loading.value = false;
  }
}

function handleInput() {
  open.value = true;
  if (props.modelValue) {
    emit('update:modelValue', '');
    emit('select', null);
  }
  if (debounceTimer !== null) window.clearTimeout(debounceTimer);
  debounceTimer = window.setTimeout(() => {
    runFetch(query.value.trim());
  }, 220);
}

function handleFocus() {
  open.value = true;
  if (!options.value.length) {
    runFetch(query.value.trim());
  }
}

function chooseOption(opt: SelectOption) {
  query.value = opt.label;
  emit('update:modelValue', opt.value);
  emit('select', opt);
  open.value = false;
}

function clearSelection() {
  query.value = '';
  emit('update:modelValue', '');
  emit('select', null);
  runFetch('');
}

function handleOutsideClick(event: MouseEvent) {
  if (open.value && containerRef.value && !containerRef.value.contains(event.target as Node)) {
    open.value = false;
  }
}

onMounted(() => {
  document.addEventListener('click', handleOutsideClick);
});

onBeforeUnmount(() => {
  document.removeEventListener('click', handleOutsideClick);
  if (debounceTimer !== null) window.clearTimeout(debounceTimer);
});
</script>

<template>
  <div ref="containerRef" class="relative">
    <div class="relative">
      <input
        :id="inputId"
        v-model="query"
        type="text"
        :placeholder="placeholder"
        autocomplete="off"
        class="w-full rounded-xl border border-black/14 bg-white pl-3.5 pr-8 py-2 text-sm text-[#0b0b0c] focus:border-[#0b0b0c] focus:ring-2 focus:ring-[#9efc65]/60 focus:outline-none"
        @focus="handleFocus"
        @input="handleInput"
        @keydown.esc="open = false"
      />
      <button
        v-if="query || modelValue"
        type="button"
        aria-label="Clear selection"
        class="absolute inset-y-0 right-0 px-2.5 text-slate-400 hover:text-slate-700 text-xs cursor-pointer"
        @click="clearSelection"
      >
        ✕
      </button>
    </div>

    <div
      v-if="open"
      class="absolute left-0 right-0 mt-1.5 max-h-56 overflow-y-auto rounded-2xl border border-black/10 bg-white shadow-xl z-50 divide-y divide-black/[0.05] p-1"
      role="listbox"
    >
      <div v-if="loading" class="px-3 py-2.5 text-xs text-[#6a6e6e]">Searching...</div>
      <div v-else-if="!options.length" class="px-3 py-2.5 text-xs text-[#6a6e6e]">{{ emptyText }}</div>
      <button
        v-for="opt in options"
        :key="opt.value"
        type="button"
        role="option"
        :aria-selected="String(opt.value) === String(modelValue)"
        class="w-full text-left px-3 py-2 rounded-xl hover:bg-[#f5f5f5] transition-colors cursor-pointer"
        :class="String(opt.value) === String(modelValue) ? 'bg-[#9efc65]/25' : ''"
        @click="chooseOption(opt)"
      >
        <div class="text-xs font-semibold text-[#0b0b0c]">{{ opt.label }}</div>
        <div v-if="opt.sublabel" class="text-[11px] text-[#6a6e6e] mt-0.5">{{ opt.sublabel }}</div>
      </button>
    </div>
  </div>
</template>
