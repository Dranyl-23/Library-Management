<script setup lang="ts">
import { onMounted, ref } from 'vue';
import { libraryApi } from '@/services/api/library.api';
import { useToastStore } from '@/stores/toast.store';
import { useFormatters } from '@/composables/useFormatters';
import StatusBadge from '@/components/ui/StatusBadge.vue';
import ConfirmDialog from '@/components/ui/ConfirmDialog.vue';
import PaginationBar from '@/components/shared/PaginationBar.vue';
import TableSkeletonRows from '@/components/ui/TableSkeletonRows.vue';
import EmptyState from '@/components/ui/EmptyState.vue';
import type { PaginationMeta, Reservation } from '@/types/library';

const toastStore = useToastStore();
const { formatDateTime } = useFormatters();
const reservations = ref<Reservation[]>([]);
const meta = ref<PaginationMeta | null>(null);
const page = ref(1);
const loading = ref(true);
const loadError = ref('');
const cancelTarget = ref<Reservation | null>(null);
const cancelling = ref(false);

async function loadReservations(targetPage = 1) {
  page.value = targetPage;
  loading.value = true;
  loadError.value = '';
  try {
    const res = await libraryApi.getReservations({ page: targetPage });
    reservations.value = res.data || [];
    meta.value = res.meta || null;
  } catch (err: any) {
    loadError.value = err?.message || 'Unable to load reservations.';
    toastStore.error(loadError.value);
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
      <h2 class="font-display text-2xl font-semibold text-ink">My Book Reservations</h2>
      <p class="text-sm text-ink-muted">Monitor your queue position and pickup hold windows.</p>
    </div>

    <div class="card-editorial overflow-hidden">
      <div class="overflow-x-auto">
        <table class="w-full min-w-160 text-left border-collapse text-sm">
          <thead>
            <tr class="border-b border-black/[0.07] bg-[#fafafa] text-[11px] font-semibold uppercase tracking-wider text-ink-muted">
              <th class="px-4 py-3.5 whitespace-nowrap">Book Title</th>
              <th class="px-4 py-3.5 whitespace-nowrap">Queue Position</th>
              <th class="px-4 py-3.5 whitespace-nowrap">Reserved / Hold Expiry</th>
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
                  title="Unable to load reservations"
                  :description="loadError"
                  action-label="Retry"
                  @action="loadReservations(page)"
                />
              </td>
            </tr>
            <tr v-else-if="!reservations.length">
              <td colspan="5">
                <EmptyState
                  title="No book reservations yet"
                  description="Browse the catalog to reserve available or checked-out titles."
                />
              </td>
            </tr>
            <template v-else>
              <tr v-for="r in reservations" :key="r.id" class="hover:bg-surface/60 transition-colors">
                <td class="px-4 py-3">
                  <div class="font-semibold text-ink">{{ r.book?.title }}</div>
                  <div v-if="r.fulfilled_copy" class="text-xs font-mono text-teal-dark font-semibold">
                    Held Copy: {{ r.fulfilled_copy.accession_number }}
                  </div>
                </td>
                <td class="px-4 py-3 font-display font-bold text-ink whitespace-nowrap">#{{ r.queue_position }}</td>
                <td class="px-4 py-3 text-xs text-ink-muted whitespace-nowrap">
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
                    class="rounded-full border border-rose-300 text-rose-700 hover:bg-rose-50 px-3.5 py-1 text-xs font-semibold whitespace-nowrap cursor-pointer"
                    @click="cancelTarget = r"
                  >
                    Cancel
                  </button>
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
      :message="`Cancel your reservation for &quot;${cancelTarget?.book?.title || 'this book'}&quot;? You will lose your current queue position.`"
      confirm-label="Cancel Reservation"
      :loading="cancelling"
      @confirm="confirmCancel"
      @cancel="cancelTarget = null"
    />
  </div>
</template>
