<script setup lang="ts">
import { computed, onMounted, reactive, ref } from 'vue';
import { libraryApi } from '@/services/api/library.api';
import { useToastStore } from '@/stores/toast.store';
import { useFormatters } from '@/composables/useFormatters';
import StatusBadge from '@/components/ui/StatusBadge.vue';
import CustomSelect from '@/components/ui/CustomSelect.vue';
import CustomDatePicker from '@/components/ui/CustomDatePicker.vue';
import PaginationBar from '@/components/shared/PaginationBar.vue';
import LineChart from '@/components/charts/LineChart.vue';
import BarChart from '@/components/charts/BarChart.vue';
import DonutChart from '@/components/charts/DonutChart.vue';
import TableSkeletonRows from '@/components/ui/TableSkeletonRows.vue';
import EmptyState from '@/components/ui/EmptyState.vue';
import LoadingSpinner from '@/components/ui/LoadingSpinner.vue';
import type { AnalyticsSummary, PaginationMeta } from '@/types/library';

const toastStore = useToastStore();
const { formatCurrency, formatDateTime } = useFormatters();
const reportType = ref('circulation');
const exportFormat = ref<'csv' | 'xlsx' | 'pdf'>('csv');
const reportTypeOptions = [
  { value: 'circulation', label: 'Circulation History Report' },
  { value: 'overdue', label: 'Overdue Loans Report' },
  { value: 'fines', label: 'Fines & Payments Report' },
  { value: 'inventory', label: 'Physical Inventory Report' },
];
const exportFormatOptions = [
  { value: 'csv', label: 'CSV' },
  { value: 'xlsx', label: 'Excel (.XLSX)' },
  { value: 'pdf', label: 'PDF (.PDF)' },
];
const rows = ref<any[]>([]);
const meta = ref<PaginationMeta | null>(null);
const analytics = ref<AnalyticsSummary | null>(null);
const analyticsLoading = ref(true);
const loading = ref(true);
const loadError = ref<string | null>(null);
const exporting = ref(false);

const filters = reactive({
  from: '',
  to: '',
  page: 1,
  per_page: 25,
});

const statusColorMap: Record<string, string> = {
  available: '#2fa179',
  borrowed: '#122020',
  reserved_hold: '#ffbcfc',
  maintenance: '#f59e0b',
  lost: '#e11d48',
  archived: '#94a3b8',
};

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

const topBooksBars = computed(() =>
  (analytics.value?.top_borrowed_books || []).map((b) => ({
    label: b.title,
    value: b.borrowings_count,
  }))
);

const inventorySlices = computed(() =>
  (analytics.value?.inventory_by_status || []).map((s) => ({
    label: s.label,
    value: s.count,
    color: statusColorMap[s.status] || '#64748b',
  }))
);

function buildParams(includePagination = true): Record<string, unknown> {
  const params: Record<string, unknown> = {};
  if (includePagination) {
    params.page = filters.page;
    params.per_page = filters.per_page;
  }
  if (filters.from) params.from = filters.from;
  if (filters.to) params.to = filters.to;
  return params;
}

async function loadAnalytics() {
  analyticsLoading.value = true;
  try {
    const res = await libraryApi.getAnalytics({ months: 6 });
    analytics.value = res.data;
  } catch {
    // Analytics panel is additive; keep report table usable
  } finally {
    analyticsLoading.value = false;
  }
}

async function loadReport(page = 1) {
  filters.page = page;
  loading.value = true;
  loadError.value = null;
  try {
    const res = await libraryApi.getReport(reportType.value, buildParams(true));
    rows.value = res.data || [];
    meta.value = res.meta || null;
  } catch (err: any) {
    const message = err.message || 'Unable to generate report.';
    loadError.value = message;
    toastStore.error(message);
  } finally {
    loading.value = false;
  }
}

function clearDates() {
  filters.from = '';
  filters.to = '';
  loadReport(1);
}

async function handleExport() {
  exporting.value = true;
  try {
    const format = exportFormat.value;
    const blob = await libraryApi.exportReport(reportType.value, format, buildParams(false));
    const url = URL.createObjectURL(blob);
    const link = document.createElement('a');
    link.href = url;
    link.setAttribute('download', `folio-${reportType.value}-report.${format}`);
    document.body.appendChild(link);
    link.click();
    document.body.removeChild(link);
    URL.revokeObjectURL(url);
    toastStore.success(`${format.toUpperCase()} report exported from server.`);
  } catch (err: any) {
    toastStore.error(err.message || 'Unable to export report.');
  } finally {
    exporting.value = false;
  }
}

onMounted(() => {
  loadAnalytics();
  loadReport(1);
});
</script>

<template>
  <div class="space-y-6">
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
      <div>
        <h2 class="font-display text-2xl font-semibold text-ink">Operational Reports &amp; Visual Analytics</h2>
        <p class="text-sm text-ink-muted">
          Inspect live circulation &amp; inventory charts and export audited CSV, Excel (XLSX), or PDF reports.
        </p>
      </div>
      <div class="flex flex-wrap items-center gap-2 w-full sm:w-auto">
        <CustomSelect
          v-model="reportType"
          :options="reportTypeOptions"
          variant="pill"
          aria-label="Report type"
          min-width="sm:min-w-53.75"
          @change="loadReport(1)"
        />
        <CustomSelect
          v-model="exportFormat"
          :options="exportFormatOptions"
          variant="pill"
          aria-label="Export format"
          min-width="sm:min-w-32.5"
        />
        <button
          type="button"
          :disabled="exporting"
          class="btn-overtake-dark inline-flex items-center gap-1.5 px-5 py-2 text-xs disabled:opacity-50"
          @click="handleExport"
        >
          <LoadingSpinner v-if="exporting" size="xs" />
          {{ exporting ? 'Exporting...' : `Export ${exportFormat.toUpperCase()}` }}
        </button>
      </div>
    </div>

    <!-- Visual Analytics Charts Grid -->
    <div v-if="analyticsLoading" class="grid grid-cols-1 xl:grid-cols-3 gap-5">
      <div class="xl:col-span-2 card-editorial p-4 sm:p-6 space-y-4">
        <div class="flex items-center justify-between">
          <div class="space-y-2">
            <div class="h-4 w-44 rounded-full skeleton-shimmer" />
            <div class="h-3 w-56 rounded-full skeleton-shimmer" />
          </div>
          <div class="h-6 w-36 rounded-full skeleton-shimmer" />
        </div>
        <div class="h-52 w-full rounded-2xl skeleton-shimmer" />
      </div>
      <div class="card-editorial p-4 sm:p-6 space-y-4">
        <div class="h-4 w-44 rounded-full skeleton-shimmer" />
        <div class="h-3 w-48 rounded-full skeleton-shimmer" />
        <div class="h-52 w-full rounded-2xl skeleton-shimmer" />
      </div>
      <div class="xl:col-span-3 card-editorial p-4 sm:p-6 space-y-4">
        <div class="h-4 w-48 rounded-full skeleton-shimmer" />
        <div class="h-36 w-full rounded-2xl skeleton-shimmer" />
      </div>
    </div>

    <div v-else-if="analytics" class="grid grid-cols-1 xl:grid-cols-3 gap-5">
      <div class="xl:col-span-2 card-editorial p-4 sm:p-6">
        <div class="flex flex-wrap items-start sm:items-center justify-between gap-2 mb-3">
          <div>
            <h3 class="font-display text-base font-semibold text-ink">6-Month Circulation Trend</h3>
            <p class="text-xs text-ink-muted">Monthly checkouts vs. completed returns</p>
          </div>
          <div class="rounded-full bg-lime/30 px-3 py-1 text-xs whitespace-nowrap shrink-0">
            <span class="text-forest">Collected Fines:</span>
            <strong class="text-ink ml-1">{{ formatCurrency(analytics.finance_breakdown.collected_total) }}</strong>
          </div>
        </div>
        <LineChart title="Monthly borrowings and returns trend" :labels="trendLabels" :series="trendSeries" />
      </div>

      <div class="card-editorial p-4 sm:p-6">
        <h3 class="font-display text-base font-semibold text-ink mb-1">Physical Copy Distribution</h3>
        <p class="text-xs text-ink-muted mb-4">Current inventory breakdown by copy status</p>
        <DonutChart title="Physical inventory status distribution" :slices="inventorySlices" center-label="Copies" />
      </div>

      <div class="xl:col-span-3 card-editorial p-4 sm:p-6">
        <h3 class="font-display text-base font-semibold text-ink mb-1">Most Borrowed Catalog Titles</h3>
        <p class="text-xs text-ink-muted mb-3">Top circulating titles across all recorded borrowing transactions</p>
        <BarChart
          title="Most borrowed catalog titles"
          :items="topBooksBars"
          color="#122020"
          value-suffix=" loans"
          empty-text="No borrowing activity recorded yet."
        />
      </div>
    </div>

    <!-- Date Range Filter Bar -->
    <div class="card-editorial p-4 flex flex-wrap items-end gap-3">
      <div class="w-full sm:w-auto">
        <span class="block text-xs font-semibold text-ink-muted mb-1">From Date</span>
        <CustomDatePicker v-model="filters.from" placeholder="Start date" aria-label="Report from date" class="w-full sm:w-auto" />
      </div>
      <div class="w-full sm:w-auto">
        <span class="block text-xs font-semibold text-ink-muted mb-1">To Date</span>
        <CustomDatePicker v-model="filters.to" placeholder="End date" aria-label="Report to date" class="w-full sm:w-auto" />
      </div>
      <div class="flex flex-wrap items-center gap-2">
        <button type="button" :disabled="loading" class="btn-overtake-dark inline-flex items-center gap-1.5 px-5 py-2 text-xs disabled:opacity-50" @click="loadReport(1)">
          <LoadingSpinner v-if="loading" size="xs" />
          Apply Date Filter
        </button>
        <button type="button" class="btn-overtake-outline px-4 py-2 text-xs" @click="clearDates">
          Clear
        </button>
      </div>
    </div>

    <div class="card-editorial overflow-hidden">
      <div class="overflow-x-auto">
        <table class="w-full min-w-180 text-left border-collapse text-sm">
          <thead>
            <tr class="border-b border-black/[0.07] bg-[#fafafa] text-[11px] font-semibold uppercase tracking-wider text-ink-muted">
              <th class="px-4 py-3.5 whitespace-nowrap">ID</th>
              <th class="px-4 py-3.5 whitespace-nowrap">Primary Record</th>
              <th class="px-4 py-3.5 whitespace-nowrap">Details</th>
              <th class="px-4 py-3.5 whitespace-nowrap">Timestamp</th>
              <th class="px-4 py-3.5 whitespace-nowrap">Status</th>
            </tr>
          </thead>
          <tbody class="divide-y divide-black/6">
            <TableSkeletonRows v-if="loading" :columns="5" :rows="6" />
            <tr v-else-if="loadError">
              <td colspan="5" class="p-4">
                <EmptyState
                  variant="error"
                  compact
                  title="Failed to generate report"
                  :description="loadError"
                  action-label="Retry"
                  @action="loadReport(filters.page)"
                />
              </td>
            </tr>
            <tr v-else-if="!rows.length">
              <td colspan="5" class="p-4">
                <EmptyState
                  compact
                  title="No records found for this report"
                  :description="filters.from || filters.to ? 'Try clearing or expanding the selected date range.' : 'No operational rows exist for this report category yet.'"
                  :action-label="filters.from || filters.to ? 'Clear Dates' : undefined"
                  @action="clearDates"
                />
              </td>
            </tr>
            <template v-else>
              <tr v-for="r in rows" :key="r.id" class="hover:bg-surface/60 transition-colors">
                <td class="px-4 py-3 font-mono text-xs text-ink-muted whitespace-nowrap">#{{ r.id }}</td>
                <td class="px-4 py-3">
                  <div class="font-medium text-ink">
                    {{ r.copy?.book?.title || r.borrowing?.copy?.book?.title || r.book?.title || r.accession_number || 'Record' }}
                  </div>
                  <div v-if="r.member" class="text-xs text-ink-muted">
                    {{ r.member.full_name }} ({{ r.member.member_number }})
                  </div>
                </td>
                <td class="px-4 py-3 text-xs text-ink-muted">
                  <span v-if="reportType === 'fines'">
                    Total: {{ formatCurrency(r.amount) }} &middot; Paid: {{ formatCurrency(r.paid_amount) }} &middot; Due: {{ formatCurrency(r.remaining_balance) }}
                  </span>
                  <span v-else-if="reportType === 'inventory'">
                    Accession: {{ r.accession_number }} &middot; Barcode: {{ r.barcode || 'None' }} &middot; Condition: {{ r.condition }}
                  </span>
                  <span v-else>
                    Copy: {{ r.copy?.accession_number }} &middot; Due: {{ formatDateTime(r.due_date) }}
                  </span>
                </td>
                <td class="px-4 py-3 text-xs text-ink-muted whitespace-nowrap">
                  {{ formatDateTime(r.borrow_date || r.assessed_at || r.created_at) }}
                </td>
                <td class="px-4 py-3">
                  <StatusBadge :status="r.status || r.condition" />
                </td>
              </tr>
            </template>
          </tbody>
        </table>
      </div>
      <PaginationBar :meta="meta" @change="loadReport" />
    </div>
  </div>
</template>
