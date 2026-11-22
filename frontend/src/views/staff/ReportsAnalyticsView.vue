<script setup lang="ts">
import { onMounted, reactive, ref } from 'vue';
import { libraryApi } from '@/services/api/library.api';
import { useToastStore } from '@/stores/toast.store';
import { useFormatters } from '@/composables/useFormatters';
import StatusBadge from '@/components/ui/StatusBadge.vue';
import PaginationBar from '@/components/shared/PaginationBar.vue';
import type { PaginationMeta } from '@/types/library';

const toastStore = useToastStore();
const { formatCurrency, formatDateTime } = useFormatters();
const reportType = ref('circulation');
const rows = ref<any[]>([]);
const meta = ref<PaginationMeta | null>(null);
const loading = ref(true);
const exporting = ref(false);

const filters = reactive({
  from: '',
  to: '',
  page: 1,
  per_page: 25,
});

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

async function exportCsv() {
  exporting.value = true;
  try {
    const blob = await libraryApi.exportReportCsv(reportType.value, buildParams(false));
    const url = URL.createObjectURL(blob);
    const link = document.createElement('a');
    link.href = url;
    link.setAttribute('download', `libracore-${reportType.value}-report.csv`);
    document.body.appendChild(link);
    link.click();
    document.body.removeChild(link);
    URL.revokeObjectURL(url);
    toastStore.success('CSV report exported from server.');
  } catch (err: any) {
    toastStore.error(err.message || 'Unable to export CSV report.');
  } finally {
    exporting.value = false;
  }
}

onMounted(() => loadReport(1));
</script>

<template>
  <div class="space-y-5">
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
      <div>
        <h2 class="text-xl font-bold text-slate-900">Operational Reports & Analytics</h2>
        <p class="text-sm text-slate-500">Generate date-filtered, database-backed reports with server-side audited CSV exports.</p>
      </div>
      <div class="flex items-center gap-2">
        <select v-model="reportType" class="rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs font-semibold" @change="loadReport(1)">
          <option value="circulation">Circulation History Report</option>
          <option value="overdue">Overdue Loans Report</option>
          <option value="fines">Fines & Payments Report</option>
          <option value="inventory">Physical Inventory Report</option>
        </select>
        <button
          type="button"
          :disabled="exporting"
          class="rounded-lg bg-slate-900 hover:bg-slate-800 text-white px-3.5 py-2 text-xs font-semibold disabled:opacity-50"
          @click="exportCsv"
        >
          {{ exporting ? 'Exporting...' : 'Export CSV' }}
        </button>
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
        <button type="button" class="rounded-lg bg-[#991B1B] text-white px-4 py-1.5 text-xs font-semibold" @click="loadReport(1)">
          Apply Date Filter
        </button>
        <button type="button" class="rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-xs font-semibold text-slate-700" @click="clearDates">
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
                  Total: {{ formatCurrency(r.amount) }} • Paid: {{ formatCurrency(r.paid_amount) }} • Due: {{ formatCurrency(r.remaining_balance) }}
                </span>
                <span v-else-if="reportType === 'inventory'">
                  Accession: {{ r.accession_number }} • Barcode: {{ r.barcode || 'None' }} • Condition: {{ r.condition }}
                </span>
                <span v-else>
                  Copy: {{ r.copy?.accession_number }} • Due: {{ formatDateTime(r.due_date) }}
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
