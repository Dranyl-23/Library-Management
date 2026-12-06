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
const dropdownRef = ref<HTMLElement | null>(null);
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
  const target = event.target as Node;
  if (
    open.value &&
    containerRef.value &&
    !containerRef.value.contains(target) &&
    (!dropdownRef.value || !dropdownRef.value.contains(target))
  ) {
    open.value = false;
  }
}

onMounted(() => {
  document.addEventListener('mousedown', handleOutsideClick);
});

onBeforeUnmount(() => {
  document.removeEventListener('mousedown', handleOutsideClick);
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
        class="w-full rounded-xl border border-black/14 bg-[#f5f5f5]/50 hover:bg-white focus:bg-white pl-3.5 pr-9 py-2 text-sm text-[#0b0b0c] placeholder:text-[#6a6e6e] focus:border-[#0b0b0c] focus:ring-2 focus:ring-[#9efc65]/70 focus:outline-none transition-all"
        @focus="handleFocus"
        @input="handleInput"
        @keydown.esc="open = false"
      />
      <button
        v-if="query || modelValue"
        type="button"
        aria-label="Clear selection"
        class="absolute inset-y-0 right-1.5 my-auto w-6 h-6 rounded-full hover:bg-black/10 text-[#6a6e6e] hover:text-[#0b0b0c] flex items-center justify-center text-[11px] cursor-pointer"
        @click="clearSelection"
      >
        ✕
      </button>
    </div>

    <Transition
      enter-active-class="transition duration-150 ease-out"
      enter-from-class="opacity-0 scale-95 -translate-y-1"
      enter-to-class="opacity-100 scale-100 translate-y-0"
      leave-active-class="transition duration-100 ease-in"
      leave-from-class="opacity-100 scale-100 translate-y-0"
      leave-to-class="opacity-0 scale-95 -translate-y-1"
    >
      <div
        v-if="open"
        ref="dropdownRef"
        class="absolute left-0 right-0 mt-1.5 max-h-60 overflow-y-auto rounded-[20px] border border-black/10 bg-white shadow-[0_20px_50px_-14px_rgba(11,11,12,0.24)] p-1.5 space-y-0.5 z-50 custom-scrollbar"
        role="listbox"
      >
        <div v-if="loading" class="px-3 py-3 text-center text-xs text-[#6a6e6e]">Searching...</div>
        <div v-else-if="!options.length" class="px-3 py-3 text-center text-xs text-[#6a6e6e]">{{ emptyText }}</div>
        <button
          v-for="opt in options"
          :key="opt.value"
          type="button"
          role="option"
          :aria-selected="String(opt.value) === String(modelValue)"
          class="w-full flex items-center justify-between gap-2 text-left px-3 py-2 rounded-xl transition-colors cursor-pointer"
          :class="
            String(opt.value) === String(modelValue)
              ? 'bg-[#122020] text-white'
              : 'text-[#0b0b0c] hover:bg-[#f5f5f5]'
          "
          @click="chooseOption(opt)"
        >
          <div class="min-w-0 flex-1">
            <div class="text-xs font-semibold truncate">{{ opt.label }}</div>
            <div
              v-if="opt.sublabel"
              class="text-[11px] truncate mt-0.5"
              :class="String(opt.value) === String(modelValue) ? 'text-[#b7bcbc]' : 'text-[#6a6e6e]'"
            >
              {{ opt.sublabel }}
            </div>
          </div>
          <span
            v-if="String(opt.value) === String(modelValue)"
            class="w-4 h-4 rounded-full bg-[#9efc65] text-[#0b0b0c] flex items-center justify-center shrink-0"
          >
            <svg class="w-2.5 h-2.5" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="2.6">
              <path stroke-linecap="round" stroke-linejoin="round" d="M3.5 8.5l3 3 6-6.5" />
            </svg>
          </span>
        </button>
      </div>
    </Transition>
  </div>
</template>
