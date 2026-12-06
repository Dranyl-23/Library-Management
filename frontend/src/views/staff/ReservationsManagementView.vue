<script setup lang="ts">
import { onMounted, reactive, ref } from 'vue';
import { libraryApi } from '@/services/api/library.api';
import { useToastStore } from '@/stores/toast.store';
import { useFormatters } from '@/composables/useFormatters';
import StatusBadge from '@/components/ui/StatusBadge.vue';
import ConfirmDialog from '@/components/ui/ConfirmDialog.vue';
import CustomSelect from '@/components/ui/CustomSelect.vue';
import PaginationBar from '@/components/shared/PaginationBar.vue';

const toastStore = useToastStore();
const { formatDateTime } = useFormatters();

const reservations = ref<any[]>([]);
const meta = ref<any>(null);
const loading = ref(true);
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
  try {
    const res = await libraryApi.getReservations(filters);
    reservations.value = res.data || [];
    meta.value = res.meta || null;
  } catch (err: any) {
    toastStore.error(err.message);
  } finally {
    loading.value = false;
  }
}

async function handleFulfill(resItem: any) {
  try {
    await libraryApi.fulfillReservation(resItem.id);
    toastStore.success('Reservation fulfilled and converted into an active borrowing.');
    await loadReservations(filters.page);
  } catch (err: any) {
    toastStore.error(err.message);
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
        <h2 class="font-display text-2xl font-semibold text-[#0b0b0c]">Book Reservations Queue</h2>
        <p class="text-sm text-[#6a6e6e]">Manage title-level reservation queues, pickup expiration holds, and checkout fulfillment.</p>
      </div>
      <CustomSelect
        v-model="filters.status"
        :options="statusFilterOptions"
        variant="pill"
        align="right"
        aria-label="Filter reservations by status"
        min-width="min-w-[170px]"
        class="self-start sm:self-auto"
        @change="loadReservations(1)"
      />
    </div>

    <div class="card-editorial overflow-hidden">
      <div class="overflow-x-auto">
        <table class="w-full text-left border-collapse text-sm">
          <thead>
            <tr class="border-b border-black/[0.07] bg-[#fafafa] text-[11px] font-semibold uppercase tracking-wider text-[#6a6e6e]">
              <th class="px-4 py-3.5">Queue #</th>
              <th class="px-4 py-3.5">Member</th>
              <th class="px-4 py-3.5">Book Title &amp; Held Copy</th>
              <th class="px-4 py-3.5">Reserved / Hold Expiry</th>
              <th class="px-4 py-3.5">Status</th>
              <th class="px-4 py-3.5 text-right">Actions</th>
            </tr>
          </thead>
          <tbody class="divide-y divide-black/[0.06]">
            <tr v-if="loading">
              <td colspan="6" class="px-4 py-8 text-center text-[#6a6e6e]">Loading reservations...</td>
            </tr>
            <tr v-else-if="!reservations.length">
              <td colspan="6" class="px-4 py-8 text-center text-[#6a6e6e]">No reservations found.</td>
            </tr>
            <tr v-for="r in reservations" :key="r.id" class="hover:bg-[#f5f5f5]/60 transition-colors">
              <td class="px-4 py-3 font-display font-bold text-[#0b0b0c]">#{{ r.queue_position }}</td>
              <td class="px-4 py-3">
                <div class="font-semibold text-[#0b0b0c]">{{ r.member?.full_name }}</div>
                <div class="text-xs font-mono text-[#6a6e6e]">{{ r.member?.member_number }}</div>
              </td>
              <td class="px-4 py-3">
                <div class="font-medium text-[#0b0b0c]">{{ r.book?.title }}</div>
                <div v-if="r.fulfilled_copy" class="text-xs font-mono text-[#2fa179] font-semibold">
                  Held Copy: {{ r.fulfilled_copy.accession_number }}
                </div>
              </td>
              <td class="px-4 py-3 text-xs text-[#6a6e6e]">
                <div>Placed: {{ formatDateTime(r.reservation_date) }}</div>
                <div v-if="r.expires_at" class="text-amber-700 font-medium">Expires: {{ formatDateTime(r.expires_at) }}</div>
              </td>
              <td class="px-4 py-3"><StatusBadge :status="r.status" /></td>
              <td class="px-4 py-3 text-right space-x-1.5 whitespace-nowrap">
                <template v-if="r.status === 'pending' || r.status === 'ready_for_pickup'">
                  <button
                    type="button"
                    class="btn-overtake-dark px-3.5 py-1 text-xs"
                    @click="handleFulfill(r)"
                  >
                    Fulfill Checkout
                  </button>
                  <button
                    type="button"
                    class="rounded-full border border-rose-300 text-rose-700 hover:bg-rose-50 px-3 py-1 text-xs font-semibold cursor-pointer"
                    @click="requestCancel(r)"
                  >
                    Cancel
                  </button>
                </template>
              </td>
            </tr>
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
