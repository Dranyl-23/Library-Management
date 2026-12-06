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
  try {
    const res = await libraryApi.getFines(filters);
    fines.value = res.data || [];
    meta.value = res.meta || null;
  } catch (err: any) {
    toastStore.error(err.message);
  } finally {
    loading.value = false;
  }
}

async function openAssessModal() {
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
    await libraryApi.recordFinePayment(selectedFine.value.id, paymentForm);
    toastStore.success('Payment recorded and fine balance updated.');
    paymentModalOpen.value = false;
    await loadFines(filters.page);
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

async function downloadReceipt(payment: any) {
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

onMounted(() => loadFines(1));
</script>

<template>
  <div class="space-y-5">
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
      <div>
        <h2 class="font-display text-2xl font-semibold text-[#0b0b0c]">Fines &amp; Payments Processing</h2>
        <p class="text-sm text-[#6a6e6e]">Audit policy-calculated overdue/damage fines, assess manual fines, collect partial or full payments, and issue receipts.</p>
      </div>
      <div class="flex flex-wrap items-center gap-2">
        <CustomSelect
          v-model="filters.status"
          :options="statusFilterOptions"
          variant="pill"
          aria-label="Filter by fine status"
          min-width="min-w-[165px]"
          @change="loadFines(1)"
        />
        <button
          v-if="authStore.hasPermission('fines.assess')"
          type="button"
          class="btn-overtake-dark px-5 py-2 text-xs"
          @click="openAssessModal"
        >
          <WavyText text="+ Assess Manual Fine" />
        </button>
      </div>
    </div>

    <div class="card-editorial overflow-hidden">
      <div class="overflow-x-auto">
        <table class="w-full text-left border-collapse text-sm">
          <thead>
            <tr class="border-b border-black/[0.07] bg-[#fafafa] text-[11px] font-semibold uppercase tracking-wider text-[#6a6e6e]">
              <th class="px-4 py-3.5">Member</th>
              <th class="px-4 py-3.5">Reason &amp; Book Copy</th>
              <th class="px-4 py-3.5">Total Fine</th>
              <th class="px-4 py-3.5">Remaining Balance</th>
              <th class="px-4 py-3.5">Status</th>
              <th class="px-4 py-3.5 text-right">Actions</th>
            </tr>
          </thead>
          <tbody class="divide-y divide-black/[0.06]">
            <tr v-if="loading">
              <td colspan="6" class="px-4 py-8 text-center text-[#6a6e6e]">Loading fines...</td>
            </tr>
            <tr v-else-if="!fines.length">
              <td colspan="6" class="px-4 py-8 text-center text-[#6a6e6e]">No fine records found.</td>
            </tr>
            <tr v-for="f in fines" :key="f.id" class="hover:bg-[#f5f5f5]/60 transition-colors">
              <td class="px-4 py-3">
                <div class="font-semibold text-[#0b0b0c]">{{ f.member?.full_name }}</div>
                <div class="text-xs font-mono text-[#6a6e6e]">{{ f.member?.member_number }}</div>
              </td>
              <td class="px-4 py-3">
                <div class="font-medium capitalize text-[#0b0b0c]">{{ f.reason }} Fine</div>
                <div class="text-xs text-[#6a6e6e]">
                  {{ f.borrowing?.copy?.book?.title || 'Loan #' + f.borrowing_id }} • {{ formatDateTime(f.assessed_at) }}
                </div>
                <div v-if="f.payments?.length" class="mt-1.5 space-y-1">
                  <div
                    v-for="p in f.payments"
                    :key="p.id"
                    class="flex items-center gap-2 text-[11px] font-mono"
                    :class="p.status === 'voided' ? 'text-[#6a6e6e]/60 line-through' : 'text-[#6a6e6e]'"
                  >
                    <span>{{ p.reference_number || 'PAY-' + p.id }} • {{ formatCurrency(p.amount) }} ({{ p.method }})</span>
                    <button
                      type="button"
                      class="font-sans font-semibold text-[#0b0b0c] hover:underline no-underline cursor-pointer"
                      @click="downloadReceipt(p)"
                    >
                      PDF Receipt
                    </button>
                    <span v-if="p.status === 'voided'" class="no-underline text-rose-600 font-sans font-semibold">[Voided]</span>
                    <button
                      v-else-if="authStore.isAdmin && f.status !== 'waived'"
                      type="button"
                      class="font-sans font-semibold text-rose-600 hover:underline cursor-pointer"
                      @click="openVoidPayment(p)"
                    >
                      Void
                    </button>
                  </div>
                </div>
              </td>
              <td class="px-4 py-3 font-semibold text-[#0b0b0c]">{{ formatCurrency(f.amount) }}</td>
              <td class="px-4 py-3 font-bold text-rose-600">{{ formatCurrency(f.remaining_balance) }}</td>
              <td class="px-4 py-3"><StatusBadge :status="f.status" /></td>
              <td class="px-4 py-3 text-right space-x-1.5 whitespace-nowrap">
                <template v-if="f.status === 'unpaid' || f.status === 'partially_paid'">
                  <button
                    type="button"
                    class="btn-overtake-lime px-3.5 py-1 text-xs"
                    @click="openPayment(f)"
                  >
                    Record Payment
                  </button>
                  <button
                    v-if="authStore.isAdmin"
                    type="button"
                    class="rounded-full bg-[#ffbcfc]/50 hover:bg-[#ffbcfc] text-[#0b0b0c] px-3 py-1 text-xs font-semibold transition-colors cursor-pointer"
                    @click="openWaive(f)"
                  >
                    Waive
                  </button>
                </template>
              </td>
            </tr>
          </tbody>
        </table>
      </div>
      <PaginationBar :meta="meta" @change="loadFines" />
    </div>

    <!-- Assess Manual Fine Modal -->
    <BaseModal :open="assessModalOpen" title="Assess Manual Fine" @close="assessModalOpen = false">
      <form class="space-y-4" @submit.prevent="submitAssessFine">
        <div>
          <label class="block text-xs font-semibold text-[#0b0b0c] mb-1">Borrowing Transaction</label>
          <CustomSelect
            v-model="assessForm.borrowing_id"
            :options="borrowingOptions"
            searchable
            min-width="w-full"
            aria-label="Borrowing transaction"
          />
          <p v-if="formErrors.borrowing_id" class="text-xs text-rose-600 mt-1">{{ formErrors.borrowing_id[0] }}</p>
        </div>
        <div class="grid grid-cols-2 gap-3">
          <div>
            <label class="block text-xs font-semibold text-[#0b0b0c] mb-1">Fine Reason</label>
            <CustomSelect
              v-model="assessForm.reason"
              :options="fineReasonOptions"
              min-width="w-full"
              aria-label="Fine reason"
            />
            <p v-if="formErrors.reason" class="text-xs text-rose-600 mt-1">{{ formErrors.reason[0] }}</p>
          </div>
          <div>
            <label class="block text-xs font-semibold text-slate-700 mb-1">Amount ({{ settingsStore.currencySymbol }})</label>
            <input
              v-model="assessForm.amount"
              type="number"
              step="0.01"
              min="0.01"
              required
              placeholder="0.00"
              class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"
            />
            <p v-if="formErrors.amount" class="text-xs text-rose-600 mt-1">{{ formErrors.amount[0] }}</p>
          </div>
        </div>
        <div class="flex justify-end gap-2">
          <button type="button" class="btn-overtake-outline px-4 py-2 text-xs" @click="assessModalOpen = false">
            Cancel
          </button>
          <button type="submit" :disabled="processing" class="btn-overtake-dark px-5 py-2 text-xs">
            {{ processing ? 'Assessing...' : 'Assess Fine' }}
          </button>
        </div>
      </form>
    </BaseModal>

    <BaseModal :open="paymentModalOpen" title="Record Fine Payment" @close="paymentModalOpen = false">
      <form class="space-y-4" @submit.prevent="submitPayment">
        <div v-if="selectedFine" class="rounded-lg bg-slate-50 p-3 text-xs text-slate-700">
          <div><span class="font-semibold">Member:</span> {{ selectedFine.member?.full_name }}</div>
          <div><span class="font-semibold">Remaining Balance:</span> {{ formatCurrency(selectedFine.remaining_balance) }}</div>
        </div>
        <div>
          <label class="block text-xs font-semibold text-slate-700 mb-1">Amount Paid ({{ settingsStore.currencySymbol }})</label>
          <input v-model="paymentForm.amount" type="number" step="0.01" min="0.01" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm" />
          <p v-if="formErrors.amount" class="text-xs text-rose-600 mt-1">{{ formErrors.amount[0] }}</p>
        </div>
        <div class="grid grid-cols-2 gap-3">
          <div>
            <label class="block text-xs font-semibold text-[#0b0b0c] mb-1">Payment Method</label>
            <CustomSelect
              v-model="paymentForm.method"
              :options="paymentMethodOptions"
              min-width="w-full"
              aria-label="Payment method"
            />
          </div>
          <div>
            <label class="block text-xs font-semibold text-slate-700 mb-1">Receipt Reference #</label>
            <input v-model="paymentForm.reference_number" type="text" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm" />
            <p v-if="formErrors.reference_number" class="text-xs text-rose-600 mt-1">{{ formErrors.reference_number[0] }}</p>
          </div>
        </div>
        <div class="flex justify-end gap-2">
          <button type="button" class="btn-overtake-outline px-4 py-2 text-xs" @click="paymentModalOpen = false">
            Cancel
          </button>
          <button type="submit" :disabled="processing" class="btn-overtake-lime px-5 py-2 text-xs">
            {{ processing ? 'Recording...' : 'Confirm Payment' }}
          </button>
        </div>
      </form>
    </BaseModal>

    <BaseModal :open="waiveModalOpen" title="Waive Fine (Administrator Authorization)" @close="waiveModalOpen = false">
      <form class="space-y-4" @submit.prevent="submitWaive">
        <div>
          <label class="block text-xs font-semibold text-slate-700 mb-1">Mandatory Waiver Justification</label>
          <textarea v-model="waiveForm.waiver_remarks" rows="3" required minlength="3" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm" />
          <p v-if="formErrors.waiver_remarks" class="text-xs text-rose-600 mt-1">{{ formErrors.waiver_remarks[0] }}</p>
        </div>
        <div class="flex justify-end gap-2">
          <button type="button" class="btn-overtake-outline px-4 py-2 text-xs" @click="waiveModalOpen = false">
            Cancel
          </button>
          <button type="submit" :disabled="processing" class="btn-overtake-dark px-5 py-2 text-xs">
            Confirm Waiver
          </button>
        </div>
      </form>
    </BaseModal>

    <BaseModal :open="voidModalOpen" title="Void Recorded Payment (Administrator Authorization)" @close="voidModalOpen = false">
      <form class="space-y-4" @submit.prevent="submitVoidPayment">
        <div v-if="selectedPayment" class="rounded-lg bg-slate-50 p-3 text-xs text-slate-700">
          <div><span class="font-semibold">Receipt:</span> {{ selectedPayment.reference_number || 'PAY-' + selectedPayment.id }}</div>
          <div><span class="font-semibold">Amount:</span> {{ formatCurrency(selectedPayment.amount) }} ({{ selectedPayment.method }})</div>
        </div>
        <div>
          <label class="block text-xs font-semibold text-slate-700 mb-1">Mandatory Reversal / Void Reason</label>
          <textarea v-model="voidForm.void_reason" rows="3" required minlength="3" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm" />
          <p v-if="formErrors.void_reason" class="text-xs text-rose-600 mt-1">{{ formErrors.void_reason[0] }}</p>
        </div>
        <div class="flex justify-end gap-2">
          <button type="button" class="btn-overtake-outline px-4 py-2 text-xs" @click="voidModalOpen = false">
            Cancel
          </button>
          <button type="submit" :disabled="processing" class="rounded-full bg-rose-600 hover:bg-rose-700 text-white px-5 py-2 text-xs font-semibold disabled:opacity-50 cursor-pointer">
            {{ processing ? 'Voiding...' : 'Confirm Void Payment' }}
          </button>
        </div>
      </form>
    </BaseModal>
  </div>
</template>
