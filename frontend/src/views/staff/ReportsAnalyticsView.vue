<script setup lang="ts">
import { onMounted, ref } from 'vue';
import { libraryApi } from '@/services/api/library.api';
import { useFormatters } from '@/composables/useFormatters';
import StatusBadge from '@/components/ui/StatusBadge.vue';

const { formatCurrency, formatDateTime } = useFormatters();
const reportType = ref('circulation');
const rows = ref<any[]>([]);
const loading = ref(true);

async function loadReport() {
  loading.value = true;
  try {
    const res = await libraryApi.getReport(reportType.value, { per_page: 50 });
    const paginated = res.data || res;
    rows.value = paginated.data || paginated || [];
  } finally {
    loading.value = false;
  }
}

function exportCsv() {
  if (!rows.value.length) return;
  const headers = ['ID', 'Status', 'CreatedAt', 'Summary'];
  const lines = rows.value.map((r) => [
    r.id,
    r.status || r.condition || '',
    r.created_at || r.borrow_date || r.assessed_at || '',
    JSON.stringify(r.copy?.book?.title || r.book?.title || r.amount || '').replace(/,/g, ';'),
  ]);
  const csvContent = [headers.join(','), ...lines.map((l) => l.join(','))].join('\n');
  const blob = new Blob([csvContent], { type: 'text/csv;charset=utf-8;' });
  const url = URL.createObjectURL(blob);
  const link = document.createElement('a');
  link.href = url;
  link.setAttribute('download', `library-report-${reportType.value}.csv`);
  document.body.appendChild(link);
  link.click();
  document.body.removeChild(link);
}

onMounted(loadReport);
</script>

<template>
  <div class="space-y-5">
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
      <div>
        <h2 class="text-xl font-bold text-slate-900">Operational Reports & Analytics</h2>
        <p class="text-sm text-slate-500">Generate live database-backed reports for circulation, overdue loans, fine collections, and physical inventory.</p>
      </div>
      <div class="flex items-center gap-2">
        <select v-model="reportType" class="rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs font-semibold" @change="loadReport">
          <option value="circulation">Circulation History Report</option>
          <option value="overdue">Overdue Loans Report</option>
          <option value="fines">Fines & Payments Report</option>
          <option value="inventory">Physical Inventory Report</option>
        </select>
        <button
          type="button"
          class="rounded-lg bg-slate-900 text-white px-3.5 py-2 text-xs font-semibold"
          @click="exportCsv"
        >
          Export CSV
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
              <td colspan="5" class="px-4 py-8 text-center text-slate-500">No records found for this report type.</td>
            </tr>
            <tr v-for="r in rows" :key="r.id" class="hover:bg-slate-50">
              <td class="px-4 py-3 font-mono text-xs text-slate-500">#{{ r.id }}</td>
              <td class="px-4 py-3 font-medium text-slate-900">
                {{ r.copy?.book?.title || r.book?.title || r.member?.first_name || r.accession_number || 'Record' }}
              </td>
              <td class="px-4 py-3 text-xs text-slate-600">
                <span v-if="r.amount">Fine Amount: {{ formatCurrency(r.amount) }}</span>
                <span v-else-if="r.accession_number">Accession: {{ r.accession_number }} ({{ r.barcode || 'No barcode' }})</span>
                <span v-else-if="r.copy">Copy: {{ r.copy.accession_number }}</span>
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
    </div>
  </div>
</template>
