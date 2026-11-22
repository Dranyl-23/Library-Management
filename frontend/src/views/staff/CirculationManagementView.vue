<script setup lang="ts">
import { onMounted, reactive, ref } from 'vue';
import { libraryApi } from '@/services/api/library.api';
import { useToastStore } from '@/stores/toast.store';
import { useFormatters } from '@/composables/useFormatters';
import StatusBadge from '@/components/ui/StatusBadge.vue';
import BaseModal from '@/components/ui/BaseModal.vue';
import PaginationBar from '@/components/shared/PaginationBar.vue';

const toastStore = useToastStore();
const { formatDateTime } = useFormatters();

const borrowings = ref<any[]>([]);
const members = ref<any[]>([]);
const availableCopies = ref<any[]>([]);
const meta = ref<any>(null);
const loading = ref(true);

const filters = reactive({
  status: '',
  overdue_only: false,
  page: 1,
});

const checkoutModalOpen = ref(false);
const returnModalOpen = ref(false);
const selectedLoan = ref<any>(null);
const processing = ref(false);

const checkoutForm = reactive({
  member_id: '',
  copy_id: '',
});

const returnForm = reactive({
  condition_on_return: 'good',
  remarks: '',
  damage_or_lost_fine_amount: '',
});

async function loadCirculation(page = 1) {
  filters.page = page;
  loading.value = true;
  try {
    const res = await libraryApi.getBorrowings(filters);
    borrowings.value = res.data || [];
    meta.value = res.meta || null;
  } catch (err: any) {
    toastStore.error(err.message);
  } finally {
    loading.value = false;
  }
}

async function openCheckout() {
  try {
    const [membersRes, copiesRes] = await Promise.all([
      libraryApi.getMembers({ membership_status: 'active', per_page: 100 }),
      libraryApi.getBookCopies({ status: 'available', per_page: 100 }),
    ]);
    members.value = membersRes.data || [];
    availableCopies.value = copiesRes.data || [];
    checkoutForm.member_id = members.value[0]?.id || '';
    checkoutForm.copy_id = availableCopies.value[0]?.id || '';
    checkoutModalOpen.value = true;
  } catch (err: any) {
    toastStore.error(err.message);
  }
}

async function submitCheckout() {
  processing.value = true;
  try {
    await libraryApi.checkoutBookCopy(checkoutForm);
    toastStore.success('Physical copy checked out successfully.');
    checkoutModalOpen.value = false;
    await loadCirculation(1);
  } catch (err: any) {
    toastStore.error(err.message);
  } finally {
    processing.value = false;
  }
}

function openReturnModal(loan: any) {
  selectedLoan.value = loan;
  returnForm.condition_on_return = 'good';
  returnForm.remarks = 'Returned at circulation desk';
  returnForm.damage_or_lost_fine_amount = '';
  returnModalOpen.value = true;
}

async function submitReturn() {
  if (!selectedLoan.value) return;
  processing.value = true;
  try {
    const payload: {
      condition_on_return: string;
      remarks?: string;
      damage_or_lost_fine_amount?: number;
    } = {
      condition_on_return: returnForm.condition_on_return,
      remarks: returnForm.remarks,
    };
    if (returnForm.damage_or_lost_fine_amount) {
      payload.damage_or_lost_fine_amount = Number(returnForm.damage_or_lost_fine_amount);
    }
    await libraryApi.returnBorrowing(selectedLoan.value.id, payload);
    toastStore.success('Book return processed and inventory updated.');
    returnModalOpen.value = false;
    await loadCirculation(filters.page);
  } catch (err: any) {
    toastStore.error(err.message);
  } finally {
    processing.value = false;
  }
}

async function handleRenew(loan: any) {
  try {
    await libraryApi.renewBorrowing(loan.id);
    toastStore.success('Borrowing due date extended.');
    await loadCirculation(filters.page);
  } catch (err: any) {
    toastStore.error(err.message);
  }
}

onMounted(() => loadCirculation(1));
</script>

<template>
  <div class="space-y-5">
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
      <div>
        <h2 class="text-xl font-bold text-slate-900">Borrowing & Returning Circulation Desk</h2>
        <p class="text-sm text-slate-500">Checkout specific physical book copies, process returns, assess condition/overdue fines, and renew active loans.</p>
      </div>
      <button
        type="button"
        class="rounded-lg bg-gradient-to-r from-[#991B1B] to-[#7F1D1D] hover:from-[#7F1D1D] hover:to-[#631515] text-white px-4 py-2 text-xs font-semibold"
        @click="openCheckout"
      >
        + Checkout Physical Copy
      </button>
    </div>

    <div class="bg-white rounded-xl border border-slate-200 p-4 flex flex-wrap items-center gap-3">
      <select v-model="filters.status" class="rounded-lg border border-slate-300 px-3 py-1.5 text-sm" @change="loadCirculation(1)">
        <option value="">All Loan Statuses</option>
        <option value="active">Active</option>
        <option value="overdue">Overdue</option>
        <option value="returned">Returned</option>
        <option value="lost">Lost</option>
      </select>
      <label class="inline-flex items-center gap-2 text-xs font-medium text-slate-700">
        <input v-model="filters.overdue_only" type="checkbox" @change="loadCirculation(1)" />
        Overdue Only
      </label>
      <button type="button" class="rounded-lg bg-slate-900 text-white px-4 py-1.5 text-xs font-semibold" @click="loadCirculation(1)">
        Refresh
      </button>
    </div>

    <div class="bg-white rounded-xl border border-slate-200 overflow-hidden">
      <div class="overflow-x-auto">
        <table class="w-full text-left border-collapse text-sm">
          <thead>
            <tr class="border-b border-slate-200 bg-slate-50 text-xs font-semibold uppercase text-slate-500">
              <th class="px-4 py-3">Member</th>
              <th class="px-4 py-3">Physical Copy & Book Title</th>
              <th class="px-4 py-3">Borrowed / Due Date</th>
              <th class="px-4 py-3">Status</th>
              <th class="px-4 py-3 text-right">Actions</th>
            </tr>
          </thead>
          <tbody class="divide-y divide-slate-200">
            <tr v-if="loading">
              <td colspan="5" class="px-4 py-8 text-center text-slate-400">Loading circulation transactions...</td>
            </tr>
            <tr v-else-if="!borrowings.length">
              <td colspan="5" class="px-4 py-8 text-center text-slate-500">No borrowing records found.</td>
            </tr>
            <tr v-for="loan in borrowings" :key="loan.id" class="hover:bg-slate-50">
              <td class="px-4 py-3">
                <div class="font-semibold text-slate-900">{{ loan.member?.full_name }}</div>
                <div class="text-xs font-mono text-slate-500">{{ loan.member?.member_number }}</div>
              </td>
              <td class="px-4 py-3">
                <div class="font-medium text-slate-900">{{ loan.copy?.book?.title }}</div>
                <div class="text-xs font-mono text-slate-500">
                  Copy: {{ loan.copy?.accession_number }} ({{ loan.copy?.barcode || 'No barcode' }})
                </div>
              </td>
              <td class="px-4 py-3 text-xs text-slate-600">
                <div>Out: {{ formatDateTime(loan.borrow_date) }}</div>
                <div class="font-semibold text-slate-800">Due: {{ formatDateTime(loan.due_date) }}</div>
                <div class="text-slate-400">Renewed: {{ loan.renewed_count }}x</div>
              </td>
              <td class="px-4 py-3"><StatusBadge :status="loan.status" /></td>
              <td class="px-4 py-3 text-right space-x-2">
                <template v-if="loan.status === 'active' || loan.status === 'overdue'">
                  <button
                    v-if="loan.status === 'active'"
                    type="button"
                    class="rounded-md border border-slate-300 px-2.5 py-1 text-xs font-semibold text-slate-700 hover:bg-slate-100"
                    @click="handleRenew(loan)"
                  >
                    Renew
                  </button>
                  <button
                    type="button"
                    class="rounded-md bg-emerald-600 hover:bg-emerald-700 text-white px-2.5 py-1 text-xs font-semibold"
                    @click="openReturnModal(loan)"
                  >
                    Return Copy
                  </button>
                </template>
                <span v-else class="text-xs text-slate-400">Closed</span>
              </td>
            </tr>
          </tbody>
        </table>
      </div>
      <PaginationBar :meta="meta" @change="loadCirculation" />
    </div>

    <!-- Checkout Modal -->
    <BaseModal :open="checkoutModalOpen" title="Checkout Physical Book Copy" @close="checkoutModalOpen = false">
      <form class="space-y-4" @submit.prevent="submitCheckout">
        <div>
          <label class="block text-xs font-semibold text-slate-700 mb-1">Active Library Member</label>
          <select v-model="checkoutForm.member_id" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            <option v-for="m in members" :key="m.id" :value="m.id">
              {{ m.member_number }} — {{ m.full_name }} ({{ m.active_borrowings_count ?? 0 }} active loans)
            </option>
          </select>
        </div>
        <div>
          <label class="block text-xs font-semibold text-slate-700 mb-1">Available Physical Copy (Accession #)</label>
          <select v-model="checkoutForm.copy_id" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            <option v-for="c in availableCopies" :key="c.id" :value="c.id">
              {{ c.accession_number }} — {{ c.book?.title }} ({{ c.condition }})
            </option>
          </select>
        </div>
        <div class="flex justify-end gap-2">
          <button type="button" class="rounded-lg border border-slate-300 px-4 py-2 text-xs font-semibold" @click="checkoutModalOpen = false">
            Cancel
          </button>
          <button type="submit" :disabled="processing" class="rounded-lg bg-[#991B1B] text-white px-4 py-2 text-xs font-semibold">
            {{ processing ? 'Processing...' : 'Confirm Checkout' }}
          </button>
        </div>
      </form>
    </BaseModal>

    <!-- Return Copy Modal -->
    <BaseModal :open="returnModalOpen" title="Process Physical Copy Return" @close="returnModalOpen = false">
      <form class="space-y-4" @submit.prevent="submitReturn">
        <div v-if="selectedLoan" class="rounded-lg bg-slate-50 p-3 text-xs text-slate-700">
          <div><span class="font-semibold">Copy:</span> {{ selectedLoan.copy?.accession_number }} — {{ selectedLoan.copy?.book?.title }}</div>
          <div><span class="font-semibold">Member:</span> {{ selectedLoan.member?.full_name }}</div>
          <div><span class="font-semibold">Due Date:</span> {{ formatDateTime(selectedLoan.due_date) }}</div>
        </div>
        <div>
          <label class="block text-xs font-semibold text-slate-700 mb-1">Condition on Return</label>
          <select v-model="returnForm.condition_on_return" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            <option value="new">New</option>
            <option value="good">Good</option>
            <option value="fair">Fair</option>
            <option value="damaged">Damaged (moves copy to Maintenance)</option>
            <option value="lost">Lost (marks copy Lost)</option>
          </select>
        </div>
        <div v-if="returnForm.condition_on_return === 'damaged' || returnForm.condition_on_return === 'lost'">
          <label class="block text-xs font-semibold text-slate-700 mb-1">Additional Damage / Replacement Fee (₱)</label>
          <input
            v-model="returnForm.damage_or_lost_fine_amount"
            type="number"
            step="0.01"
            min="0"
            placeholder="0.00"
            class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"
          />
        </div>
        <div>
          <label class="block text-xs font-semibold text-slate-700 mb-1">Return Remarks</label>
          <textarea v-model="returnForm.remarks" rows="2" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm" />
        </div>
        <div class="flex justify-end gap-2">
          <button type="button" class="rounded-lg border border-slate-300 px-4 py-2 text-xs font-semibold" @click="returnModalOpen = false">
            Cancel
          </button>
          <button type="submit" :disabled="processing" class="rounded-lg bg-emerald-600 text-white px-4 py-2 text-xs font-semibold">
            {{ processing ? 'Processing...' : 'Complete Return' }}
          </button>
        </div>
      </form>
    </BaseModal>
  </div>
</template>
