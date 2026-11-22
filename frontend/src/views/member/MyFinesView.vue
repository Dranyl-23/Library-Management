<script setup lang="ts">
import { onMounted, ref } from 'vue';
import { libraryApi } from '@/services/api/library.api';
import { useToastStore } from '@/stores/toast.store';
import { useFormatters } from '@/composables/useFormatters';
import StatusBadge from '@/components/ui/StatusBadge.vue';
import PaginationBar from '@/components/shared/PaginationBar.vue';
import type { Fine, PaginationMeta } from '@/types/library';

const toastStore = useToastStore();
const { formatCurrency, formatDateTime } = useFormatters();
const fines = ref<Fine[]>([]);
const meta = ref<PaginationMeta | null>(null);
const loading = ref(true);

async function loadFines(page = 1) {
  loading.value = true;
  try {
    const res = await libraryApi.getFines({ page });
    fines.value = res.data || [];
    meta.value = res.meta || null;
  } catch (err: any) {
    toastStore.error(err.message);
  } finally {
    loading.value = false;
  }
}

onMounted(() => loadFines(1));
</script>

<template>
  <div class="space-y-5">
    <div>
      <h2 class="text-xl font-bold text-slate-900">My Fines & Payment History</h2>
      <p class="text-sm text-slate-500">Review assessed overdue or damage fines, remaining balances, and official payment receipts.</p>
    </div>

    <div class="bg-white rounded-xl border border-slate-200 overflow-hidden">
      <div class="overflow-x-auto">
        <table class="w-full text-left border-collapse text-sm">
          <thead>
            <tr class="border-b border-slate-200 bg-slate-50 text-xs font-semibold uppercase text-slate-500">
              <th class="px-4 py-3">Book & Reason</th>
              <th class="px-4 py-3">Assessed Date</th>
              <th class="px-4 py-3">Total Fine</th>
              <th class="px-4 py-3">Paid & Receipts</th>
              <th class="px-4 py-3">Balance Due</th>
              <th class="px-4 py-3">Status</th>
            </tr>
          </thead>
          <tbody class="divide-y divide-slate-200">
            <tr v-if="loading">
              <td colspan="6" class="px-4 py-8 text-center text-slate-400">Loading your fines...</td>
            </tr>
            <tr v-else-if="!fines.length">
              <td colspan="6" class="px-4 py-8 text-center text-slate-500">You have no fines on your account.</td>
            </tr>
            <tr v-for="f in fines" :key="f.id" class="hover:bg-slate-50">
              <td class="px-4 py-3">
                <div class="font-semibold capitalize text-slate-900">{{ f.reason }} Fine</div>
                <div class="text-xs text-slate-500">{{ f.borrowing?.copy?.book?.title || 'Loan #' + f.borrowing_id }}</div>
              </td>
              <td class="px-4 py-3 text-xs text-slate-600">{{ formatDateTime(f.assessed_at) }}</td>
              <td class="px-4 py-3 font-medium text-slate-900">{{ formatCurrency(f.amount) }}</td>
              <td class="px-4 py-3">
                <div class="text-emerald-700 font-medium">{{ formatCurrency(f.paid_amount) }}</div>
                <div v-for="p in f.payments || []" :key="p.id" class="text-[11px] font-mono text-slate-500 mt-0.5">
                  {{ p.reference_number || 'Receipt #' + p.id }} • {{ formatCurrency(p.amount) }} ({{ p.method }})
                </div>
              </td>
              <td class="px-4 py-3 font-bold text-rose-600">{{ formatCurrency(f.remaining_balance) }}</td>
              <td class="px-4 py-3"><StatusBadge :status="f.status" /></td>
            </tr>
          </tbody>
        </table>
      </div>
      <PaginationBar :meta="meta" @change="loadFines" />
    </div>
  </div>
</template>
