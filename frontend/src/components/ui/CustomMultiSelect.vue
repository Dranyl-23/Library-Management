<script setup lang="ts">
import { computed, nextTick, onBeforeUnmount, onMounted, ref } from 'vue';

export interface MultiSelectOption {
  value: number | string;
  label: string;
}

const props = withDefaults(
  defineProps<{
    modelValue: Array<number | string>;
    options: MultiSelectOption[];
    placeholder?: string;
    searchPlaceholder?: string;
    ariaLabel?: string;
    emptyText?: string;
  }>(),
  {
    placeholder: 'Select items...',
    searchPlaceholder: 'Filter options...',
    ariaLabel: undefined,
    emptyText: 'No options available.',
  }
);

const emit = defineEmits<{
  (e: 'update:modelValue', value: Array<number | string>): void;
}>();

const open = ref(false);
const search = ref('');
const triggerRef = ref<HTMLElement | null>(null);
const menuRef = ref<HTMLElement | null>(null);
const menuStyle = ref<Record<string, string>>({});

const selectedOptions = computed(() =>
  props.options.filter((o) => props.modelValue.some((v) => String(v) === String(o.value)))
);

const filteredOptions = computed(() => {
  const q = search.value.trim().toLowerCase();
  if (!q) return props.options;
  return props.options.filter((o) => o.label.toLowerCase().includes(q));
});

function isSelected(val: number | string) {
  return props.modelValue.some((v) => String(v) === String(val));
}

function toggleValue(val: number | string) {
  if (isSelected(val)) {
    emit(
      'update:modelValue',
      props.modelValue.filter((v) => String(v) !== String(val))
    );
  } else {
    emit('update:modelValue', [...props.modelValue, val]);
  }
}

function clearAll() {
  emit('update:modelValue', []);
}

function updatePosition() {
  if (!triggerRef.value) return;
  const rect = triggerRef.value.getBoundingClientRect();
  const viewportHeight = window.innerHeight;
  const viewportWidth = document.documentElement.clientWidth || window.innerWidth;
  const edgePad = 12;
  const spaceBelow = viewportHeight - rect.bottom - edgePad;
  const spaceAbove = rect.top - edgePad;
  const openUpward = spaceBelow < 240 && spaceAbove > spaceBelow;
  const width = Math.min(Math.max(rect.width, 200), Math.max(200, viewportWidth - edgePad * 2));
  let left = rect.left;
  if (left + width > viewportWidth - edgePad) {
    left = Math.max(edgePad, Math.min(rect.right - width, viewportWidth - width - edgePad));
  }
  if (left < edgePad) left = edgePad;

  menuStyle.value = {
    position: 'fixed',
    left: `${left}px`,
    width: `${width}px`,
    top: openUpward ? 'auto' : `${rect.bottom + 6}px`,
    bottom: openUpward ? `${viewportHeight - rect.top + 6}px` : 'auto',
    maxHeight: `${Math.max(160, Math.min(280, openUpward ? spaceAbove - 8 : spaceBelow - 8))}px`,
    zIndex: '9999',
  };
}

function handleViewportScroll(e: Event) {
  if (!open.value) return;
  if (menuRef.value && e.target instanceof Node && menuRef.value.contains(e.target)) {
    return;
  }
  updatePosition();
}

function handleViewportResize() {
  if (!open.value) return;
  updatePosition();
}

async function toggleMenu() {
  if (!open.value) {
    search.value = '';
    updatePosition();
    open.value = true;
    await nextTick();
    updatePosition();
  } else {
    open.value = false;
  }
}

function handleOutsideClick(e: MouseEvent) {
  if (!open.value) return;
  const t = e.target as Node;
  if (triggerRef.value?.contains(t) || menuRef.value?.contains(t)) return;
  open.value = false;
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
});
</script>

<template>
  <div class="relative w-full">
    <div
      ref="triggerRef"
      role="combobox"
      tabindex="0"
      :aria-expanded="open"
      aria-haspopup="listbox"
      :aria-label="ariaLabel || placeholder"
      class="min-h-10.5 w-full rounded-xl border border-black/14 bg-surface/50 hover:bg-white px-3 py-1.5 flex flex-wrap items-center gap-1.5 cursor-pointer transition-all"
      :class="open ? 'bg-white border-ink ring-2 ring-lime/70' : ''"
      @click="toggleMenu"
      @keydown.enter.prevent="toggleMenu"
      @keydown.space.prevent="toggleMenu"
      @keydown.esc="open = false"
    >
      <span v-if="!selectedOptions.length" class="text-sm text-ink-muted py-0.5">
        {{ placeholder }}
      </span>
      <span
        v-for="item in selectedOptions"
        :key="String(item.value)"
        class="inline-flex items-center gap-1.5 max-w-full rounded-full bg-forest text-white pl-3 pr-1.5 py-0.5 text-xs font-medium"
      >
        <span class="truncate">{{ item.label }}</span>
        <button
          type="button"
          :aria-label="`Remove ${item.label}`"
          class="shrink-0 w-4 h-4 rounded-full bg-white/15 hover:bg-lime hover:text-ink flex items-center justify-center text-[10px] transition-colors cursor-pointer"
          @click.stop="toggleValue(item.value)"
        >
          ✕
        </button>
      </span>
      <span
        class="ml-auto w-5 h-5 rounded-full flex items-center justify-center shrink-0 transition-transform duration-200"
        :class="open ? 'rotate-180 bg-forest text-lime' : 'bg-black/6 text-ink'"
      >
        <svg class="w-3 h-3" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="2.2">
          <path stroke-linecap="round" stroke-linejoin="round" d="M6 8l4 4 4-4" />
        </svg>
      </span>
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
          ref="menuRef"
          role="listbox"
          aria-multiselectable="true"
          :style="menuStyle"
          class="fixed flex flex-col rounded-[20px] bg-white border border-black/10 shadow-[0_20px_50px_-14px_rgba(11,11,12,0.24)] overflow-hidden"
        >
          <div class="p-2 border-b border-black/6 bg-[#fafafa] flex items-center gap-2">
            <input
              v-model="search"
              type="text"
              :placeholder="searchPlaceholder"
              class="flex-1 rounded-full border border-black/10 bg-white px-3 py-1.5 text-xs text-ink focus:border-ink focus:outline-none"
              @keydown.esc="open = false"
            />
            <button
              v-if="modelValue.length"
              type="button"
              class="text-[11px] font-semibold text-ink-muted hover:text-ink px-2 cursor-pointer"
              @click="clearAll"
            >
              Clear
            </button>
          </div>
          <div class="overflow-y-auto p-1.5 space-y-0.5 custom-scrollbar">
            <div v-if="!filteredOptions.length" class="px-3 py-4 text-center text-xs text-ink-muted">
              {{ emptyText }}
            </div>
            <button
              v-for="opt in filteredOptions"
              :key="String(opt.value)"
              type="button"
              role="option"
              :aria-selected="isSelected(opt.value)"
              class="w-full flex items-center justify-between gap-2.5 rounded-xl px-3 py-2 text-left text-xs transition-colors cursor-pointer"
              :class="isSelected(opt.value) ? 'bg-forest text-white font-semibold' : 'text-ink hover:bg-surface'"
              @click="toggleValue(opt.value)"
            >
              <span class="truncate">{{ opt.label }}</span>
              <span
                class="w-4 h-4 rounded-md border flex items-center justify-center shrink-0 transition-colors"
                :class="isSelected(opt.value) ? 'bg-lime border-lime text-ink' : 'border-black/20 bg-white'"
              >
                <svg v-if="isSelected(opt.value)" class="w-2.5 h-2.5" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="2.6">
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
