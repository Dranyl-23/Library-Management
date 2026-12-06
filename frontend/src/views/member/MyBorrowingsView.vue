<script setup lang="ts">
import { onMounted, ref } from 'vue';
import { libraryApi } from '@/services/api/library.api';
import { useToastStore } from '@/stores/toast.store';
import { useFormatters } from '@/composables/useFormatters';
import StatusBadge from '@/components/ui/StatusBadge.vue';
import PaginationBar from '@/components/shared/PaginationBar.vue';
import type { Borrowing, PaginationMeta } from '@/types/library';

const toastStore = useToastStore();
const { formatCurrency, formatDateTime } = useFormatters();

const tab = ref<'active' | 'history'>('active');
const loans = ref<Borrowing[]>([]);
const meta = ref<PaginationMeta | null>(null);
const page = ref(1);
const loading = ref(true);

async function loadLoans(targetPage = 1) {
  page.value = targetPage;
  loading.value = true;
  try {
    const params = tab.value === 'active' ? { status: 'open', page: targetPage } : { page: targetPage };
    const res = await libraryApi.getBorrowings(params);
    loans.value = res.data || [];
    meta.value = res.meta || null;
  } catch (err: any) {
    toastStore.error(err.message);
  } finally {
    loading.value = false;
  }
}

async function handleRenew(loan: Borrowing) {
  try {
    await libraryApi.renewBorrowing(loan.id);
    toastStore.success('Loan renewed successfully.');
    await loadLoans(page.value);
  } catch (err: any) {
    toastStore.error(err.message);
  }
}

onMounted(() => loadLoans(1));
</script>

<template>
  <div class="space-y-5">
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
      <div>
        <h2 class="text-xl font-bold text-slate-900">My Borrowings & Borrowing History</h2>
        <p class="text-sm text-slate-500">Track active and overdue book loans, check due dates, request eligible renewals, and view past returns.</p>
      </div>
      <div class="inline-flex rounded-lg border border-slate-300 bg-white p-1">
        <button
          type="button"
          class="px-3 py-1.5 rounded-md text-xs font-semibold"
          :class="tab === 'active' ? 'bg-[#991B1B] text-white' : 'text-slate-600'"
          @click="tab = 'active'; loadLoans(1)"
        >
          Active & Overdue
        </button>
        <button
          type="button"
          class="px-3 py-1.5 rounded-md text-xs font-semibold"
          :class="tab === 'history' ? 'bg-[#991B1B] text-white' : 'text-slate-600'"
          @click="tab = 'history'; loadLoans(1)"
        >
          Complete History
        </button>
      </div>
    </div>

    <div class="bg-white rounded-xl border border-slate-200 overflow-hidden">
      <div class="overflow-x-auto">
        <table class="w-full text-left border-collapse text-sm">
          <thead>
            <tr class="border-b border-slate-200 bg-slate-50 text-xs font-semibold uppercase text-slate-500">
              <th class="px-4 py-3">Book Title & Copy Accession #</th>
              <th class="px-4 py-3">Borrow Date</th>
              <th class="px-4 py-3">Due Date</th>
              <th class="px-4 py-3">Status</th>
              <th class="px-4 py-3 text-right">Action</th>
            </tr>
          </thead>
          <tbody class="divide-y divide-slate-200">
            <tr v-if="loading">
              <td colspan="5" class="px-4 py-8 text-center text-slate-400">Loading your borrowings...</td>
            </tr>
            <tr v-else-if="!loans.length">
              <td colspan="5" class="px-4 py-8 text-center text-slate-500">No borrowing records found.</td>
            </tr>
            <tr v-for="loan in loans" :key="loan.id" class="hover:bg-slate-50">
              <td class="px-4 py-3">
                <div class="font-semibold text-slate-900">{{ loan.copy?.book?.title }}</div>
                <div class="text-xs font-mono text-slate-500">Accession: {{ loan.copy?.accession_number }}</div>
              </td>
              <td class="px-4 py-3 text-xs text-slate-600">{{ formatDateTime(loan.borrow_date) }}</td>
              <td class="px-4 py-3 text-xs font-semibold text-slate-800">
                {{ formatDateTime(loan.due_date) }}
                <div class="text-slate-400 font-normal">Renewed: {{ loan.renewed_count }}x</div>
              </td>
              <td class="px-4 py-3 space-y-1">
                <div><StatusBadge :status="loan.status" /></div>
                <div
                  v-if="Number(loan.estimated_overdue_fine || 0) > 0"
                  class="inline-block rounded bg-rose-50 px-2 py-0.5 text-[11px] font-bold text-rose-700"
                >
                  Est. Fine: {{ formatCurrency(loan.estimated_overdue_fine) }}
                </div>
              </td>
              <td class="px-4 py-3 text-right">
                <button
                  v-if="loan.status === 'active'"
                  type="button"
                  class="rounded-lg bg-gradient-to-r from-[#991B1B] to-[#7F1D1D] hover:from-[#7F1D1D] hover:to-[#631515] text-white px-3 py-1.5 text-xs font-semibold"
                  @click="handleRenew(loan)"
                >
                  Renew Loan
                </button>
              </td>
            </tr>
          </tbody>
        </table>
      </div>
      <PaginationBar :meta="meta" @change="loadLoans" />
    </div>
  </div>
</template>
