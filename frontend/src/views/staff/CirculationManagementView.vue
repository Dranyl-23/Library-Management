<script setup lang="ts">
import { computed, nextTick, onBeforeUnmount, onMounted, reactive, ref, watch } from 'vue';
import { libraryApi } from '@/services/api/library.api';
import { useAuthStore } from '@/stores/auth.store';
import { useToastStore } from '@/stores/toast.store';
import { useSettingsStore } from '@/stores/settings.store';
import { useFormatters } from '@/composables/useFormatters';
import StatusBadge from '@/components/ui/StatusBadge.vue';
import BaseModal from '@/components/ui/BaseModal.vue';
import CustomSelect from '@/components/ui/CustomSelect.vue';
import CustomDatePicker from '@/components/ui/CustomDatePicker.vue';
import CustomCheckbox from '@/components/ui/CustomCheckbox.vue';
import WavyText from '@/components/ui/WavyText.vue';
import PaginationBar from '@/components/shared/PaginationBar.vue';
import SearchableSelect, { type SelectOption } from '@/components/shared/SearchableSelect.vue';
import TableSkeletonRows from '@/components/ui/TableSkeletonRows.vue';
import EmptyState from '@/components/ui/EmptyState.vue';
import LoadingSpinner from '@/components/ui/LoadingSpinner.vue';

const authStore = useAuthStore();
const toastStore = useToastStore();
const settingsStore = useSettingsStore();
const { formatCurrency, formatDateTime } = useFormatters();
const autoFocusScanner = computed(
  () => authStore.user?.preferences?.desk_auto_focus_scanner !== false
);
const searchInputRef = ref<HTMLInputElement | null>(null);
const quickScanInputRef = ref<HTMLInputElement | null>(null);
let scannerFocusTimer: ReturnType<typeof setTimeout> | null = null;

const borrowings = ref<any[]>([]);
const meta = ref<any>(null);
const loading = ref(true);
const loadError = ref<string | null>(null);
const renewingId = ref<number | null>(null);

const statusFilterOptions = [
  { value: '', label: 'All Loan Statuses' },
  { value: 'open', label: 'Open (Active & Overdue)' },
  { value: 'active', label: 'Active' },
  { value: 'overdue', label: 'Overdue' },
  { value: 'returned', label: 'Returned' },
  { value: 'lost', label: 'Lost' },
];

const returnConditionOptions = [
  { value: 'new', label: 'New' },
  { value: 'good', label: 'Good' },
  { value: 'fair', label: 'Fair' },
  { value: 'damaged', label: 'Damaged (moves copy to Maintenance)' },
  { value: 'lost', label: 'Lost (marks copy Lost)' },
];

const filters = reactive({
  search: '',
  status: '',
  from: '',
  to: '',
  overdue_only: false,
  page: 1,
});

const hasActiveFilters = computed(() =>
  Boolean(filters.search.trim() || filters.status || filters.from || filters.to || filters.overdue_only)
);

let searchTimer: ReturnType<typeof setTimeout> | null = null;
watch(
  () => filters.search,
  () => {
    if (searchTimer) clearTimeout(searchTimer);
    searchTimer = setTimeout(() => {
      loadCirculation(1);
    }, 300);
  }
);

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
  loadError.value = null;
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
    const message = err.message || 'Unable to load circulation records.';
    loadError.value = message;
    toastStore.error(message);
  } finally {
    loading.value = false;
  }
}

function resetFilters() {
  if (searchTimer) clearTimeout(searchTimer);
  filters.search = '';
  filters.status = '';
  filters.from = '';
  filters.to = '';
  filters.overdue_only = false;
  loadCirculation(1);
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
  renewingId.value = loan.id;
  try {
    await libraryApi.renewBorrowing(loan.id);
    toastStore.success('Borrowing due date extended.');
    await loadCirculation(filters.page);
  } catch (err: any) {
    toastStore.error(err.message);
  } finally {
    renewingId.value = null;
  }
}

watch(
  checkoutModalOpen,
  async (isOpen) => {
    if (scannerFocusTimer) {
      clearTimeout(scannerFocusTimer);
      scannerFocusTimer = null;
    }
    if (!isOpen || !autoFocusScanner.value) return;
    await nextTick();
    await nextTick();
    quickScanInputRef.value?.focus({ preventScroll: true });
    scannerFocusTimer = setTimeout(() => {
      if (!checkoutModalOpen.value || !quickScanInputRef.value) return;
      const active = document.activeElement;
      if (!active || active === document.body || active.getAttribute('role') === 'dialog') {
        quickScanInputRef.value.focus({ preventScroll: true });
      }
    }, 40);
  },
  { flush: 'post' }
);

onMounted(async () => {
  loadCirculation(1);
  if (autoFocusScanner.value) {
    await nextTick();
    searchInputRef.value?.focus({ preventScroll: true });
  }
});
onBeforeUnmount(() => {
  if (searchTimer) clearTimeout(searchTimer);
  if (scannerFocusTimer) clearTimeout(scannerFocusTimer);
});
</script>

<template>
  <div class="space-y-5">
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
      <div>
        <h2 class="font-display text-2xl font-semibold text-ink">Borrowing &amp; Returning Circulation Desk</h2>
        <p class="text-sm text-ink-muted">
          Search members and physical copies, quick-scan barcodes, customize due dates, process returns, and track accruing overdue fines.
        </p>
      </div>
      <button
        v-if="authStore.hasPermission('circulation.checkout')"
        type="button"
        class="btn-overtake-dark px-5 py-2.5 text-xs self-start sm:self-auto"
        @click="openCheckout"
      >
        <WavyText text="+ Checkout Physical Copy" />
      </button>
    </div>

    <div class="card-editorial p-4 flex flex-wrap items-center gap-3">
      <input
        ref="searchInputRef"
        v-model="filters.search"
        type="search"
        aria-label="Search member, title, accession number, or barcode"
        placeholder="Search member, title, accession #, barcode..."
        class="w-full sm:w-auto sm:flex-1 sm:min-w-50 rounded-xl border border-black/14 bg-surface/50 focus:bg-white focus:border-ink px-3.5 py-2 text-sm focus:outline-none"
        @keyup.enter="loadCirculation(1)"
      />
      <CustomSelect
        v-model="filters.status"
        :options="statusFilterOptions"
        aria-label="Filter by loan status"
        min-width="sm:min-w-47.5"
        @change="loadCirculation(1)"
      />
      <CustomDatePicker
        v-model="filters.from"
        variant="compact"
        placeholder="From date"
        aria-label="Borrowed from date"
        class="w-full sm:w-auto"
        @change="loadCirculation(1)"
      />
      <CustomDatePicker
        v-model="filters.to"
        variant="compact"
        placeholder="To date"
        aria-label="Borrowed to date"
        class="w-full sm:w-auto"
        @change="loadCirculation(1)"
      />
      <CustomCheckbox
        v-model="filters.overdue_only"
        label="Overdue Only"
        pill
        @change="loadCirculation(1)"
      />
      <button
        v-if="hasActiveFilters"
        type="button"
        class="btn-overtake-outline px-4 py-2 text-xs"
        @click="resetFilters"
      >
        Reset
      </button>
      <button type="button" class="btn-overtake-dark px-5 py-2 text-xs" @click="loadCirculation(1)">
        Search
      </button>
    </div>

    <div class="card-editorial overflow-hidden">
      <div class="overflow-x-auto">
        <table class="w-full min-w-210 text-left border-collapse text-sm">
          <thead>
            <tr class="border-b border-black/[0.07] bg-[#fafafa] text-[11px] font-semibold uppercase tracking-wider text-ink-muted">
              <th class="px-4 py-3.5 whitespace-nowrap">Member</th>
              <th class="px-4 py-3.5 whitespace-nowrap">Physical Copy &amp; Book Title</th>
              <th class="px-4 py-3.5 whitespace-nowrap">Borrowed / Due Date</th>
              <th class="px-4 py-3.5 whitespace-nowrap">Status &amp; Est. Fine</th>
              <th class="px-4 py-3.5 text-right whitespace-nowrap">Actions</th>
            </tr>
          </thead>
          <tbody class="divide-y divide-black/6">
            <TableSkeletonRows v-if="loading" :columns="5" :rows="6" />
            <tr v-else-if="loadError">
              <td colspan="5" class="p-4">
                <EmptyState
                  variant="error"
                  compact
                  title="Failed to load circulation ledger"
                  :description="loadError"
                  action-label="Retry"
                  @action="loadCirculation(filters.page)"
                />
              </td>
            </tr>
            <tr v-else-if="!borrowings.length">
              <td colspan="5" class="p-4">
                <EmptyState
                  compact
                  title="No borrowing records found"
                  :description="hasActiveFilters ? 'Try clearing or widening your circulation filters.' : 'Check out a physical copy to start tracking active loans.'"
                  :action-label="hasActiveFilters ? 'Clear Filters' : undefined"
                  @action="resetFilters"
                />
              </td>
            </tr>
            <template v-else>
              <tr v-for="loan in borrowings" :key="loan.id" class="hover:bg-surface/60 transition-colors">
                <td class="px-4 py-3">
                  <div class="font-semibold text-ink">{{ loan.member?.full_name }}</div>
                  <div class="text-xs font-mono text-ink-muted">{{ loan.member?.member_number }}</div>
                </td>
                <td class="px-4 py-3">
                  <div class="font-medium text-ink">{{ loan.copy?.book?.title }}</div>
                  <div class="text-xs font-mono text-ink-muted">
                    Copy: {{ loan.copy?.accession_number }} ({{ loan.copy?.barcode || 'No barcode' }})
                  </div>
                </td>
                <td class="px-4 py-3 text-xs text-ink-muted whitespace-nowrap">
                  <div>Out: {{ formatDateTime(loan.borrow_date) }}</div>
                  <div class="font-semibold text-ink">Due: {{ formatDateTime(loan.due_date) }}</div>
                  <div class="text-ink-muted">Renewed: {{ loan.renewed_count }}x</div>
                </td>
                <td class="px-4 py-3 space-y-1">
                  <div><StatusBadge :status="loan.status" /></div>
                  <div
                    v-if="Number(loan.estimated_overdue_fine || 0) > 0"
                    class="text-[11px] font-bold text-rose-700 bg-rose-50 inline-block px-2.5 py-0.5 rounded-full whitespace-nowrap"
                  >
                    Accruing: {{ formatCurrency(loan.estimated_overdue_fine) }}
                  </div>
                </td>
                <td class="px-4 py-3 text-right space-x-2 whitespace-nowrap">
                  <template v-if="loan.status === 'active' || loan.status === 'overdue'">
                    <button
                      v-if="loan.status === 'active' && authStore.hasPermission('circulation.renew')"
                      type="button"
                      :disabled="renewingId === loan.id"
                      class="btn-overtake-outline inline-flex items-center gap-1 px-3 py-1 text-xs disabled:opacity-50"
                      @click="handleRenew(loan)"
                    >
                      <LoadingSpinner v-if="renewingId === loan.id" size="xs" />
                      {{ renewingId === loan.id ? 'Renewing...' : 'Renew' }}
                    </button>
                    <button
                      v-if="authStore.hasPermission('circulation.return')"
                      type="button"
                      class="btn-overtake-lime px-3.5 py-1 text-xs"
                      @click="openReturnModal(loan)"
                    >
                      Return Copy
                    </button>
                  </template>
                  <span v-else class="text-xs text-ink-muted">Closed</span>
                </td>
              </tr>
            </template>
          </tbody>
        </table>
      </div>
      <PaginationBar :meta="meta" @change="loadCirculation" />
    </div>

    <!-- Checkout Modal with Searchable Autocomplete, Quick Scan & Custom Due Date -->
    <BaseModal :open="checkoutModalOpen" title="Checkout Physical Book Copy" max-width="max-w-lg" @close="checkoutModalOpen = false">
      <form class="space-y-4" @submit.prevent="submitCheckout">
        <!-- Quick Barcode / Accession Scanner -->
        <div class="rounded-2xl bg-surface border border-black/[0.07] p-3.5 space-y-2">
          <label for="quick-scan-input" class="block text-xs font-bold text-ink">
            Quick Barcode / Accession Scan
          </label>
          <div class="flex flex-col sm:flex-row gap-2">
            <input
              id="quick-scan-input"
              ref="quickScanInputRef"
              v-model="scanCode"
              :data-autofocus="autoFocusScanner ? '' : undefined"
              type="text"
              placeholder="Scan barcode (e.g. BC-89000001) or accession #..."
              class="min-w-0 flex-1 rounded-xl border border-black/14 bg-white focus:border-ink px-3 py-1.5 text-sm font-mono focus:outline-none"
              @keydown.enter.prevent="lookupScannedCopy"
            />
            <button
              type="button"
              :disabled="scanning"
              class="btn-overtake-dark inline-flex items-center gap-1.5 px-4 py-1.5 text-xs disabled:opacity-50"
              @click="lookupScannedCopy"
            >
              <LoadingSpinner v-if="scanning" size="xs" />
              {{ scanning ? 'Finding...' : 'Lookup' }}
            </button>
          </div>
        </div>

        <div>
          <label for="checkout-member-search" class="block text-xs font-semibold text-ink mb-1">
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
          <label for="checkout-copy-search" class="block text-xs font-semibold text-ink mb-1">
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
          <label for="checkout-due-date" class="block text-xs font-semibold text-ink mb-1">
            Custom Due Date (Optional — defaults to institutional loan period)
          </label>
          <CustomDatePicker
            id="checkout-due-date"
            v-model="checkoutForm.due_date"
            placeholder="Select custom due date"
            aria-label="Custom due date"
            show-due-presets
            class="w-full"
          />
        </div>

        <div class="flex flex-wrap justify-end gap-2 pt-2">
          <button type="button" class="btn-overtake-outline px-4 py-2 text-xs" @click="checkoutModalOpen = false">
            Cancel
          </button>
          <button type="submit" :disabled="processing" class="btn-overtake-dark inline-flex items-center gap-1.5 px-5 py-2 text-xs disabled:opacity-50">
            <LoadingSpinner v-if="processing" size="xs" />
            {{ processing ? 'Processing...' : 'Confirm Checkout' }}
          </button>
        </div>
      </form>
    </BaseModal>

    <!-- Return Copy Modal -->
    <BaseModal :open="returnModalOpen" title="Process Physical Copy Return" @close="returnModalOpen = false">
      <form class="space-y-4" @submit.prevent="submitReturn">
        <div v-if="selectedLoan" class="rounded-2xl bg-surface border border-black/8 p-3.5 text-xs text-ink-muted space-y-1">
          <div><span class="font-semibold text-ink">Copy:</span> {{ selectedLoan.copy?.accession_number }} — {{ selectedLoan.copy?.book?.title }}</div>
          <div><span class="font-semibold text-ink">Member:</span> {{ selectedLoan.member?.full_name }}</div>
          <div><span class="font-semibold text-ink">Due Date:</span> {{ formatDateTime(selectedLoan.due_date) }}</div>
          <div v-if="Number(selectedLoan.estimated_overdue_fine || 0) > 0" class="text-rose-700 font-semibold">
            Estimated Overdue Fine: {{ formatCurrency(selectedLoan.estimated_overdue_fine) }}
          </div>
        </div>
        <div>
          <span class="block text-xs font-semibold text-ink mb-1">Condition on Return</span>
          <CustomSelect
            v-model="returnForm.condition_on_return"
            :options="returnConditionOptions"
            min-width="w-full"
            aria-label="Condition on Return"
          />
        </div>
        <div v-if="returnForm.condition_on_return === 'damaged' || returnForm.condition_on_return === 'lost'">
          <label for="return-damage-fee" class="block text-xs font-semibold text-ink mb-1">
            Additional Damage / Replacement Fee ({{ settingsStore.currencySymbol }})
          </label>
          <input
            id="return-damage-fee"
            v-model="returnForm.damage_or_lost_fine_amount"
            type="number"
            step="0.01"
            min="0"
            placeholder="0.00"
            class="w-full rounded-xl border border-black/14 bg-surface/50 focus:bg-white focus:border-ink px-3.5 py-2 text-sm focus:outline-none"
          />
        </div>
        <div>
          <label for="return-remarks-input" class="block text-xs font-semibold text-ink mb-1">Return Remarks</label>
          <textarea id="return-remarks-input" v-model="returnForm.remarks" rows="2" class="w-full rounded-xl border border-black/14 bg-surface/50 focus:bg-white focus:border-ink px-3.5 py-2 text-sm focus:outline-none" />
        </div>
        <div class="flex flex-wrap justify-end gap-2">
          <button type="button" class="btn-overtake-outline px-4 py-2 text-xs" @click="returnModalOpen = false">
            Cancel
          </button>
          <button type="submit" :disabled="processing" class="btn-overtake-lime inline-flex items-center gap-1.5 px-5 py-2 text-xs disabled:opacity-50">
            <LoadingSpinner v-if="processing" size="xs" />
            {{ processing ? 'Processing...' : 'Complete Return' }}
          </button>
        </div>
      </form>
    </BaseModal>
  </div>
</template>
