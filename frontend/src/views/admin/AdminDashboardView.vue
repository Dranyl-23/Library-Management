<script setup lang="ts">
import { computed, onMounted, ref } from 'vue';
import { libraryApi } from '@/services/api/library.api';
import { useFormatters } from '@/composables/useFormatters';
import AppIcon from '@/components/ui/AppIcon.vue';
import LineChart from '@/components/charts/LineChart.vue';
import DonutChart from '@/components/charts/DonutChart.vue';
import type { AnalyticsSummary } from '@/types/library';

const { formatCurrency } = useFormatters();
const loading = ref(true);
const error = ref('');
const summary = ref<any>(null);
const analytics = ref<AnalyticsSummary | null>(null);

const trendLabels = computed(() => (analytics.value?.monthly_trends || []).map((m) => m.label));
const trendSeries = computed(() => [
  {
    name: 'Borrowings',
    color: '#991B1B',
    values: (analytics.value?.monthly_trends || []).map((m) => m.borrowings),
  },
  {
    name: 'Returns',
    color: '#0F766E',
    values: (analytics.value?.monthly_trends || []).map((m) => m.returns),
  },
]);

const inventorySlices = computed(() => {
  const inv = summary.value?.inventory || {};
  return [
    { label: 'Available', value: inv.available_copies ?? 0, color: '#10b981' },
    { label: 'Borrowed', value: inv.borrowed_copies ?? 0, color: '#4f46e5' },
    { label: 'Reserved Hold', value: inv.reserved_hold_copies ?? 0, color: '#9333ea' },
    { label: 'Maintenance', value: inv.maintenance_copies ?? 0, color: '#f59e0b' },
    { label: 'Lost', value: inv.lost_copies ?? 0, color: '#e11d48' },
  ];
});

async function loadSummary() {
  loading.value = true;
  error.value = '';
  try {
    const [res, analyticsRes] = await Promise.all([
      libraryApi.getDashboardSummary(),
      libraryApi.getAnalytics({ months: 6 }).catch(() => ({ data: null })),
    ]);
    summary.value = res.data || res;
    analytics.value = analyticsRes.data;
  } catch (err: any) {
    error.value = err.message;
  } finally {
    loading.value = false;
  }
}

onMounted(loadSummary);
</script>

<template>
  <div class="space-y-6">
    <div class="flex items-center justify-between">
      <div>
        <h2 class="text-xl font-bold text-slate-900">System Operational Overview</h2>
        <p class="text-sm text-slate-500">Live metrics derived from catalog, physical inventory, circulation, and finance records.</p>
      </div>
      <button
        type="button"
        class="inline-flex items-center gap-1.5 rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-xs font-semibold text-slate-700 hover:bg-slate-50"
        @click="loadSummary"
      >
        <AppIcon name="dashboard" size-class="w-4 h-4 text-[#991B1B]" />
        <span>Refresh Metrics</span>
      </button>
    </div>

    <div v-if="error" class="rounded-lg bg-rose-50 border border-rose-200 p-4 text-sm text-rose-700">
      {{ error }}
    </div>

    <div v-if="loading" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
      <div v-for="n in 4" :key="n" class="h-28 rounded-xl bg-slate-200/70 animate-pulse" />
    </div>

    <div v-else-if="summary" class="space-y-6">
      <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
        <div class="bg-white rounded-xl border border-slate-200 p-5 shadow-2xs flex items-start justify-between">
          <div>
            <div class="text-xs font-semibold uppercase text-slate-500">Active Catalog Titles</div>
            <div class="text-2xl font-bold text-slate-900 mt-2">{{ summary.catalog?.total_titles ?? 0 }}</div>
            <div class="text-xs text-slate-500 mt-1">{{ summary.catalog?.archived_titles ?? 0 }} archived titles</div>
          </div>
          <div class="p-2.5 rounded-xl bg-[#111C33]/10 text-[#111C33]">
            <AppIcon name="book" size-class="w-6 h-6" />
          </div>
        </div>

        <div class="bg-white rounded-xl border border-slate-200 p-5 shadow-2xs flex items-start justify-between">
          <div>
            <div class="text-xs font-semibold uppercase text-slate-500">Physical Book Copies</div>
            <div class="text-2xl font-bold text-emerald-600 mt-2">
              {{ summary.inventory?.available_copies ?? 0 }}
              <span class="text-sm font-normal text-slate-500">/ {{ summary.inventory?.total_copies ?? 0 }} available</span>
            </div>
            <div class="text-xs text-slate-500 mt-1">
              {{ summary.inventory?.borrowed_copies ?? 0 }} borrowed • {{ summary.inventory?.reserved_hold_copies ?? 0 }} held
            </div>
          </div>
          <div class="p-2.5 rounded-xl bg-emerald-50 text-emerald-700">
            <AppIcon name="inventory" size-class="w-6 h-6" />
          </div>
        </div>

        <div class="bg-white rounded-xl border border-slate-200 p-5 shadow-2xs flex items-start justify-between">
          <div>
            <div class="text-xs font-semibold uppercase text-slate-500">Active & Overdue Loans</div>
            <div class="text-2xl font-bold text-[#991B1B] mt-2">{{ summary.circulation?.active_loans ?? 0 }}</div>
            <div class="text-xs text-rose-600 font-medium mt-1">
              {{ summary.circulation?.overdue_loans ?? 0 }} overdue • {{ summary.circulation?.active_reservations ?? 0 }} reservations
            </div>
          </div>
          <div class="p-2.5 rounded-xl bg-rose-50 text-[#991B1B]">
            <AppIcon name="circulation" size-class="w-6 h-6" />
          </div>
        </div>

        <div class="bg-white rounded-xl border border-slate-200 p-5 shadow-2xs flex items-start justify-between">
          <div>
            <div class="text-xs font-semibold uppercase text-slate-500">Outstanding Fines</div>
            <div class="text-2xl font-bold text-rose-600 mt-2">
              {{ formatCurrency(summary.finance?.outstanding_fines_amount ?? 0) }}
            </div>
            <div class="text-xs text-emerald-700 font-medium mt-1">
              Collected: {{ formatCurrency(summary.finance?.total_collected_payments ?? 0) }}
            </div>
          </div>
          <div class="p-2.5 rounded-xl bg-amber-50 text-amber-700">
            <AppIcon name="fines" size-class="w-6 h-6" />
          </div>
        </div>
      </div>

      <!-- Visual Charts Row -->
      <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <div class="lg:col-span-2 bg-white rounded-xl border border-slate-200 p-6">
          <div class="flex items-center justify-between mb-3">
            <div>
              <h3 class="text-sm font-bold text-slate-900">6-Month Circulation Activity</h3>
              <p class="text-xs text-slate-500">Monthly borrowings vs. returns across the library</p>
            </div>
            <RouterLink to="/admin/reports" class="text-xs font-semibold text-[#991B1B] hover:underline">
              Full Analytics &rarr;
            </RouterLink>
          </div>
          <LineChart
            title="Admin 6-month circulation trend"
            :labels="trendLabels"
            :series="trendSeries"
            empty-text="Circulation trend data will appear as loans are recorded."
          />
        </div>

        <div class="bg-white rounded-xl border border-slate-200 p-6">
          <h3 class="text-sm font-bold text-slate-900 mb-1">Inventory Health</h3>
          <p class="text-xs text-slate-500 mb-4">Active members: {{ summary.members?.active_members ?? 0 }} / {{ summary.members?.total_members ?? 0 }}</p>
          <DonutChart title="Admin inventory distribution" :slices="inventorySlices" center-label="Copies" />
        </div>
      </div>

      <!-- Inventory Breakdown & Quick Links -->
      <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        <div class="bg-white rounded-xl border border-slate-200 p-6">
          <h3 class="text-sm font-bold text-slate-900 mb-4">Physical Copy Status Breakdown</h3>
          <dl class="grid grid-cols-2 sm:grid-cols-3 gap-4 text-sm">
            <div class="p-3 rounded-lg bg-slate-50">
              <dt class="text-xs text-slate-500">Available</dt>
              <dd class="text-lg font-bold text-emerald-700 mt-0.5">{{ summary.inventory?.available_copies ?? 0 }}</dd>
            </div>
            <div class="p-3 rounded-lg bg-slate-50">
              <dt class="text-xs text-slate-500">Borrowed</dt>
              <dd class="text-lg font-bold text-indigo-700 mt-0.5">{{ summary.inventory?.borrowed_copies ?? 0 }}</dd>
            </div>
            <div class="p-3 rounded-lg bg-slate-50">
              <dt class="text-xs text-slate-500">Reserved Hold</dt>
              <dd class="text-lg font-bold text-purple-700 mt-0.5">{{ summary.inventory?.reserved_hold_copies ?? 0 }}</dd>
            </div>
            <div class="p-3 rounded-lg bg-slate-50">
              <dt class="text-xs text-slate-500">Maintenance</dt>
              <dd class="text-lg font-bold text-amber-700 mt-0.5">{{ summary.inventory?.maintenance_copies ?? 0 }}</dd>
            </div>
            <div class="p-3 rounded-lg bg-slate-50">
              <dt class="text-xs text-slate-500">Lost</dt>
              <dd class="text-lg font-bold text-rose-700 mt-0.5">{{ summary.inventory?.lost_copies ?? 0 }}</dd>
            </div>
            <div class="p-3 rounded-lg bg-slate-50">
              <dt class="text-xs text-slate-500">Active Members</dt>
              <dd class="text-lg font-bold text-slate-900 mt-0.5">
                {{ summary.members?.active_members ?? 0 }} / {{ summary.members?.total_members ?? 0 }}
              </dd>
            </div>
          </dl>
        </div>

        <div class="bg-white rounded-xl border border-slate-200 p-6">
          <h3 class="text-sm font-bold text-slate-900 mb-4">Quick Operations</h3>
          <div class="grid grid-cols-2 gap-3">
            <RouterLink
              to="/admin/circulation"
              class="rounded-xl border border-slate-200 hover:border-[#991B1B] p-4 text-left transition-colors flex items-start gap-3"
            >
              <div class="p-2 rounded-lg bg-rose-50 text-[#991B1B]">
                <AppIcon name="circulation" size-class="w-5 h-5" />
              </div>
              <div>
                <div class="text-sm font-semibold text-slate-900">Checkout & Return</div>
                <div class="text-xs text-slate-500 mt-0.5">Process physical copy loans and returns</div>
              </div>
            </RouterLink>
            <RouterLink
              to="/admin/books"
              class="rounded-xl border border-slate-200 hover:border-[#991B1B] p-4 text-left transition-colors flex items-start gap-3"
            >
              <div class="p-2 rounded-lg bg-slate-100 text-[#111C33]">
                <AppIcon name="book" size-class="w-5 h-5" />
              </div>
              <div>
                <div class="text-sm font-semibold text-slate-900">Catalog Management</div>
                <div class="text-xs text-slate-500 mt-0.5">Add books, authors, categories & publishers</div>
              </div>
            </RouterLink>
            <RouterLink
              to="/admin/inventory"
              class="rounded-xl border border-slate-200 hover:border-[#991B1B] p-4 text-left transition-colors flex items-start gap-3"
            >
              <div class="p-2 rounded-lg bg-emerald-50 text-emerald-700">
                <AppIcon name="inventory" size-class="w-5 h-5" />
              </div>
              <div>
                <div class="text-sm font-semibold text-slate-900">Physical Inventory</div>
                <div class="text-xs text-slate-500 mt-0.5">Register accession numbers & barcodes</div>
              </div>
            </RouterLink>
            <RouterLink
              to="/admin/fines"
              class="rounded-xl border border-slate-200 hover:border-[#991B1B] p-4 text-left transition-colors flex items-start gap-3"
            >
              <div class="p-2 rounded-lg bg-amber-50 text-amber-700">
                <AppIcon name="fines" size-class="w-5 h-5" />
              </div>
              <div>
                <div class="text-sm font-semibold text-slate-900">Fines & Payments</div>
                <div class="text-xs text-slate-500 mt-0.5">Record payments or waive fines</div>
              </div>
            </RouterLink>
          </div>
        </div>
      </div>
    </div>
  </div>
</template>
