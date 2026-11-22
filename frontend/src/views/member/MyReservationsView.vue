<script setup lang="ts">
import { onMounted, ref } from 'vue';
import { libraryApi } from '@/services/api/library.api';
import { useToastStore } from '@/stores/toast.store';
import { useFormatters } from '@/composables/useFormatters';
import StatusBadge from '@/components/ui/StatusBadge.vue';
import ConfirmDialog from '@/components/ui/ConfirmDialog.vue';
import PaginationBar from '@/components/shared/PaginationBar.vue';
import type { PaginationMeta, Reservation } from '@/types/library';

const toastStore = useToastStore();
const { formatDateTime } = useFormatters();
const reservations = ref<Reservation[]>([]);
const meta = ref<PaginationMeta | null>(null);
const page = ref(1);
const loading = ref(true);
const cancelTarget = ref<Reservation | null>(null);
const cancelling = ref(false);

async function loadReservations(targetPage = 1) {
  page.value = targetPage;
  loading.value = true;
  try {
    const res = await libraryApi.getReservations({ page: targetPage });
    reservations.value = res.data || [];
    meta.value = res.meta || null;
  } catch (err: any) {
    toastStore.error(err.message);
  } finally {
    loading.value = false;
  }
}

async function confirmCancel() {
  if (!cancelTarget.value) return;
  cancelling.value = true;
  try {
    await libraryApi.cancelReservation(cancelTarget.value.id);
    toastStore.success('Reservation cancelled.');
    cancelTarget.value = null;
    await loadReservations(page.value);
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
    <div>
      <h2 class="text-xl font-bold text-slate-900">My Book Reservations</h2>
      <p class="text-sm text-slate-500">Monitor your queue position and pickup hold windows.</p>
    </div>

    <div class="bg-white rounded-xl border border-slate-200 overflow-hidden">
      <div class="overflow-x-auto">
        <table class="w-full text-left border-collapse text-sm">
          <thead>
            <tr class="border-b border-slate-200 bg-slate-50 text-xs font-semibold uppercase text-slate-500">
              <th class="px-4 py-3">Book Title</th>
              <th class="px-4 py-3">Queue Position</th>
              <th class="px-4 py-3">Reserved / Hold Expiry</th>
              <th class="px-4 py-3">Status</th>
              <th class="px-4 py-3 text-right">Action</th>
            </tr>
          </thead>
          <tbody class="divide-y divide-slate-200">
            <tr v-if="loading">
              <td colspan="5" class="px-4 py-8 text-center text-slate-400">Loading your reservations...</td>
            </tr>
            <tr v-else-if="!reservations.length">
              <td colspan="5" class="px-4 py-8 text-center text-slate-500">You have no book reservations.</td>
            </tr>
            <tr v-for="r in reservations" :key="r.id" class="hover:bg-slate-50">
              <td class="px-4 py-3">
                <div class="font-semibold text-slate-900">{{ r.book?.title }}</div>
                <div v-if="r.fulfilled_copy" class="text-xs font-mono text-[#991B1B]">
                  Held Copy: {{ r.fulfilled_copy.accession_number }}
                </div>
              </td>
              <td class="px-4 py-3 font-bold text-slate-900">#{{ r.queue_position }}</td>
              <td class="px-4 py-3 text-xs text-slate-600">
                <div>Reserved: {{ formatDateTime(r.reservation_date) }}</div>
                <div v-if="r.expires_at" class="text-amber-700 font-semibold">
                  Pick up by: {{ formatDateTime(r.expires_at) }}
                </div>
              </td>
              <td class="px-4 py-3"><StatusBadge :status="r.status" /></td>
              <td class="px-4 py-3 text-right">
                <button
                  v-if="r.status === 'pending' || r.status === 'ready_for_pickup'"
                  type="button"
                  class="rounded-lg border border-rose-300 text-rose-700 hover:bg-rose-50 px-3 py-1 text-xs font-semibold"
                  @click="cancelTarget = r"
                >
                  Cancel
                </button>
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
      :message="`Cancel your reservation for &quot;${cancelTarget?.book?.title || 'this book'}&quot;? You will lose your current queue position.`"
      confirm-label="Cancel Reservation"
      :loading="cancelling"
      @confirm="confirmCancel"
      @cancel="cancelTarget = null"
    />
  </div>
</template>
