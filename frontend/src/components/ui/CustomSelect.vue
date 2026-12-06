<script setup lang="ts">
import { computed, nextTick, onBeforeUnmount, onMounted, ref, watch } from 'vue';

export interface CustomSelectOption {
  value: string | number;
  label: string;
  sublabel?: string;
  disabled?: boolean;
}

const props = withDefaults(
  defineProps<{
    modelValue: string | number | null | undefined;
    options: CustomSelectOption[];
    placeholder?: string;
    ariaLabel?: string;
    id?: string;
    required?: boolean;
    disabled?: boolean;
    searchable?: boolean;
    variant?: 'default' | 'pill' | 'compact';
    align?: 'left' | 'right';
    minWidth?: string;
  }>(),
  {
    placeholder: 'Select an option...',
    ariaLabel: undefined,
    id: undefined,
    required: false,
    disabled: false,
    searchable: undefined,
    variant: 'default',
    align: 'left',
    minWidth: '',
  }
);

const emit = defineEmits<{
  (e: 'update:modelValue', value: string | number): void;
  (e: 'change', value: string | number): void;
}>();

const open = ref(false);
const searchQuery = ref('');
const highlightedIndex = ref(-1);
const triggerRef = ref<HTMLButtonElement | null>(null);
const menuRef = ref<HTMLElement | null>(null);
const searchInputRef = ref<HTMLInputElement | null>(null);
const menuStyle = ref<Record<string, string>>({});

const showSearch = computed(() =>
  props.searchable !== undefined ? props.searchable : props.options.length > 8
);

const selectedOption = computed(() =>
  props.options.find((opt) => String(opt.value) === String(props.modelValue ?? ''))
);

const filteredOptions = computed(() => {
  const q = searchQuery.value.trim().toLowerCase();
  if (!q) return props.options;
  return props.options.filter(
    (opt) =>
      opt.label.toLowerCase().includes(q) ||
      (opt.sublabel && opt.sublabel.toLowerCase().includes(q))
  );
});

const triggerClasses = computed(() => {
  const base =
    'group inline-flex items-center justify-between gap-2.5 text-left transition-all duration-200 focus:outline-none disabled:opacity-50 disabled:cursor-not-allowed cursor-pointer';
  if (props.variant === 'pill') {
    return `${base} rounded-full border border-black/14 bg-white hover:border-[#0b0b0c] px-4 py-2 text-xs font-semibold text-[#0b0b0c] ${
      open.value ? 'border-[#0b0b0c] ring-2 ring-[#9efc65]/70' : ''
    }`;
  }
  if (props.variant === 'compact') {
    return `${base} rounded-full border border-black/14 bg-[#f5f5f5]/70 hover:bg-white hover:border-[#0b0b0c] px-3 py-1.5 text-xs font-medium text-[#0b0b0c] ${
      open.value ? 'bg-white border-[#0b0b0c] ring-2 ring-[#9efc65]/70' : ''
    }`;
  }
  return `${base} rounded-xl border border-black/14 bg-[#f5f5f5]/50 hover:bg-white hover:border-black/30 px-3.5 py-2 text-sm text-[#0b0b0c] ${
    open.value ? 'bg-white border-[#0b0b0c] ring-2 ring-[#9efc65]/70' : ''
  }`;
});

function updatePosition() {
  if (!triggerRef.value || !open.value) return;
  const rect = triggerRef.value.getBoundingClientRect();
  const viewportHeight = window.innerHeight;
  const viewportWidth = window.innerWidth;
  const estimatedMenuHeight = Math.min(320, Math.max(120, filteredOptions.value.length * 40 + (showSearch.value ? 56 : 16)));
  const spaceBelow = viewportHeight - rect.bottom - 12;
  const spaceAbove = rect.top - 12;
  const openUpward = spaceBelow < estimatedMenuHeight && spaceAbove > spaceBelow;

  const width = Math.max(rect.width, 200);
  let left = props.align === 'right' ? rect.right - width : rect.left;
  if (left + width > viewportWidth - 12) left = Math.max(12, viewportWidth - width - 12);
  if (left < 12) left = 12;

  const maxHeight = Math.max(140, Math.min(300, openUpward ? spaceAbove - 8 : spaceBelow - 8));

  menuStyle.value = {
    position: 'fixed',
    left: `${left}px`,
    minWidth: `${width}px`,
    maxWidth: `${Math.min(420, viewportWidth - 24)}px`,
    top: openUpward ? 'auto' : `${rect.bottom + 6}px`,
    bottom: openUpward ? `${viewportHeight - rect.top + 6}px` : 'auto',
    maxHeight: `${maxHeight}px`,
    zIndex: '9999',
  };
}

async function openMenu() {
  if (props.disabled) return;
  open.value = true;
  searchQuery.value = '';
  const idx = props.options.findIndex((o) => String(o.value) === String(props.modelValue ?? ''));
  highlightedIndex.value = idx >= 0 ? idx : 0;
  await nextTick();
  updatePosition();
  if (showSearch.value) {
    searchInputRef.value?.focus();
  }
}

function closeMenu(returnFocus = false) {
  if (!open.value) return;
  open.value = false;
  searchQuery.value = '';
  if (returnFocus) {
    triggerRef.value?.focus();
  }
}

function toggleMenu() {
  if (open.value) closeMenu();
  else openMenu();
}

function selectOption(opt: CustomSelectOption) {
  if (opt.disabled) return;
  emit('update:modelValue', opt.value);
  emit('change', opt.value);
  closeMenu(true);
}

function handleKeydown(e: KeyboardEvent) {
  if (props.disabled) return;
  if (!open.value) {
    if (e.key === 'ArrowDown' || e.key === 'ArrowUp' || e.key === 'Enter' || e.key === ' ') {
      e.preventDefault();
      openMenu();
    }
    return;
  }

  const list = filteredOptions.value;
  if (e.key === 'Escape') {
    e.preventDefault();
    closeMenu(true);
  } else if (e.key === 'ArrowDown') {
    e.preventDefault();
    if (!list.length) return;
    highlightedIndex.value = (highlightedIndex.value + 1) % list.length;
  } else if (e.key === 'ArrowUp') {
    e.preventDefault();
    if (!list.length) return;
    highlightedIndex.value = (highlightedIndex.value - 1 + list.length) % list.length;
  } else if (e.key === 'Home') {
    e.preventDefault();
    highlightedIndex.value = 0;
  } else if (e.key === 'End') {
    e.preventDefault();
    highlightedIndex.value = Math.max(0, list.length - 1);
  } else if (e.key === 'Enter') {
    e.preventDefault();
    const chosen = list[highlightedIndex.value];
    if (chosen) selectOption(chosen);
  } else if (e.key === 'Tab') {
    closeMenu();
  }
}

function handleOutsideClick(e: MouseEvent) {
  if (!open.value) return;
  const target = e.target as Node;
  if (triggerRef.value?.contains(target) || menuRef.value?.contains(target)) return;
  closeMenu();
}

watch(searchQuery, () => {
  highlightedIndex.value = filteredOptions.value.length ? 0 : -1;
  nextTick(updatePosition);
});

onMounted(() => {
  document.addEventListener('mousedown', handleOutsideClick);
  window.addEventListener('scroll', updatePosition, true);
  window.addEventListener('resize', updatePosition);
});

onBeforeUnmount(() => {
  document.removeEventListener('mousedown', handleOutsideClick);
  window.removeEventListener('scroll', updatePosition, true);
  window.removeEventListener('resize', updatePosition);
});
</script>

<template>
  <div class="relative inline-block" :class="minWidth || 'w-full sm:w-auto'">
    <button
      :id="id"
      ref="triggerRef"
      type="button"
      role="combobox"
      :aria-expanded="open"
      aria-haspopup="listbox"
      :aria-label="ariaLabel"
      :disabled="disabled"
      class="w-full"
      :class="triggerClasses"
      @click="toggleMenu"
      @keydown="handleKeydown"
    >
      <span class="truncate" :class="selectedOption ? 'text-[#0b0b0c]' : 'text-[#6a6e6e]'">
        {{ selectedOption ? selectedOption.label : placeholder }}
      </span>
      <span
        class="w-5 h-5 rounded-full flex items-center justify-center shrink-0 transition-transform duration-200"
        :class="open ? 'rotate-180 bg-[#122020] text-[#9efc65]' : 'bg-black/[0.06] text-[#0b0b0c] group-hover:bg-black/10'"
      >
        <svg class="w-3 h-3" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="2.2">
          <path stroke-linecap="round" stroke-linejoin="round" d="M6 8l4 4 4-4" />
        </svg>
      </span>
    </button>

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
          ref="menuRef"
          role="listbox"
          :aria-label="ariaLabel || placeholder"
          :style="menuStyle"
          class="flex flex-col rounded-[20px] bg-white border border-black/10 shadow-[0_20px_50px_-14px_rgba(11,11,12,0.24)] overflow-hidden"
          @keydown="handleKeydown"
        >
          <div v-if="showSearch" class="p-2 border-b border-black/[0.06] bg-[#fafafa]">
            <div class="relative">
              <svg class="w-3.5 h-3.5 text-[#6a6e6e] absolute left-3 top-1/2 -translate-y-1/2 pointer-events-none" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                <path stroke-linecap="round" stroke-linejoin="round" d="m21 21-5.197-5.197m0 0A7.5 7.5 0 1 0 5.196 5.196a7.5 7.5 0 0 0 10.607 10.607Z" />
              </svg>
              <input
                ref="searchInputRef"
                v-model="searchQuery"
                type="text"
                placeholder="Filter options..."
                class="w-full rounded-full border border-black/10 bg-white pl-8 pr-3 py-1.5 text-xs text-[#0b0b0c] placeholder:text-[#6a6e6e] focus:border-[#0b0b0c] focus:outline-none"
              />
            </div>
          </div>

          <div class="overflow-y-auto p-1.5 space-y-0.5 custom-scrollbar">
            <div v-if="!filteredOptions.length" class="px-3 py-4 text-center text-xs text-[#6a6e6e]">
              No matching options
            </div>
            <button
              v-for="(opt, idx) in filteredOptions"
              :key="String(opt.value)"
              type="button"
              role="option"
              :aria-selected="String(opt.value) === String(modelValue ?? '')"
              :disabled="opt.disabled"
              class="w-full flex items-center justify-between gap-2.5 rounded-xl px-3 py-2 text-left text-xs transition-colors cursor-pointer disabled:opacity-40 disabled:cursor-not-allowed"
              :class="[
                String(opt.value) === String(modelValue ?? '')
                  ? 'bg-[#122020] text-white font-semibold'
                  : idx === highlightedIndex
                    ? 'bg-[#f5f5f5] text-[#0b0b0c] font-medium'
                    : 'text-[#0b0b0c] hover:bg-[#f5f5f5]',
              ]"
              @mouseenter="highlightedIndex = idx"
              @click="selectOption(opt)"
            >
              <div class="min-w-0 flex-1">
                <div class="truncate">{{ opt.label }}</div>
                <div
                  v-if="opt.sublabel"
                  class="text-[11px] truncate mt-0.5"
                  :class="String(opt.value) === String(modelValue ?? '') ? 'text-[#b7bcbc]' : 'text-[#6a6e6e]'"
                >
                  {{ opt.sublabel }}
                </div>
              </div>
              <span
                v-if="String(opt.value) === String(modelValue ?? '')"
                class="w-4 h-4 rounded-full bg-[#9efc65] text-[#0b0b0c] flex items-center justify-center shrink-0"
              >
                <svg class="w-2.5 h-2.5" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="2.6">
                  <path stroke-linecap="round" stroke-linejoin="round" d="M3.5 8.5l3 3 6-6.5" />
                </svg>
              </span>
            </button>
          </div>
        </div>
      </Transition>
    </Teleport>
  </div>
</template>
