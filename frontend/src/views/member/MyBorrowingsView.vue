<script setup lang="ts">
import { onMounted, ref } from 'vue';
import { libraryApi } from '@/services/api/library.api';
import { useAuthStore } from '@/stores/auth.store';
import { useToastStore } from '@/stores/toast.store';
import { useFormatters } from '@/composables/useFormatters';
import StatusBadge from '@/components/ui/StatusBadge.vue';
import PaginationBar from '@/components/shared/PaginationBar.vue';
import TableSkeletonRows from '@/components/ui/TableSkeletonRows.vue';
import LoadingSpinner from '@/components/ui/LoadingSpinner.vue';
import EmptyState from '@/components/ui/EmptyState.vue';
import type { Borrowing, PaginationMeta } from '@/types/library';

const authStore = useAuthStore();
const toastStore = useToastStore();
const { formatCurrency, formatDateTime } = useFormatters();

const tab = ref<'active' | 'history'>('active');
const loans = ref<Borrowing[]>([]);
const meta = ref<PaginationMeta | null>(null);
const page = ref(1);
const loading = ref(true);
const loadError = ref('');
const renewingId = ref<number | null>(null);

async function loadLoans(targetPage = 1) {
  page.value = targetPage;
  loading.value = true;
  loadError.value = '';
  try {
    const params = tab.value === 'active' ? { status: 'open', page: targetPage } : { page: targetPage };
    const res = await libraryApi.getBorrowings(params);
    loans.value = res.data || [];
    meta.value = res.meta || null;
  } catch (err: any) {
    loadError.value = err?.message || 'Unable to load your borrowings.';
    toastStore.error(loadError.value);
  } finally {
    loading.value = false;
  }
}

async function handleRenew(loan: Borrowing) {
  if (renewingId.value !== null) return;
  renewingId.value = loan.id;
  try {
    await libraryApi.renewBorrowing(loan.id);
    toastStore.success('Loan renewed successfully.');
    await loadLoans(page.value);
  } catch (err: any) {
    toastStore.error(err.message);
  } finally {
    renewingId.value = null;
  }
}

onMounted(() => loadLoans(1));
</script>

<template>
  <div class="space-y-5">
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
      <div>
        <h2 class="font-display text-2xl font-semibold text-ink">My Borrowings &amp; Borrowing History</h2>
        <p class="text-sm text-ink-muted">Track active and overdue book loans, check due dates, request eligible renewals, and view past returns.</p>
      </div>
      <div class="inline-flex max-w-full rounded-full border border-black/10 bg-white p-1 self-start sm:self-auto">
        <button
          type="button"
          class="px-3 sm:px-4 py-1.5 rounded-full text-xs font-semibold whitespace-nowrap transition-colors cursor-pointer"
          :class="tab === 'active' ? 'bg-ink text-white' : 'text-ink-muted hover:text-ink'"
          @click="tab = 'active'; loadLoans(1)"
        >
          Active &amp; Overdue
        </button>
        <button
          type="button"
          class="px-3 sm:px-4 py-1.5 rounded-full text-xs font-semibold whitespace-nowrap transition-colors cursor-pointer"
          :class="tab === 'history' ? 'bg-ink text-white' : 'text-ink-muted hover:text-ink'"
          @click="tab = 'history'; loadLoans(1)"
        >
          Complete History
        </button>
      </div>
    </div>

    <div class="card-editorial overflow-hidden">
      <div class="overflow-x-auto">
        <table class="w-full min-w-170 text-left border-collapse text-sm">
          <thead>
            <tr class="border-b border-black/[0.07] bg-[#fafafa] text-[11px] font-semibold uppercase tracking-wider text-ink-muted">
              <th class="px-4 py-3.5 whitespace-nowrap">Book Title &amp; Copy Accession #</th>
              <th class="px-4 py-3.5 whitespace-nowrap">Borrow Date</th>
              <th class="px-4 py-3.5 whitespace-nowrap">Due Date</th>
              <th class="px-4 py-3.5 whitespace-nowrap">Status</th>
              <th class="px-4 py-3.5 text-right whitespace-nowrap">Action</th>
            </tr>
          </thead>
          <tbody class="divide-y divide-black/6">
            <TableSkeletonRows v-if="loading" :columns="5" :rows="4" />
            <tr v-else-if="loadError">
              <td colspan="5">
                <EmptyState
                  variant="error"
                  title="Unable to load borrowings"
                  :description="loadError"
                  action-label="Retry"
                  @action="loadLoans(page)"
                />
              </td>
            </tr>
            <tr v-else-if="!loans.length">
              <td colspan="5">
                <EmptyState
                  title="No borrowing records found"
                  :description="
                    tab === 'active'
                      ? 'You have no active or overdue loans right now.'
                      : 'Books you borrow from the library will appear here.'
                  "
                />
              </td>
            </tr>
            <template v-else>
              <tr v-for="loan in loans" :key="loan.id" class="hover:bg-surface/60 transition-colors">
                <td class="px-4 py-3">
                  <div class="font-semibold text-ink">{{ loan.copy?.book?.title }}</div>
                  <div class="text-xs font-mono text-ink-muted">Accession: {{ loan.copy?.accession_number }}</div>
                </td>
                <td class="px-4 py-3 text-xs text-ink-muted whitespace-nowrap">{{ formatDateTime(loan.borrow_date) }}</td>
                <td class="px-4 py-3 text-xs font-semibold text-ink whitespace-nowrap">
                  {{ formatDateTime(loan.due_date) }}
                  <div class="text-ink-muted font-normal">Renewed: {{ loan.renewed_count }}x</div>
                </td>
                <td class="px-4 py-3 space-y-1">
                  <div><StatusBadge :status="loan.status" /></div>
                  <div
                    v-if="Number(loan.estimated_overdue_fine || 0) > 0"
                    class="inline-block rounded-full bg-rose-50 px-2.5 py-0.5 text-[11px] font-bold text-rose-700 whitespace-nowrap"
                  >
                    Est. Fine: {{ formatCurrency(loan.estimated_overdue_fine) }}
                  </div>
                </td>
                <td class="px-4 py-3 text-right">
                  <button
                    v-if="loan.status === 'active' && authStore.hasPermission('circulation.renew')"
                    type="button"
                    :disabled="renewingId === loan.id"
                    class="btn-overtake-dark px-3.5 py-1.5 text-xs"
                    @click="handleRenew(loan)"
                  >
                    <LoadingSpinner v-if="renewingId === loan.id" size-class="w-3 h-3 text-lime" />
                    <span>{{ renewingId === loan.id ? 'Renewing...' : 'Renew Loan' }}</span>
                  </button>
                </td>
              </tr>
            </template>
          </tbody>
        </table>
      </div>
      <PaginationBar :meta="meta" @change="loadLoans" />
    </div>
  </div>
</template>
