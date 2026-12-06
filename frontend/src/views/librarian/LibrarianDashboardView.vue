<script setup lang="ts">
import { computed, onMounted, ref } from 'vue';
import { libraryApi } from '@/services/api/library.api';
import { useFormatters } from '@/composables/useFormatters';
import AppIcon from '@/components/ui/AppIcon.vue';
import LineChart from '@/components/charts/LineChart.vue';
import BarChart from '@/components/charts/BarChart.vue';
import type { AnalyticsSummary } from '@/types/library';

const { formatCurrency } = useFormatters();
const loading = ref(true);
const summary = ref<any>(null);
const analytics = ref<AnalyticsSummary | null>(null);

const trendLabels = computed(() => (analytics.value?.monthly_trends || []).map((m) => m.label));
const trendSeries = computed(() => [
  { name: 'Borrowings', color: '#0b0b0c', values: (analytics.value?.monthly_trends || []).map((m) => m.borrowings) },
  { name: 'Returns', color: '#2fa179', values: (analytics.value?.monthly_trends || []).map((m) => m.returns) },
]);
const topBookBars = computed(() =>
  (analytics.value?.top_borrowed_books || []).map((b) => ({ label: b.title, value: b.borrowings_count }))
);

async function loadSummary() {
  loading.value = true;
  try {
    const [res, analyticsRes] = await Promise.all([
      libraryApi.getDashboardSummary(),
      libraryApi.getAnalytics({ months: 6 }).catch(() => ({ data: null })),
    ]);
    summary.value = res.data || res;
    analytics.value = analyticsRes.data;
  } finally {
    loading.value = false;
  }
}

onMounted(loadSummary);
</script>

<template>
  <div class="space-y-6">
    <div>
      <h2 class="font-display text-2xl font-semibold text-[#0b0b0c]">Librarian Circulation Desk</h2>
      <p class="text-sm text-[#6a6e6e] mt-0.5">Daily circulation overview, member registration, and inventory desk actions.</p>
    </div>

    <div v-if="loading" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
      <div v-for="n in 4" :key="n" class="h-28 rounded-[24px] bg-black/[0.06] animate-pulse" />
    </div>

    <div v-else-if="summary" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
      <div class="rounded-[24px] bg-[#122020] bg-editorial-grid-dark text-white p-5 flex items-start justify-between shadow-sm">
        <div>
          <div class="text-[11px] font-semibold uppercase tracking-wider text-[#b7bcbc]">Available Copies</div>
          <div class="font-display text-3xl font-bold text-[#9efc65] mt-2">{{ summary.inventory?.available_copies ?? 0 }}</div>
        </div>
        <div class="w-10 h-10 rounded-full bg-[#9efc65]/15 text-[#9efc65] flex items-center justify-center shrink-0">
          <AppIcon name="inventory" size-class="w-5 h-5" />
        </div>
      </div>

      <div class="card-editorial p-5 flex items-start justify-between">
        <div>
          <div class="text-[11px] font-semibold uppercase tracking-wider text-[#6a6e6e]">Active Loans</div>
          <div class="font-display text-3xl font-bold text-[#0b0b0c] mt-2">{{ summary.circulation?.active_loans ?? 0 }}</div>
        </div>
        <div class="w-10 h-10 rounded-full bg-[#ffbcfc]/50 text-[#0b0b0c] flex items-center justify-center shrink-0">
          <AppIcon name="circulation" size-class="w-5 h-5" />
        </div>
      </div>

      <div class="card-editorial p-5 flex items-start justify-between">
        <div>
          <div class="text-[11px] font-semibold uppercase tracking-wider text-[#6a6e6e]">Overdue Loans</div>
          <div class="font-display text-3xl font-bold text-rose-600 mt-2">{{ summary.circulation?.overdue_loans ?? 0 }}</div>
        </div>
        <div class="w-10 h-10 rounded-full bg-rose-50 text-rose-600 flex items-center justify-center shrink-0">
          <AppIcon name="reservations" size-class="w-5 h-5" />
        </div>
      </div>

      <div class="card-editorial p-5 flex items-start justify-between">
        <div>
          <div class="text-[11px] font-semibold uppercase tracking-wider text-[#6a6e6e]">Unpaid Fines</div>
          <div class="font-display text-3xl font-bold text-[#0b0b0c] mt-2">
            {{ formatCurrency(summary.finance?.outstanding_fines_amount ?? 0) }}
          </div>
        </div>
        <div class="w-10 h-10 rounded-full bg-[#f5f5f5] border border-black/[0.07] text-[#0b0b0c] flex items-center justify-center shrink-0">
          <AppIcon name="fines" size-class="w-5 h-5" />
        </div>
      </div>
    </div>

    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
      <RouterLink
        to="/librarian/circulation"
        class="rounded-[24px] bg-[#0b0b0c] hover:bg-[#122020] text-white p-5 shadow-sm transition-colors flex items-start gap-3.5"
      >
        <div class="w-10 h-10 rounded-full bg-[#9efc65] text-[#0b0b0c] flex items-center justify-center shrink-0">
          <AppIcon name="circulation" size-class="w-5 h-5" />
        </div>
        <div>
          <div class="font-display text-base font-semibold">Checkout / Return Copy</div>
          <div class="text-xs text-[#b7bcbc] mt-1">Scan or select a physical copy for borrowing or return</div>
        </div>
      </RouterLink>
      <RouterLink
        to="/librarian/members"
        class="card-editorial hover:border-[#0b0b0c] p-5 transition-all flex items-start gap-3.5"
      >
        <div class="w-10 h-10 rounded-full bg-[#f5f5f5] text-[#0b0b0c] flex items-center justify-center shrink-0">
          <AppIcon name="members" size-class="w-5 h-5" />
        </div>
        <div>
          <div class="font-display text-base font-semibold text-[#0b0b0c]">Register Member</div>
          <div class="text-xs text-[#6a6e6e] mt-1">Create a new student or faculty library member profile</div>
        </div>
      </RouterLink>
      <RouterLink
        to="/librarian/reservations"
        class="card-editorial hover:border-[#0b0b0c] p-5 transition-all flex items-start gap-3.5"
      >
        <div class="w-10 h-10 rounded-full bg-[#ffbcfc]/50 text-[#0b0b0c] flex items-center justify-center shrink-0">
          <AppIcon name="reservations" size-class="w-5 h-5" />
        </div>
        <div>
          <div class="font-display text-base font-semibold text-[#0b0b0c]">Reservations Queue</div>
          <div class="text-xs text-[#6a6e6e] mt-1">Fulfill ready-for-pickup holds or manage queue order</div>
        </div>
      </RouterLink>
    </div>

    <!-- Circulation Analytics Row -->
    <div v-if="analytics" class="grid grid-cols-1 lg:grid-cols-2 gap-5">
      <div class="card-editorial p-6">
        <h3 class="font-display text-base font-semibold text-[#0b0b0c] mb-3">Monthly Borrowing &amp; Return Activity</h3>
        <LineChart title="Librarian monthly circulation trend" :labels="trendLabels" :series="trendSeries" />
      </div>
      <div class="card-editorial p-6">
        <h3 class="font-display text-base font-semibold text-[#0b0b0c] mb-3">Top Circulating Titles</h3>
        <BarChart title="Top borrowed titles" :items="topBookBars" color="#122020" value-suffix=" loans" />
      </div>
    </div>
  </div>
</template>
