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
    <div>
      <h2 class="text-xl font-bold text-slate-900">Welcome, {{ authStore.user?.name }}</h2>
      <p class="text-sm text-slate-500">
        Member Number: <span class="font-mono font-semibold text-slate-700">{{ authStore.user?.member?.member_number || '—' }}</span>
      </p>
    </div>

    <div v-if="loading" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
      <div v-for="n in 4" :key="n" class="h-24 rounded-xl bg-slate-200 animate-pulse" />
    </div>

    <div v-else-if="summary" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
      <div class="bg-white rounded-xl border border-slate-200 p-5 flex items-start justify-between">
        <div>
          <div class="text-xs font-semibold uppercase text-slate-500">My Active Loans</div>
          <div class="text-2xl font-bold text-[#991B1B] mt-1">{{ summary.active_borrowings_count ?? 0 }}</div>
          <div class="text-xs text-rose-600 mt-1">{{ summary.overdue_borrowings_count ?? 0 }} overdue</div>
        </div>
        <div class="p-2.5 rounded-xl bg-rose-50 text-[#991B1B]">
          <AppIcon name="circulation" size-class="w-6 h-6" />
        </div>
      </div>

      <div class="bg-white rounded-xl border border-slate-200 p-5 flex items-start justify-between">
        <div>
          <div class="text-xs font-semibold uppercase text-slate-500">Active Reservations</div>
          <div class="text-2xl font-bold text-purple-600 mt-1">{{ summary.active_reservations_count ?? 0 }}</div>
          <div class="text-xs text-emerald-600 font-semibold mt-1">
            {{ summary.ready_for_pickup_count ?? 0 }} ready for pickup
          </div>
        </div>
        <div class="p-2.5 rounded-xl bg-purple-50 text-purple-700">
          <AppIcon name="reservations" size-class="w-6 h-6" />
        </div>
      </div>

      <div class="bg-white rounded-xl border border-slate-200 p-5 flex items-start justify-between">
        <div>
          <div class="text-xs font-semibold uppercase text-slate-500">Total Borrowing History</div>
          <div class="text-2xl font-bold text-slate-900 mt-1">{{ summary.total_borrowing_history_count ?? 0 }}</div>
        </div>
        <div class="p-2.5 rounded-xl bg-slate-100 text-[#111C33]">
          <AppIcon name="book" size-class="w-6 h-6" />
        </div>
      </div>

      <div class="bg-white rounded-xl border border-slate-200 p-5 flex items-start justify-between">
        <div>
          <div class="text-xs font-semibold uppercase text-slate-500">My Unpaid Fines</div>
          <div class="text-2xl font-bold text-rose-600 mt-1">
            {{ formatCurrency(summary.unpaid_fines_total ?? 0) }}
          </div>
        </div>
        <div class="p-2.5 rounded-xl bg-amber-50 text-amber-700">
          <AppIcon name="fines" size-class="w-6 h-6" />
        </div>
      </div>
    </div>

    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
      <RouterLink
        to="/member/books"
        class="bg-gradient-to-r from-[#991B1B] to-[#7F1D1D] hover:from-[#7F1D1D] hover:to-[#631515] text-white rounded-xl p-5 transition-colors flex items-start gap-3.5"
      >
        <div class="p-2.5 rounded-xl bg-white/15 text-white">
          <AppIcon name="book" size-class="w-6 h-6" />
        </div>
        <div>
          <div class="text-base font-bold">Browse & Reserve Books</div>
          <div class="text-xs text-rose-100 mt-1">Search the catalog, check copy availability, and place reservations</div>
        </div>
      </RouterLink>
      <RouterLink
        to="/member/borrowings"
        class="bg-white hover:border-[#991B1B] border border-slate-200 rounded-xl p-5 transition-colors flex items-start gap-3.5"
      >
        <div class="p-2.5 rounded-xl bg-slate-100 text-[#111C33]">
          <AppIcon name="circulation" size-class="w-6 h-6" />
        </div>
        <div>
          <div class="text-base font-bold text-slate-900">My Borrowings & Renewals</div>
          <div class="text-xs text-slate-500 mt-1">Check due dates, renew active loans, or view borrowing history</div>
        </div>
      </RouterLink>
      <RouterLink
        to="/member/fines"
        class="bg-white hover:border-[#991B1B] border border-slate-200 rounded-xl p-5 transition-colors flex items-start gap-3.5"
      >
        <div class="p-2.5 rounded-xl bg-amber-50 text-amber-700">
          <AppIcon name="fines" size-class="w-6 h-6" />
        </div>
        <div>
          <div class="text-base font-bold text-slate-900">My Fines & Receipts</div>
          <div class="text-xs text-slate-500 mt-1">Review assessed fines and payment history</div>
        </div>
      </RouterLink>
    </div>
  </div>
</template>
