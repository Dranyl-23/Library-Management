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
      <h2 class="text-xl font-bold text-slate-900">My Fines &amp; Payment History</h2>
      <p class="text-sm text-slate-500">
        Review assessed overdue or damage fines, pay remaining balances online, and download official PDF payment receipts.
      </p>
    </div>

    <div class="bg-white rounded-xl border border-slate-200 overflow-hidden">
      <div class="overflow-x-auto">
        <table class="w-full text-left border-collapse text-sm">
          <thead>
            <tr class="border-b border-slate-200 bg-slate-50 text-xs font-semibold uppercase text-slate-500">
              <th class="px-4 py-3">Book &amp; Reason</th>
              <th class="px-4 py-3">Assessed Date</th>
              <th class="px-4 py-3">Total Fine</th>
              <th class="px-4 py-3">Paid &amp; Receipts</th>
              <th class="px-4 py-3">Balance Due</th>
              <th class="px-4 py-3">Status</th>
              <th class="px-4 py-3 text-right">Action</th>
            </tr>
          </thead>
          <tbody class="divide-y divide-slate-200">
            <tr v-if="loading">
              <td colspan="7" class="px-4 py-8 text-center text-slate-400">Loading your fines...</td>
            </tr>
            <tr v-else-if="!fines.length">
              <td colspan="7" class="px-4 py-8 text-center text-slate-500">You have no fines on your account.</td>
            </tr>
            <tr v-for="f in fines" :key="f.id" class="hover:bg-slate-50">
              <td class="px-4 py-3">
                <div class="font-semibold capitalize text-slate-900">{{ f.reason }} Fine</div>
                <div class="text-xs text-slate-500">{{ f.borrowing?.copy?.book?.title || 'Loan #' + f.borrowing_id }}</div>
              </td>
              <td class="px-4 py-3 text-xs text-slate-600">{{ formatDateTime(f.assessed_at) }}</td>
              <td class="px-4 py-3 font-medium text-slate-900">{{ formatCurrency(f.amount) }}</td>
              <td class="px-4 py-3">
                <div class="text-emerald-700 font-medium">{{ formatCurrency(f.paid_amount) }}</div>
                <div v-for="p in f.payments || []" :key="p.id" class="flex items-center gap-2 text-[11px] font-mono text-slate-500 mt-0.5">
                  <span :class="p.status === 'voided' ? 'line-through text-slate-400' : ''">
                    {{ p.reference_number || 'Receipt #' + p.id }} &middot; {{ formatCurrency(p.amount) }} ({{ p.method }})
                  </span>
                  <button
                    type="button"
                    class="font-sans font-semibold text-indigo-700 hover:underline cursor-pointer"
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
                  class="rounded-lg bg-gradient-to-r from-[#991B1B] to-[#7F1D1D] hover:from-[#7F1D1D] hover:to-[#631515] text-white px-3 py-1.5 text-xs font-semibold disabled:opacity-50 cursor-pointer"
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
        <div class="rounded-xl bg-slate-50 border border-slate-200 p-4 space-y-2">
          <div class="flex items-center justify-between">
            <span class="text-slate-500">Payment Gateway Driver</span>
            <span class="font-bold uppercase text-slate-800">{{ activeIntent.driver }}</span>
          </div>
          <div class="flex items-center justify-between">
            <span class="text-slate-500">External Reference</span>
            <span class="font-mono font-bold text-slate-900">{{ activeIntent.external_reference }}</span>
          </div>
          <div class="flex items-center justify-between">
            <span class="text-slate-500">Server-Computed Amount Due</span>
            <span class="text-base font-extrabold text-[#991B1B]">{{ formatCurrency(activeIntent.amount) }}</span>
          </div>
          <div v-if="activeFine" class="text-slate-500 pt-1 border-t border-slate-200">
            Fine #{{ activeFine.id }} &middot; {{ activeFine.borrowing?.copy?.book?.title || 'Library Fine' }}
          </div>
        </div>

        <div v-if="activeIntent.simulator_enabled" class="rounded-lg bg-amber-50 border border-amber-200 p-3 text-amber-900">
          <strong>Sandbox Mode Active:</strong> Confirming below triggers a signed HMAC-SHA256 webhook to settle this fine atomically and issue a downloadable PDF receipt.
        </div>

        <div class="flex justify-end gap-2 pt-2">
          <button
            type="button"
            class="rounded-lg border border-slate-300 px-4 py-2 text-xs font-semibold text-slate-700"
            @click="checkoutModalOpen = false"
          >
            Cancel
          </button>
          <button
            v-if="activeIntent.simulator_enabled"
            type="button"
            :disabled="processingOnline"
            class="rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white px-4 py-2 text-xs font-semibold disabled:opacity-50 cursor-pointer"
            @click="completeSandboxCheckout"
          >
            {{ processingOnline ? 'Confirming Webhook...' : 'Confirm Sandbox Online Payment' }}
          </button>
        </div>
      </div>
    </BaseModal>
  </div>
</template>
