<script setup lang="ts">
import { computed, nextTick, onBeforeUnmount, onMounted, reactive, ref, watch } from 'vue';
import { libraryApi } from '@/services/api/library.api';
import { useAuthStore } from '@/stores/auth.store';
import { useToastStore } from '@/stores/toast.store';
import StatusBadge from '@/components/ui/StatusBadge.vue';
import BaseModal from '@/components/ui/BaseModal.vue';
import CustomSelect from '@/components/ui/CustomSelect.vue';
import WavyText from '@/components/ui/WavyText.vue';
import PaginationBar from '@/components/shared/PaginationBar.vue';
import CopyLabelPrintModal from '@/components/shared/CopyLabelPrintModal.vue';
import TableSkeletonRows from '@/components/ui/TableSkeletonRows.vue';
import EmptyState from '@/components/ui/EmptyState.vue';
import LoadingSpinner from '@/components/ui/LoadingSpinner.vue';

const authStore = useAuthStore();
const toastStore = useToastStore();
const autoFocusScanner = computed(
  () => authStore.user?.preferences?.desk_auto_focus_scanner !== false
);
const searchInputRef = ref<HTMLInputElement | null>(null);
const barcodeInputRef = ref<HTMLInputElement | null>(null);
let scannerFocusTimer: ReturnType<typeof setTimeout> | null = null;
const copies = ref<any[]>([]);
const books = ref<any[]>([]);
const statusFilterOptions = [
  { value: '', label: 'All Statuses' },
  { value: 'available', label: 'Available' },
  { value: 'borrowed', label: 'Borrowed' },
  { value: 'reserved_hold', label: 'Reserved Hold' },
  { value: 'maintenance', label: 'Maintenance' },
  { value: 'lost', label: 'Lost' },
  { value: 'archived', label: 'Archived' },
];
const conditionFilterOptions = [
  { value: '', label: 'All Conditions' },
  { value: 'new', label: 'New' },
  { value: 'good', label: 'Good' },
  { value: 'fair', label: 'Fair' },
  { value: 'damaged', label: 'Damaged' },
  { value: 'lost', label: 'Lost' },
];
const conditionFormOptions = [
  { value: 'new', label: 'New' },
  { value: 'good', label: 'Good' },
  { value: 'fair', label: 'Fair' },
  { value: 'damaged', label: 'Damaged' },
  { value: 'lost', label: 'Lost' },
];
const bookOptions = computed(() =>
  books.value.map((b) => ({ value: b.id, label: b.title }))
);
const copyStatusLocked = computed(() =>
  Boolean(
    editingCopy.value &&
      ['borrowed', 'reserved_hold', 'archived'].includes(editingCopy.value.status)
  )
);
const copyStatusFormOptions = computed(() => [
  { value: 'available', label: 'Available' },
  { value: 'maintenance', label: 'Maintenance' },
  ...(editingCopy.value ? [{ value: 'lost', label: 'Lost' }] : []),
]);
const meta = ref<any>(null);
const loading = ref(true);
const loadError = ref<string | null>(null);

const filters = reactive({
  search: '',
  status: '',
  condition: '',
  page: 1,
});

const hasActiveFilters = computed(() => Boolean(filters.search.trim() || filters.status || filters.condition));

let searchTimer: ReturnType<typeof setTimeout> | null = null;
watch(
  () => filters.search,
  () => {
    if (searchTimer) clearTimeout(searchTimer);
    searchTimer = setTimeout(() => {
      loadCopies(1);
    }, 300);
  }
);

const modalOpen = ref(false);
const labelModalOpen = ref(false);
const labelCopy = ref<any>(null);
const editingCopy = ref<any>(null);
const saving = ref(false);
const formErrors = ref<Record<string, string[]>>({});
const form = reactive({
  book_id: '',
  accession_number: '',
  barcode: '',
  condition: 'good',
  status: 'available',
  notes: '',
});

async function loadCopies(page = 1) {
  filters.page = page;
  loading.value = true;
  loadError.value = null;
  try {
    const [copiesRes, booksRes] = await Promise.all([
      libraryApi.getBookCopies(filters),
      books.value.length ? Promise.resolve({ data: books.value }) : libraryApi.getBooks({ per_page: 100 }),
    ]);
    copies.value = copiesRes.data || [];
    meta.value = copiesRes.meta || null;
    books.value = booksRes.data || [];

    if (modalOpen.value && !editingCopy.value && !form.book_id && books.value[0]) {
      form.book_id = books.value[0].id;
    }
  } catch (err: any) {
    const message = err.message || 'Unable to load physical copies.';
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
  filters.condition = '';
  loadCopies(1);
}

function openRegister() {
  editingCopy.value = null;
  formErrors.value = {};
  form.book_id = books.value[0]?.id || '';
  form.accession_number = `ACC-2026-${Math.floor(1000 + Math.random() * 9000)}`;
  form.barcode = `BC-890${Math.floor(10000 + Math.random() * 90000)}`;
  form.condition = 'new';
  form.status = 'available';
  form.notes = '';
  modalOpen.value = true;
}

function openEdit(copy: any) {
  editingCopy.value = copy;
  formErrors.value = {};
  form.book_id = copy.book_id;
  form.accession_number = copy.accession_number;
  form.barcode = copy.barcode || '';
  form.condition = copy.condition;
  form.status = copy.status;
  form.notes = copy.notes || '';
  modalOpen.value = true;
}

async function saveCopy() {
  saving.value = true;
  formErrors.value = {};
  try {
    if (editingCopy.value) {
      const updatePayload: Record<string, unknown> = {
        accession_number: form.accession_number,
        barcode: form.barcode || null,
        condition: form.condition,
        notes: form.notes,
      };
      if (!copyStatusLocked.value) {
        updatePayload.status = form.status;
      }
      await libraryApi.updateBookCopy(editingCopy.value.id, updatePayload);
      toastStore.success('Physical copy updated.');
    } else {
      await libraryApi.createBookCopy(form);
      toastStore.success('Physical book copy registered.');
    }
    modalOpen.value = false;
    await loadCopies(filters.page);
  } catch (err: any) {
    formErrors.value = err.validationErrors || {};
    toastStore.error(err.message);
  } finally {
    saving.value = false;
  }
}

function openLabelPrint(copy: any) {
  labelCopy.value = copy;
  labelModalOpen.value = true;
}

watch(
  modalOpen,
  async (isOpen) => {
    if (scannerFocusTimer) {
      clearTimeout(scannerFocusTimer);
      scannerFocusTimer = null;
    }
    if (!isOpen || editingCopy.value || !autoFocusScanner.value) return;
    await nextTick();
    await nextTick();
    barcodeInputRef.value?.focus({ preventScroll: true });
    barcodeInputRef.value?.select();
    scannerFocusTimer = setTimeout(() => {
      if (!modalOpen.value || editingCopy.value || !barcodeInputRef.value) return;
      const active = document.activeElement;
      if (!active || active === document.body || active.getAttribute('role') === 'dialog') {
        barcodeInputRef.value.focus({ preventScroll: true });
        barcodeInputRef.value.select();
      }
    }, 40);
  },
  { flush: 'post' }
);

onMounted(async () => {
  loadCopies(1);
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
        <h2 class="font-display text-2xl font-semibold text-ink">Physical Inventory Management (Book Copies)</h2>
        <p class="text-sm text-ink-muted">Track individual physical book copies by unique accession number, barcode, physical condition, and circulation state.</p>
      </div>
      <button
        v-if="authStore.hasPermission('inventory.manage')"
        type="button"
        class="btn-overtake-dark px-5 py-2.5 text-xs self-start sm:self-auto"
        @click="openRegister"
      >
        <WavyText text="+ Register Physical Copy" />
      </button>
    </div>

    <!-- Filters -->
    <div class="card-editorial p-4 flex flex-wrap gap-3">
      <input
        ref="searchInputRef"
        v-model="filters.search"
        type="search"
        aria-label="Search accession number, barcode, or book title"
        placeholder="Search accession #, barcode, or book title..."
        class="w-full sm:w-auto sm:flex-1 sm:min-w-55 rounded-xl border border-black/14 bg-surface/50 focus:bg-white focus:border-ink px-3.5 py-2 text-sm focus:outline-none"
        @keyup.enter="loadCopies(1)"
      />
      <CustomSelect
        v-model="filters.status"
        :options="statusFilterOptions"
        aria-label="Filter by copy status"
        min-width="sm:min-w-40"
        @change="loadCopies(1)"
      />
      <CustomSelect
        v-model="filters.condition"
        :options="conditionFilterOptions"
        aria-label="Filter by physical condition"
        min-width="sm:min-w-40"
        @change="loadCopies(1)"
      />
      <button
        v-if="hasActiveFilters"
        type="button"
        class="btn-overtake-outline px-4 py-2 text-xs"
        @click="resetFilters"
      >
        Reset
      </button>
      <button type="button" class="btn-overtake-dark px-5 py-2 text-xs" @click="loadCopies(1)">
        Filter
      </button>
    </div>

    <div class="card-editorial overflow-hidden">
      <div class="overflow-x-auto">
        <table class="w-full min-w-190 text-left border-collapse text-sm">
          <thead>
            <tr class="border-b border-black/[0.07] bg-[#fafafa] text-[11px] font-semibold uppercase tracking-wider text-ink-muted">
              <th class="px-4 py-3.5 whitespace-nowrap">Accession # / Barcode</th>
              <th class="px-4 py-3.5 whitespace-nowrap">Catalog Title</th>
              <th class="px-4 py-3.5 whitespace-nowrap">Condition</th>
              <th class="px-4 py-3.5 whitespace-nowrap">Status</th>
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
                  title="Failed to load inventory"
                  :description="loadError"
                  action-label="Retry"
                  @action="loadCopies(filters.page)"
                />
              </td>
            </tr>
            <tr v-else-if="!copies.length">
              <td colspan="5" class="p-4">
                <EmptyState
                  compact
                  title="No physical copies found"
                  :description="hasActiveFilters ? 'Try clearing your active status or search filters.' : 'Register a physical book copy to track inventory.'"
                  :action-label="hasActiveFilters ? 'Clear Filters' : undefined"
                  @action="resetFilters"
                />
              </td>
            </tr>
            <template v-else>
              <tr v-for="c in copies" :key="c.id" class="hover:bg-surface/60 transition-colors">
                <td class="px-4 py-3 whitespace-nowrap">
                  <div class="font-mono font-semibold text-ink">{{ c.accession_number }}</div>
                  <div class="text-xs font-mono text-ink-muted">Barcode: {{ c.barcode || '—' }}</div>
                </td>
                <td class="px-4 py-3 font-medium text-ink">{{ c.book?.title || '—' }}</td>
                <td class="px-4 py-3"><StatusBadge :status="c.condition" /></td>
                <td class="px-4 py-3"><StatusBadge :status="c.status" /></td>
                <td class="px-4 py-3 text-right space-x-2 whitespace-nowrap">
                  <button
                    type="button"
                    class="btn-overtake-outline px-3 py-1 text-xs"
                    @click="openLabelPrint(c)"
                  >
                    Print Label
                  </button>
                  <button
                    v-if="authStore.hasPermission('inventory.manage')"
                    type="button"
                    class="rounded-full bg-surface hover:bg-ink hover:text-white px-3 py-1 text-xs font-semibold text-ink whitespace-nowrap transition-colors cursor-pointer"
                    @click="openEdit(c)"
                  >
                    Update
                  </button>
                </td>
              </tr>
            </template>
          </tbody>
        </table>
      </div>
      <PaginationBar :meta="meta" @change="loadCopies" />
    </div>

    <BaseModal
      :open="modalOpen"
      :title="editingCopy ? `Update Copy ${editingCopy.accession_number}` : 'Register Physical Book Copy'"
      @close="modalOpen = false"
    >
      <form class="space-y-4" @submit.prevent="saveCopy">
        <div v-if="!editingCopy">
          <span class="block text-xs font-semibold text-ink mb-1">Catalog Title</span>
          <CustomSelect
            v-model="form.book_id"
            :options="bookOptions"
            searchable
            min-width="w-full"
            aria-label="Catalog title"
          />
        </div>
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
          <div>
            <label for="copy-accession-input" class="block text-xs font-semibold text-ink mb-1">Accession Number</label>
            <input id="copy-accession-input" v-model="form.accession_number" type="text" required class="w-full rounded-xl border border-black/14 bg-surface/50 focus:bg-white focus:border-ink px-3.5 py-2 text-sm focus:outline-none" />
            <p v-if="formErrors.accession_number" class="text-xs text-rose-600 mt-1">{{ formErrors.accession_number[0] }}</p>
          </div>
          <div>
            <label for="copy-barcode-input" class="block text-xs font-semibold text-ink mb-1">Barcode</label>
            <input id="copy-barcode-input" ref="barcodeInputRef" v-model="form.barcode" :data-autofocus="autoFocusScanner && !editingCopy ? '' : undefined" type="text" class="w-full rounded-xl border border-black/14 bg-surface/50 focus:bg-white focus:border-ink px-3.5 py-2 text-sm focus:outline-none" />
            <p v-if="formErrors.barcode" class="text-xs text-rose-600 mt-1">{{ formErrors.barcode[0] }}</p>
          </div>
        </div>
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
          <div>
            <span class="block text-xs font-semibold text-ink mb-1">Physical Condition</span>
            <CustomSelect
              v-model="form.condition"
              :options="conditionFormOptions"
              min-width="w-full"
              aria-label="Physical condition"
            />
          </div>
          <div>
            <span class="block text-xs font-semibold text-ink mb-1">Circulation Status</span>
            <div
              v-if="copyStatusLocked"
              class="rounded-xl border border-black/10 bg-surface px-3.5 py-2 text-xs font-medium text-ink-muted capitalize"
            >
              {{ editingCopy?.status?.replace(/_/g, ' ') }} (managed via circulation/reservations)
            </div>
            <CustomSelect
              v-else
              v-model="form.status"
              :options="copyStatusFormOptions"
              min-width="w-full"
              aria-label="Circulation status"
            />
          </div>
        </div>
        <div>
          <label for="copy-notes-input" class="block text-xs font-semibold text-ink mb-1">Notes</label>
          <textarea id="copy-notes-input" v-model="form.notes" rows="2" class="w-full rounded-xl border border-black/14 bg-surface/50 focus:bg-white focus:border-ink px-3.5 py-2 text-sm focus:outline-none" />
        </div>
        <div class="flex flex-wrap justify-end gap-2">
          <button type="button" class="btn-overtake-outline px-4 py-2 text-xs" @click="modalOpen = false">
            Cancel
          </button>
          <button
            type="submit"
            :disabled="saving || (!editingCopy && loading && !books.length)"
            class="btn-overtake-dark inline-flex items-center gap-1.5 px-5 py-2 text-xs disabled:opacity-50"
          >
            <LoadingSpinner v-if="saving" size="xs" />
            {{ saving ? 'Saving...' : 'Save Copy' }}
          </button>
        </div>
      </form>
    </BaseModal>

    <CopyLabelPrintModal :open="labelModalOpen" :copy="labelCopy" @close="labelModalOpen = false" />
  </div>
</template>
