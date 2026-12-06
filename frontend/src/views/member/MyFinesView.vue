<script setup lang="ts">
import { onMounted, ref } from 'vue';
import { libraryApi } from '@/services/api/library.api';
import { useToastStore } from '@/stores/toast.store';
import { useFormatters } from '@/composables/useFormatters';
import StatusBadge from '@/components/ui/StatusBadge.vue';
import BaseModal from '@/components/ui/BaseModal.vue';
import PaginationBar from '@/components/shared/PaginationBar.vue';
import type { Fine, PaginationMeta, Payment, PaymentIntent } from '@/types/library';

const toastStore = useToastStore();
const { formatCurrency, formatDateTime } = useFormatters();
const fines = ref<Fine[]>([]);
const meta = ref<PaginationMeta | null>(null);
const loading = ref(true);

const checkoutModalOpen = ref(false);
const activeIntent = ref<PaymentIntent | null>(null);
const activeFine = ref<Fine | null>(null);
const processingOnline = ref(false);

async function loadFines(page = 1) {
  loading.value = true;
  try {
    const res = await libraryApi.getFines({ page });
    fines.value = res.data || [];
    meta.value = res.meta || null;
  } catch (err: any) {
    toastStore.error(err.message);
  } finally {
    loading.value = false;
  }
}

async function downloadReceipt(payment: Payment) {
  try {
    const blob = await libraryApi.downloadPaymentReceipt(payment.id);
    const url = URL.createObjectURL(blob);
    const link = document.createElement('a');
    link.href = url;
    link.setAttribute('download', `receipt-${payment.reference_number || payment.id}.pdf`);
    document.body.appendChild(link);
    link.click();
    document.body.removeChild(link);
    URL.revokeObjectURL(url);
  } catch (err: any) {
    toastStore.error(err.message || 'Unable to download receipt PDF.');
  }
}

async function startOnlinePayment(fine: Fine) {
  processingOnline.value = true;
  activeFine.value = fine;
  try {
    const res = await libraryApi.initiateOnlinePayment(fine.id);
    activeIntent.value = res.data;
    checkoutModalOpen.value = true;
  } catch (err: any) {
    toastStore.error(err.message || 'Unable to initiate online checkout.');
  } finally {
    processingOnline.value = false;
  }
}

async function completeSandboxCheckout() {
  if (!activeIntent.value) return;
  processingOnline.value = true;
  try {
    await libraryApi.simulateSandboxPayment(activeIntent.value.id);
    toastStore.success('Online payment settled! Your official PDF receipt is now ready.');
    checkoutModalOpen.value = false;
    activeIntent.value = null;
    await loadFines(meta.value?.current_page || 1);
  } catch (err: any) {
    toastStore.error(err.message || 'Sandbox payment confirmation failed.');
  } finally {
    processingOnline.value = false;
  }
}

onMounted(() => loadFines(1));
</script>

<template>
  <div class="space-y-5">
    <div>
      <h2 class="font-display text-2xl font-semibold text-[#0b0b0c]">My Fines &amp; Payment History</h2>
      <p class="text-sm text-[#6a6e6e]">
        Review assessed overdue or damage fines, pay remaining balances online, and download official PDF payment receipts.
      </p>
    </div>

    <div class="card-editorial overflow-hidden">
      <div class="overflow-x-auto">
        <table class="w-full text-left border-collapse text-sm">
          <thead>
            <tr class="border-b border-black/[0.07] bg-[#fafafa] text-[11px] font-semibold uppercase tracking-wider text-[#6a6e6e]">
              <th class="px-4 py-3.5">Book &amp; Reason</th>
              <th class="px-4 py-3.5">Assessed Date</th>
              <th class="px-4 py-3.5">Total Fine</th>
              <th class="px-4 py-3.5">Paid &amp; Receipts</th>
              <th class="px-4 py-3.5">Balance Due</th>
              <th class="px-4 py-3.5">Status</th>
              <th class="px-4 py-3.5 text-right">Action</th>
            </tr>
          </thead>
          <tbody class="divide-y divide-black/[0.06]">
            <tr v-if="loading">
              <td colspan="7" class="px-4 py-8 text-center text-[#6a6e6e]">Loading your fines...</td>
            </tr>
            <tr v-else-if="!fines.length">
              <td colspan="7" class="px-4 py-8 text-center text-[#6a6e6e]">You have no fines on your account.</td>
            </tr>
            <tr v-for="f in fines" :key="f.id" class="hover:bg-[#f5f5f5]/60 transition-colors">
              <td class="px-4 py-3">
                <div class="font-semibold capitalize text-[#0b0b0c]">{{ f.reason }} Fine</div>
                <div class="text-xs text-[#6a6e6e]">{{ f.borrowing?.copy?.book?.title || 'Loan #' + f.borrowing_id }}</div>
              </td>
              <td class="px-4 py-3 text-xs text-[#6a6e6e]">{{ formatDateTime(f.assessed_at) }}</td>
              <td class="px-4 py-3 font-medium text-[#0b0b0c]">{{ formatCurrency(f.amount) }}</td>
              <td class="px-4 py-3">
                <div class="text-[#2fa179] font-semibold">{{ formatCurrency(f.paid_amount) }}</div>
                <div v-for="p in f.payments || []" :key="p.id" class="flex items-center gap-2 text-[11px] font-mono text-[#6a6e6e] mt-0.5">
                  <span :class="p.status === 'voided' ? 'line-through opacity-60' : ''">
                    {{ p.reference_number || 'Receipt #' + p.id }} &middot; {{ formatCurrency(p.amount) }} ({{ p.method }})
                  </span>
                  <button
                    type="button"
                    class="font-sans font-semibold text-[#0b0b0c] hover:underline cursor-pointer"
                    @click="downloadReceipt(p)"
                  >
                    PDF Receipt
                  </button>
                </div>
              </td>
              <td class="px-4 py-3 font-bold text-rose-600">{{ formatCurrency(f.remaining_balance) }}</td>
              <td class="px-4 py-3"><StatusBadge :status="f.status" /></td>
              <td class="px-4 py-3 text-right">
                <button
                  v-if="f.status === 'unpaid' || f.status === 'partially_paid'"
                  type="button"
                  :disabled="processingOnline"
                  class="btn-overtake-dark px-3.5 py-1.5 text-xs"
                  @click="startOnlinePayment(f)"
                >
                  Pay Online
                </button>
              </td>
            </tr>
          </tbody>
        </table>
      </div>
      <PaginationBar :meta="meta" @change="loadFines" />
    </div>

    <!-- Online Payment Gateway Checkout Modal -->
    <BaseModal :open="checkoutModalOpen" title="Online Fine Payment Checkout" @close="checkoutModalOpen = false">
      <div v-if="activeIntent" class="space-y-4 text-xs">
        <div class="rounded-2xl bg-[#f5f5f5] border border-black/[0.06] p-4 space-y-2.5">
          <div class="flex items-center justify-between">
            <span class="text-[#6a6e6e]">Payment Gateway Driver</span>
            <span class="font-bold uppercase text-[#0b0b0c]">{{ activeIntent.driver }}</span>
          </div>
          <div class="flex items-center justify-between">
            <span class="text-[#6a6e6e]">External Reference</span>
            <span class="font-mono font-bold text-[#0b0b0c]">{{ activeIntent.external_reference }}</span>
          </div>
          <div class="flex items-center justify-between">
            <span class="text-[#6a6e6e]">Server-Computed Amount Due</span>
            <span class="font-display text-lg font-bold text-[#122020]">{{ formatCurrency(activeIntent.amount) }}</span>
          </div>
          <div v-if="activeFine" class="text-[#6a6e6e] pt-2 border-t border-black/[0.06]">
            Fine #{{ activeFine.id }} &middot; {{ activeFine.borrowing?.copy?.book?.title || 'Library Fine' }}
          </div>
        </div>

        <div v-if="activeIntent.simulator_enabled" class="rounded-2xl bg-[#9efc65]/25 border border-[#2fa179]/30 p-3.5 text-[#122020]">
          <strong>Sandbox Mode Active:</strong> Confirming below triggers a signed HMAC-SHA256 webhook to settle this fine atomically and issue a downloadable PDF receipt.
        </div>

        <div class="flex justify-end gap-2 pt-2">
          <button
            type="button"
            class="btn-overtake-outline px-4 py-2 text-xs"
            @click="checkoutModalOpen = false"
          >
            Cancel
          </button>
          <button
            v-if="activeIntent.simulator_enabled"
            type="button"
            :disabled="processingOnline"
            class="btn-overtake-lime px-5 py-2 text-xs"
            @click="completeSandboxCheckout"
          >
            {{ processingOnline ? 'Confirming Webhook...' : 'Confirm Sandbox Online Payment' }}
          </button>
        </div>
      </div>
    </BaseModal>
  </div>
</template>
