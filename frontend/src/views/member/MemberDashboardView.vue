<script setup lang="ts">
import { onMounted, ref } from 'vue';
import { libraryApi } from '@/services/api/library.api';
import { useAuthStore } from '@/stores/auth.store';
import { useFormatters } from '@/composables/useFormatters';
import AppIcon from '@/components/ui/AppIcon.vue';

const authStore = useAuthStore();
const { formatCurrency } = useFormatters();
const loading = ref(true);
const summary = ref<any>(null);

onMounted(async () => {
  try {
    const res = await libraryApi.getDashboardSummary();
    summary.value = res.data || res;
  } finally {
    loading.value = false;
  }
});
</script>

<template>
  <div class="space-y-6">
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2">
      <div>
        <h2 class="font-display text-2xl font-semibold text-[#0b0b0c]">Welcome, {{ authStore.user?.name }}</h2>
        <p class="text-sm text-[#6a6e6e] mt-0.5">
          Member Number:
          <span class="inline-flex items-center rounded-full bg-white border border-black/10 px-2.5 py-0.5 font-mono text-xs font-semibold text-[#0b0b0c] ml-1">
            {{ authStore.user?.member?.member_number || '—' }}
          </span>
        </p>
      </div>
    </div>

    <div v-if="loading" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
      <div v-for="n in 4" :key="n" class="h-28 rounded-[24px] bg-black/[0.06] animate-pulse" />
    </div>

    <div v-else-if="summary" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
      <div class="rounded-[24px] bg-[#122020] bg-editorial-grid-dark text-white p-5 flex items-start justify-between shadow-sm">
        <div>
          <div class="text-[11px] font-semibold uppercase tracking-wider text-[#b7bcbc]">My Active Loans</div>
          <div class="font-display text-3xl font-bold text-[#9efc65] mt-2">{{ summary.active_borrowings_count ?? 0 }}</div>
          <div class="text-xs text-[#ffbcfc] mt-1">{{ summary.overdue_borrowings_count ?? 0 }} overdue</div>
        </div>
        <div class="w-10 h-10 rounded-full bg-[#9efc65]/15 text-[#9efc65] flex items-center justify-center shrink-0">
          <AppIcon name="circulation" size-class="w-5 h-5" />
        </div>
      </div>

      <div class="card-editorial p-5 flex items-start justify-between">
        <div>
          <div class="text-[11px] font-semibold uppercase tracking-wider text-[#6a6e6e]">Active Reservations</div>
          <div class="font-display text-3xl font-bold text-[#0b0b0c] mt-2">{{ summary.active_reservations_count ?? 0 }}</div>
          <div class="text-xs text-[#2fa179] font-semibold mt-1">
            {{ summary.ready_for_pickup_count ?? 0 }} ready for pickup
          </div>
        </div>
        <div class="w-10 h-10 rounded-full bg-[#ffbcfc]/50 text-[#0b0b0c] flex items-center justify-center shrink-0">
          <AppIcon name="reservations" size-class="w-5 h-5" />
        </div>
      </div>

      <div class="card-editorial p-5 flex items-start justify-between">
        <div>
          <div class="text-[11px] font-semibold uppercase tracking-wider text-[#6a6e6e]">Total Borrowing History</div>
          <div class="font-display text-3xl font-bold text-[#0b0b0c] mt-2">{{ summary.total_borrowing_history_count ?? 0 }}</div>
        </div>
        <div class="w-10 h-10 rounded-full bg-[#f5f5f5] text-[#0b0b0c] flex items-center justify-center shrink-0">
          <AppIcon name="book" size-class="w-5 h-5" />
        </div>
      </div>

      <div class="card-editorial p-5 flex items-start justify-between">
        <div>
          <div class="text-[11px] font-semibold uppercase tracking-wider text-[#6a6e6e]">My Unpaid Fines</div>
          <div class="font-display text-3xl font-bold text-[#0b0b0c] mt-2">
            {{ formatCurrency(summary.unpaid_fines_total ?? 0) }}
          </div>
        </div>
        <div class="w-10 h-10 rounded-full bg-[#9efc65]/35 text-[#122020] flex items-center justify-center shrink-0">
          <AppIcon name="fines" size-class="w-5 h-5" />
        </div>
      </div>
    </div>

    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
      <RouterLink
        to="/member/books"
        class="rounded-[24px] bg-[#0b0b0c] hover:bg-[#122020] text-white p-5 transition-colors flex items-start gap-3.5 shadow-sm"
      >
        <div class="w-10 h-10 rounded-full bg-[#9efc65] text-[#0b0b0c] flex items-center justify-center shrink-0">
          <AppIcon name="book" size-class="w-5 h-5" />
        </div>
        <div>
          <div class="font-display text-base font-semibold">Browse &amp; Reserve Books</div>
          <div class="text-xs text-[#b7bcbc] mt-1">Search the catalog, check copy availability, and place reservations</div>
        </div>
      </RouterLink>
      <RouterLink
        to="/member/borrowings"
        class="card-editorial hover:border-[#0b0b0c] p-5 transition-all flex items-start gap-3.5"
      >
        <div class="w-10 h-10 rounded-full bg-[#f5f5f5] text-[#0b0b0c] flex items-center justify-center shrink-0">
          <AppIcon name="circulation" size-class="w-5 h-5" />
        </div>
        <div>
          <div class="font-display text-base font-semibold text-[#0b0b0c]">My Borrowings &amp; Renewals</div>
          <div class="text-xs text-[#6a6e6e] mt-1">Check due dates, renew active loans, or view borrowing history</div>
        </div>
      </RouterLink>
      <RouterLink
        to="/member/fines"
        class="card-editorial hover:border-[#0b0b0c] p-5 transition-all flex items-start gap-3.5"
      >
        <div class="w-10 h-10 rounded-full bg-[#ffbcfc]/50 text-[#0b0b0c] flex items-center justify-center shrink-0">
          <AppIcon name="fines" size-class="w-5 h-5" />
        </div>
        <div>
          <div class="font-display text-base font-semibold text-[#0b0b0c]">My Fines &amp; Receipts</div>
          <div class="text-xs text-[#6a6e6e] mt-1">Review assessed fines and payment history</div>
        </div>
      </RouterLink>
    </div>
  </div>
</template>
