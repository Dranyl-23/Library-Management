<script setup lang="ts">
import { onMounted, reactive, ref } from 'vue';
import { libraryApi } from '@/services/api/library.api';
import { useToastStore } from '@/stores/toast.store';
import { useFormatters } from '@/composables/useFormatters';
import StatusBadge from '@/components/ui/StatusBadge.vue';
import ConfirmDialog from '@/components/ui/ConfirmDialog.vue';
import PaginationBar from '@/components/shared/PaginationBar.vue';

const toastStore = useToastStore();
const { formatDateTime } = useFormatters();

const reservations = ref<any[]>([]);
const meta = ref<any>(null);
const loading = ref(true);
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
    <div class="flex items-center justify-between">
      <div>
        <h2 class="text-xl font-bold text-slate-900">Book Reservations Queue</h2>
        <p class="text-sm text-slate-500">Manage title-level reservation queues, pickup expiration holds, and checkout fulfillment.</p>
      </div>
      <select v-model="filters.status" class="rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-sm" @change="loadReservations(1)">
        <option value="">All Statuses</option>
        <option value="pending">Pending Queue</option>
        <option value="ready_for_pickup">Ready for Pickup</option>
        <option value="fulfilled">Fulfilled</option>
        <option value="cancelled">Cancelled</option>
        <option value="expired">Expired</option>
      </select>
    </div>

    <div class="bg-white rounded-xl border border-slate-200 overflow-hidden">
      <div class="overflow-x-auto">
        <table class="w-full text-left border-collapse text-sm">
          <thead>
            <tr class="border-b border-slate-200 bg-slate-50 text-xs font-semibold uppercase text-slate-500">
              <th class="px-4 py-3">Queue #</th>
              <th class="px-4 py-3">Member</th>
              <th class="px-4 py-3">Book Title & Held Copy</th>
              <th class="px-4 py-3">Reserved / Hold Expiry</th>
              <th class="px-4 py-3">Status</th>
              <th class="px-4 py-3 text-right">Actions</th>
            </tr>
          </thead>
          <tbody class="divide-y divide-slate-200">
            <tr v-if="loading">
              <td colspan="6" class="px-4 py-8 text-center text-slate-400">Loading reservations...</td>
            </tr>
            <tr v-else-if="!reservations.length">
              <td colspan="6" class="px-4 py-8 text-center text-slate-500">No reservations found.</td>
            </tr>
            <tr v-for="r in reservations" :key="r.id" class="hover:bg-slate-50">
              <td class="px-4 py-3 font-bold text-slate-900">#{{ r.queue_position }}</td>
              <td class="px-4 py-3">
                <div class="font-semibold text-slate-900">{{ r.member?.full_name }}</div>
                <div class="text-xs font-mono text-slate-500">{{ r.member?.member_number }}</div>
              </td>
              <td class="px-4 py-3">
                <div class="font-medium text-slate-900">{{ r.book?.title }}</div>
                <div v-if="r.fulfilled_copy" class="text-xs font-mono text-[#991B1B]">
                  Held Copy: {{ r.fulfilled_copy.accession_number }}
                </div>
              </td>
              <td class="px-4 py-3 text-xs text-slate-600">
                <div>Placed: {{ formatDateTime(r.reservation_date) }}</div>
                <div v-if="r.expires_at" class="text-amber-700 font-medium">Expires: {{ formatDateTime(r.expires_at) }}</div>
              </td>
              <td class="px-4 py-3"><StatusBadge :status="r.status" /></td>
              <td class="px-4 py-3 text-right space-x-2">
                <template v-if="r.status === 'pending' || r.status === 'ready_for_pickup'">
                  <button
                    type="button"
                    class="rounded-md bg-gradient-to-r from-[#991B1B] to-[#7F1D1D] hover:from-[#7F1D1D] hover:to-[#631515] text-white px-2.5 py-1 text-xs font-semibold"
                    @click="handleFulfill(r)"
                  >
                    Fulfill Checkout
                  </button>
                  <button
                    type="button"
                    class="rounded-md border border-rose-300 text-rose-700 hover:bg-rose-50 px-2.5 py-1 text-xs font-semibold"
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
