<script setup lang="ts">
import { onMounted, ref } from 'vue';
import { libraryApi } from '@/services/api/library.api';
import { useFormatters } from '@/composables/useFormatters';
import StatusBadge from '@/components/ui/StatusBadge.vue';

const { formatCurrency, formatDateTime } = useFormatters();
const fines = ref<any[]>([]);
const loading = ref(true);

onMounted(async () => {
  try {
    const res = await libraryApi.getFines();
    fines.value = res.data || [];
  } finally {
    loading.value = false;
  }
});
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
              <th class="px-4 py-3">Paid</th>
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
              <td class="px-4 py-3 text-emerald-700 font-medium">{{ formatCurrency(f.paid_amount) }}</td>
              <td class="px-4 py-3 font-bold text-rose-600">{{ formatCurrency(f.remaining_balance) }}</td>
              <td class="px-4 py-3"><StatusBadge :status="f.status" /></td>
            </tr>
          </tbody>
        </table>
      </div>
    </div>
  </div>
</template>
