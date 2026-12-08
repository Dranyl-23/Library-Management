<script setup lang="ts">
import { computed, onMounted, ref } from 'vue';
import { libraryApi } from '@/services/api/library.api';
import { useToastStore } from '@/stores/toast.store';
import { useFormatters } from '@/composables/useFormatters';
import StatusBadge from '@/components/ui/StatusBadge.vue';
import BaseModal from '@/components/ui/BaseModal.vue';
import PaginationBar from '@/components/shared/PaginationBar.vue';
import TableSkeletonRows from '@/components/ui/TableSkeletonRows.vue';
import LoadingSpinner from '@/components/ui/LoadingSpinner.vue';
import EmptyState from '@/components/ui/EmptyState.vue';
import type { Fine, PaginationMeta, Payment, PaymentIntent } from '@/types/library';

const toastStore = useToastStore();
const { formatCurrency, formatDateTime } = useFormatters();
const fines = ref<Fine[]>([]);
const meta = ref<PaginationMeta | null>(null);
const loading = ref(true);
const loadError = ref('');
const currentPage = ref(1);

const checkoutModalOpen = ref(false);
const activeIntent = ref<PaymentIntent | null>(null);
const activeFine = ref<Fine | null>(null);
const processingFineId = ref<number | null>(null);
const confirmingSandbox = ref(false);
const downloadingPaymentId = ref<number | null>(null);

const safeCheckoutUrl = computed<string | null>(() => {
  const raw = activeIntent.value?.checkout_url;
  if (!raw || typeof window === 'undefined') return null;
  try {
    const parsed = new URL(raw, window.location.origin);
    if (parsed.protocol === 'https:' || parsed.origin === window.location.origin) {
      return parsed.toString();
    }
  } catch {
    return null;
  }
  return null;
});

async function loadFines(page = 1) {
  currentPage.value = page;
  loading.value = true;
  loadError.value = '';
  try {
    const res = await libraryApi.getFines({ page });
    fines.value = res.data || [];
    meta.value = res.meta || null;
  } catch (err: any) {
    loadError.value = err?.message || 'Unable to load your fines.';
    toastStore.error(loadError.value);
  } finally {
    loading.value = false;
  }
}

async function downloadReceipt(payment: Payment) {
  if (downloadingPaymentId.value === payment.id) return;
  downloadingPaymentId.value = payment.id;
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
  } finally {
    downloadingPaymentId.value = null;
  }
}

async function startOnlinePayment(fine: Fine) {
  if (processingFineId.value !== null) return;
  processingFineId.value = fine.id;
  activeFine.value = fine;
  try {
    const res = await libraryApi.initiateOnlinePayment(fine.id);
    activeIntent.value = res.data;
    checkoutModalOpen.value = true;
  } catch (err: any) {
    toastStore.error(err.message || 'Unable to initiate online checkout.');
  } finally {
    processingFineId.value = null;
  }
}

async function completeSandboxCheckout() {
  if (!activeIntent.value || confirmingSandbox.value) return;
  confirmingSandbox.value = true;
  try {
    await libraryApi.simulateSandboxPayment(activeIntent.value.id);
    toastStore.success('Online payment settled! Your official PDF receipt is now ready.');
    checkoutModalOpen.value = false;
    activeIntent.value = null;
    await loadFines(meta.value?.current_page || 1);
  } catch (err: any) {
    toastStore.error(err.message || 'Sandbox payment confirmation failed.');
  } finally {
    confirmingSandbox.value = false;
  }
}

onMounted(() => loadFines(1));
</script>

<template>
  <div class="space-y-5">
    <div>
      <h2 class="font-display text-2xl font-semibold text-ink">My Fines &amp; Payment History</h2>
      <p class="text-sm text-ink-muted">
        Review assessed overdue or damage fines, pay remaining balances online, and download official PDF payment receipts.
      </p>
    </div>

    <div class="card-editorial overflow-hidden">
      <div class="overflow-x-auto">
        <table class="w-full min-w-200 text-left border-collapse text-sm">
          <thead>
            <tr class="border-b border-black/[0.07] bg-[#fafafa] text-[11px] font-semibold uppercase tracking-wider text-ink-muted">
              <th class="px-4 py-3.5 whitespace-nowrap">Book &amp; Reason</th>
              <th class="px-4 py-3.5 whitespace-nowrap">Assessed Date</th>
              <th class="px-4 py-3.5 whitespace-nowrap">Total Fine</th>
              <th class="px-4 py-3.5 whitespace-nowrap">Paid &amp; Receipts</th>
              <th class="px-4 py-3.5 whitespace-nowrap">Balance Due</th>
              <th class="px-4 py-3.5 whitespace-nowrap">Status</th>
              <th class="px-4 py-3.5 text-right whitespace-nowrap">Action</th>
            </tr>
          </thead>
          <tbody class="divide-y divide-black/6">
            <TableSkeletonRows v-if="loading" :columns="7" :rows="4" />
            <tr v-else-if="loadError">
              <td colspan="7">
                <EmptyState
                  variant="error"
                  title="Unable to load fines"
                  :description="loadError"
                  action-label="Retry"
                  @action="loadFines(currentPage)"
                />
              </td>
            </tr>
            <tr v-else-if="!fines.length">
              <td colspan="7">
                <EmptyState
                  title="No fines on your account"
                  description="You're all clear! Any overdue or damage fines and receipts will appear here."
                />
              </td>
            </tr>
            <template v-else>
              <tr v-for="f in fines" :key="f.id" class="hover:bg-surface/60 transition-colors">
                <td class="px-4 py-3">
                  <div class="font-semibold capitalize text-ink">{{ f.reason }} Fine</div>
                  <div class="text-xs text-ink-muted">{{ f.borrowing?.copy?.book?.title || 'Loan #' + f.borrowing_id }}</div>
                </td>
                <td class="px-4 py-3 text-xs text-ink-muted whitespace-nowrap">{{ formatDateTime(f.assessed_at) }}</td>
                <td class="px-4 py-3 font-medium text-ink whitespace-nowrap">{{ formatCurrency(f.amount) }}</td>
                <td class="px-4 py-3">
                  <div class="text-teal-dark font-semibold whitespace-nowrap">{{ formatCurrency(f.paid_amount) }}</div>
                  <div v-for="p in f.payments || []" :key="p.id" class="flex flex-wrap items-center gap-2 text-[11px] font-mono text-ink-muted mt-0.5">
                    <span :class="p.status === 'voided' ? 'line-through opacity-60' : ''">
                      {{ p.reference_number || 'Receipt #' + p.id }} &middot; {{ formatCurrency(p.amount) }} ({{ p.method }})
                    </span>
                    <button
                      type="button"
                      :disabled="downloadingPaymentId === p.id"
                      class="inline-flex items-center gap-1 font-sans font-semibold text-ink hover:underline whitespace-nowrap shrink-0 disabled:opacity-50 cursor-pointer"
                      @click="downloadReceipt(p)"
                    >
                      <LoadingSpinner v-if="downloadingPaymentId === p.id" size-class="w-3 h-3" />
                      <span>{{ downloadingPaymentId === p.id ? 'Downloading...' : 'PDF Receipt' }}</span>
                    </button>
                  </div>
                </td>
                <td class="px-4 py-3 font-bold text-rose-600 whitespace-nowrap">{{ formatCurrency(f.remaining_balance) }}</td>
                <td class="px-4 py-3"><StatusBadge :status="f.status" /></td>
                <td class="px-4 py-3 text-right">
                  <button
                    v-if="f.status === 'unpaid' || f.status === 'partially_paid'"
                    type="button"
                    :disabled="processingFineId === f.id"
                    class="btn-overtake-dark px-3.5 py-1.5 text-xs"
                    @click="startOnlinePayment(f)"
                  >
                    <LoadingSpinner v-if="processingFineId === f.id" size-class="w-3 h-3 text-lime" />
                    <span>{{ processingFineId === f.id ? 'Starting...' : 'Pay Online' }}</span>
                  </button>
                </td>
              </tr>
            </template>
          </tbody>
        </table>
      </div>
      <PaginationBar :meta="meta" @change="loadFines" />
    </div>

    <!-- Online Payment Gateway Checkout Modal -->
    <BaseModal :open="checkoutModalOpen" title="Online Fine Payment Checkout" @close="checkoutModalOpen = false">
      <div v-if="activeIntent" class="space-y-4 text-xs">
        <div class="rounded-2xl bg-surface border border-black/6 p-4 space-y-2.5">
          <div class="flex items-center justify-between gap-3">
            <span class="text-ink-muted shrink-0">Payment Gateway Driver</span>
            <span class="font-bold uppercase text-ink text-right">{{ activeIntent.driver }}</span>
          </div>
          <div class="flex items-center justify-between gap-3">
            <span class="text-ink-muted shrink-0">External Reference</span>
            <span class="font-mono font-bold text-ink break-all text-right">{{ activeIntent.external_reference }}</span>
          </div>
          <div class="flex items-center justify-between gap-3">
            <span class="text-ink-muted shrink-0">Server-Computed Amount Due</span>
            <span class="font-display text-lg font-bold text-forest whitespace-nowrap">{{ formatCurrency(activeIntent.amount) }}</span>
          </div>
          <div v-if="activeFine" class="text-ink-muted pt-2 border-t border-black/6">
            Fine #{{ activeFine.id }} &middot; {{ activeFine.borrowing?.copy?.book?.title || 'Library Fine' }}
          </div>
        </div>

        <div v-if="activeIntent.simulator_enabled" class="rounded-2xl bg-lime/25 border border-teal/30 p-3.5 text-forest">
          <strong>Sandbox Mode Active:</strong> Confirming below triggers a signed HMAC-SHA256 webhook to settle this fine atomically and issue a downloadable PDF receipt.
        </div>
        <div v-else-if="safeCheckoutUrl" class="rounded-2xl bg-surface border border-black/8 p-3.5 text-ink-muted">
          Click below to complete your payment securely with the library's payment gateway. Once settled, your receipt will appear here automatically.
        </div>
        <div v-else class="rounded-2xl bg-amber-50 border border-amber-200 p-3.5 text-amber-900">
          Online payment checkout is currently unavailable for this gateway. Please settle this fine at the circulation desk.
        </div>

        <div class="flex flex-wrap justify-end gap-2 pt-2">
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
            :disabled="confirmingSandbox"
            class="btn-overtake-lime px-4 sm:px-5 py-2 text-xs"
            @click="completeSandboxCheckout"
          >
            <LoadingSpinner v-if="confirmingSandbox" size-class="w-3.5 h-3.5" />
            <span>{{ confirmingSandbox ? 'Confirming Webhook...' : 'Confirm Sandbox Online Payment' }}</span>
          </button>
          <a
            v-else-if="safeCheckoutUrl"
            :href="safeCheckoutUrl"
            target="_blank"
            rel="noopener noreferrer"
            class="btn-overtake-dark px-5 py-2 text-xs inline-flex items-center gap-1.5"
          >
            <span>Proceed to Payment Gateway</span>
            <span aria-hidden="true">&#8599;</span>
          </a>
        </div>
      </div>
    </BaseModal>
  </div>
</template>
