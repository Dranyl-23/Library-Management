<script setup lang="ts">
import { computed, onMounted, reactive, ref } from 'vue';
import { libraryApi } from '@/services/api/library.api';
import { useAuthStore } from '@/stores/auth.store';
import { useToastStore } from '@/stores/toast.store';
import { useSettingsStore } from '@/stores/settings.store';
import { useFormatters } from '@/composables/useFormatters';
import StatusBadge from '@/components/ui/StatusBadge.vue';
import BaseModal from '@/components/ui/BaseModal.vue';
import CustomSelect from '@/components/ui/CustomSelect.vue';
import WavyText from '@/components/ui/WavyText.vue';
import PaginationBar from '@/components/shared/PaginationBar.vue';
import TableSkeletonRows from '@/components/ui/TableSkeletonRows.vue';
import EmptyState from '@/components/ui/EmptyState.vue';
import LoadingSpinner from '@/components/ui/LoadingSpinner.vue';

const authStore = useAuthStore();
const toastStore = useToastStore();
const settingsStore = useSettingsStore();
const { formatCurrency, formatDateTime } = useFormatters();

const fines = ref<any[]>([]);
const borrowings = ref<any[]>([]);
const statusFilterOptions = [
  { value: '', label: 'All Fine Statuses' },
  { value: 'unpaid', label: 'Unpaid' },
  { value: 'partially_paid', label: 'Partially Paid' },
  { value: 'paid', label: 'Paid' },
  { value: 'waived', label: 'Waived' },
];
const borrowingOptions = computed(() =>
  borrowings.value.map((b) => ({
    value: b.id,
    label: `#${b.id} — ${b.member?.full_name}`,
    sublabel: `${b.copy?.book?.title || 'Book'} / ${b.copy?.accession_number || ''}`,
  }))
);
const fineReasonOptions = [
  { value: 'damaged', label: 'Damaged Book' },
  { value: 'lost', label: 'Lost Book' },
  { value: 'overdue', label: 'Overdue Adjustment' },
];
const paymentMethodOptions = [
  { value: 'cash', label: 'Cash' },
  { value: 'card', label: 'Card' },
  { value: 'online', label: 'Online / E-Wallet' },
  { value: 'bank_transfer', label: 'Bank Transfer' },
];
const meta = ref<any>(null);
const loading = ref(true);
const loadError = ref<string | null>(null);
const openingAssessModal = ref(false);
const downloadingPaymentId = ref<number | null>(null);
const filters = reactive({ status: '', page: 1 });

const paymentModalOpen = ref(false);
const waiveModalOpen = ref(false);
const assessModalOpen = ref(false);
const voidModalOpen = ref(false);
const selectedFine = ref<any>(null);
const selectedPayment = ref<any>(null);
const processing = ref(false);
const formErrors = ref<Record<string, string[]>>({});

const paymentForm = reactive({
  amount: '',
  method: 'cash',
  reference_number: '',
});

const waiveForm = reactive({
  waiver_remarks: '',
});

const voidForm = reactive({
  void_reason: '',
});

const assessForm = reactive({
  borrowing_id: '',
  reason: 'damaged',
  amount: '',
});

async function loadFines(page = 1) {
  filters.page = page;
  loading.value = true;
  loadError.value = null;
  try {
    const res = await libraryApi.getFines(filters);
    fines.value = res.data || [];
    meta.value = res.meta || null;
  } catch (err: any) {
    const message = err.message || 'Unable to load fine records.';
    loadError.value = message;
    toastStore.error(message);
  } finally {
    loading.value = false;
  }
}

async function openAssessModal() {
  openingAssessModal.value = true;
  formErrors.value = {};
  assessForm.reason = 'damaged';
  assessForm.amount = '';
  try {
    const res = await libraryApi.getBorrowings({ per_page: 100 });
    borrowings.value = res.data || [];
    assessForm.borrowing_id = borrowings.value[0]?.id || '';
    assessModalOpen.value = true;
  } catch (err: any) {
    toastStore.error(err.message);
  } finally {
    openingAssessModal.value = false;
  }
}

async function submitAssessFine() {
  processing.value = true;
  formErrors.value = {};
  try {
    await libraryApi.assessFine({
      borrowing_id: assessForm.borrowing_id,
      reason: assessForm.reason,
      amount: assessForm.amount,
    });
    toastStore.success('Manual fine assessed and logged.');
    assessModalOpen.value = false;
    await loadFines(1);
  } catch (err: any) {
    formErrors.value = err.validationErrors || {};
    toastStore.error(err.message);
  } finally {
    processing.value = false;
  }
}

function openPayment(fine: any) {
  selectedFine.value = fine;
  formErrors.value = {};
  paymentForm.amount = fine.remaining_balance;
  paymentForm.method = 'cash';
  paymentForm.reference_number = `OR-${Date.now()}`;
  paymentModalOpen.value = true;
}

async function submitPayment() {
  if (!selectedFine.value) return;
  processing.value = true;
  formErrors.value = {};
  try {
    const res = await libraryApi.recordFinePayment(selectedFine.value.id, paymentForm);
    const createdPayment = res?.data;
    const shouldAutoOpenReceipt = Boolean(
      authStore.user?.preferences?.desk_auto_print_receipt && createdPayment?.id
    );
    toastStore.success(
      shouldAutoOpenReceipt
        ? 'Payment recorded — opening receipt preview.'
        : 'Payment recorded and fine balance updated.'
    );
    paymentModalOpen.value = false;
    await Promise.all([
      loadFines(filters.page),
      shouldAutoOpenReceipt && createdPayment
        ? openReceiptPreview(createdPayment)
        : Promise.resolve(),
    ]);
  } catch (err: any) {
    formErrors.value = err.validationErrors || {};
    toastStore.error(err.message);
  } finally {
    processing.value = false;
  }
}

function openWaive(fine: any) {
  selectedFine.value = fine;
  formErrors.value = {};
  waiveForm.waiver_remarks = '';
  waiveModalOpen.value = true;
}

async function submitWaive() {
  if (!selectedFine.value) return;
  processing.value = true;
  formErrors.value = {};
  try {
    await libraryApi.waiveFine(selectedFine.value.id, waiveForm);
    toastStore.success('Fine waived and recorded in audit trail.');
    waiveModalOpen.value = false;
    await loadFines(filters.page);
  } catch (err: any) {
    formErrors.value = err.validationErrors || {};
    toastStore.error(err.message);
  } finally {
    processing.value = false;
  }
}

function openVoidPayment(payment: any) {
  selectedPayment.value = payment;
  formErrors.value = {};
  voidForm.void_reason = '';
  voidModalOpen.value = true;
}

async function submitVoidPayment() {
  if (!selectedPayment.value) return;
  processing.value = true;
  formErrors.value = {};
  try {
    await libraryApi.voidPayment(selectedPayment.value.id, voidForm);
    toastStore.success('Payment voided and fine balance recalculated.');
    voidModalOpen.value = false;
    await loadFines(filters.page);
  } catch (err: any) {
    formErrors.value = err.validationErrors || {};
    toastStore.error(err.message);
  } finally {
    processing.value = false;
  }
}

function triggerBlobDownload(blob: Blob, filename: string) {
  const url = URL.createObjectURL(blob);
  const link = document.createElement('a');
  link.href = url;
  link.setAttribute('download', filename);
  document.body.appendChild(link);
  link.click();
  document.body.removeChild(link);
  URL.revokeObjectURL(url);
}

async function openReceiptPreview(payment: { id: number; reference_number?: string | null }) {
  downloadingPaymentId.value = payment.id;
  try {
    const blob = await libraryApi.downloadPaymentReceipt(payment.id);
    const filename = `receipt-${payment.reference_number || payment.id}.pdf`;
    const url = URL.createObjectURL(blob);
    const popup = window.open(url, '_blank', 'noopener,noreferrer');
    if (popup) {
      setTimeout(() => URL.revokeObjectURL(url), 60_000);
    } else {
      URL.revokeObjectURL(url);
      triggerBlobDownload(blob, filename);
    }
  } catch (err: any) {
    toastStore.error(err.message || 'Unable to open payment receipt.');
  } finally {
    downloadingPaymentId.value = null;
  }
}

async function downloadReceipt(payment: any) {
  downloadingPaymentId.value = payment.id;
  try {
    const blob = await libraryApi.downloadPaymentReceipt(payment.id);
    triggerBlobDownload(blob, `receipt-${payment.reference_number || payment.id}.pdf`);
  } catch (err: any) {
    toastStore.error(err.message || 'Unable to download receipt PDF.');
  } finally {
    downloadingPaymentId.value = null;
  }
}

onMounted(() => loadFines(1));
</script>

<template>
  <div class="space-y-5">
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
      <div>
        <h2 class="font-display text-2xl font-semibold text-ink">Fines &amp; Payments Processing</h2>
        <p class="text-sm text-ink-muted">Audit policy-calculated overdue/damage fines, assess manual fines, collect partial or full payments, and issue receipts.</p>
      </div>
      <div class="flex flex-wrap items-center gap-2 w-full sm:w-auto">
        <CustomSelect
          v-model="filters.status"
          :options="statusFilterOptions"
          variant="pill"
          aria-label="Filter by fine status"
          min-width="sm:min-w-41.25"
          @change="loadFines(1)"
        />
        <button
          v-if="authStore.hasPermission('fines.assess')"
          type="button"
          :disabled="openingAssessModal"
          class="btn-overtake-dark inline-flex items-center gap-1.5 px-5 py-2 text-xs disabled:opacity-50"
          @click="openAssessModal"
        >
          <LoadingSpinner v-if="openingAssessModal" size="xs" />
          <WavyText v-else text="+ Assess Manual Fine" />
          <span v-if="openingAssessModal">Loading Loans...</span>
        </button>
      </div>
    </div>

    <div class="card-editorial overflow-hidden">
      <div class="overflow-x-auto">
        <table class="w-full min-w-210 text-left border-collapse text-sm">
          <thead>
            <tr class="border-b border-black/[0.07] bg-[#fafafa] text-[11px] font-semibold uppercase tracking-wider text-ink-muted">
              <th class="px-4 py-3.5 whitespace-nowrap">Member</th>
              <th class="px-4 py-3.5 whitespace-nowrap">Reason &amp; Book Copy</th>
              <th class="px-4 py-3.5 whitespace-nowrap">Total Fine</th>
              <th class="px-4 py-3.5 whitespace-nowrap">Remaining Balance</th>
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
                  title="Failed to load fines ledger"
                  :description="loadError"
                  action-label="Retry"
                  @action="loadFines(filters.page)"
                />
              </td>
            </tr>
            <tr v-else-if="!fines.length">
              <td colspan="6" class="p-4">
                <EmptyState
                  compact
                  title="No fine records found"
                  :description="filters.status ? 'Try switching to All Fine Statuses.' : 'Policy-calculated overdue or manual fines will appear here.'"
                  :action-label="filters.status ? 'Show All Statuses' : undefined"
                  @action="filters.status = ''; loadFines(1)"
                />
              </td>
            </tr>
            <template v-else>
              <tr v-for="f in fines" :key="f.id" class="hover:bg-surface/60 transition-colors">
                <td class="px-4 py-3">
                  <div class="font-semibold text-ink">{{ f.member?.full_name }}</div>
                  <div class="text-xs font-mono text-ink-muted">{{ f.member?.member_number }}</div>
                </td>
                <td class="px-4 py-3">
                  <div class="font-medium capitalize text-ink">{{ f.reason }} Fine</div>
                  <div class="text-xs text-ink-muted">
                    {{ f.borrowing?.copy?.book?.title || 'Loan #' + f.borrowing_id }} &middot; {{ formatDateTime(f.assessed_at) }}
                  </div>
                  <div v-if="f.payments?.length" class="mt-1.5 space-y-1">
                    <div
                      v-for="p in f.payments"
                      :key="p.id"
                      class="flex flex-wrap items-center gap-2 text-[11px] font-mono text-ink-muted"
                      :class="p.status === 'voided' ? 'opacity-75 line-through' : ''"
                    >
                      <span>{{ p.reference_number || 'PAY-' + p.id }} &middot; {{ formatCurrency(p.amount) }} ({{ p.method }})</span>
                      <button
                        type="button"
                        :disabled="downloadingPaymentId === p.id"
                        class="inline-flex items-center gap-1 font-sans font-semibold text-ink hover:underline no-underline whitespace-nowrap shrink-0 disabled:opacity-50 cursor-pointer"
                        @click="downloadReceipt(p)"
                      >
                        <LoadingSpinner v-if="downloadingPaymentId === p.id" size="xs" />
                        {{ downloadingPaymentId === p.id ? 'Generating...' : 'PDF Receipt' }}
                      </button>
                      <span v-if="p.status === 'voided'" class="no-underline text-rose-600 font-sans font-semibold whitespace-nowrap">[Voided]</span>
                      <button
                        v-else-if="authStore.hasPermission('fines.void_payment') && f.status !== 'waived'"
                        type="button"
                        class="font-sans font-semibold text-rose-600 hover:underline whitespace-nowrap shrink-0 cursor-pointer"
                        @click="openVoidPayment(p)"
                      >
                        Void
                      </button>
                    </div>
                  </div>
                </td>
                <td class="px-4 py-3 font-semibold text-ink whitespace-nowrap">{{ formatCurrency(f.amount) }}</td>
                <td class="px-4 py-3 font-bold text-rose-600 whitespace-nowrap">{{ formatCurrency(f.remaining_balance) }}</td>
                <td class="px-4 py-3"><StatusBadge :status="f.status" /></td>
                <td class="px-4 py-3 text-right space-x-1.5 whitespace-nowrap">
                  <template v-if="f.status === 'unpaid' || f.status === 'partially_paid'">
                    <button
                      v-if="authStore.hasPermission('fines.collect_payment')"
                      type="button"
                      class="btn-overtake-lime px-3.5 py-1 text-xs"
                      @click="openPayment(f)"
                    >
                      Record Payment
                    </button>
                    <button
                      v-if="authStore.hasPermission('fines.waive')"
                      type="button"
                      class="rounded-full bg-lilac/50 hover:bg-lilac text-ink px-3 py-1 text-xs font-semibold whitespace-nowrap transition-colors cursor-pointer"
                      @click="openWaive(f)"
                    >
                      Waive
                    </button>
                  </template>
                </td>
              </tr>
            </template>
          </tbody>
        </table>
      </div>
      <PaginationBar :meta="meta" @change="loadFines" />
    </div>

    <!-- Assess Manual Fine Modal -->
    <BaseModal :open="assessModalOpen" title="Assess Manual Fine" @close="assessModalOpen = false">
      <form class="space-y-4" @submit.prevent="submitAssessFine">
        <div>
          <span class="block text-xs font-semibold text-ink mb-1">Borrowing Transaction</span>
          <CustomSelect
            v-model="assessForm.borrowing_id"
            :options="borrowingOptions"
            searchable
            min-width="w-full"
            aria-label="Borrowing transaction"
          />
          <p v-if="formErrors.borrowing_id" class="text-xs text-rose-600 mt-1">{{ formErrors.borrowing_id[0] }}</p>
        </div>
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
          <div>
            <span class="block text-xs font-semibold text-ink mb-1">Fine Reason</span>
            <CustomSelect
              v-model="assessForm.reason"
              :options="fineReasonOptions"
              min-width="w-full"
              aria-label="Fine reason"
            />
            <p v-if="formErrors.reason" class="text-xs text-rose-600 mt-1">{{ formErrors.reason[0] }}</p>
          </div>
          <div>
            <label for="assess-fine-amount" class="block text-xs font-semibold text-ink mb-1">Amount ({{ settingsStore.currencySymbol }})</label>
            <input
              id="assess-fine-amount"
              v-model="assessForm.amount"
              type="number"
              step="0.01"
              min="0.01"
              required
              placeholder="0.00"
              class="w-full rounded-xl border border-black/14 bg-surface/50 focus:bg-white focus:border-ink px-3.5 py-2 text-sm focus:outline-none"
            />
            <p v-if="formErrors.amount" class="text-xs text-rose-600 mt-1">{{ formErrors.amount[0] }}</p>
          </div>
        </div>
        <div class="flex flex-wrap justify-end gap-2">
          <button type="button" class="btn-overtake-outline px-4 py-2 text-xs" @click="assessModalOpen = false">
            Cancel
          </button>
          <button type="submit" :disabled="processing" class="btn-overtake-dark inline-flex items-center gap-1.5 px-5 py-2 text-xs disabled:opacity-50">
            <LoadingSpinner v-if="processing" size="xs" />
            {{ processing ? 'Assessing...' : 'Assess Fine' }}
          </button>
        </div>
      </form>
    </BaseModal>

    <BaseModal :open="paymentModalOpen" title="Record Fine Payment" @close="paymentModalOpen = false">
      <form class="space-y-4" @submit.prevent="submitPayment">
        <div v-if="selectedFine" class="rounded-2xl bg-surface border border-black/8 p-3.5 text-xs text-ink-muted space-y-0.5">
          <div><span class="font-semibold text-ink">Member:</span> {{ selectedFine.member?.full_name }}</div>
          <div><span class="font-semibold text-ink">Remaining Balance:</span> {{ formatCurrency(selectedFine.remaining_balance) }}</div>
        </div>
        <div>
          <label for="payment-amount-input" class="block text-xs font-semibold text-ink mb-1">Amount Paid ({{ settingsStore.currencySymbol }})</label>
          <input id="payment-amount-input" v-model="paymentForm.amount" type="number" step="0.01" min="0.01" required class="w-full rounded-xl border border-black/14 bg-surface/50 focus:bg-white focus:border-ink px-3.5 py-2 text-sm focus:outline-none" />
          <p v-if="formErrors.amount" class="text-xs text-rose-600 mt-1">{{ formErrors.amount[0] }}</p>
        </div>
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
          <div>
            <span class="block text-xs font-semibold text-ink mb-1">Payment Method</span>
            <CustomSelect
              v-model="paymentForm.method"
              :options="paymentMethodOptions"
              min-width="w-full"
              aria-label="Payment method"
            />
          </div>
          <div>
            <label for="payment-ref-input" class="block text-xs font-semibold text-ink mb-1">Receipt Reference #</label>
            <input id="payment-ref-input" v-model="paymentForm.reference_number" type="text" class="w-full rounded-xl border border-black/14 bg-surface/50 focus:bg-white focus:border-ink px-3.5 py-2 text-sm focus:outline-none" />
            <p v-if="formErrors.reference_number" class="text-xs text-rose-600 mt-1">{{ formErrors.reference_number[0] }}</p>
          </div>
        </div>
        <div class="flex flex-wrap justify-end gap-2">
          <button type="button" class="btn-overtake-outline px-4 py-2 text-xs" @click="paymentModalOpen = false">
            Cancel
          </button>
          <button type="submit" :disabled="processing" class="btn-overtake-lime inline-flex items-center gap-1.5 px-5 py-2 text-xs disabled:opacity-50">
            <LoadingSpinner v-if="processing" size="xs" />
            {{ processing ? 'Recording...' : 'Confirm Payment' }}
          </button>
        </div>
      </form>
    </BaseModal>

    <BaseModal :open="waiveModalOpen" title="Waive Fine (Administrator Authorization)" @close="waiveModalOpen = false">
      <form class="space-y-4" @submit.prevent="submitWaive">
        <div>
          <label for="waive-remarks-input" class="block text-xs font-semibold text-ink mb-1">Mandatory Waiver Justification</label>
          <textarea id="waive-remarks-input" v-model="waiveForm.waiver_remarks" rows="3" required minlength="3" class="w-full rounded-xl border border-black/14 bg-surface/50 focus:bg-white focus:border-ink px-3.5 py-2 text-sm focus:outline-none" />
          <p v-if="formErrors.waiver_remarks" class="text-xs text-rose-600 mt-1">{{ formErrors.waiver_remarks[0] }}</p>
        </div>
        <div class="flex flex-wrap justify-end gap-2">
          <button type="button" class="btn-overtake-outline px-4 py-2 text-xs" @click="waiveModalOpen = false">
            Cancel
          </button>
          <button type="submit" :disabled="processing" class="btn-overtake-dark inline-flex items-center gap-1.5 px-5 py-2 text-xs disabled:opacity-50">
            <LoadingSpinner v-if="processing" size="xs" />
            {{ processing ? 'Waiving...' : 'Confirm Waiver' }}
          </button>
        </div>
      </form>
    </BaseModal>

    <BaseModal :open="voidModalOpen" title="Void Recorded Payment (Administrator Authorization)" @close="voidModalOpen = false">
      <form class="space-y-4" @submit.prevent="submitVoidPayment">
        <div v-if="selectedPayment" class="rounded-2xl bg-surface border border-black/8 p-3.5 text-xs text-ink-muted space-y-0.5">
          <div><span class="font-semibold text-ink">Receipt:</span> {{ selectedPayment.reference_number || 'PAY-' + selectedPayment.id }}</div>
          <div><span class="font-semibold text-ink">Amount:</span> {{ formatCurrency(selectedPayment.amount) }} ({{ selectedPayment.method }})</div>
        </div>
        <div>
          <label for="void-reason-input" class="block text-xs font-semibold text-ink mb-1">Mandatory Reversal / Void Reason</label>
          <textarea id="void-reason-input" v-model="voidForm.void_reason" rows="3" required minlength="3" class="w-full rounded-xl border border-black/14 bg-surface/50 focus:bg-white focus:border-ink px-3.5 py-2 text-sm focus:outline-none" />
          <p v-if="formErrors.void_reason" class="text-xs text-rose-600 mt-1">{{ formErrors.void_reason[0] }}</p>
        </div>
        <div class="flex flex-wrap justify-end gap-2">
          <button type="button" class="btn-overtake-outline px-4 py-2 text-xs" @click="voidModalOpen = false">
            Cancel
          </button>
          <button type="submit" :disabled="processing" class="inline-flex items-center gap-1.5 rounded-full bg-rose-600 hover:bg-rose-700 text-white px-5 py-2 text-xs font-semibold whitespace-nowrap disabled:opacity-50 cursor-pointer">
            <LoadingSpinner v-if="processing" size="xs" />
            {{ processing ? 'Voiding...' : 'Confirm Void Payment' }}
          </button>
        </div>
      </form>
    </BaseModal>
  </div>
</template>
