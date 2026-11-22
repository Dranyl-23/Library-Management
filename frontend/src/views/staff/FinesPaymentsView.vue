<script setup lang="ts">
import { onMounted, reactive, ref } from 'vue';
import { libraryApi } from '@/services/api/library.api';
import { useAuthStore } from '@/stores/auth.store';
import { useToastStore } from '@/stores/toast.store';
import { useFormatters } from '@/composables/useFormatters';
import StatusBadge from '@/components/ui/StatusBadge.vue';
import BaseModal from '@/components/ui/BaseModal.vue';
import PaginationBar from '@/components/shared/PaginationBar.vue';

const authStore = useAuthStore();
const toastStore = useToastStore();
const { formatCurrency, formatDateTime } = useFormatters();

const fines = ref<any[]>([]);
const meta = ref<any>(null);
const loading = ref(true);
const filters = reactive({ status: '', page: 1 });

const paymentModalOpen = ref(false);
const waiveModalOpen = ref(false);
const selectedFine = ref<any>(null);
const processing = ref(false);

const paymentForm = reactive({
  amount: '',
  method: 'cash',
  reference_number: '',
});

const waiveForm = reactive({
  waiver_remarks: '',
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

function openPayment(fine: any) {
  selectedFine.value = fine;
  paymentForm.amount = fine.remaining_balance;
  paymentForm.method = 'cash';
  paymentForm.reference_number = `OR-${Date.now()}`;
  paymentModalOpen.value = true;
}

async function submitPayment() {
  if (!selectedFine.value) return;
  processing.value = true;
  try {
    await libraryApi.recordFinePayment(selectedFine.value.id, paymentForm);
    toastStore.success('Payment recorded and fine balance updated.');
    paymentModalOpen.value = false;
    await loadFines(filters.page);
  } catch (err: any) {
    toastStore.error(err.message);
  } finally {
    processing.value = false;
  }
}

function openWaive(fine: any) {
  selectedFine.value = fine;
  waiveForm.waiver_remarks = '';
  waiveModalOpen.value = true;
}

async function submitWaive() {
  if (!selectedFine.value) return;
  processing.value = true;
  try {
    await libraryApi.waiveFine(selectedFine.value.id, waiveForm);
    toastStore.success('Fine waived and recorded in audit trail.');
    waiveModalOpen.value = false;
    await loadFines(filters.page);
  } catch (err: any) {
    toastStore.error(err.message);
  } finally {
    processing.value = false;
  }
}

onMounted(() => loadFines(1));
</script>

<template>
  <div class="space-y-5">
    <div class="flex items-center justify-between">
      <div>
        <h2 class="text-xl font-bold text-slate-900">Fines & Payments Processing</h2>
        <p class="text-sm text-slate-500">Audit policy-calculated overdue/damage fines, collect partial or full payments, and issue receipts.</p>
      </div>
      <select v-model="filters.status" class="rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-sm" @change="loadFines(1)">
        <option value="">All Fine Statuses</option>
        <option value="unpaid">Unpaid</option>
        <option value="partially_paid">Partially Paid</option>
        <option value="paid">Paid</option>
        <option value="waived">Waived</option>
      </select>
    </div>

    <div class="bg-white rounded-xl border border-slate-200 overflow-hidden">
      <div class="overflow-x-auto">
        <table class="w-full text-left border-collapse text-sm">
          <thead>
            <tr class="border-b border-slate-200 bg-slate-50 text-xs font-semibold uppercase text-slate-500">
              <th class="px-4 py-3">Member</th>
              <th class="px-4 py-3">Reason & Book Copy</th>
              <th class="px-4 py-3">Total Fine</th>
              <th class="px-4 py-3">Remaining Balance</th>
              <th class="px-4 py-3">Status</th>
              <th class="px-4 py-3 text-right">Actions</th>
            </tr>
          </thead>
          <tbody class="divide-y divide-slate-200">
            <tr v-if="loading">
              <td colspan="6" class="px-4 py-8 text-center text-slate-400">Loading fines...</td>
            </tr>
            <tr v-else-if="!fines.length">
              <td colspan="6" class="px-4 py-8 text-center text-slate-500">No fine records found.</td>
            </tr>
            <tr v-for="f in fines" :key="f.id" class="hover:bg-slate-50">
              <td class="px-4 py-3">
                <div class="font-semibold text-slate-900">{{ f.member?.full_name }}</div>
                <div class="text-xs font-mono text-slate-500">{{ f.member?.member_number }}</div>
              </td>
              <td class="px-4 py-3">
                <div class="font-medium capitalize text-slate-900">{{ f.reason }} Fine</div>
                <div class="text-xs text-slate-500">
                  {{ f.borrowing?.copy?.book?.title || 'Loan #' + f.borrowing_id }} • {{ formatDateTime(f.assessed_at) }}
                </div>
              </td>
              <td class="px-4 py-3 font-semibold text-slate-900">{{ formatCurrency(f.amount) }}</td>
              <td class="px-4 py-3 font-bold text-rose-600">{{ formatCurrency(f.remaining_balance) }}</td>
              <td class="px-4 py-3"><StatusBadge :status="f.status" /></td>
              <td class="px-4 py-3 text-right space-x-2">
                <template v-if="f.status === 'unpaid' || f.status === 'partially_paid'">
                  <button
                    type="button"
                    class="rounded-md bg-emerald-600 hover:bg-emerald-700 text-white px-2.5 py-1 text-xs font-semibold"
                    @click="openPayment(f)"
                  >
                    Record Payment
                  </button>
                  <button
                    v-if="authStore.isAdmin"
                    type="button"
                    class="rounded-md border border-purple-300 text-purple-700 hover:bg-purple-50 px-2.5 py-1 text-xs font-semibold"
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

    <BaseModal :open="paymentModalOpen" title="Record Fine Payment" @close="paymentModalOpen = false">
      <form class="space-y-4" @submit.prevent="submitPayment">
        <div v-if="selectedFine" class="rounded-lg bg-slate-50 p-3 text-xs text-slate-700">
          <div><span class="font-semibold">Member:</span> {{ selectedFine.member?.full_name }}</div>
          <div><span class="font-semibold">Remaining Balance:</span> {{ formatCurrency(selectedFine.remaining_balance) }}</div>
        </div>
        <div>
          <label class="block text-xs font-semibold text-slate-700 mb-1">Amount Paid (₱)</label>
          <input v-model="paymentForm.amount" type="number" step="0.01" min="0.01" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm" />
        </div>
        <div class="grid grid-cols-2 gap-3">
          <div>
            <label class="block text-xs font-semibold text-slate-700 mb-1">Payment Method</label>
            <select v-model="paymentForm.method" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
              <option value="cash">Cash</option>
              <option value="card">Card</option>
              <option value="online">Online / E-Wallet</option>
              <option value="bank_transfer">Bank Transfer</option>
            </select>
          </div>
          <div>
            <label class="block text-xs font-semibold text-slate-700 mb-1">Receipt Reference #</label>
            <input v-model="paymentForm.reference_number" type="text" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm" />
          </div>
        </div>
        <div class="flex justify-end gap-2">
          <button type="button" class="rounded-lg border border-slate-300 px-4 py-2 text-xs font-semibold" @click="paymentModalOpen = false">
            Cancel
          </button>
          <button type="submit" :disabled="processing" class="rounded-lg bg-emerald-600 text-white px-4 py-2 text-xs font-semibold">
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
        </div>
        <div class="flex justify-end gap-2">
          <button type="button" class="rounded-lg border border-slate-300 px-4 py-2 text-xs font-semibold" @click="waiveModalOpen = false">
            Cancel
          </button>
          <button type="submit" :disabled="processing" class="rounded-lg bg-purple-600 text-white px-4 py-2 text-xs font-semibold">
            Confirm Waiver
          </button>
        </div>
      </form>
    </BaseModal>
  </div>
</template>
