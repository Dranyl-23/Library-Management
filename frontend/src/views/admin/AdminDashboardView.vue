<script setup lang="ts">
import { computed, onMounted, ref } from 'vue';
import { libraryApi } from '@/services/api/library.api';
import { useFormatters } from '@/composables/useFormatters';
import AppIcon from '@/components/ui/AppIcon.vue';
import LineChart from '@/components/charts/LineChart.vue';
import DonutChart from '@/components/charts/DonutChart.vue';
import WavyText from '@/components/ui/WavyText.vue';
import LoadingSpinner from '@/components/ui/LoadingSpinner.vue';
import EmptyState from '@/components/ui/EmptyState.vue';
import type { AnalyticsSummary } from '@/types/library';

const { formatCurrency } = useFormatters();
const loading = ref(true);
const error = ref('');
const summary = ref<any>(null);
const analytics = ref<AnalyticsSummary | null>(null);

const trendLabels = computed(() => (analytics.value?.monthly_trends || []).map((m) => m.label));
const trendSeries = computed(() => [
  {
    name: 'Borrowings',
    color: '#0b0b0c',
    values: (analytics.value?.monthly_trends || []).map((m) => m.borrowings),
  },
  {
    name: 'Returns',
    color: '#2fa179',
    values: (analytics.value?.monthly_trends || []).map((m) => m.returns),
  },
]);

const inventorySlices = computed(() => {
  const inv = summary.value?.inventory || {};
  return [
    { label: 'Available', value: inv.available_copies ?? 0, color: '#2fa179' },
    { label: 'Borrowed', value: inv.borrowed_copies ?? 0, color: '#122020' },
    { label: 'Reserved Hold', value: inv.reserved_hold_copies ?? 0, color: '#ffbcfc' },
    { label: 'Maintenance', value: inv.maintenance_copies ?? 0, color: '#f59e0b' },
    { label: 'Lost', value: inv.lost_copies ?? 0, color: '#e11d48' },
  ];
});

async function loadSummary() {
  loading.value = true;
  error.value = '';
  try {
    const [res, analyticsRes] = await Promise.all([
      libraryApi.getDashboardSummary(),
      libraryApi.getAnalytics({ months: 6 }).catch(() => ({ data: null })),
    ]);
    summary.value = res.data || res;
    analytics.value = analyticsRes.data;
  } catch (err: any) {
    error.value = err.message;
  } finally {
    loading.value = false;
  }
}

onMounted(loadSummary);
</script>

<template>
  <div class="space-y-6">
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
      <div>
        <h2 class="font-display text-2xl font-semibold text-ink">System Operational Overview</h2>
        <p class="text-sm text-ink-muted mt-0.5">Live metrics derived from catalog, physical inventory, circulation, and finance records.</p>
      </div>
      <button
        type="button"
        :disabled="loading"
        class="btn-overtake-outline px-4 py-2 text-xs self-start sm:self-auto disabled:opacity-50"
        @click="loadSummary"
      >
        <LoadingSpinner v-if="loading" size-class="w-3.5 h-3.5 text-forest" />
        <AppIcon v-else name="refresh" size-class="w-4 h-4 text-forest" />
        <WavyText :text="loading ? 'Refreshing...' : 'Refresh Metrics'" />
      </button>
    </div>

    <div v-if="error && !summary" class="card-editorial">
      <EmptyState
        variant="error"
        title="Unable to load operational metrics"
        :description="error"
        action-label="Retry"
        @action="loadSummary"
      />
    </div>
    <div v-else-if="error" class="rounded-2xl bg-rose-50 border border-rose-200 p-4 text-sm text-rose-700" role="alert">
      {{ error }}
    </div>

    <div v-if="loading && !summary" class="space-y-6" aria-hidden="true">
      <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-4">
        <div v-for="n in 4" :key="`kpi-${n}`" class="h-32 rounded-3xl skeleton-shimmer" />
      </div>
      <div class="grid grid-cols-1 xl:grid-cols-3 gap-6">
        <div class="xl:col-span-2 h-72 rounded-3xl skeleton-shimmer" />
        <div class="h-72 rounded-3xl skeleton-shimmer" />
      </div>
    </div>

    <div v-else-if="summary" class="space-y-6">
      <!-- Overtake KPI Bento Grid -->
      <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-4">
        <div class="rounded-3xl bg-forest bg-editorial-grid-dark text-white p-5 flex items-start justify-between gap-3 shadow-sm">
          <div class="min-w-0">
            <div class="text-[11px] font-semibold uppercase tracking-wider text-[#b7bcbc]">Active Catalog Titles</div>
            <div class="font-display text-3xl font-bold text-lime mt-2">{{ summary.catalog?.total_titles ?? 0 }}</div>
            <div class="text-xs text-[#b7bcbc] mt-1">{{ summary.catalog?.archived_titles ?? 0 }} archived titles</div>
          </div>
          <div class="w-10 h-10 rounded-full bg-lime/15 text-lime flex items-center justify-center shrink-0">
            <AppIcon name="book" size-class="w-5 h-5" />
          </div>
        </div>

        <div class="card-editorial p-5 flex items-start justify-between gap-3">
          <div class="min-w-0">
            <div class="text-[11px] font-semibold uppercase tracking-wider text-ink-muted">Physical Book Copies</div>
            <div class="font-display text-3xl font-bold text-ink mt-2">
              {{ summary.inventory?.available_copies ?? 0 }}
              <span class="text-xs font-sans font-medium text-ink-muted">/ {{ summary.inventory?.total_copies ?? 0 }} avail</span>
            </div>
            <div class="text-xs text-teal-dark font-medium mt-1">
              {{ summary.inventory?.borrowed_copies ?? 0 }} borrowed • {{ summary.inventory?.reserved_hold_copies ?? 0 }} held
            </div>
          </div>
          <div class="w-10 h-10 rounded-full bg-lime/35 text-forest flex items-center justify-center shrink-0">
            <AppIcon name="inventory" size-class="w-5 h-5" />
          </div>
        </div>

        <div class="card-editorial p-5 flex items-start justify-between gap-3">
          <div class="min-w-0">
            <div class="text-[11px] font-semibold uppercase tracking-wider text-ink-muted">Active &amp; Overdue Loans</div>
            <div class="font-display text-3xl font-bold text-ink mt-2">
              {{ (summary.circulation?.active_loans ?? 0) + (summary.circulation?.overdue_loans ?? 0) }}
            </div>
            <div class="text-xs text-rose-600 font-semibold mt-1">
              {{ summary.circulation?.overdue_loans ?? 0 }} overdue • {{ summary.circulation?.active_reservations ?? 0 }} holds
            </div>
          </div>
          <div class="w-10 h-10 rounded-full bg-lilac/50 text-ink flex items-center justify-center shrink-0">
            <AppIcon name="circulation" size-class="w-5 h-5" />
          </div>
        </div>

        <div class="card-editorial p-5 flex items-start justify-between gap-3">
          <div class="min-w-0">
            <div class="text-[11px] font-semibold uppercase tracking-wider text-ink-muted">Outstanding Fines</div>
            <div class="font-display text-2xl 2xl:text-3xl font-bold text-ink mt-2">
              {{ formatCurrency(summary.finance?.outstanding_fines_amount ?? 0) }}
            </div>
            <div class="text-xs text-teal-dark font-semibold mt-1">
              Collected: {{ formatCurrency(summary.finance?.total_collected_payments ?? 0) }}
            </div>
          </div>
          <div class="w-10 h-10 rounded-full bg-surface border border-black/[0.07] text-ink flex items-center justify-center shrink-0">
            <AppIcon name="fines" size-class="w-5 h-5" />
          </div>
        </div>
      </div>

      <!-- Visual Charts Row -->
      <div class="grid grid-cols-1 xl:grid-cols-3 gap-6">
        <div class="xl:col-span-2 card-editorial p-4 sm:p-6">
          <div class="flex flex-wrap items-center justify-between gap-2 mb-4">
            <div>
              <h3 class="font-display text-base font-semibold text-ink">6-Month Circulation Activity</h3>
              <p class="text-xs text-ink-muted">Monthly borrowings vs. returns across the library</p>
            </div>
            <RouterLink to="/admin/reports" class="rounded-full bg-surface hover:bg-ink hover:text-white px-3.5 py-1.5 text-xs font-semibold text-ink whitespace-nowrap shrink-0 transition-colors">
              Full Analytics &rarr;
            </RouterLink>
          </div>
          <LineChart
            title="Admin 6-month circulation trend"
            :labels="trendLabels"
            :series="trendSeries"
            empty-text="Circulation trend data will appear as loans are recorded."
          />
        </div>

        <div class="card-editorial p-4 sm:p-6">
          <h3 class="font-display text-base font-semibold text-ink mb-1">Inventory Health</h3>
          <p class="text-xs text-ink-muted mb-4">Active members: {{ summary.members?.active_members ?? 0 }} / {{ summary.members?.total_members ?? 0 }}</p>
          <DonutChart title="Admin inventory distribution" :slices="inventorySlices" center-label="Copies" />
        </div>
      </div>

      <!-- Inventory Breakdown & Quick Links -->
      <div class="grid grid-cols-1 xl:grid-cols-2 gap-6">
        <div class="card-editorial p-4 sm:p-6">
          <h3 class="font-display text-base font-semibold text-ink mb-4">Physical Copy Status Breakdown</h3>
          <dl class="grid grid-cols-2 sm:grid-cols-3 gap-3 text-sm">
            <div class="p-3.5 rounded-2xl bg-surface">
              <dt class="text-[11px] font-medium text-ink-muted">Available</dt>
              <dd class="font-display text-xl font-bold text-teal-dark mt-0.5">{{ summary.inventory?.available_copies ?? 0 }}</dd>
            </div>
            <div class="p-3.5 rounded-2xl bg-surface">
              <dt class="text-[11px] font-medium text-ink-muted">Borrowed</dt>
              <dd class="font-display text-xl font-bold text-forest mt-0.5">{{ summary.inventory?.borrowed_copies ?? 0 }}</dd>
            </div>
            <div class="p-3.5 rounded-2xl bg-surface">
              <dt class="text-[11px] font-medium text-ink-muted">Reserved Hold</dt>
              <dd class="font-display text-xl font-bold text-ink mt-0.5">{{ summary.inventory?.reserved_hold_copies ?? 0 }}</dd>
            </div>
            <div class="p-3.5 rounded-2xl bg-surface">
              <dt class="text-[11px] font-medium text-ink-muted">Maintenance</dt>
              <dd class="font-display text-xl font-bold text-amber-700 mt-0.5">{{ summary.inventory?.maintenance_copies ?? 0 }}</dd>
            </div>
            <div class="p-3.5 rounded-2xl bg-surface">
              <dt class="text-[11px] font-medium text-ink-muted">Lost</dt>
              <dd class="font-display text-xl font-bold text-rose-700 mt-0.5">{{ summary.inventory?.lost_copies ?? 0 }}</dd>
            </div>
            <div class="p-3.5 rounded-2xl bg-forest text-white">
              <dt class="text-[11px] font-medium text-[#b7bcbc]">Active Members</dt>
              <dd class="font-display text-xl font-bold text-lime mt-0.5">
                {{ summary.members?.active_members ?? 0 }} / {{ summary.members?.total_members ?? 0 }}
              </dd>
            </div>
          </dl>
        </div>

        <div class="card-editorial p-4 sm:p-6">
          <h3 class="font-display text-base font-semibold text-ink mb-4">Quick Operations</h3>
          <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
            <RouterLink
              to="/admin/circulation"
              class="rounded-[20px] bg-ink hover:bg-forest text-white p-4 text-left transition-colors flex items-start gap-3"
            >
              <div class="w-9 h-9 rounded-full bg-lime text-ink flex items-center justify-center shrink-0">
                <AppIcon name="circulation" size-class="w-4 h-4" />
              </div>
              <div class="min-w-0">
                <div class="font-display text-sm font-semibold text-white">Checkout &amp; Return</div>
                <div class="text-xs text-[#b7bcbc] mt-0.5">Process physical copy loans and returns</div>
              </div>
            </RouterLink>
            <RouterLink
              to="/admin/books"
              class="rounded-[20px] border border-black/8 bg-surface/70 hover:bg-white hover:border-ink p-4 text-left transition-all flex items-start gap-3"
            >
              <div class="w-9 h-9 rounded-full bg-white border border-black/8 text-ink flex items-center justify-center shrink-0">
                <AppIcon name="book" size-class="w-4 h-4" />
              </div>
              <div class="min-w-0">
                <div class="font-display text-sm font-semibold text-ink">Catalog Management</div>
                <div class="text-xs text-ink-muted mt-0.5">Add books, authors, categories &amp; publishers</div>
              </div>
            </RouterLink>
            <RouterLink
              to="/admin/inventory"
              class="rounded-[20px] border border-black/8 bg-surface/70 hover:bg-white hover:border-ink p-4 text-left transition-all flex items-start gap-3"
            >
              <div class="w-9 h-9 rounded-full bg-lime/35 text-forest flex items-center justify-center shrink-0">
                <AppIcon name="inventory" size-class="w-4 h-4" />
              </div>
              <div class="min-w-0">
                <div class="font-display text-sm font-semibold text-ink">Physical Inventory</div>
                <div class="text-xs text-ink-muted mt-0.5">Register accession numbers &amp; barcodes</div>
              </div>
            </RouterLink>
            <RouterLink
              to="/admin/fines"
              class="rounded-[20px] border border-black/8 bg-surface/70 hover:bg-white hover:border-ink p-4 text-left transition-all flex items-start gap-3"
            >
              <div class="w-9 h-9 rounded-full bg-lilac/50 text-ink flex items-center justify-center shrink-0">
                <AppIcon name="fines" size-class="w-4 h-4" />
              </div>
              <div class="min-w-0">
                <div class="font-display text-sm font-semibold text-ink">Fines &amp; Payments</div>
                <div class="text-xs text-ink-muted mt-0.5">Record payments or waive fines</div>
              </div>
            </RouterLink>
          </div>
        </div>
      </div>
    </div>
  </div>
</template>
