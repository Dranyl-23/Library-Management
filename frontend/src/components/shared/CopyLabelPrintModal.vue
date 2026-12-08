<script setup lang="ts">
import { computed, onBeforeUnmount } from 'vue';
import { getActivePinia } from 'pinia';
import { useSettingsStore } from '@/stores/settings.store';
import BaseModal from '@/components/ui/BaseModal.vue';
import type { BookCopy } from '@/types/library';

const activePinia = getActivePinia();
const settingsStore = activePinia ? useSettingsStore(activePinia) : null;

const props = defineProps<{
  open: boolean;
  copy: BookCopy | null;
}>();

const emit = defineEmits<{
  (e: 'close'): void;
}>();

// Standard ISO/IEC 16388 Code 39 character table (9 elements: bar/space alternating, n=narrow, w=wide)
const CODE39_MAP: Record<string, string> = {
  '0': 'nnnwwnwnn', '1': 'wnnwnnnnw', '2': 'nnwwnnnnw', '3': 'wnwwnnnnn',
  '4': 'nnnwwnnnw', '5': 'wnnwwnnnn', '6': 'nnwwwnnnn', '7': 'nnnwnnwnw',
  '8': 'wnnwnnwnn', '9': 'nnwwnnwnn', A: 'wnnnnwnnw', B: 'nnwnnwnnw',
  C: 'wnwnnwnnn', D: 'nnnnwwnnw', E: 'wnnnwwnnn', F: 'nnwnwwnnn',
  G: 'nnnnnwwnw', H: 'wnnnnwwnn', I: 'nnwnnwwnn', J: 'nnnnwwwnn',
  K: 'wnnnnnnww', L: 'nnwnnnnww', M: 'wnwnnnnwn', N: 'nnnnwnnww',
  O: 'wnnnwnnwn', P: 'nnwnwnnwn', Q: 'nnnnnnwww', R: 'wnnnnnwwn',
  S: 'nnwnnnwwn', T: 'nnnnwnwwn', U: 'wwnnnnnnw', V: 'nwwnnnnnw',
  W: 'wwwnnnnnn', X: 'nwnnwnnnw', Y: 'wwnnwnnnn', Z: 'nwwnwnnnn',
  '-': 'nwnnnnwnw', '.': 'wwnnnnwnn', ' ': 'nwwnnnwnn', $: 'nwnwnwnnn',
  '/': 'nwnwnnnwn', '+': 'nwnnnwnwn', '%': 'nnnwnwnwn', '*': 'nwnnwnwnn',
};

const barcodeValue = computed(() => {
  const raw = (props.copy?.barcode || props.copy?.accession_number || 'FOLIO').toUpperCase();
  const sanitized = raw.replace(/[^0-9A-Z\-. $/+%]/g, '');
  return sanitized || 'FOLIO';
});

const barcodeBars = computed(() => {
  const encoded = `*${barcodeValue.value}*`;
  const bars: Array<{ x: number; w: number }> = [];
  let cursor = 8;
  const narrow = 1.6;
  const wide = 4;

  for (const ch of encoded) {
    const pattern = CODE39_MAP[ch] || CODE39_MAP['-'];
    for (let i = 0; i < pattern.length; i++) {
      const width = pattern[i] === 'w' ? wide : narrow;
      if (i % 2 === 0) {
        bars.push({ x: cursor, w: width });
      }
      cursor += width;
    }
    cursor += narrow; // inter-character gap
  }

  return { bars, totalWidth: cursor + 8 };
});

// Deterministic 21x21 QR-style matrix tag with authentic 3 finder squares + payload hash bits
const qrCells = computed(() => {
  const size = 21;
  const payload = `${props.copy?.accession_number || ''}|${props.copy?.barcode || ''}|${props.copy?.book_id || ''}`;
  const cells: Array<{ x: number; y: number }> = [];

  const isFinder = (r: number, c: number) =>
    (r < 7 && c < 7) || (r < 7 && c >= size - 7) || (r >= size - 7 && c < 7);

  const drawFinder = (top: number, left: number) => {
    for (let r = 0; r < 7; r++) {
      for (let c = 0; c < 7; c++) {
        const outer = r === 0 || r === 6 || c === 0 || c === 6;
        const inner = r >= 2 && r <= 4 && c >= 2 && c <= 4;
        if (outer || inner) {
          cells.push({ x: left + c, y: top + r });
        }
      }
    }
  };

  drawFinder(0, 0);
  drawFinder(0, size - 7);
  drawFinder(size - 7, 0);

  let hash = 2166136261;
  for (let i = 0; i < payload.length; i++) {
    hash ^= payload.charCodeAt(i);
    hash = Math.imul(hash, 16777619);
  }

  for (let r = 0; r < size; r++) {
    for (let c = 0; c < size; c++) {
      if (isFinder(r, c)) continue;
      if (r === 7 && c < 8) continue;
      if (c === 7 && r < 8) continue;
      if (r === 7 && c >= size - 8) continue;
      if (c === size - 8 && r < 8) continue;
      if (r === size - 8 && c < 8) continue;
      if (c === 7 && r >= size - 8) continue;

      const bitSeed = Math.imul(hash ^ (r * 31 + c * 17), 2654435761) >>> 0;
      if ((bitSeed & 3) === 0 || ((r + c) % 5 === 0 && (bitSeed & 1) === 1)) {
        cells.push({ x: c, y: r });
      }
    }
  }

  return cells;
});

function cleanupPrintClass() {
  document.body.classList.remove('printing-copy-label');
}

function handlePrint() {
  document.body.classList.add('printing-copy-label');
  window.addEventListener('afterprint', cleanupPrintClass, { once: true });
  window.print();
}

onBeforeUnmount(() => {
  cleanupPrintClass();
  window.removeEventListener('afterprint', cleanupPrintClass);
});
</script>

<template>
  <BaseModal :open="open" title="Print Book Copy Shelf Label" @close="emit('close')">
    <div v-if="copy" class="space-y-4">
      <p class="text-xs text-ink-muted print:hidden">
        Preview the spine &amp; circulation barcode label below, then print directly to your label or desktop printer.
      </p>

      <!-- Printable Label Card -->
      <div
        id="printable-copy-label"
        class="rounded-2xl border-2 border-dashed border-black/20 bg-white p-4 sm:p-5 space-y-4 text-ink"
      >
        <div class="flex flex-col sm:flex-row items-start justify-between gap-4">
          <div class="min-w-0 flex-1 w-full">
            <div class="text-[10px] font-bold uppercase tracking-widest text-forest">
              {{ settingsStore?.libraryInfo?.library_name || 'Folio Library' }}
            </div>
            <h4 class="font-display text-sm font-bold text-ink leading-snug mt-0.5 line-clamp-2">
              {{ copy.book?.title || `Book #${copy.book_id}` }}
            </h4>
            <div class="mt-2 grid grid-cols-1 sm:grid-cols-2 gap-2 text-xs">
              <div class="min-w-0">
                <span class="text-[10px] uppercase text-ink-muted block">Accession #</span>
                <span class="font-mono font-bold text-ink break-all">{{ copy.accession_number }}</span>
              </div>
              <div class="min-w-0">
                <span class="text-[10px] uppercase text-ink-muted block">Condition</span>
                <span class="font-semibold capitalize text-ink">{{ copy.condition }}</span>
              </div>
            </div>
          </div>

          <!-- 2D QR / Matrix Tag -->
          <div class="shrink-0 p-1.5 border border-black/10 rounded-xl bg-white">
            <svg
              viewBox="0 0 21 21"
              class="w-16 h-16"
              shape-rendering="crispEdges"
              role="img"
              :aria-label="`QR matrix tag for ${copy.accession_number}`"
            >
              <rect width="21" height="21" fill="#ffffff" />
              <rect
                v-for="(cell, idx) in qrCells"
                :key="idx"
                :x="cell.x"
                :y="cell.y"
                width="1"
                height="1"
                fill="#0f172a"
              />
            </svg>
          </div>
        </div>

        <!-- Code 39 Scannable Barcode -->
        <div class="pt-3 border-t border-black/10 flex flex-col items-center">
          <svg
            :viewBox="`0 0 ${barcodeBars.totalWidth} 52`"
            class="w-full max-w-xs h-14"
            shape-rendering="crispEdges"
            role="img"
            :aria-label="`Code 39 barcode ${barcodeValue}`"
          >
            <rect x="0" y="0" :width="barcodeBars.totalWidth" height="52" fill="#ffffff" />
            <rect
              v-for="(bar, idx) in barcodeBars.bars"
              :key="idx"
              :x="bar.x"
              y="4"
              :width="bar.w"
              height="44"
              fill="#0b0b0c"
            />
          </svg>
          <div class="font-mono text-xs font-bold tracking-[0.12em] sm:tracking-[0.22em] text-ink text-center break-all mt-1">
            *{{ barcodeValue }}*
          </div>
        </div>
      </div>

      <div class="flex flex-wrap justify-end gap-2 pt-2 print:hidden">
        <button
          type="button"
          class="btn-overtake-outline px-4 py-2 text-xs"
          @click="emit('close')"
        >
          Close
        </button>
        <button
          type="button"
          class="btn-overtake-dark px-5 py-2 text-xs"
          @click="handlePrint"
        >
          Print Label
        </button>
      </div>
    </div>
  </BaseModal>
</template>

<style>
@media print {
  body.printing-copy-label * {
    visibility: hidden;
  }
  body.printing-copy-label #printable-copy-label,
  body.printing-copy-label #printable-copy-label * {
    visibility: visible;
  }
  body.printing-copy-label #printable-copy-label {
    position: fixed;
    left: 12mm;
    top: 12mm;
    width: 90mm;
    border: 1px solid #0b0b0c !important;
  }
}
</style>
