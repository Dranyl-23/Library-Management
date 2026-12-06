<script setup lang="ts">
import { onMounted, reactive, ref } from 'vue';
import { libraryApi } from '@/services/api/library.api';
import { useToastStore } from '@/stores/toast.store';
import { useSettingsStore } from '@/stores/settings.store';
import { useFormatters } from '@/composables/useFormatters';
import StatusBadge from '@/components/ui/StatusBadge.vue';
import BaseModal from '@/components/ui/BaseModal.vue';
import PaginationBar from '@/components/shared/PaginationBar.vue';
import SearchableSelect, { type SelectOption } from '@/components/shared/SearchableSelect.vue';

const toastStore = useToastStore();
const settingsStore = useSettingsStore();
const { formatCurrency, formatDateTime } = useFormatters();

const borrowings = ref<any[]>([]);
const meta = ref<any>(null);
const loading = ref(true);

const filters = reactive({
  search: '',
  status: '',
  from: '',
  to: '',
  overdue_only: false,
  page: 1,
});

const checkoutModalOpen = ref(false);
const returnModalOpen = ref(false);
const selectedLoan = ref<any>(null);
const processing = ref(false);
const scanCode = ref('');
const scanning = ref(false);
const selectedMemberLabel = ref('');
const selectedCopyLabel = ref('');

const checkoutForm = reactive({
  member_id: '' as string | number,
  copy_id: '' as string | number,
  due_date: '',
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
    const res = await libraryApi.getBorrowings({
      page,
      search: filters.search.trim() || undefined,
      status: filters.status || undefined,
      from: filters.from || undefined,
      to: filters.to || undefined,
      overdue_only: filters.overdue_only ? 1 : undefined,
    });
    borrowings.value = res.data || [];
    meta.value = res.meta || null;
  } catch (err: any) {
    toastStore.error(err.message);
  } finally {
    loading.value = false;
  }
}

async function fetchMemberOptions(query: string): Promise<SelectOption[]> {
  const res = await libraryApi.getMembers({
    membership_status: 'active',
    search: query || undefined,
    per_page: 25,
  });
  return (res.data || []).map((m) => ({
    value: m.id,
    label: `${m.member_number} — ${m.full_name}`,
    sublabel: `${m.user?.email || ''} · ${m.active_borrowings_count ?? 0} active loan(s)`,
  }));
}

async function fetchCopyOptions(query: string): Promise<SelectOption[]> {
  const res = await libraryApi.getBookCopies({
    status: 'checkoutable',
    search: query || undefined,
    per_page: 25,
  });
  return (res.data || []).map((c) => ({
    value: c.id,
    label: `${c.accession_number} — ${c.book?.title || 'Book #' + c.book_id}`,
    sublabel: `Barcode: ${c.barcode || 'None'} · Status: ${c.status} · Condition: ${c.condition}`,
  }));
}

function openCheckout() {
  checkoutForm.member_id = '';
  checkoutForm.copy_id = '';
  checkoutForm.due_date = '';
  selectedMemberLabel.value = '';
  selectedCopyLabel.value = '';
  scanCode.value = '';
  checkoutModalOpen.value = true;
}

async function lookupScannedCopy() {
  const code = scanCode.value.trim();
  if (!code) return;
  scanning.value = true;
  try {
    const res = await libraryApi.getBookCopies({
      status: 'checkoutable',
      search: code,
      per_page: 5,
    });
    const exact = (res.data || []).find(
      (c) =>
        c.barcode?.toLowerCase() === code.toLowerCase() ||
        c.accession_number.toLowerCase() === code.toLowerCase()
    ) || res.data?.[0];

    if (!exact) {
      toastStore.error(`No available or held copy matched "${code}".`);
      return;
    }

    checkoutForm.copy_id = exact.id;
    selectedCopyLabel.value = `${exact.accession_number} — ${exact.book?.title || 'Book #' + exact.book_id}`;
    toastStore.success(`Selected copy ${exact.accession_number}.`);
  } catch (err: any) {
    toastStore.error(err.message || 'Lookup failed.');
  } finally {
    scanning.value = false;
  }
}

async function submitCheckout() {
  if (!checkoutForm.member_id || !checkoutForm.copy_id) {
    toastStore.error('Please select both an active member and a physical copy.');
    return;
  }
  processing.value = true;
  try {
    const payload: { member_id: string | number; copy_id: string | number; due_date?: string } = {
      member_id: checkoutForm.member_id,
      copy_id: checkoutForm.copy_id,
    };
    if (checkoutForm.due_date) {
      payload.due_date = checkoutForm.due_date;
    }
    await libraryApi.checkoutBookCopy(payload);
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
        <h2 class="text-xl font-bold text-slate-900">Borrowing &amp; Returning Circulation Desk</h2>
        <p class="text-sm text-slate-500">
          Search members and physical copies, quick-scan barcodes, customize due dates, process returns, and track accruing overdue fines.
        </p>
      </div>
      <button
        type="button"
        class="rounded-lg bg-gradient-to-r from-[#991B1B] to-[#7F1D1D] hover:from-[#7F1D1D] hover:to-[#631515] text-white px-4 py-2 text-xs font-semibold cursor-pointer"
        @click="openCheckout"
      >
        + Checkout Physical Copy
      </button>
    </div>

    <div class="bg-white rounded-xl border border-slate-200 p-4 flex flex-wrap items-center gap-3">
      <input
        v-model="filters.search"
        type="search"
        placeholder="Search member, title, accession #, barcode..."
        class="flex-1 min-w-[200px] rounded-lg border border-slate-300 px-3 py-1.5 text-sm"
        @keyup.enter="loadCirculation(1)"
      />
      <select v-model="filters.status" class="rounded-lg border border-slate-300 px-3 py-1.5 text-sm" @change="loadCirculation(1)">
        <option value="">All Loan Statuses</option>
        <option value="open">Open (Active &amp; Overdue)</option>
        <option value="active">Active</option>
        <option value="overdue">Overdue</option>
        <option value="returned">Returned</option>
        <option value="lost">Lost</option>
      </select>
      <input v-model="filters.from" type="date" aria-label="Borrowed from date" class="rounded-lg border border-slate-300 px-2.5 py-1.5 text-xs" @change="loadCirculation(1)" />
      <input v-model="filters.to" type="date" aria-label="Borrowed to date" class="rounded-lg border border-slate-300 px-2.5 py-1.5 text-xs" @change="loadCirculation(1)" />
      <label class="inline-flex items-center gap-2 text-xs font-medium text-slate-700 cursor-pointer">
        <input v-model="filters.overdue_only" type="checkbox" @change="loadCirculation(1)" />
        Overdue Only
      </label>
      <button type="button" class="rounded-lg bg-slate-900 text-white px-4 py-1.5 text-xs font-semibold cursor-pointer" @click="loadCirculation(1)">
        Search
      </button>
    </div>

    <div class="bg-white rounded-xl border border-slate-200 overflow-hidden">
      <div class="overflow-x-auto">
        <table class="w-full text-left border-collapse text-sm">
          <thead>
            <tr class="border-b border-slate-200 bg-slate-50 text-xs font-semibold uppercase text-slate-500">
              <th class="px-4 py-3">Member</th>
              <th class="px-4 py-3">Physical Copy &amp; Book Title</th>
              <th class="px-4 py-3">Borrowed / Due Date</th>
              <th class="px-4 py-3">Status &amp; Est. Fine</th>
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
              <td class="px-4 py-3 space-y-1">
                <div><StatusBadge :status="loan.status" /></div>
                <div
                  v-if="Number(loan.estimated_overdue_fine || 0) > 0"
                  class="text-[11px] font-bold text-rose-700 bg-rose-50 inline-block px-2 py-0.5 rounded"
                >
                  Accruing: {{ formatCurrency(loan.estimated_overdue_fine) }}
                </div>
              </td>
              <td class="px-4 py-3 text-right space-x-2 whitespace-nowrap">
                <template v-if="loan.status === 'active' || loan.status === 'overdue'">
                  <button
                    v-if="loan.status === 'active'"
                    type="button"
                    class="rounded-md border border-slate-300 px-2.5 py-1 text-xs font-semibold text-slate-700 hover:bg-slate-100 cursor-pointer"
                    @click="handleRenew(loan)"
                  >
                    Renew
                  </button>
                  <button
                    type="button"
                    class="rounded-md bg-emerald-600 hover:bg-emerald-700 text-white px-2.5 py-1 text-xs font-semibold cursor-pointer"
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

    <!-- Checkout Modal with Searchable Autocomplete, Quick Scan & Custom Due Date -->
    <BaseModal :open="checkoutModalOpen" title="Checkout Physical Book Copy" max-width="max-w-lg" @close="checkoutModalOpen = false">
      <form class="space-y-4" @submit.prevent="submitCheckout">
        <!-- Quick Barcode / Accession Scanner -->
        <div class="rounded-lg bg-slate-50 border border-slate-200 p-3 space-y-2">
          <label for="quick-scan-input" class="block text-xs font-bold text-slate-700">
            Quick Barcode / Accession Scan
          </label>
          <div class="flex gap-2">
            <input
              id="quick-scan-input"
              v-model="scanCode"
              type="text"
              placeholder="Scan barcode (e.g. BC-89000001) or accession #..."
              class="flex-1 rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-sm font-mono"
              @keyup.enter.prevent="lookupScannedCopy"
            />
            <button
              type="button"
              :disabled="scanning"
              class="rounded-lg bg-[#111C33] text-white px-3.5 py-1.5 text-xs font-semibold cursor-pointer"
              @click="lookupScannedCopy"
            >
              {{ scanning ? 'Finding...' : 'Lookup' }}
            </button>
          </div>
        </div>

        <div>
          <label for="checkout-member-search" class="block text-xs font-semibold text-slate-700 mb-1">
            Active Library Member *
          </label>
          <SearchableSelect
            v-model="checkoutForm.member_id"
            input-id="checkout-member-search"
            :selected-label="selectedMemberLabel"
            :fetcher="fetchMemberOptions"
            placeholder="Type member name, member #, or email..."
            empty-text="No active members matched."
          />
        </div>

        <div>
          <label for="checkout-copy-search" class="block text-xs font-semibold text-slate-700 mb-1">
            Available or Reserved-Hold Physical Copy *
          </label>
          <SearchableSelect
            v-model="checkoutForm.copy_id"
            input-id="checkout-copy-search"
            :selected-label="selectedCopyLabel"
            :fetcher="fetchCopyOptions"
            placeholder="Type book title, accession #, or barcode..."
            empty-text="No checkoutable physical copies matched."
          />
        </div>

        <div>
          <label for="checkout-due-date" class="block text-xs font-semibold text-slate-700 mb-1">
            Custom Due Date (Optional — defaults to institutional loan period)
          </label>
          <input
            id="checkout-due-date"
            v-model="checkoutForm.due_date"
            type="date"
            class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"
          />
        </div>

        <div class="flex justify-end gap-2 pt-2">
          <button type="button" class="rounded-lg border border-slate-300 px-4 py-2 text-xs font-semibold" @click="checkoutModalOpen = false">
            Cancel
          </button>
          <button type="submit" :disabled="processing" class="rounded-lg bg-[#991B1B] text-white px-4 py-2 text-xs font-semibold cursor-pointer">
            {{ processing ? 'Processing...' : 'Confirm Checkout' }}
          </button>
        </div>
      </form>
    </BaseModal>

    <!-- Return Copy Modal -->
    <BaseModal :open="returnModalOpen" title="Process Physical Copy Return" @close="returnModalOpen = false">
      <form class="space-y-4" @submit.prevent="submitReturn">
        <div v-if="selectedLoan" class="rounded-lg bg-slate-50 p-3 text-xs text-slate-700 space-y-1">
          <div><span class="font-semibold">Copy:</span> {{ selectedLoan.copy?.accession_number }} — {{ selectedLoan.copy?.book?.title }}</div>
          <div><span class="font-semibold">Member:</span> {{ selectedLoan.member?.full_name }}</div>
          <div><span class="font-semibold">Due Date:</span> {{ formatDateTime(selectedLoan.due_date) }}</div>
          <div v-if="Number(selectedLoan.estimated_overdue_fine || 0) > 0" class="text-rose-700 font-semibold">
            Estimated Overdue Fine: {{ formatCurrency(selectedLoan.estimated_overdue_fine) }}
          </div>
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
          <label class="block text-xs font-semibold text-slate-700 mb-1">
            Additional Damage / Replacement Fee ({{ settingsStore.currencySymbol }})
          </label>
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
          <button type="submit" :disabled="processing" class="rounded-lg bg-emerald-600 text-white px-4 py-2 text-xs font-semibold cursor-pointer">
            {{ processing ? 'Processing...' : 'Complete Return' }}
          </button>
        </div>
      </form>
    </BaseModal>
  </div>
</template>
