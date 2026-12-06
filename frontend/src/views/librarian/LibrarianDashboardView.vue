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
  { name: 'Borrowings', color: '#991B1B', values: (analytics.value?.monthly_trends || []).map((m) => m.borrowings) },
  { name: 'Returns', color: '#0F766E', values: (analytics.value?.monthly_trends || []).map((m) => m.returns) },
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
      <h2 class="text-xl font-bold text-slate-900">Librarian Circulation Desk</h2>
      <p class="text-sm text-slate-500">Daily circulation overview, member registration, and inventory desk actions.</p>
    </div>

    <div v-if="loading" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
      <div v-for="n in 4" :key="n" class="h-24 rounded-xl bg-slate-200 animate-pulse" />
    </div>

    <div v-else-if="summary" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
      <div class="bg-white rounded-xl border border-slate-200 p-5 flex items-start justify-between">
        <div>
          <div class="text-xs font-semibold uppercase text-slate-500">Available Copies</div>
          <div class="text-2xl font-bold text-emerald-600 mt-1">{{ summary.inventory?.available_copies ?? 0 }}</div>
        </div>
        <div class="p-2.5 rounded-xl bg-emerald-50 text-emerald-700">
          <AppIcon name="inventory" size-class="w-6 h-6" />
        </div>
      </div>
      <div class="bg-white rounded-xl border border-slate-200 p-5 flex items-start justify-between">
        <div>
          <div class="text-xs font-semibold uppercase text-slate-500">Active Loans</div>
          <div class="text-2xl font-bold text-[#991B1B] mt-1">{{ summary.circulation?.active_loans ?? 0 }}</div>
        </div>
        <div class="p-2.5 rounded-xl bg-rose-50 text-[#991B1B]">
          <AppIcon name="circulation" size-class="w-6 h-6" />
        </div>
      </div>
      <div class="bg-white rounded-xl border border-slate-200 p-5 flex items-start justify-between">
        <div>
          <div class="text-xs font-semibold uppercase text-slate-500">Overdue Loans</div>
          <div class="text-2xl font-bold text-rose-600 mt-1">{{ summary.circulation?.overdue_loans ?? 0 }}</div>
        </div>
        <div class="p-2.5 rounded-xl bg-rose-50 text-rose-700">
          <AppIcon name="reservations" size-class="w-6 h-6" />
        </div>
      </div>
      <div class="bg-white rounded-xl border border-slate-200 p-5 flex items-start justify-between">
        <div>
          <div class="text-xs font-semibold uppercase text-slate-500">Unpaid Fines</div>
          <div class="text-2xl font-bold text-amber-600 mt-1">
            {{ formatCurrency(summary.finance?.outstanding_fines_amount ?? 0) }}
          </div>
        </div>
        <div class="p-2.5 rounded-xl bg-amber-50 text-amber-700">
          <AppIcon name="fines" size-class="w-6 h-6" />
        </div>
      </div>
    </div>

    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
      <RouterLink
        to="/librarian/circulation"
        class="bg-gradient-to-r from-[#991B1B] to-[#7F1D1D] hover:from-[#7F1D1D] hover:to-[#631515] text-white rounded-xl p-5 shadow-xs transition-colors flex items-start gap-3.5"
      >
        <div class="p-2.5 rounded-xl bg-white/15 text-white">
          <AppIcon name="circulation" size-class="w-6 h-6" />
        </div>
        <div>
          <div class="text-base font-bold">Checkout / Return Copy</div>
          <div class="text-xs text-rose-100 mt-1">Scan or select a physical copy for borrowing or return</div>
        </div>
      </RouterLink>
      <RouterLink
        to="/librarian/members"
        class="bg-white hover:border-[#991B1B] border border-slate-200 rounded-xl p-5 transition-colors flex items-start gap-3.5"
      >
        <div class="p-2.5 rounded-xl bg-slate-100 text-[#111C33]">
          <AppIcon name="members" size-class="w-6 h-6" />
        </div>
        <div>
          <div class="text-base font-bold text-slate-900">Register Member</div>
          <div class="text-xs text-slate-500 mt-1">Create a new student or faculty library member profile</div>
        </div>
      </RouterLink>
      <RouterLink
        to="/librarian/reservations"
        class="bg-white hover:border-[#991B1B] border border-slate-200 rounded-xl p-5 transition-colors flex items-start gap-3.5"
      >
        <div class="p-2.5 rounded-xl bg-rose-50 text-[#991B1B]">
          <AppIcon name="reservations" size-class="w-6 h-6" />
        </div>
        <div>
          <div class="text-base font-bold text-slate-900">Reservations Queue</div>
          <div class="text-xs text-slate-500 mt-1">Fulfill ready-for-pickup holds or manage queue order</div>
        </div>
      </RouterLink>
    </div>

    <!-- Circulation Analytics Row -->
    <div v-if="analytics" class="grid grid-cols-1 lg:grid-cols-2 gap-5">
      <div class="bg-white rounded-xl border border-slate-200 p-5">
        <h3 class="text-sm font-bold text-slate-900 mb-3">Monthly Borrowing &amp; Return Activity</h3>
        <LineChart title="Librarian monthly circulation trend" :labels="trendLabels" :series="trendSeries" />
      </div>
      <div class="bg-white rounded-xl border border-slate-200 p-5">
        <h3 class="text-sm font-bold text-slate-900 mb-3">Top Circulating Titles</h3>
        <BarChart title="Top borrowed titles" :items="topBookBars" color="#111C33" value-suffix=" loans" />
      </div>
    </div>
  </div>
</template>
