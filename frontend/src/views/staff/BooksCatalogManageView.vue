<script setup lang="ts">
import { computed, onMounted, reactive, ref } from 'vue';
import { libraryApi } from '@/services/api/library.api';
import { useAuthStore } from '@/stores/auth.store';
import { useToastStore } from '@/stores/toast.store';
import BaseModal from '@/components/ui/BaseModal.vue';
import ConfirmDialog from '@/components/ui/ConfirmDialog.vue';
import CustomSelect from '@/components/ui/CustomSelect.vue';
import CustomMultiSelect from '@/components/ui/CustomMultiSelect.vue';
import CustomCheckbox from '@/components/ui/CustomCheckbox.vue';
import WavyText from '@/components/ui/WavyText.vue';
import PaginationBar from '@/components/shared/PaginationBar.vue';

const authStore = useAuthStore();
const toastStore = useToastStore();

const books = ref<any[]>([]);
const categories = ref<any[]>([]);
const authors = ref<any[]>([]);
const publishers = ref<any[]>([]);
const meta = ref<any>(null);
const loading = ref(true);

const filters = reactive({
  search: '',
  category_id: '',
  author_id: '',
  publisher_id: '',
  available_only: false,
  include_archived: false,
  sort_by: 'title',
  sort_dir: 'asc',
  page: 1,
});

const bookModalOpen = ref(false);
const refModalOpen = ref(false);
const editingBook = ref<any>(null);
const saving = ref(false);
const uploadingCover = ref(false);
const bookErrors = ref<Record<string, string[]>>({});
const refErrors = ref<Record<string, string[]>>({});

const bookForm = reactive({
  isbn: '',
  title: '',
  description: '',
  category_id: '',
  publisher_id: '',
  publication_year: 2024,
  edition: '1st Edition',
  language: 'English',
  author_ids: [] as number[],
});

type RefTab = 'category' | 'author' | 'publisher';
const activeRefTab = ref<RefTab>('category');
const editingRef = ref<any>(null);
const refForm = reactive({
  name: '',
  description: '',
  contact_number: '',
  email: '',
});

const confirmState = reactive<{
  open: boolean;
  title: string;
  message: string;
  confirmLabel: string;
  loading: boolean;
  action: (() => Promise<void>) | null;
}>({
  open: false,
  title: '',
  message: '',
  confirmLabel: 'Confirm',
  loading: false,
  action: null,
});

const activeRefList = computed(() => {
  if (activeRefTab.value === 'category') return categories.value;
  if (activeRefTab.value === 'author') return authors.value;
  return publishers.value;
});

const categoryFilterOptions = computed(() => [
  { value: '', label: 'All Categories' },
  ...categories.value.map((c) => ({ value: c.id, label: c.name })),
]);
const categoryFormOptions = computed(() =>
  categories.value.map((c) => ({ value: c.id, label: c.name }))
);
const authorFilterOptions = computed(() => [
  { value: '', label: 'All Authors' },
  ...authors.value.map((a) => ({ value: a.id, label: a.name })),
]);
const authorMultiOptions = computed(() =>
  authors.value.map((a) => ({ value: a.id, label: a.name }))
);
const publisherFilterOptions = computed(() => [
  { value: '', label: 'All Publishers' },
  ...publishers.value.map((p) => ({ value: p.id, label: p.name })),
]);
const publisherFormOptions = computed(() => [
  { value: '', label: 'None' },
  ...publishers.value.map((p) => ({ value: p.id, label: p.name })),
]);
const sortByOptions = [
  { value: 'title', label: 'Title' },
  { value: 'publication_year', label: 'Year' },
  { value: 'created_at', label: 'Date Added' },
];
const sortDirOptions = [
  { value: 'asc', label: 'Asc' },
  { value: 'desc', label: 'Desc' },
];

async function loadCatalog(page = 1) {
  filters.page = page;
  loading.value = true;
  try {
    const [booksRes, catRes, authRes, pubRes] = await Promise.all([
      libraryApi.getBooks({
        ...filters,
        available_only: filters.available_only ? 1 : undefined,
        include_archived: filters.include_archived ? 1 : undefined,
      }),
      libraryApi.getCategories(),
      libraryApi.getAuthors(),
      libraryApi.getPublishers(),
    ]);
    books.value = booksRes.data || [];
    meta.value = booksRes.meta || null;
    categories.value = catRes.data || [];
    authors.value = authRes.data || [];
    publishers.value = pubRes.data || [];

    if (bookModalOpen.value && !editingBook.value) {
      if (!bookForm.category_id && categories.value[0]) {
        bookForm.category_id = categories.value[0].id;
      }
      if (!bookForm.publisher_id && publishers.value[0]) {
        bookForm.publisher_id = publishers.value[0].id;
      }
      if (!bookForm.author_ids.length && authors.value[0]) {
        bookForm.author_ids = [authors.value[0].id];
      }
    }
  } catch (err: any) {
    toastStore.error(err.message);
  } finally {
    loading.value = false;
  }
}

function openCreateBook() {
  editingBook.value = null;
  bookErrors.value = {};
  bookForm.isbn = '';
  bookForm.title = '';
  bookForm.description = '';
  bookForm.category_id = categories.value[0]?.id || '';
  bookForm.publisher_id = publishers.value[0]?.id || '';
  bookForm.publication_year = new Date().getFullYear();
  bookForm.edition = '1st Edition';
  bookForm.language = 'English';
  bookForm.author_ids = authors.value[0] ? [authors.value[0].id] : [];
  bookModalOpen.value = true;
}

function openEditBook(book: any) {
  editingBook.value = book;
  bookErrors.value = {};
  bookForm.isbn = book.isbn || '';
  bookForm.title = book.title;
  bookForm.description = book.description || '';
  bookForm.category_id = book.category_id;
  bookForm.publisher_id = book.publisher_id || '';
  bookForm.publication_year = book.publication_year || new Date().getFullYear();
  bookForm.edition = book.edition || '';
  bookForm.language = book.language || 'English';
  bookForm.author_ids = (book.authors || []).map((a: any) => a.id);
  bookModalOpen.value = true;
}

async function saveBook() {
  saving.value = true;
  bookErrors.value = {};
  try {
    if (editingBook.value) {
      await libraryApi.updateBook(editingBook.value.id, bookForm);
      toastStore.success('Catalog title updated.');
    } else {
      await libraryApi.createBook(bookForm);
      toastStore.success('Catalog title created.');
    }
    bookModalOpen.value = false;
    await loadCatalog(filters.page);
  } catch (err: any) {
    bookErrors.value = err.validationErrors || {};
    toastStore.error(err.message);
  } finally {
    saving.value = false;
  }
}

function openRefManager(tab: RefTab = 'category') {
  activeRefTab.value = tab;
  resetRefForm();
  refModalOpen.value = true;
}

function switchRefTab(tab: RefTab) {
  activeRefTab.value = tab;
  resetRefForm();
}

function resetRefForm() {
  editingRef.value = null;
  refErrors.value = {};
  refForm.name = '';
  refForm.description = '';
  refForm.contact_number = '';
  refForm.email = '';
}

function editRefItem(item: any) {
  editingRef.value = item;
  refErrors.value = {};
  refForm.name = item.name || '';
  refForm.description = item.description || item.biography || item.address || '';
  refForm.contact_number = item.contact_number || '';
  refForm.email = item.email || '';
}

async function saveReference() {
  saving.value = true;
  refErrors.value = {};
  try {
    if (activeRefTab.value === 'category') {
      const payload = { name: refForm.name, description: refForm.description || undefined };
      if (editingRef.value) {
        await libraryApi.updateCategory(editingRef.value.id, payload);
        toastStore.success('Category updated.');
      } else {
        await libraryApi.createCategory(payload);
        toastStore.success('Added new category.');
      }
    } else if (activeRefTab.value === 'author') {
      const payload = { name: refForm.name, biography: refForm.description || undefined };
      if (editingRef.value) {
        await libraryApi.updateAuthor(editingRef.value.id, payload);
        toastStore.success('Author updated.');
      } else {
        await libraryApi.createAuthor(payload);
        toastStore.success('Added new author.');
      }
    } else {
      const payload = {
        name: refForm.name,
        address: refForm.description || undefined,
        contact_number: refForm.contact_number || undefined,
        email: refForm.email || undefined,
      };
      if (editingRef.value) {
        await libraryApi.updatePublisher(editingRef.value.id, payload);
        toastStore.success('Publisher updated.');
      } else {
        await libraryApi.createPublisher(payload);
        toastStore.success('Added new publisher.');
      }
    }
    resetRefForm();
    await loadCatalog(filters.page);
  } catch (err: any) {
    refErrors.value = err.validationErrors || {};
    toastStore.error(err.message);
  } finally {
    saving.value = false;
  }
}

function requestDeleteRef(item: any) {
  const typeLabel = activeRefTab.value;
  confirmState.title = `Delete ${typeLabel.charAt(0).toUpperCase() + typeLabel.slice(1)}`;
  confirmState.message = `Delete "${item.name}"? Records linked to active books cannot be deleted unless unlinked first.`;
  confirmState.confirmLabel = 'Delete';
  confirmState.action = async () => {
    if (activeRefTab.value === 'category') {
      await libraryApi.deleteCategory(item.id);
    } else if (activeRefTab.value === 'author') {
      await libraryApi.deleteAuthor(item.id);
    } else {
      await libraryApi.deletePublisher(item.id);
    }
    toastStore.success(`Deleted ${typeLabel} "${item.name}".`);
    if (editingRef.value?.id === item.id) resetRefForm();
    await loadCatalog(filters.page);
  };
  confirmState.open = true;
}

function requestArchive(book: any) {
  confirmState.title = 'Archive Catalog Title';
  confirmState.message = `Archive "${book.title}"? All currently available physical copies will be marked archived. Titles with active borrowings or reservation holds cannot be archived.`;
  confirmState.confirmLabel = 'Archive Title';
  confirmState.action = async () => {
    await libraryApi.archiveBook(book.id);
    toastStore.success(`Archived "${book.title}".`);
    await loadCatalog(filters.page);
  };
  confirmState.open = true;
}

function requestRestore(book: any) {
  confirmState.title = 'Restore Archived Title';
  confirmState.message = `Restore "${book.title}" to the active catalog? Archived physical copies will be returned to Available status.`;
  confirmState.confirmLabel = 'Restore Title';
  confirmState.action = async () => {
    await libraryApi.restoreBook(book.id);
    toastStore.success(`Restored "${book.title}" to active catalog.`);
    await loadCatalog(filters.page);
  };
  confirmState.open = true;
}

async function handleCoverUpload(event: Event) {
  const input = event.target as HTMLInputElement;
  const file = input.files?.[0];
  if (!file || !editingBook.value) return;

  uploadingCover.value = true;
  try {
    const res = await libraryApi.uploadBookCover(editingBook.value.id, file);
    editingBook.value = res.data;
    toastStore.success('Book cover uploaded.');
    await loadCatalog(filters.page);
  } catch (err: any) {
    toastStore.error(err.message || 'Unable to upload cover image.');
  } finally {
    uploadingCover.value = false;
    input.value = '';
  }
}

async function handleRemoveCover() {
  if (!editingBook.value) return;
  uploadingCover.value = true;
  try {
    const res = await libraryApi.removeBookCover(editingBook.value.id);
    editingBook.value = res.data;
    toastStore.success('Book cover removed.');
    await loadCatalog(filters.page);
  } catch (err: any) {
    toastStore.error(err.message || 'Unable to remove cover image.');
  } finally {
    uploadingCover.value = false;
  }
}

async function runConfirmedAction() {
  if (!confirmState.action) return;
  confirmState.loading = true;
  try {
    await confirmState.action();
    confirmState.open = false;
  } catch (err: any) {
    toastStore.error(err.message);
  } finally {
    confirmState.loading = false;
  }
}

onMounted(() => loadCatalog(1));
</script>

<template>
  <div class="space-y-5">
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
      <div>
        <h2 class="font-display text-2xl font-semibold text-[#0b0b0c]">Book Catalog Management</h2>
        <p class="text-sm text-[#6a6e6e]">Manage bibliographic titles, categories, authors, and publishers. Physical copy availability is derived automatically.</p>
      </div>
      <div class="flex flex-wrap items-center gap-2">
        <button
          type="button"
          class="btn-overtake-outline px-4 py-2 text-xs"
          @click="openRefManager('category')"
        >
          <WavyText text="Manage Categories / Authors / Publishers" />
        </button>
        <button
          type="button"
          class="btn-overtake-dark px-5 py-2 text-xs"
          @click="openCreateBook"
        >
          <WavyText text="+ New Book Title" />
        </button>
      </div>
    </div>

    <!-- Search & Filter Bar -->
    <div class="card-editorial p-4 space-y-3">
      <div class="flex flex-wrap items-center gap-3">
        <input
          v-model="filters.search"
          type="search"
          placeholder="Search by title, ISBN, or author..."
          class="flex-1 min-w-[220px] rounded-xl border border-black/14 bg-[#f5f5f5]/50 focus:bg-white focus:border-[#0b0b0c] px-3.5 py-2 text-sm focus:outline-none"
          @keyup.enter="loadCatalog(1)"
        />
        <CustomSelect
          v-model="filters.category_id"
          :options="categoryFilterOptions"
          aria-label="Filter by category"
          min-width="min-w-[165px]"
          @change="loadCatalog(1)"
        />
        <CustomSelect
          v-model="filters.author_id"
          :options="authorFilterOptions"
          aria-label="Filter by author"
          min-width="min-w-[155px]"
          @change="loadCatalog(1)"
        />
        <CustomSelect
          v-model="filters.publisher_id"
          :options="publisherFilterOptions"
          aria-label="Filter by publisher"
          min-width="min-w-[165px]"
          @change="loadCatalog(1)"
        />
      </div>
      <div class="flex flex-wrap items-center justify-between gap-3">
        <div class="flex flex-wrap items-center gap-3">
          <CustomCheckbox
            v-model="filters.available_only"
            label="Available Copies Only"
            pill
            @change="loadCatalog(1)"
          />
          <CustomCheckbox
            v-model="filters.include_archived"
            label="Include Archived Titles"
            pill
            @change="loadCatalog(1)"
          />
          <div class="flex items-center gap-1.5 text-xs">
            <span class="text-[#6a6e6e]">Sort:</span>
            <CustomSelect
              v-model="filters.sort_by"
              :options="sortByOptions"
              variant="compact"
              aria-label="Sort field"
              @change="loadCatalog(1)"
            />
            <CustomSelect
              v-model="filters.sort_dir"
              :options="sortDirOptions"
              variant="compact"
              aria-label="Sort direction"
              @change="loadCatalog(1)"
            />
          </div>
        </div>
        <button
          type="button"
          class="btn-overtake-dark px-5 py-1.5 text-xs"
          @click="loadCatalog(1)"
        >
          Search
        </button>
      </div>
    </div>

    <!-- Books Table -->
    <div class="card-editorial overflow-hidden">
      <div class="overflow-x-auto">
        <table class="w-full text-left border-collapse text-sm">
          <thead>
            <tr class="border-b border-black/[0.07] bg-[#fafafa] text-[11px] font-semibold uppercase tracking-wider text-[#6a6e6e]">
              <th class="px-4 py-3.5">Title &amp; ISBN</th>
              <th class="px-4 py-3.5">Authors</th>
              <th class="px-4 py-3.5">Category</th>
              <th class="px-4 py-3.5">Physical Copies</th>
              <th class="px-4 py-3.5 text-right">Actions</th>
            </tr>
          </thead>
          <tbody class="divide-y divide-black/[0.06]">
            <tr v-if="loading">
              <td colspan="5" class="px-4 py-8 text-center text-[#6a6e6e]">Loading catalog...</td>
            </tr>
            <tr v-else-if="!books.length">
              <td colspan="5" class="px-4 py-8 text-center text-[#6a6e6e]">No catalog titles match your filter.</td>
            </tr>
            <tr v-for="b in books" :key="b.id" class="hover:bg-[#f5f5f5]/60 transition-colors" :class="b.archived_at ? 'bg-[#f5f5f5]/80 opacity-80' : ''">
              <td class="px-4 py-3">
                <div class="flex items-center gap-3">
                  <div class="w-10 h-14 rounded-lg bg-[#122020] shrink-0 overflow-hidden flex items-center justify-center border border-black/[0.08]">
                    <img v-if="b.cover_image_url" :src="b.cover_image_url" :alt="b.title" class="w-full h-full object-cover" />
                    <span v-else class="text-[9px] font-bold text-[#9efc65] px-1 text-center leading-tight">BOOK</span>
                  </div>
                  <div>
                    <div class="font-semibold text-[#0b0b0c] flex items-center gap-2">
                      <span>{{ b.title }}</span>
                      <span v-if="b.archived_at" class="rounded-full bg-black/10 text-[#0b0b0c] px-2 py-0.5 text-[10px] font-bold uppercase">
                        Archived
                      </span>
                    </div>
                    <div class="text-xs text-[#6a6e6e]">
                      ISBN: {{ b.isbn || 'N/A' }} &middot; {{ b.edition || 'Standard' }} &middot; {{ b.language || 'English' }} ({{ b.publication_year || '—' }})
                    </div>
                  </div>
                </div>
              </td>
              <td class="px-4 py-3 text-[#6a6e6e] text-xs">
                {{ (b.authors || []).map((a: any) => a.name).join(', ') || '—' }}
              </td>
              <td class="px-4 py-3 text-xs text-[#0b0b0c]">{{ b.category?.name || '—' }}</td>
              <td class="px-4 py-3">
                <span
                  class="inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-semibold"
                  :class="
                    b.available_copies_count > 0
                      ? 'bg-[#9efc65]/35 text-[#122020]'
                      : 'bg-rose-50 text-rose-700'
                  "
                >
                  {{ b.available_copies_count ?? 0 }} / {{ b.total_copies_count ?? 0 }} Available
                </span>
              </td>
              <td class="px-4 py-3 text-right space-x-2 whitespace-nowrap">
                <button
                  type="button"
                  class="rounded-full bg-[#f5f5f5] hover:bg-[#0b0b0c] hover:text-white px-3 py-1 text-xs font-semibold text-[#0b0b0c] transition-colors cursor-pointer"
                  @click="openEditBook(b)"
                >
                  Edit
                </button>
                <button
                  v-if="authStore.isAdmin && !b.archived_at"
                  type="button"
                  class="rounded-full border border-rose-200 hover:bg-rose-50 px-3 py-1 text-xs font-semibold text-rose-600 cursor-pointer"
                  @click="requestArchive(b)"
                >
                  Archive
                </button>
                <button
                  v-if="authStore.isAdmin && b.archived_at"
                  type="button"
                  class="rounded-full bg-[#9efc65]/35 hover:bg-[#9efc65] px-3 py-1 text-xs font-semibold text-[#122020] cursor-pointer"
                  @click="requestRestore(b)"
                >
                  Restore
                </button>
              </td>
            </tr>
          </tbody>
        </table>
      </div>
      <PaginationBar :meta="meta" @change="loadCatalog" />
    </div>

    <!-- Add/Edit Book Modal -->
    <BaseModal
      :open="bookModalOpen"
      :title="editingBook ? 'Edit Catalog Book Title' : 'Add Catalog Book Title'"
      max-width="max-w-xl"
      @close="bookModalOpen = false"
    >
      <form class="space-y-4" @submit.prevent="saveBook">
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
          <div class="sm:col-span-2">
            <label class="block text-xs font-semibold text-slate-700 mb-1">Book Title</label>
            <input
              v-model="bookForm.title"
              type="text"
              required
              class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"
            />
            <p v-if="bookErrors.title" class="text-xs text-rose-600 mt-1">{{ bookErrors.title[0] }}</p>
          </div>
          <div>
            <label class="block text-xs font-semibold text-slate-700 mb-1">ISBN</label>
            <input
              v-model="bookForm.isbn"
              type="text"
              placeholder="9780132350884"
              class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"
            />
            <p v-if="bookErrors.isbn" class="text-xs text-rose-600 mt-1">{{ bookErrors.isbn[0] }}</p>
          </div>
          <div>
            <label class="block text-xs font-semibold text-[#0b0b0c] mb-1">Category</label>
            <CustomSelect
              v-model="bookForm.category_id"
              :options="categoryFormOptions"
              min-width="w-full"
              aria-label="Book category"
            />
            <p v-if="bookErrors.category_id" class="text-xs text-rose-600 mt-1">{{ bookErrors.category_id[0] }}</p>
          </div>
          <div>
            <label class="block text-xs font-semibold text-[#0b0b0c] mb-1">Publisher</label>
            <CustomSelect
              v-model="bookForm.publisher_id"
              :options="publisherFormOptions"
              min-width="w-full"
              aria-label="Book publisher"
            />
          </div>
          <div>
            <label class="block text-xs font-semibold text-slate-700 mb-1">Publication Year</label>
            <input
              v-model.number="bookForm.publication_year"
              type="number"
              class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"
            />
            <p v-if="bookErrors.publication_year" class="text-xs text-rose-600 mt-1">{{ bookErrors.publication_year[0] }}</p>
          </div>
          <div>
            <label class="block text-xs font-semibold text-slate-700 mb-1">Edition</label>
            <input
              v-model="bookForm.edition"
              type="text"
              placeholder="e.g. 2nd Edition"
              class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"
            />
            <p v-if="bookErrors.edition" class="text-xs text-rose-600 mt-1">{{ bookErrors.edition[0] }}</p>
          </div>
          <div>
            <label class="block text-xs font-semibold text-slate-700 mb-1">Language</label>
            <input
              v-model="bookForm.language"
              type="text"
              placeholder="e.g. English"
              class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"
            />
            <p v-if="bookErrors.language" class="text-xs text-rose-600 mt-1">{{ bookErrors.language[0] }}</p>
          </div>
          <div v-if="editingBook" class="sm:col-span-2 rounded-2xl border border-black/[0.08] bg-[#f5f5f5] p-3.5">
            <div class="flex items-center justify-between gap-3">
              <div class="flex items-center gap-3">
                <div class="w-12 h-16 rounded-lg bg-[#122020] overflow-hidden border border-black/[0.08] flex items-center justify-center shrink-0">
                  <img v-if="editingBook.cover_image_url" :src="editingBook.cover_image_url" alt="Cover preview" class="w-full h-full object-cover" />
                  <span v-else class="text-[9px] font-bold text-[#9efc65]">NO COVER</span>
                </div>
                <div>
                  <div class="text-xs font-bold text-[#0b0b0c]">Book Cover Image</div>
                  <div class="text-[11px] text-[#6a6e6e]">JPG, PNG, or WebP up to 2 MB.</div>
                </div>
              </div>
              <div class="flex items-center gap-2">
                <label class="btn-overtake-outline px-3 py-1.5 text-xs">
                  <span>{{ uploadingCover ? 'Uploading...' : 'Upload Cover' }}</span>
                  <input type="file" accept="image/jpeg,image/png,image/webp" class="sr-only" :disabled="uploadingCover" @change="handleCoverUpload" />
                </label>
                <button
                  v-if="editingBook.cover_image_url"
                  type="button"
                  :disabled="uploadingCover"
                  class="rounded-full border border-rose-300 px-3 py-1.5 text-xs font-semibold text-rose-700 hover:bg-rose-50 cursor-pointer"
                  @click="handleRemoveCover"
                >
                  Remove
                </button>
              </div>
            </div>
          </div>
          <div class="sm:col-span-2">
            <label class="block text-xs font-semibold text-[#0b0b0c] mb-1">Authors</label>
            <CustomMultiSelect
              v-model="bookForm.author_ids"
              :options="authorMultiOptions"
              placeholder="Select one or more authors..."
              aria-label="Book authors"
            />
          </div>
          <div class="sm:col-span-2">
            <label class="block text-xs font-semibold text-slate-700 mb-1">Description</label>
            <textarea
              v-model="bookForm.description"
              rows="2"
              class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"
            />
          </div>
        </div>
        <div class="flex justify-end gap-2 pt-2">
          <button
            type="button"
            class="btn-overtake-outline px-4 py-2 text-xs"
            @click="bookModalOpen = false"
          >
            Cancel
          </button>
          <button
            type="submit"
            :disabled="saving || (!editingBook && loading && !categories.length)"
            class="btn-overtake-dark px-5 py-2 text-xs"
          >
            {{ saving ? 'Saving...' : 'Save Title' }}
          </button>
        </div>
      </form>
    </BaseModal>

    <!-- Full Reference Data CRUD Modal (Categories / Authors / Publishers) -->
    <BaseModal
      :open="refModalOpen"
      title="Manage Catalog Reference Data"
      max-width="max-w-2xl"
      @close="refModalOpen = false"
    >
      <div class="space-y-5">
        <div class="inline-flex rounded-full border border-black/10 bg-[#f5f5f5] p-1">
          <button
            v-for="tab in (['category', 'author', 'publisher'] as const)"
            :key="tab"
            type="button"
            class="px-4 py-1.5 rounded-full text-xs font-semibold capitalize transition-colors cursor-pointer"
            :class="activeRefTab === tab ? 'bg-[#0b0b0c] text-white' : 'text-[#6a6e6e] hover:text-[#0b0b0c]'"
            @click="switchRefTab(tab)"
          >
            {{ tab === 'category' ? 'Categories' : tab === 'author' ? 'Authors' : 'Publishers' }}
          </button>
        </div>

        <!-- Existing Records List -->
        <div class="max-h-48 overflow-y-auto border border-black/[0.08] rounded-2xl divide-y divide-black/[0.06]">
          <div v-if="!activeRefList.length" class="p-4 text-center text-xs text-[#6a6e6e]">
            No records yet.
          </div>
          <div
            v-for="item in activeRefList"
            :key="item.id"
            class="px-4 py-2.5 flex items-center justify-between text-xs hover:bg-[#f5f5f5]/60"
          >
            <div>
              <div class="font-semibold text-[#0b0b0c]">{{ item.name }}</div>
              <div class="text-[#6a6e6e]">
                {{ item.books_count ?? 0 }} linked book(s)
              </div>
            </div>
            <div class="flex items-center gap-3">
              <button type="button" class="font-semibold text-[#0b0b0c] hover:underline cursor-pointer" @click="editRefItem(item)">
                Edit
              </button>
              <button type="button" class="font-semibold text-rose-600 hover:underline cursor-pointer" @click="requestDeleteRef(item)">
                Delete
              </button>
            </div>
          </div>
        </div>

        <!-- Create / Edit Form -->
        <form class="space-y-3 border-t border-slate-200 pt-4" @submit.prevent="saveReference">
          <div class="flex items-center justify-between">
            <h4 class="text-xs font-bold uppercase text-slate-500">
              {{ editingRef ? `Editing ${activeRefTab}: ${editingRef.name}` : `Add New ${activeRefTab}` }}
            </h4>
            <button v-if="editingRef" type="button" class="text-xs text-slate-500 hover:underline" @click="resetRefForm">
              Cancel edit
            </button>
          </div>
          <div>
            <label class="block text-xs font-semibold text-slate-700 mb-1">Name</label>
            <input
              v-model="refForm.name"
              type="text"
              required
              class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"
            />
            <p v-if="refErrors.name" class="text-xs text-rose-600 mt-1">{{ refErrors.name[0] }}</p>
          </div>
          <div v-if="activeRefTab === 'publisher'" class="grid grid-cols-2 gap-3">
            <div>
              <label class="block text-xs font-semibold text-slate-700 mb-1">Contact Number</label>
              <input v-model="refForm.contact_number" type="text" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm" />
            </div>
            <div>
              <label class="block text-xs font-semibold text-slate-700 mb-1">Email</label>
              <input v-model="refForm.email" type="email" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm" />
              <p v-if="refErrors.email" class="text-xs text-rose-600 mt-1">{{ refErrors.email[0] }}</p>
            </div>
          </div>
          <div>
            <label class="block text-xs font-semibold text-slate-700 mb-1">
              {{ activeRefTab === 'category' ? 'Description' : activeRefTab === 'author' ? 'Biography' : 'Address' }}
            </label>
            <textarea
              v-model="refForm.description"
              rows="2"
              class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"
            />
          </div>
          <div class="flex justify-end gap-2">
            <button
              type="button"
              class="btn-overtake-outline px-4 py-2 text-xs"
              @click="refModalOpen = false"
            >
              Close
            </button>
            <button
              type="submit"
              :disabled="saving"
              class="btn-overtake-dark px-5 py-2 text-xs"
            >
              {{ saving ? 'Saving...' : editingRef ? 'Update' : 'Add Record' }}
            </button>
          </div>
        </form>
      </div>
    </BaseModal>

    <ConfirmDialog
      :open="confirmState.open"
      :title="confirmState.title"
      :message="confirmState.message"
      :confirm-label="confirmState.confirmLabel"
      :loading="confirmState.loading"
      @confirm="runConfirmedAction"
      @cancel="confirmState.open = false"
    />
  </div>
</template>
