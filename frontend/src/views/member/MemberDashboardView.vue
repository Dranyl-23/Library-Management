<script setup lang="ts">
import { onMounted, ref } from 'vue';
import { libraryApi } from '@/services/api/library.api';
import { useAuthStore } from '@/stores/auth.store';
import { useFormatters } from '@/composables/useFormatters';
import AppIcon from '@/components/ui/AppIcon.vue';
import EmptyState from '@/components/ui/EmptyState.vue';

const authStore = useAuthStore();
const { formatCurrency } = useFormatters();
const loading = ref(true);
const loadError = ref('');
const summary = ref<any>(null);

async function loadSummary() {
  loading.value = true;
  loadError.value = '';
  try {
    const res = await libraryApi.getDashboardSummary();
    summary.value = res.data || res;
  } catch (err: any) {
    loadError.value = err?.message || 'Unable to load your library dashboard right now.';
  } finally {
    loading.value = false;
  }
}

onMounted(loadSummary);
</script>

<template>
  <div class="space-y-6">
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2">
      <div>
        <h2 class="font-display text-2xl font-semibold text-ink">Welcome, {{ authStore.user?.name }}</h2>
        <p class="text-sm text-ink-muted mt-0.5">
          Member Number:
          <span class="inline-flex items-center whitespace-nowrap rounded-full bg-white border border-black/10 px-2.5 py-0.5 font-mono text-xs font-semibold text-ink ml-1">
            {{ authStore.user?.member?.member_number || '—' }}
          </span>
        </p>
      </div>
    </div>

    <div v-if="loading" class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-4" aria-hidden="true">
      <div v-for="n in 4" :key="`mem-kpi-${n}`" class="h-28 rounded-3xl skeleton-shimmer" />
    </div>

    <div v-else-if="loadError" class="card-editorial">
      <EmptyState
        variant="error"
        title="Unable to load your dashboard"
        :description="loadError"
        action-label="Retry"
        @action="loadSummary"
      />
    </div>

    <div v-else-if="summary" class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-4">
      <div class="rounded-3xl bg-forest bg-editorial-grid-dark text-white p-5 flex items-start justify-between gap-3 shadow-sm">
        <div class="min-w-0">
          <div class="text-[11px] font-semibold uppercase tracking-wider text-[#b7bcbc]">My Active Loans</div>
          <div class="font-display text-3xl font-bold text-lime mt-2">{{ summary.active_borrowings_count ?? 0 }}</div>
          <div class="text-xs text-lilac mt-1">{{ summary.overdue_borrowings_count ?? 0 }} overdue</div>
        </div>
        <div class="w-10 h-10 rounded-full bg-lime/15 text-lime flex items-center justify-center shrink-0">
          <AppIcon name="circulation" size-class="w-5 h-5" />
        </div>
      </div>

      <div class="card-editorial p-5 flex items-start justify-between gap-3">
        <div class="min-w-0">
          <div class="text-[11px] font-semibold uppercase tracking-wider text-ink-muted">Active Reservations</div>
          <div class="font-display text-3xl font-bold text-ink mt-2">{{ summary.active_reservations_count ?? 0 }}</div>
          <div class="text-xs text-teal-dark font-semibold mt-1">
            {{ summary.ready_for_pickup_count ?? 0 }} ready for pickup
          </div>
        </div>
        <div class="w-10 h-10 rounded-full bg-lilac/50 text-ink flex items-center justify-center shrink-0">
          <AppIcon name="reservations" size-class="w-5 h-5" />
        </div>
      </div>

      <div class="card-editorial p-5 flex items-start justify-between gap-3">
        <div class="min-w-0">
          <div class="text-[11px] font-semibold uppercase tracking-wider text-ink-muted">Total Borrowing History</div>
          <div class="font-display text-3xl font-bold text-ink mt-2">{{ summary.total_borrowing_history_count ?? 0 }}</div>
        </div>
        <div class="w-10 h-10 rounded-full bg-surface text-ink flex items-center justify-center shrink-0">
          <AppIcon name="book" size-class="w-5 h-5" />
        </div>
      </div>

      <div class="card-editorial p-5 flex items-start justify-between gap-3">
        <div class="min-w-0">
          <div class="text-[11px] font-semibold uppercase tracking-wider text-ink-muted">My Unpaid Fines</div>
          <div class="font-display text-2xl 2xl:text-3xl font-bold text-ink mt-2">
            {{ formatCurrency(summary.unpaid_fines_total ?? 0) }}
          </div>
        </div>
        <div class="w-10 h-10 rounded-full bg-lime/35 text-forest flex items-center justify-center shrink-0">
          <AppIcon name="fines" size-class="w-5 h-5" />
        </div>
      </div>
    </div>

    <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
      <RouterLink
        to="/member/books"
        class="rounded-3xl bg-ink hover:bg-forest text-white p-5 transition-colors flex items-start gap-3.5 shadow-sm"
      >
        <div class="w-10 h-10 rounded-full bg-lime text-ink flex items-center justify-center shrink-0">
          <AppIcon name="book" size-class="w-5 h-5" />
        </div>
        <div class="min-w-0">
          <div class="font-display text-base font-semibold">Browse &amp; Reserve Books</div>
          <div class="text-xs text-[#b7bcbc] mt-1">Search the catalog, check copy availability, and place reservations</div>
        </div>
      </RouterLink>
      <RouterLink
        to="/member/borrowings"
        class="card-editorial hover:border-ink p-5 transition-all flex items-start gap-3.5"
      >
        <div class="w-10 h-10 rounded-full bg-surface text-ink flex items-center justify-center shrink-0">
          <AppIcon name="circulation" size-class="w-5 h-5" />
        </div>
        <div class="min-w-0">
          <div class="font-display text-base font-semibold text-ink">My Borrowings &amp; Renewals</div>
          <div class="text-xs text-ink-muted mt-1">Check due dates, renew active loans, or view borrowing history</div>
        </div>
      </RouterLink>
      <RouterLink
        to="/member/fines"
        class="card-editorial hover:border-ink p-5 transition-all flex items-start gap-3.5"
      >
        <div class="w-10 h-10 rounded-full bg-lilac/50 text-ink flex items-center justify-center shrink-0">
          <AppIcon name="fines" size-class="w-5 h-5" />
        </div>
        <div class="min-w-0">
          <div class="font-display text-base font-semibold text-ink">My Fines &amp; Receipts</div>
          <div class="text-xs text-ink-muted mt-1">Review assessed fines and payment history</div>
        </div>
      </RouterLink>
    </div>
  </div>
</template>
