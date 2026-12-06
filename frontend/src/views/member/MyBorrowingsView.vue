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
        <h2 class="font-display text-2xl font-semibold text-[#0b0b0c]">My Borrowings &amp; Borrowing History</h2>
        <p class="text-sm text-[#6a6e6e]">Track active and overdue book loans, check due dates, request eligible renewals, and view past returns.</p>
      </div>
      <div class="inline-flex rounded-full border border-black/10 bg-white p-1 self-start sm:self-auto">
        <button
          type="button"
          class="px-4 py-1.5 rounded-full text-xs font-semibold transition-colors cursor-pointer"
          :class="tab === 'active' ? 'bg-[#0b0b0c] text-white' : 'text-[#6a6e6e] hover:text-[#0b0b0c]'"
          @click="tab = 'active'; loadLoans(1)"
        >
          Active &amp; Overdue
        </button>
        <button
          type="button"
          class="px-4 py-1.5 rounded-full text-xs font-semibold transition-colors cursor-pointer"
          :class="tab === 'history' ? 'bg-[#0b0b0c] text-white' : 'text-[#6a6e6e] hover:text-[#0b0b0c]'"
          @click="tab = 'history'; loadLoans(1)"
        >
          Complete History
        </button>
      </div>
    </div>

    <div class="card-editorial overflow-hidden">
      <div class="overflow-x-auto">
        <table class="w-full text-left border-collapse text-sm">
          <thead>
            <tr class="border-b border-black/[0.07] bg-[#fafafa] text-[11px] font-semibold uppercase tracking-wider text-[#6a6e6e]">
              <th class="px-4 py-3.5">Book Title &amp; Copy Accession #</th>
              <th class="px-4 py-3.5">Borrow Date</th>
              <th class="px-4 py-3.5">Due Date</th>
              <th class="px-4 py-3.5">Status</th>
              <th class="px-4 py-3.5 text-right">Action</th>
            </tr>
          </thead>
          <tbody class="divide-y divide-black/[0.06]">
            <tr v-if="loading">
              <td colspan="5" class="px-4 py-8 text-center text-[#6a6e6e]">Loading your borrowings...</td>
            </tr>
            <tr v-else-if="!loans.length">
              <td colspan="5" class="px-4 py-8 text-center text-[#6a6e6e]">No borrowing records found.</td>
            </tr>
            <tr v-for="loan in loans" :key="loan.id" class="hover:bg-[#f5f5f5]/60 transition-colors">
              <td class="px-4 py-3">
                <div class="font-semibold text-[#0b0b0c]">{{ loan.copy?.book?.title }}</div>
                <div class="text-xs font-mono text-[#6a6e6e]">Accession: {{ loan.copy?.accession_number }}</div>
              </td>
              <td class="px-4 py-3 text-xs text-[#6a6e6e]">{{ formatDateTime(loan.borrow_date) }}</td>
              <td class="px-4 py-3 text-xs font-semibold text-[#0b0b0c]">
                {{ formatDateTime(loan.due_date) }}
                <div class="text-[#6a6e6e] font-normal">Renewed: {{ loan.renewed_count }}x</div>
              </td>
              <td class="px-4 py-3 space-y-1">
                <div><StatusBadge :status="loan.status" /></div>
                <div
                  v-if="Number(loan.estimated_overdue_fine || 0) > 0"
                  class="inline-block rounded-full bg-rose-50 px-2.5 py-0.5 text-[11px] font-bold text-rose-700"
                >
                  Est. Fine: {{ formatCurrency(loan.estimated_overdue_fine) }}
                </div>
              </td>
              <td class="px-4 py-3 text-right">
                <button
                  v-if="loan.status === 'active'"
                  type="button"
                  class="btn-overtake-dark px-3.5 py-1.5 text-xs"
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
