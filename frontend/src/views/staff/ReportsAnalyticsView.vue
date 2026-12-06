<script setup lang="ts">
import { computed, onMounted, reactive, ref } from 'vue';
import { libraryApi } from '@/services/api/library.api';
import { useToastStore } from '@/stores/toast.store';
import { useFormatters } from '@/composables/useFormatters';
import StatusBadge from '@/components/ui/StatusBadge.vue';
import PaginationBar from '@/components/shared/PaginationBar.vue';
import LineChart from '@/components/charts/LineChart.vue';
import BarChart from '@/components/charts/BarChart.vue';
import DonutChart from '@/components/charts/DonutChart.vue';
import type { AnalyticsSummary, PaginationMeta } from '@/types/library';

const toastStore = useToastStore();
const { formatCurrency, formatDateTime } = useFormatters();
const reportType = ref('circulation');
const exportFormat = ref<'csv' | 'xlsx' | 'pdf'>('csv');
const rows = ref<any[]>([]);
const meta = ref<PaginationMeta | null>(null);
const analytics = ref<AnalyticsSummary | null>(null);
const loading = ref(true);
const exporting = ref(false);

const filters = reactive({
  from: '',
  to: '',
  page: 1,
  per_page: 25,
});

const statusColorMap: Record<string, string> = {
  available: '#10b981',
  borrowed: '#4f46e5',
  reserved_hold: '#9333ea',
  maintenance: '#f59e0b',
  lost: '#e11d48',
  archived: '#94a3b8',
};

const trendLabels = computed(() => (analytics.value?.monthly_trends || []).map((m) => m.label));
const trendSeries = computed(() => [
  {
    name: 'Borrowings',
    color: '#991B1B',
    values: (analytics.value?.monthly_trends || []).map((m) => m.borrowings),
  },
  {
    name: 'Returns',
    color: '#0F766E',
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
  try {
    const res = await libraryApi.getAnalytics({ months: 6 });
    analytics.value = res.data;
  } catch {
    // Analytics panel is additive; keep report table usable
  }
}

async function loadReport(page = 1) {
  filters.page = page;
  loading.value = true;
  try {
    const res = await libraryApi.getReport(reportType.value, buildParams(true));
    rows.value = res.data || [];
    meta.value = res.meta || null;
  } catch (err: any) {
    toastStore.error(err.message);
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
    link.setAttribute('download', `libracore-${reportType.value}-report.${format}`);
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
        <h2 class="text-xl font-bold text-slate-900">Operational Reports &amp; Visual Analytics</h2>
        <p class="text-sm text-slate-500">
          Inspect live circulation &amp; inventory charts and export audited CSV, Excel (XLSX), or PDF reports.
        </p>
      </div>
      <div class="flex flex-wrap items-center gap-2">
        <select v-model="reportType" class="rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs font-semibold" @change="loadReport(1)">
          <option value="circulation">Circulation History Report</option>
          <option value="overdue">Overdue Loans Report</option>
          <option value="fines">Fines &amp; Payments Report</option>
          <option value="inventory">Physical Inventory Report</option>
        </select>
        <select v-model="exportFormat" aria-label="Export format" class="rounded-lg border border-slate-300 bg-white px-2.5 py-2 text-xs font-semibold uppercase">
          <option value="csv">CSV</option>
          <option value="xlsx">Excel (.XLSX)</option>
          <option value="pdf">PDF (.PDF)</option>
        </select>
        <button
          type="button"
          :disabled="exporting"
          class="rounded-lg bg-slate-900 hover:bg-slate-800 text-white px-3.5 py-2 text-xs font-semibold disabled:opacity-50 cursor-pointer"
          @click="handleExport"
        >
          {{ exporting ? 'Exporting...' : `Export ${exportFormat.toUpperCase()}` }}
        </button>
      </div>
    </div>

    <!-- Visual Analytics Charts Grid -->
    <div v-if="analytics" class="grid grid-cols-1 lg:grid-cols-3 gap-5">
      <div class="lg:col-span-2 bg-white rounded-xl border border-slate-200 p-5 shadow-2xs">
        <div class="flex items-center justify-between mb-3">
          <div>
            <h3 class="text-sm font-bold text-slate-900">6-Month Circulation Trend</h3>
            <p class="text-xs text-slate-500">Monthly checkouts vs. completed returns</p>
          </div>
          <div class="text-right text-xs">
            <span class="text-slate-500">Collected Fines:</span>
            <strong class="text-emerald-700 ml-1">{{ formatCurrency(analytics.finance_breakdown.collected_total) }}</strong>
          </div>
        </div>
        <LineChart title="Monthly borrowings and returns trend" :labels="trendLabels" :series="trendSeries" />
      </div>

      <div class="bg-white rounded-xl border border-slate-200 p-5 shadow-2xs">
        <h3 class="text-sm font-bold text-slate-900 mb-1">Physical Copy Distribution</h3>
        <p class="text-xs text-slate-500 mb-4">Current inventory breakdown by copy status</p>
        <DonutChart title="Physical inventory status distribution" :slices="inventorySlices" center-label="Copies" />
      </div>

      <div class="lg:col-span-3 bg-white rounded-xl border border-slate-200 p-5 shadow-2xs">
        <h3 class="text-sm font-bold text-slate-900 mb-1">Most Borrowed Catalog Titles</h3>
        <p class="text-xs text-slate-500 mb-3">Top circulating titles across all recorded borrowing transactions</p>
        <BarChart
          title="Most borrowed catalog titles"
          :items="topBooksBars"
          color="#111C33"
          value-suffix=" loans"
          empty-text="No borrowing activity recorded yet."
        />
      </div>
    </div>

    <!-- Date Range Filter Bar -->
    <div class="bg-white rounded-xl border border-slate-200 p-4 flex flex-wrap items-end gap-3">
      <div>
        <label class="block text-xs font-semibold text-slate-600 mb-1">From Date</label>
        <input v-model="filters.from" type="date" class="rounded-lg border border-slate-300 px-3 py-1.5 text-sm" />
      </div>
      <div>
        <label class="block text-xs font-semibold text-slate-600 mb-1">To Date</label>
        <input v-model="filters.to" type="date" class="rounded-lg border border-slate-300 px-3 py-1.5 text-sm" />
      </div>
      <div class="flex items-center gap-2">
        <button type="button" class="rounded-lg bg-[#991B1B] text-white px-4 py-1.5 text-xs font-semibold cursor-pointer" @click="loadReport(1)">
          Apply Date Filter
        </button>
        <button type="button" class="rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-xs font-semibold text-slate-700 cursor-pointer" @click="clearDates">
          Clear
        </button>
      </div>
    </div>

    <div class="bg-white rounded-xl border border-slate-200 overflow-hidden">
      <div class="overflow-x-auto">
        <table class="w-full text-left border-collapse text-sm">
          <thead>
            <tr class="border-b border-slate-200 bg-slate-50 text-xs font-semibold uppercase text-slate-500">
              <th class="px-4 py-3">ID</th>
              <th class="px-4 py-3">Primary Record</th>
              <th class="px-4 py-3">Details</th>
              <th class="px-4 py-3">Timestamp</th>
              <th class="px-4 py-3">Status</th>
            </tr>
          </thead>
          <tbody class="divide-y divide-slate-200">
            <tr v-if="loading">
              <td colspan="5" class="px-4 py-8 text-center text-slate-400">Generating report...</td>
            </tr>
            <tr v-else-if="!rows.length">
              <td colspan="5" class="px-4 py-8 text-center text-slate-500">No records found for this report and date range.</td>
            </tr>
            <tr v-for="r in rows" :key="r.id" class="hover:bg-slate-50">
              <td class="px-4 py-3 font-mono text-xs text-slate-500">#{{ r.id }}</td>
              <td class="px-4 py-3">
                <div class="font-medium text-slate-900">
                  {{ r.copy?.book?.title || r.borrowing?.copy?.book?.title || r.book?.title || r.accession_number || 'Record' }}
                </div>
                <div v-if="r.member" class="text-xs text-slate-500">
                  {{ r.member.full_name }} ({{ r.member.member_number }})
                </div>
              </td>
              <td class="px-4 py-3 text-xs text-slate-600">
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
              <td class="px-4 py-3 text-xs text-slate-500">
                {{ formatDateTime(r.borrow_date || r.assessed_at || r.created_at) }}
              </td>
              <td class="px-4 py-3">
                <StatusBadge :status="r.status || r.condition" />
              </td>
            </tr>
          </tbody>
        </table>
      </div>
      <PaginationBar :meta="meta" @change="loadReport" />
    </div>
  </div>
</template>
