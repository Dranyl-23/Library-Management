<script setup lang="ts">
import { computed, onBeforeUnmount } from 'vue';
import BaseModal from '@/components/ui/BaseModal.vue';
import BrandMark from '@/components/ui/BrandMark.vue';
import StatusBadge from '@/components/ui/StatusBadge.vue';
import { useFormatters } from '@/composables/useFormatters';
import type { Member } from '@/types/library';

const props = defineProps<{
  open: boolean;
  member: Member | null;
  email?: string;
  libraryName?: string;
}>();

const emit = defineEmits<{
  (e: 'close'): void;
}>();

const { formatDate } = useFormatters();

// Standard ISO/IEC 16388 Code 39 table for scannable circulation desk member ID barcode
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
  const raw = (props.member?.member_number || 'MBR-FOLIO').toUpperCase();
  return raw.replace(/[^0-9A-Z\-. $/+%]/g, '') || 'MBR-FOLIO';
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
    cursor += narrow;
  }

  return { bars, totalWidth: cursor + 8 };
});

function cleanupPrintClass() {
  if (typeof document !== 'undefined') {
    document.body.classList.remove('printing-member-card');
  }
}

function handlePrint() {
  if (typeof window === 'undefined' || typeof document === 'undefined') return;
  document.body.classList.add('printing-member-card');
  window.addEventListener('afterprint', cleanupPrintClass, { once: true });
  window.print();
}

onBeforeUnmount(cleanupPrintClass);
</script>

<template>
  <BaseModal :open="open" title="Digital Library ID Card" max-width="max-w-lg" @close="emit('close')">
    <div v-if="member" class="space-y-5">
      <!-- Printable Editorial Library Card -->
      <div class="printable-member-card rounded-3xl overflow-hidden border border-black/12 shadow-md bg-white">
        <!-- Deep Forest Top Brand Strip -->
        <div class="bg-forest text-white px-4 sm:px-6 py-4 sm:py-5 flex items-center justify-between gap-3 border-b-4 border-lime">
          <div class="flex items-center gap-3 min-w-0">
            <span class="rounded-xl ring-1 ring-white/15 overflow-hidden shrink-0">
              <BrandMark size-class="w-9 h-9" />
            </span>
            <div class="min-w-0">
              <div class="font-display text-base font-bold tracking-tight leading-none truncate">
                {{ libraryName || 'Folio Library' }}
              </div>
              <div class="text-[10px] font-semibold uppercase tracking-[0.14em] text-[#b7bcbc] mt-1">
                Official Member Pass
              </div>
            </div>
          </div>
          <StatusBadge :status="member.membership_status" />
        </div>

        <!-- Member Details -->
        <div class="p-4 sm:p-6 space-y-4">
          <div class="flex items-start justify-between gap-4">
            <div class="min-w-0">
              <div class="text-[10px] font-bold uppercase tracking-wider text-ink-muted">Cardholder</div>
              <div class="font-display text-xl font-bold text-ink mt-0.5 truncate">
                {{ member.full_name }}
              </div>
              <div v-if="email" class="text-xs text-ink-muted truncate mt-0.5">{{ email }}</div>
            </div>
            <div class="w-11 h-11 rounded-2xl bg-lime text-ink font-display font-bold text-lg flex items-center justify-center shrink-0">
              {{ member.first_name?.charAt(0) || 'M' }}{{ member.last_name?.charAt(0) || '' }}
            </div>
          </div>

          <dl class="grid grid-cols-1 sm:grid-cols-2 gap-3 text-xs pt-2 border-t border-black/8">
            <div class="min-w-0">
              <dt class="text-[10px] font-bold uppercase tracking-wider text-ink-muted">Member Number</dt>
              <dd class="font-mono font-bold text-ink mt-0.5 break-all">{{ member.member_number }}</dd>
            </div>
            <div class="min-w-0">
              <dt class="text-[10px] font-bold uppercase tracking-wider text-ink-muted">Student ID</dt>
              <dd class="font-mono font-semibold text-ink mt-0.5 break-all">{{ member.student_id || '—' }}</dd>
            </div>
            <div class="min-w-0">
              <dt class="text-[10px] font-bold uppercase tracking-wider text-ink-muted">Academic Program</dt>
              <dd class="font-semibold text-ink mt-0.5 wrap-break-word">
                {{ member.course || 'General Member' }}
                <span v-if="member.year_level" class="text-ink-muted">({{ member.year_level }})</span>
              </dd>
            </div>
            <div class="min-w-0">
              <dt class="text-[10px] font-bold uppercase tracking-wider text-ink-muted">Member Since</dt>
              <dd class="font-semibold text-ink mt-0.5">{{ formatDate(member.registered_at) }}</dd>
            </div>
          </dl>

          <!-- Scannable Code 39 Barcode Strip -->
          <div class="rounded-2xl bg-surface border border-black/8 px-4 py-3 text-center">
            <svg
              :viewBox="`0 0 ${barcodeBars.totalWidth} 56`"
              class="w-full max-w-xs h-12 mx-auto"
              role="img"
              :aria-label="`Member barcode ${barcodeValue}`"
            >
              <rect
                v-for="(bar, idx) in barcodeBars.bars"
                :key="idx"
                :x="bar.x"
                y="4"
                :width="bar.w"
                height="48"
                fill="#0b0b0c"
              />
            </svg>
            <div class="font-mono text-[11px] font-bold tracking-[0.12em] sm:tracking-[0.2em] text-ink break-all mt-1">
              {{ barcodeValue }}
            </div>
          </div>
        </div>
      </div>

      <p class="text-xs text-ink-muted text-center">
        Present this digital pass at the circulation desk for quick barcode lookup during book checkouts and returns.
      </p>

      <div class="flex flex-wrap justify-end gap-2.5 pt-2 border-t border-black/8">
        <button type="button" class="btn-overtake-outline px-4 py-2 text-xs" @click="emit('close')">
          Close
        </button>
        <button type="button" class="btn-overtake-dark px-5 py-2 text-xs" @click="handlePrint">
          Print Library Card
        </button>
      </div>
    </div>
  </BaseModal>
</template>

<style>
@media print {
  body.printing-member-card * {
    visibility: hidden;
  }
  body.printing-member-card .printable-member-card,
  body.printing-member-card .printable-member-card * {
    visibility: visible;
  }
  body.printing-member-card .printable-member-card {
    position: fixed;
    left: 50%;
    top: 24px;
    transform: translateX(-50%);
    width: 380px;
    box-shadow: none !important;
  }
}
</style>
