<script setup lang="ts">
import { onMounted, reactive, ref } from 'vue';
import { libraryApi } from '@/services/api/library.api';
import { useAuthStore } from '@/stores/auth.store';
import { useToastStore } from '@/stores/toast.store';
import { useFormatters } from '@/composables/useFormatters';
import StatusBadge from '@/components/ui/StatusBadge.vue';
import ConfirmDialog from '@/components/ui/ConfirmDialog.vue';
import CustomSelect from '@/components/ui/CustomSelect.vue';
import PaginationBar from '@/components/shared/PaginationBar.vue';
import TableSkeletonRows from '@/components/ui/TableSkeletonRows.vue';
import EmptyState from '@/components/ui/EmptyState.vue';
import LoadingSpinner from '@/components/ui/LoadingSpinner.vue';

const authStore = useAuthStore();
const toastStore = useToastStore();
const { formatDateTime } = useFormatters();

const reservations = ref<any[]>([]);
const meta = ref<any>(null);
const loading = ref(true);
const loadError = ref<string | null>(null);
const fulfillingId = ref<number | null>(null);
const statusFilterOptions = [
  { value: '', label: 'All Statuses' },
  { value: 'pending', label: 'Pending Queue' },
  { value: 'ready_for_pickup', label: 'Ready for Pickup' },
  { value: 'fulfilled', label: 'Fulfilled' },
  { value: 'cancelled', label: 'Cancelled' },
  { value: 'expired', label: 'Expired' },
];

const filters = reactive({ status: '', page: 1 });
const cancelTarget = ref<any>(null);
const cancelling = ref(false);

async function loadReservations(page = 1) {
  filters.page = page;
  loading.value = true;
  loadError.value = null;
  try {
    const res = await libraryApi.getReservations(filters);
    reservations.value = res.data || [];
    meta.value = res.meta || null;
  } catch (err: any) {
    const message = err.message || 'Unable to load reservations.';
    loadError.value = message;
    toastStore.error(message);
  } finally {
    loading.value = false;
  }
}

async function handleFulfill(resItem: any) {
  fulfillingId.value = resItem.id;
  try {
    await libraryApi.fulfillReservation(resItem.id);
    toastStore.success('Reservation fulfilled and converted into an active borrowing.');
    await loadReservations(filters.page);
  } catch (err: any) {
    toastStore.error(err.message);
  } finally {
    fulfillingId.value = null;
  }
}

function requestCancel(resItem: any) {
  cancelTarget.value = resItem;
}

async function confirmCancel() {
  if (!cancelTarget.value) return;
  cancelling.value = true;
  try {
    await libraryApi.cancelReservation(cancelTarget.value.id);
    toastStore.success('Reservation cancelled and queue updated.');
    cancelTarget.value = null;
    await loadReservations(filters.page);
  } catch (err: any) {
    toastStore.error(err.message);
  } finally {
    cancelling.value = false;
  }
}

onMounted(() => loadReservations(1));
</script>

<template>
  <div class="space-y-5">
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
      <div>
        <h2 class="font-display text-2xl font-semibold text-ink">Book Reservations Queue</h2>
        <p class="text-sm text-ink-muted">Manage title-level reservation queues, pickup expiration holds, and checkout fulfillment.</p>
      </div>
      <CustomSelect
        v-model="filters.status"
        :options="statusFilterOptions"
        variant="pill"
        align="right"
        aria-label="Filter reservations by status"
        min-width="sm:min-w-42.5"
        class="w-full sm:w-auto sm:self-auto"
        @change="loadReservations(1)"
      />
    </div>

    <div class="card-editorial overflow-hidden">
      <div class="overflow-x-auto">
        <table class="w-full min-w-210 text-left border-collapse text-sm">
          <thead>
            <tr class="border-b border-black/[0.07] bg-[#fafafa] text-[11px] font-semibold uppercase tracking-wider text-ink-muted">
              <th class="px-4 py-3.5 whitespace-nowrap">Queue #</th>
              <th class="px-4 py-3.5 whitespace-nowrap">Member</th>
              <th class="px-4 py-3.5 whitespace-nowrap">Book Title &amp; Held Copy</th>
              <th class="px-4 py-3.5 whitespace-nowrap">Reserved / Hold Expiry</th>
              <th class="px-4 py-3.5 whitespace-nowrap">Status</th>
              <th class="px-4 py-3.5 text-right whitespace-nowrap">Actions</th>
            </tr>
          </thead>
          <tbody class="divide-y divide-black/6">
            <TableSkeletonRows v-if="loading" :columns="6" :rows="6" />
            <tr v-else-if="loadError">
              <td colspan="6" class="p-4">
                <EmptyState
                  variant="error"
                  compact
                  title="Failed to load reservations"
                  :description="loadError"
                  action-label="Retry"
                  @action="loadReservations(filters.page)"
                />
              </td>
            </tr>
            <tr v-else-if="!reservations.length">
              <td colspan="6" class="p-4">
                <EmptyState
                  compact
                  title="No reservations found"
                  :description="filters.status ? 'Try switching to All Statuses to view other queue entries.' : 'Member title reservations will appear here once placed.'"
                  :action-label="filters.status ? 'Show All Statuses' : undefined"
                  @action="filters.status = ''; loadReservations(1)"
                />
              </td>
            </tr>
            <template v-else>
              <tr v-for="r in reservations" :key="r.id" class="hover:bg-surface/60 transition-colors">
                <td class="px-4 py-3 font-display font-bold text-ink whitespace-nowrap">#{{ r.queue_position }}</td>
                <td class="px-4 py-3">
                  <div class="font-semibold text-ink">{{ r.member?.full_name }}</div>
                  <div class="text-xs font-mono text-ink-muted">{{ r.member?.member_number }}</div>
                </td>
                <td class="px-4 py-3">
                  <div class="font-medium text-ink">{{ r.book?.title }}</div>
                  <div v-if="r.fulfilled_copy" class="text-xs font-mono text-teal-dark font-semibold">
                    Held Copy: {{ r.fulfilled_copy.accession_number }}
                  </div>
                </td>
                <td class="px-4 py-3 text-xs text-ink-muted whitespace-nowrap">
                  <div>Placed: {{ formatDateTime(r.reservation_date) }}</div>
                  <div v-if="r.expires_at" class="text-amber-700 font-medium">Expires: {{ formatDateTime(r.expires_at) }}</div>
                </td>
                <td class="px-4 py-3"><StatusBadge :status="r.status" /></td>
                <td class="px-4 py-3 text-right space-x-1.5 whitespace-nowrap">
                  <template v-if="authStore.hasPermission('reservations.manage') && (r.status === 'pending' || r.status === 'ready_for_pickup')">
                    <button
                      type="button"
                      :disabled="fulfillingId === r.id"
                      class="btn-overtake-dark inline-flex items-center gap-1 px-3.5 py-1 text-xs disabled:opacity-50"
                      @click="handleFulfill(r)"
                    >
                      <LoadingSpinner v-if="fulfillingId === r.id" size="xs" />
                      {{ fulfillingId === r.id ? 'Fulfilling...' : 'Fulfill Checkout' }}
                    </button>
                    <button
                      type="button"
                      class="rounded-full border border-rose-300 text-rose-700 hover:bg-rose-50 px-3 py-1 text-xs font-semibold whitespace-nowrap cursor-pointer"
                      @click="requestCancel(r)"
                    >
                      Cancel
                    </button>
                  </template>
                </td>
              </tr>
            </template>
          </tbody>
        </table>
      </div>
      <PaginationBar :meta="meta" @change="loadReservations" />
    </div>

    <ConfirmDialog
      :open="Boolean(cancelTarget)"
      title="Cancel Reservation"
      :message="`Cancel reservation for ${cancelTarget?.member?.full_name || 'this member'} on &quot;${cancelTarget?.book?.title || 'this book'}&quot;? Any held copy will be released or reassigned to the next member in queue.`"
      confirm-label="Cancel Reservation"
      :loading="cancelling"
      @confirm="confirmCancel"
      @cancel="cancelTarget = null"
    />
  </div>
</template>
