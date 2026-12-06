<script setup lang="ts">
import { onMounted, reactive, ref } from 'vue';
import { libraryApi } from '@/services/api/library.api';
import { useToastStore } from '@/stores/toast.store';
import StatusBadge from '@/components/ui/StatusBadge.vue';
import BaseModal from '@/components/ui/BaseModal.vue';
import PaginationBar from '@/components/shared/PaginationBar.vue';
import CopyLabelPrintModal from '@/components/shared/CopyLabelPrintModal.vue';

const toastStore = useToastStore();
const copies = ref<any[]>([]);
const books = ref<any[]>([]);
const meta = ref<any>(null);
const loading = ref(true);

const filters = reactive({
  search: '',
  status: '',
  condition: '',
  page: 1,
});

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
  try {
    const [copiesRes, booksRes] = await Promise.all([
      libraryApi.getBookCopies(filters),
      books.value.length ? Promise.resolve({ data: books.value }) : libraryApi.getBooks({ per_page: 100 }),
    ]);
    copies.value = copiesRes.data || [];
    meta.value = copiesRes.meta || null;
    books.value = booksRes.data || [];
  } catch (err: any) {
    toastStore.error(err.message);
  } finally {
    loading.value = false;
  }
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
      await libraryApi.updateBookCopy(editingCopy.value.id, {
        condition: form.condition,
        status: form.status,
        notes: form.notes,
      });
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

onMounted(() => loadCopies(1));
</script>

<template>
  <div class="space-y-5">
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
      <div>
        <h2 class="text-xl font-bold text-slate-900">Physical Inventory Management (Book Copies)</h2>
        <p class="text-sm text-slate-500">Track individual physical book copies by unique accession number, barcode, physical condition, and circulation state.</p>
      </div>
      <button
        type="button"
        class="rounded-lg bg-gradient-to-r from-[#991B1B] to-[#7F1D1D] hover:from-[#7F1D1D] hover:to-[#631515] text-white px-4 py-2 text-xs font-semibold"
        @click="openRegister"
      >
        + Register Physical Copy
      </button>
    </div>

    <!-- Filters -->
    <div class="bg-white rounded-xl border border-slate-200 p-4 flex flex-wrap gap-3">
      <input
        v-model="filters.search"
        type="search"
        placeholder="Search accession #, barcode, or book title..."
        class="flex-1 min-w-[220px] rounded-lg border border-slate-300 px-3 py-1.5 text-sm"
        @keyup.enter="loadCopies(1)"
      />
      <select v-model="filters.status" class="rounded-lg border border-slate-300 px-3 py-1.5 text-sm" @change="loadCopies(1)">
        <option value="">All Statuses</option>
        <option value="available">Available</option>
        <option value="borrowed">Borrowed</option>
        <option value="reserved_hold">Reserved Hold</option>
        <option value="maintenance">Maintenance</option>
        <option value="lost">Lost</option>
      </select>
      <select v-model="filters.condition" class="rounded-lg border border-slate-300 px-3 py-1.5 text-sm" @change="loadCopies(1)">
        <option value="">All Conditions</option>
        <option value="new">New</option>
        <option value="good">Good</option>
        <option value="fair">Fair</option>
        <option value="damaged">Damaged</option>
      </select>
      <button type="button" class="rounded-lg bg-slate-900 text-white px-4 py-1.5 text-xs font-semibold" @click="loadCopies(1)">
        Filter
      </button>
    </div>

    <div class="bg-white rounded-xl border border-slate-200 overflow-hidden">
      <div class="overflow-x-auto">
        <table class="w-full text-left border-collapse text-sm">
          <thead>
            <tr class="border-b border-slate-200 bg-slate-50 text-xs font-semibold uppercase text-slate-500">
              <th class="px-4 py-3">Accession # / Barcode</th>
              <th class="px-4 py-3">Catalog Title</th>
              <th class="px-4 py-3">Condition</th>
              <th class="px-4 py-3">Status</th>
              <th class="px-4 py-3 text-right">Actions</th>
            </tr>
          </thead>
          <tbody class="divide-y divide-slate-200">
            <tr v-if="loading">
              <td colspan="5" class="px-4 py-8 text-center text-slate-400">Loading physical copies...</td>
            </tr>
            <tr v-else-if="!copies.length">
              <td colspan="5" class="px-4 py-8 text-center text-slate-500">No physical copies found.</td>
            </tr>
            <tr v-for="c in copies" :key="c.id" class="hover:bg-slate-50">
              <td class="px-4 py-3">
                <div class="font-mono font-semibold text-slate-900">{{ c.accession_number }}</div>
                <div class="text-xs font-mono text-slate-500">Barcode: {{ c.barcode || '—' }}</div>
              </td>
              <td class="px-4 py-3 font-medium text-slate-800">{{ c.book?.title || '—' }}</td>
              <td class="px-4 py-3"><StatusBadge :status="c.condition" /></td>
              <td class="px-4 py-3"><StatusBadge :status="c.status" /></td>
              <td class="px-4 py-3 text-right space-x-3 whitespace-nowrap">
                <button
                  type="button"
                  class="text-xs font-semibold text-slate-700 hover:text-slate-900 cursor-pointer"
                  @click="openLabelPrint(c)"
                >
                  Print Label
                </button>
                <button
                  type="button"
                  class="text-xs font-semibold text-[#991B1B] hover:text-[#7F1D1D] cursor-pointer"
                  @click="openEdit(c)"
                >
                  Update
                </button>
              </td>
            </tr>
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
          <label class="block text-xs font-semibold text-slate-700 mb-1">Catalog Title</label>
          <select v-model="form.book_id" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            <option v-for="b in books" :key="b.id" :value="b.id">{{ b.title }}</option>
          </select>
        </div>
        <div v-if="!editingCopy" class="grid grid-cols-2 gap-3">
          <div>
            <label class="block text-xs font-semibold text-slate-700 mb-1">Accession Number</label>
            <input v-model="form.accession_number" type="text" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm" />
            <p v-if="formErrors.accession_number" class="text-xs text-rose-600 mt-1">{{ formErrors.accession_number[0] }}</p>
          </div>
          <div>
            <label class="block text-xs font-semibold text-slate-700 mb-1">Barcode</label>
            <input v-model="form.barcode" type="text" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm" />
            <p v-if="formErrors.barcode" class="text-xs text-rose-600 mt-1">{{ formErrors.barcode[0] }}</p>
          </div>
        </div>
        <div class="grid grid-cols-2 gap-3">
          <div>
            <label class="block text-xs font-semibold text-slate-700 mb-1">Physical Condition</label>
            <select v-model="form.condition" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
              <option value="new">New</option>
              <option value="good">Good</option>
              <option value="fair">Fair</option>
              <option value="damaged">Damaged</option>
            </select>
          </div>
          <div>
            <label class="block text-xs font-semibold text-slate-700 mb-1">Circulation Status</label>
            <select v-model="form.status" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
              <option value="available">Available</option>
              <option value="maintenance">Maintenance</option>
              <option v-if="editingCopy" value="lost">Lost</option>
            </select>
          </div>
        </div>
        <div>
          <label class="block text-xs font-semibold text-slate-700 mb-1">Notes</label>
          <textarea v-model="form.notes" rows="2" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm" />
        </div>
        <div class="flex justify-end gap-2">
          <button type="button" class="rounded-lg border border-slate-300 px-4 py-2 text-xs font-semibold" @click="modalOpen = false">
            Cancel
          </button>
          <button type="submit" :disabled="saving" class="rounded-lg bg-[#991B1B] text-white px-4 py-2 text-xs font-semibold">
            {{ saving ? 'Saving...' : 'Save Copy' }}
          </button>
        </div>
      </form>
    </BaseModal>

    <CopyLabelPrintModal :open="labelModalOpen" :copy="labelCopy" @close="labelModalOpen = false" />
  </div>
</template>
