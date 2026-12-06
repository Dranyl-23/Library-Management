<script setup lang="ts">
import { nextTick, onBeforeUnmount, onMounted, ref, useId, watch } from 'vue';
import LoadingSpinner from '@/components/ui/LoadingSpinner.vue';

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
const highlightedIndex = ref(-1);
const containerRef = ref<HTMLElement | null>(null);
const dropdownRef = ref<HTMLElement | null>(null);
const menuStyle = ref<Record<string, string>>({});
const listboxId = `searchable-listbox-${useId()}`;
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

function updatePosition() {
  if (!containerRef.value) return;
  const rect = containerRef.value.getBoundingClientRect();
  const viewportHeight = window.innerHeight;
  const viewportWidth = document.documentElement.clientWidth || window.innerWidth;
  const edgePad = 12;
  const spaceBelow = viewportHeight - rect.bottom - edgePad;
  const spaceAbove = rect.top - edgePad;
  const openUpward = spaceBelow < 220 && spaceAbove > spaceBelow;
  const maxHeight = Math.max(140, Math.min(260, openUpward ? spaceAbove - 8 : spaceBelow - 8));
  const width = Math.min(rect.width, Math.max(200, viewportWidth - edgePad * 2));
  const left = Math.max(edgePad, Math.min(rect.left, viewportWidth - width - edgePad));

  menuStyle.value = {
    position: 'fixed',
    left: `${left}px`,
    width: `${width}px`,
    top: openUpward ? 'auto' : `${rect.bottom + 6}px`,
    bottom: openUpward ? `${viewportHeight - rect.top + 6}px` : 'auto',
    maxHeight: `${maxHeight}px`,
    zIndex: '9999',
  };
}

async function runFetch(term: string) {
  loading.value = true;
  try {
    options.value = await props.fetcher(term);
    highlightedIndex.value = options.value.length ? 0 : -1;
  } catch {
    options.value = [];
    highlightedIndex.value = -1;
  } finally {
    loading.value = false;
  }
}

async function openDropdown() {
  updatePosition();
  open.value = true;
  await nextTick();
  updatePosition();
}

function handleInput() {
  openDropdown();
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
  openDropdown();
  if (!options.value.length) {
    runFetch(query.value.trim());
  }
}

function handleKeydown(event: KeyboardEvent) {
  if (event.key === 'Escape') {
    open.value = false;
    return;
  }
  if (!open.value && (event.key === 'ArrowDown' || event.key === 'ArrowUp')) {
    event.preventDefault();
    openDropdown();
    return;
  }
  if (!options.value.length) return;

  if (event.key === 'ArrowDown') {
    event.preventDefault();
    highlightedIndex.value = (highlightedIndex.value + 1) % options.value.length;
  } else if (event.key === 'ArrowUp') {
    event.preventDefault();
    highlightedIndex.value =
      highlightedIndex.value <= 0 ? options.value.length - 1 : highlightedIndex.value - 1;
  } else if (event.key === 'Enter' && open.value && highlightedIndex.value >= 0) {
    event.preventDefault();
    const chosen = options.value[highlightedIndex.value];
    if (chosen) chooseOption(chosen);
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

function handleViewportScroll(event: Event) {
  if (!open.value) return;
  if (dropdownRef.value && event.target instanceof Node && dropdownRef.value.contains(event.target)) {
    return;
  }
  updatePosition();
}

function handleViewportResize() {
  if (!open.value) return;
  updatePosition();
}

onMounted(() => {
  document.addEventListener('mousedown', handleOutsideClick);
  window.addEventListener('scroll', handleViewportScroll, true);
  window.addEventListener('resize', handleViewportResize);
});

onBeforeUnmount(() => {
  document.removeEventListener('mousedown', handleOutsideClick);
  window.removeEventListener('scroll', handleViewportScroll, true);
  window.removeEventListener('resize', handleViewportResize);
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
        role="combobox"
        :aria-expanded="open"
        :aria-controls="listboxId"
        aria-autocomplete="list"
        :aria-activedescendant="
          open && highlightedIndex >= 0 ? `${listboxId}-opt-${highlightedIndex}` : undefined
        "
        :placeholder="placeholder"
        autocomplete="off"
        class="w-full rounded-xl border border-black/14 bg-surface/50 hover:bg-white focus:bg-white pl-3.5 pr-9 py-2 text-sm text-ink placeholder:text-ink-muted focus:border-ink focus:ring-2 focus:ring-lime/70 focus:outline-none transition-all"
        @focus="handleFocus"
        @input="handleInput"
        @keydown="handleKeydown"
      />
      <button
        v-if="query || modelValue"
        type="button"
        aria-label="Clear selection"
        class="absolute inset-y-0 right-1.5 my-auto w-6 h-6 rounded-full hover:bg-black/10 text-ink-muted hover:text-ink flex items-center justify-center text-[11px] cursor-pointer"
        @click="clearSelection"
      >
        ✕
      </button>
    </div>

    <Teleport to="body">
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
          :id="listboxId"
          ref="dropdownRef"
          :style="menuStyle"
          class="fixed overflow-y-auto rounded-[20px] border border-black/10 bg-white shadow-[0_20px_50px_-14px_rgba(11,11,12,0.24)] p-1.5 space-y-0.5 custom-scrollbar"
          role="listbox"
        >
          <div v-if="loading" class="px-3 py-3 flex items-center justify-center gap-2 text-xs text-ink-muted">
            <LoadingSpinner size-class="w-3.5 h-3.5" />
            <span>Searching...</span>
          </div>
          <div v-else-if="!options.length" class="px-3 py-3 text-center text-xs text-ink-muted">
            {{ emptyText }}
          </div>
          <button
            v-for="(opt, idx) in options"
            v-else
            :id="`${listboxId}-opt-${idx}`"
            :key="opt.value"
            type="button"
            role="option"
            :aria-selected="String(opt.value) === String(modelValue)"
            class="w-full flex items-center justify-between gap-2 text-left px-3 py-2 rounded-xl transition-colors cursor-pointer"
            :class="
              String(opt.value) === String(modelValue)
                ? 'bg-forest text-white'
                : idx === highlightedIndex
                  ? 'bg-surface text-ink'
                  : 'text-ink hover:bg-surface'
            "
            @mouseenter="highlightedIndex = idx"
            @click="chooseOption(opt)"
          >
            <div class="min-w-0 flex-1">
              <div class="text-xs font-semibold truncate">{{ opt.label }}</div>
              <div
                v-if="opt.sublabel"
                class="text-[11px] truncate"
                :class="String(opt.value) === String(modelValue) ? 'text-[#b7bcbc]' : 'text-ink-muted'"
              >
                {{ opt.sublabel }}
              </div>
            </div>
          </button>
        </div>
      </Transition>
    </Teleport>
  </div>
</template>
