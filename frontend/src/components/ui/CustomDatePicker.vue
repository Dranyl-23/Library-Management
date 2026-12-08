<script setup lang="ts">
import { computed, nextTick, onBeforeUnmount, onMounted, ref, watch } from 'vue';

const props = withDefaults(
  defineProps<{
    modelValue: string;
    placeholder?: string;
    ariaLabel?: string;
    id?: string;
    variant?: 'default' | 'compact';
    clearable?: boolean;
    showDuePresets?: boolean;
  }>(),
  {
    placeholder: 'Pick a date',
    ariaLabel: undefined,
    id: undefined,
    variant: 'default',
    clearable: true,
    showDuePresets: false,
  }
);

const emit = defineEmits<{
  (e: 'update:modelValue', value: string): void;
  (e: 'change', value: string): void;
}>();

const WEEKDAYS = ['Su', 'Mo', 'Tu', 'We', 'Th', 'Fr', 'Sa'];
const MONTHS = [
  'January', 'February', 'March', 'April', 'May', 'June',
  'July', 'August', 'September', 'October', 'November', 'December',
];
const SHORT_MONTHS = ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'];

const open = ref(false);
const mode = ref<'days' | 'months'>('days');
const triggerRef = ref<HTMLButtonElement | null>(null);
const popoverRef = ref<HTMLElement | null>(null);
const popoverStyle = ref<Record<string, string>>({});

function parseISODate(val: string): Date | null {
  if (!val) return null;
  const parts = val.split('-').map(Number);
  if (parts.length !== 3 || parts.some(Number.isNaN)) return null;
  return new Date(parts[0], parts[1] - 1, parts[2]);
}

function toISODate(date: Date): string {
  const y = date.getFullYear();
  const m = String(date.getMonth() + 1).padStart(2, '0');
  const d = String(date.getDate()).padStart(2, '0');
  return `${y}-${m}-${d}`;
}

const today = new Date();
const todayISO = toISODate(today);

const initialDate = parseISODate(props.modelValue) || today;
const viewYear = ref(initialDate.getFullYear());
const viewMonth = ref(initialDate.getMonth());

watch(
  () => props.modelValue,
  (val) => {
    const parsed = parseISODate(val);
    if (parsed) {
      viewYear.value = parsed.getFullYear();
      viewMonth.value = parsed.getMonth();
    }
  }
);

const displayLabel = computed(() => {
  const parsed = parseISODate(props.modelValue);
  if (!parsed) return '';
  return `${SHORT_MONTHS[parsed.getMonth()]} ${String(parsed.getDate()).padStart(2, '0')}, ${parsed.getFullYear()}`;
});

interface CalendarCell {
  iso: string;
  day: number;
  inCurrentMonth: boolean;
  isToday: boolean;
  isSelected: boolean;
}

const calendarCells = computed<CalendarCell[]>(() => {
  const firstOfMonth = new Date(viewYear.value, viewMonth.value, 1);
  const startOffset = firstOfMonth.getDay();
  const startDate = new Date(viewYear.value, viewMonth.value, 1 - startOffset);

  const cells: CalendarCell[] = [];
  for (let i = 0; i < 42; i++) {
    const d = new Date(startDate.getFullYear(), startDate.getMonth(), startDate.getDate() + i);
    const iso = toISODate(d);
    cells.push({
      iso,
      day: d.getDate(),
      inCurrentMonth: d.getMonth() === viewMonth.value,
      isToday: iso === todayISO,
      isSelected: iso === props.modelValue,
    });
  }
  return cells;
});

function updatePosition() {
  if (!triggerRef.value) return;
  const rect = triggerRef.value.getBoundingClientRect();
  const viewportHeight = window.innerHeight;
  const viewportWidth = document.documentElement.clientWidth || window.innerWidth;
  const edgePad = 12;
  const popWidth = Math.min(308, Math.max(240, viewportWidth - edgePad * 2));
  const popHeight = 368;

  const spaceBelow = viewportHeight - rect.bottom - edgePad;
  const spaceAbove = rect.top - edgePad;
  const openUpward = spaceBelow < popHeight && spaceAbove > spaceBelow;

  let left = rect.left;
  if (left + popWidth > viewportWidth - edgePad) {
    left = Math.max(edgePad, Math.min(rect.right - popWidth, viewportWidth - popWidth - edgePad));
  }
  if (left < edgePad) left = edgePad;

  popoverStyle.value = {
    position: 'fixed',
    left: `${left}px`,
    width: `${popWidth}px`,
    top: openUpward ? 'auto' : `${rect.bottom + 6}px`,
    bottom: openUpward ? `${viewportHeight - rect.top + 6}px` : 'auto',
    zIndex: '9999',
  };
}

async function openCalendar() {
  mode.value = 'days';
  const parsed = parseISODate(props.modelValue);
  if (parsed) {
    viewYear.value = parsed.getFullYear();
    viewMonth.value = parsed.getMonth();
  }
  updatePosition();
  open.value = true;
  await nextTick();
  updatePosition();
}

function closeCalendar() {
  open.value = false;
  mode.value = 'days';
}

function toggleCalendar() {
  if (open.value) closeCalendar();
  else openCalendar();
}

function prevMonth() {
  if (mode.value === 'months') {
    viewYear.value -= 1;
    return;
  }
  if (viewMonth.value === 0) {
    viewMonth.value = 11;
    viewYear.value -= 1;
  } else {
    viewMonth.value -= 1;
  }
}

function nextMonth() {
  if (mode.value === 'months') {
    viewYear.value += 1;
    return;
  }
  if (viewMonth.value === 11) {
    viewMonth.value = 0;
    viewYear.value += 1;
  } else {
    viewMonth.value += 1;
  }
}

function chooseMonth(monthIdx: number) {
  viewMonth.value = monthIdx;
  mode.value = 'days';
}

function selectISO(iso: string) {
  emit('update:modelValue', iso);
  emit('change', iso);
  closeCalendar();
}

function selectOffsetDays(days: number) {
  const d = new Date();
  d.setDate(d.getDate() + days);
  selectISO(toISODate(d));
}

function clearDate() {
  emit('update:modelValue', '');
  emit('change', '');
  closeCalendar();
}

function handleOutsideClick(e: MouseEvent) {
  if (!open.value) return;
  const t = e.target as Node;
  if (triggerRef.value?.contains(t) || popoverRef.value?.contains(t)) return;
  closeCalendar();
}

function handleKeydown(e: KeyboardEvent) {
  if (e.key === 'Escape' && open.value) {
    e.preventDefault();
    closeCalendar();
    triggerRef.value?.focus({ preventScroll: true });
  }
}

function handleViewportScroll(e: Event) {
  if (!open.value) return;
  if (popoverRef.value && e.target instanceof Node && popoverRef.value.contains(e.target)) {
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
  document.addEventListener('keydown', handleKeydown);
  window.addEventListener('scroll', handleViewportScroll, true);
  window.addEventListener('resize', handleViewportResize);
});

onBeforeUnmount(() => {
  document.removeEventListener('mousedown', handleOutsideClick);
  document.removeEventListener('keydown', handleKeydown);
  window.removeEventListener('scroll', handleViewportScroll, true);
  window.removeEventListener('resize', handleViewportResize);
});
</script>

<template>
  <div class="relative inline-block w-full sm:w-auto">
    <button
      :id="id"
      ref="triggerRef"
      type="button"
      :aria-expanded="open"
      aria-haspopup="dialog"
      :aria-label="ariaLabel || placeholder"
      class="w-full inline-flex items-center justify-between gap-2.5 rounded-xl border border-black/14 bg-surface/50 hover:bg-white hover:border-black/30 text-left transition-all cursor-pointer focus:outline-none"
      :class="[
        variant === 'compact' ? 'pl-3 py-2 text-xs min-w-0 sm:min-w-38' : 'pl-3.5 py-2 text-sm min-w-0 sm:min-w-43',
        clearable && modelValue ? 'pr-8' : variant === 'compact' ? 'pr-3' : 'pr-3.5',
        open ? 'bg-white border-ink ring-2 ring-lime/70' : '',
      ]"
      @click="toggleCalendar"
    >
      <span class="inline-flex items-center gap-2 min-w-0">
        <span
          class="w-5 h-5 rounded-full flex items-center justify-center shrink-0 transition-colors"
          :class="modelValue ? 'bg-forest text-lime' : 'bg-black/6 text-ink'"
        >
          <svg class="w-3 h-3" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
            <path stroke-linecap="round" stroke-linejoin="round" d="M6.75 3v2.25M17.25 3v2.25M3 18.75V7.5a2.25 2.25 0 0 1 2.25-2.25h13.5A2.25 2.25 0 0 1 21 7.5v11.25m-18 0A2.25 2.25 0 0 0 5.25 21h13.5A2.25 2.25 0 0 0 21 18.75m-18 0v-7.5A2.25 2.25 0 0 1 5.25 9h13.5A2.25 2.25 0 0 1 21 11.25v7.5" />
          </svg>
        </span>
        <span class="truncate font-medium" :class="displayLabel ? 'text-ink' : 'text-ink-muted'">
          {{ displayLabel || placeholder }}
        </span>
      </span>
    </button>

    <button
      v-if="clearable && modelValue"
      type="button"
      aria-label="Clear date"
      class="absolute inset-y-0 right-2 my-auto w-5 h-5 rounded-full hover:bg-black/10 text-ink-muted hover:text-ink flex items-center justify-center text-[10px] cursor-pointer"
      @click.stop="clearDate"
    >
      ✕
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
          ref="popoverRef"
          role="dialog"
          aria-label="Calendar date picker"
          :style="popoverStyle"
          class="fixed rounded-3xl bg-white border border-black/10 shadow-[0_24px_56px_-14px_rgba(11,11,12,0.28)] max-h-[calc(100dvh-24px)] overflow-y-auto custom-scrollbar select-none"
        >
          <!-- Deep Forest-Teal Editorial Header -->
          <div class="bg-forest bg-editorial-grid-dark text-white px-4 py-3.5 flex items-center justify-between gap-2">
            <button
              type="button"
              aria-label="Previous"
              class="w-7 h-7 rounded-full bg-white/10 hover:bg-lime hover:text-ink flex items-center justify-center transition-colors cursor-pointer"
              @click="prevMonth"
            >
              <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.4">
                <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 19.5 8.25 12l7.5-7.5" />
              </svg>
            </button>

            <button
              type="button"
              class="rounded-full hover:bg-white/10 px-3 py-1 font-display text-sm font-semibold tracking-tight transition-colors cursor-pointer inline-flex items-center gap-1.5"
              @click="mode = mode === 'days' ? 'months' : 'days'"
            >
              <span>{{ mode === 'days' ? `${MONTHS[viewMonth]} ${viewYear}` : viewYear }}</span>
              <span class="w-1.5 h-1.5 rounded-full bg-lime" />
            </button>

            <button
              type="button"
              aria-label="Next"
              class="w-7 h-7 rounded-full bg-white/10 hover:bg-lime hover:text-ink flex items-center justify-center transition-colors cursor-pointer"
              @click="nextMonth"
            >
              <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.4">
                <path stroke-linecap="round" stroke-linejoin="round" d="m8.25 4.5 7.5 7.5-7.5 7.5" />
              </svg>
            </button>
          </div>

          <!-- Month Grid Mode -->
          <div v-if="mode === 'months'" class="p-3.5 grid grid-cols-3 gap-2">
            <button
              v-for="(mLabel, mIdx) in SHORT_MONTHS"
              :key="mLabel"
              type="button"
              class="rounded-full py-2 text-xs font-semibold transition-colors cursor-pointer"
              :class="
                mIdx === viewMonth
                  ? 'bg-forest text-lime'
                  : 'bg-surface text-ink hover:bg-lime/50'
              "
              @click="chooseMonth(mIdx)"
            >
              {{ mLabel }}
            </button>
          </div>

          <!-- Days Grid Mode -->
          <div v-else class="p-3.5">
            <div class="grid grid-cols-7 mb-1.5">
              <div
                v-for="wd in WEEKDAYS"
                :key="wd"
                class="text-center text-[10px] font-bold uppercase tracking-wider text-ink-muted py-1"
              >
                {{ wd }}
              </div>
            </div>

            <div class="grid grid-cols-7 gap-1">
              <button
                v-for="cell in calendarCells"
                :key="cell.iso"
                type="button"
                class="relative h-8 w-8 mx-auto rounded-full text-xs font-medium flex items-center justify-center transition-all cursor-pointer"
                :class="[
                  cell.isSelected
                    ? 'bg-lime text-ink font-bold shadow-[0_3px_10px_rgba(158,252,101,0.55)]'
                    : cell.inCurrentMonth
                      ? 'text-ink hover:bg-forest hover:text-white'
                      : 'text-ink-muted/70 hover:bg-surface',
                  cell.isToday && !cell.isSelected ? 'ring-1 ring-forest font-bold' : '',
                ]"
                @click="selectISO(cell.iso)"
              >
                {{ cell.day }}
                <span
                  v-if="cell.isToday && !cell.isSelected"
                  class="absolute bottom-0.5 w-1 h-1 rounded-full bg-teal"
                />
              </button>
            </div>
          </div>

          <!-- Footer Quick Presets -->
          <div class="px-3.5 py-2.5 border-t border-black/6 bg-[#fafafa] flex items-center justify-between gap-2">
            <div class="flex items-center gap-1.5">
              <button
                type="button"
                class="rounded-full bg-[#f0f0f0] hover:bg-forest hover:text-lime px-3 py-1 text-[11px] font-semibold text-ink transition-colors cursor-pointer"
                @click="selectISO(todayISO)"
              >
                Today
              </button>
              <button
                v-if="showDuePresets"
                type="button"
                class="rounded-full bg-[#f0f0f0] hover:bg-lime px-2.5 py-1 text-[11px] font-semibold text-ink transition-colors cursor-pointer"
                @click="selectOffsetDays(7)"
              >
                +7d
              </button>
              <button
                v-if="showDuePresets"
                type="button"
                class="rounded-full bg-[#f0f0f0] hover:bg-lime px-2.5 py-1 text-[11px] font-semibold text-ink transition-colors cursor-pointer"
                @click="selectOffsetDays(14)"
              >
                +14d
              </button>
            </div>
            <button
              v-if="clearable && modelValue"
              type="button"
              class="text-[11px] font-semibold text-ink-muted hover:text-ink cursor-pointer"
              @click="clearDate"
            >
              Clear
            </button>
          </div>
        </div>
      </Transition>
    </Teleport>
  </div>
</template>
