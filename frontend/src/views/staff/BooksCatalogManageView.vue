<script setup lang="ts">
import { computed, onMounted, reactive, ref } from 'vue';
import { libraryApi } from '@/services/api/library.api';
import { useAuthStore } from '@/stores/auth.store';
import { useToastStore } from '@/stores/toast.store';
import BaseModal from '@/components/ui/BaseModal.vue';
import ConfirmDialog from '@/components/ui/ConfirmDialog.vue';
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
        <h2 class="text-xl font-bold text-slate-900">Book Catalog Management</h2>
        <p class="text-sm text-slate-500">Manage bibliographic titles, categories, authors, and publishers. Physical copy availability is derived automatically.</p>
      </div>
      <div class="flex items-center gap-2">
        <button
          type="button"
          class="rounded-lg border border-slate-300 bg-white hover:bg-slate-50 text-slate-700 px-3.5 py-2 text-xs font-semibold"
          @click="openRefManager('category')"
        >
          Manage Categories / Authors / Publishers
        </button>
        <button
          type="button"
          class="rounded-lg bg-gradient-to-r from-[#991B1B] to-[#7F1D1D] hover:from-[#7F1D1D] hover:to-[#631515] text-white px-4 py-2 text-xs font-semibold"
          @click="openCreateBook"
        >
          + New Book Title
        </button>
      </div>
    </div>

    <!-- Search & Filter Bar -->
    <div class="bg-white rounded-xl border border-slate-200 p-4 space-y-3">
      <div class="flex flex-wrap items-center gap-3">
        <input
          v-model="filters.search"
          type="search"
          placeholder="Search by title, ISBN, or author..."
          class="flex-1 min-w-[220px] rounded-lg border border-slate-300 px-3 py-1.5 text-sm"
          @keyup.enter="loadCatalog(1)"
        />
        <select
          v-model="filters.category_id"
          class="rounded-lg border border-slate-300 px-3 py-1.5 text-sm"
          @change="loadCatalog(1)"
        >
          <option value="">All Categories</option>
          <option v-for="c in categories" :key="c.id" :value="c.id">{{ c.name }}</option>
        </select>
        <select
          v-model="filters.author_id"
          class="rounded-lg border border-slate-300 px-3 py-1.5 text-sm"
          @change="loadCatalog(1)"
        >
          <option value="">All Authors</option>
          <option v-for="a in authors" :key="a.id" :value="a.id">{{ a.name }}</option>
        </select>
        <select
          v-model="filters.publisher_id"
          class="rounded-lg border border-slate-300 px-3 py-1.5 text-sm"
          @change="loadCatalog(1)"
        >
          <option value="">All Publishers</option>
          <option v-for="p in publishers" :key="p.id" :value="p.id">{{ p.name }}</option>
        </select>
      </div>
      <div class="flex flex-wrap items-center justify-between gap-3">
        <div class="flex flex-wrap items-center gap-4">
          <label class="inline-flex items-center gap-2 text-xs font-medium text-slate-700 cursor-pointer">
            <input v-model="filters.available_only" type="checkbox" @change="loadCatalog(1)" />
            Available Copies Only
          </label>
          <label class="inline-flex items-center gap-2 text-xs font-medium text-slate-700 cursor-pointer">
            <input v-model="filters.include_archived" type="checkbox" @change="loadCatalog(1)" />
            Include Archived Titles
          </label>
          <div class="flex items-center gap-1.5 text-xs">
            <span class="text-slate-500">Sort:</span>
            <select v-model="filters.sort_by" class="rounded-md border border-slate-300 px-2 py-1 text-xs" @change="loadCatalog(1)">
              <option value="title">Title</option>
              <option value="publication_year">Year</option>
              <option value="created_at">Date Added</option>
            </select>
            <select v-model="filters.sort_dir" class="rounded-md border border-slate-300 px-2 py-1 text-xs" @change="loadCatalog(1)">
              <option value="asc">Asc</option>
              <option value="desc">Desc</option>
            </select>
          </div>
        </div>
        <button
          type="button"
          class="rounded-lg bg-slate-900 text-white px-4 py-1.5 text-xs font-semibold cursor-pointer"
          @click="loadCatalog(1)"
        >
          Search
        </button>
      </div>
    </div>

    <!-- Books Table -->
    <div class="bg-white rounded-xl border border-slate-200 overflow-hidden">
      <div class="overflow-x-auto">
        <table class="w-full text-left border-collapse text-sm">
          <thead>
            <tr class="border-b border-slate-200 bg-slate-50 text-xs font-semibold uppercase text-slate-500">
              <th class="px-4 py-3">Title & ISBN</th>
              <th class="px-4 py-3">Authors</th>
              <th class="px-4 py-3">Category</th>
              <th class="px-4 py-3">Physical Copies</th>
              <th class="px-4 py-3 text-right">Actions</th>
            </tr>
          </thead>
          <tbody class="divide-y divide-slate-200">
            <tr v-if="loading">
              <td colspan="5" class="px-4 py-8 text-center text-slate-400">Loading catalog...</td>
            </tr>
            <tr v-else-if="!books.length">
              <td colspan="5" class="px-4 py-8 text-center text-slate-500">No catalog titles match your filter.</td>
            </tr>
            <tr v-for="b in books" :key="b.id" class="hover:bg-slate-50" :class="b.archived_at ? 'bg-slate-50/80 opacity-80' : ''">
              <td class="px-4 py-3">
                <div class="flex items-center gap-3">
                  <div class="w-10 h-14 rounded bg-[#111C33] shrink-0 overflow-hidden flex items-center justify-center border border-slate-200">
                    <img v-if="b.cover_image_url" :src="b.cover_image_url" :alt="b.title" class="w-full h-full object-cover" />
                    <span v-else class="text-[9px] font-bold text-slate-300 px-1 text-center leading-tight">BOOK</span>
                  </div>
                  <div>
                    <div class="font-semibold text-slate-900 flex items-center gap-2">
                      <span>{{ b.title }}</span>
                      <span v-if="b.archived_at" class="rounded bg-slate-200 text-slate-700 px-1.5 py-0.5 text-[10px] font-bold uppercase">
                        Archived
                      </span>
                    </div>
                    <div class="text-xs text-slate-500">
                      ISBN: {{ b.isbn || 'N/A' }} &middot; {{ b.edition || 'Standard' }} &middot; {{ b.language || 'English' }} ({{ b.publication_year || '—' }})
                    </div>
                  </div>
                </div>
              </td>
              <td class="px-4 py-3 text-slate-600 text-xs">
                {{ (b.authors || []).map((a: any) => a.name).join(', ') || '—' }}
              </td>
              <td class="px-4 py-3 text-xs text-slate-700">{{ b.category?.name || '—' }}</td>
              <td class="px-4 py-3">
                <span
                  class="inline-flex items-center rounded-md px-2.5 py-0.5 text-xs font-semibold"
                  :class="
                    b.available_copies_count > 0
                      ? 'bg-emerald-50 text-emerald-700'
                      : 'bg-rose-50 text-rose-700'
                  "
                >
                  {{ b.available_copies_count ?? 0 }} / {{ b.total_copies_count ?? 0 }} Available
                </span>
              </td>
              <td class="px-4 py-3 text-right space-x-3 whitespace-nowrap">
                <button
                  type="button"
                  class="text-xs font-semibold text-[#991B1B] hover:text-[#7F1D1D] cursor-pointer"
                  @click="openEditBook(b)"
                >
                  Edit
                </button>
                <button
                  v-if="authStore.isAdmin && !b.archived_at"
                  type="button"
                  class="text-xs font-semibold text-rose-600 hover:text-rose-800 cursor-pointer"
                  @click="requestArchive(b)"
                >
                  Archive
                </button>
                <button
                  v-if="authStore.isAdmin && b.archived_at"
                  type="button"
                  class="text-xs font-semibold text-emerald-700 hover:text-emerald-900 cursor-pointer"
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
            <label class="block text-xs font-semibold text-slate-700 mb-1">Category</label>
            <select
              v-model="bookForm.category_id"
              required
              class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"
            >
              <option v-for="c in categories" :key="c.id" :value="c.id">{{ c.name }}</option>
            </select>
            <p v-if="bookErrors.category_id" class="text-xs text-rose-600 mt-1">{{ bookErrors.category_id[0] }}</p>
          </div>
          <div>
            <label class="block text-xs font-semibold text-slate-700 mb-1">Publisher</label>
            <select
              v-model="bookForm.publisher_id"
              class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"
            >
              <option value="">None</option>
              <option v-for="p in publishers" :key="p.id" :value="p.id">{{ p.name }}</option>
            </select>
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
          <div v-if="editingBook" class="sm:col-span-2 rounded-lg border border-slate-200 bg-slate-50 p-3">
            <div class="flex items-center justify-between gap-3">
              <div class="flex items-center gap-3">
                <div class="w-12 h-16 rounded bg-[#111C33] overflow-hidden border border-slate-200 flex items-center justify-center shrink-0">
                  <img v-if="editingBook.cover_image_url" :src="editingBook.cover_image_url" alt="Cover preview" class="w-full h-full object-cover" />
                  <span v-else class="text-[9px] font-bold text-slate-300">NO COVER</span>
                </div>
                <div>
                  <div class="text-xs font-bold text-slate-800">Book Cover Image</div>
                  <div class="text-[11px] text-slate-500">JPG, PNG, or WebP up to 2 MB.</div>
                </div>
              </div>
              <div class="flex items-center gap-2">
                <label class="rounded-lg border border-slate-300 bg-white hover:bg-slate-100 px-3 py-1.5 text-xs font-semibold text-slate-700 cursor-pointer">
                  <span>{{ uploadingCover ? 'Uploading...' : 'Upload Cover' }}</span>
                  <input type="file" accept="image/jpeg,image/png,image/webp" class="sr-only" :disabled="uploadingCover" @change="handleCoverUpload" />
                </label>
                <button
                  v-if="editingBook.cover_image_url"
                  type="button"
                  :disabled="uploadingCover"
                  class="rounded-lg border border-rose-300 px-2.5 py-1.5 text-xs font-semibold text-rose-700 hover:bg-rose-50 cursor-pointer"
                  @click="handleRemoveCover"
                >
                  Remove
                </button>
              </div>
            </div>
          </div>
          <div class="sm:col-span-2">
            <label class="block text-xs font-semibold text-slate-700 mb-1">Authors</label>
            <select
              v-model="bookForm.author_ids"
              multiple
              class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm h-24"
            >
              <option v-for="a in authors" :key="a.id" :value="a.id">{{ a.name }}</option>
            </select>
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
            class="rounded-lg border border-slate-300 px-4 py-2 text-xs font-semibold text-slate-700"
            @click="bookModalOpen = false"
          >
            Cancel
          </button>
          <button
            type="submit"
            :disabled="saving"
            class="rounded-lg bg-[#991B1B] text-white px-4 py-2 text-xs font-semibold disabled:opacity-50"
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
        <div class="inline-flex rounded-lg border border-slate-300 bg-slate-50 p-1">
          <button
            v-for="tab in (['category', 'author', 'publisher'] as const)"
            :key="tab"
            type="button"
            class="px-3 py-1.5 rounded-md text-xs font-semibold capitalize"
            :class="activeRefTab === tab ? 'bg-[#991B1B] text-white' : 'text-slate-600'"
            @click="switchRefTab(tab)"
          >
            {{ tab === 'category' ? 'Categories' : tab === 'author' ? 'Authors' : 'Publishers' }}
          </button>
        </div>

        <!-- Existing Records List -->
        <div class="max-h-48 overflow-y-auto border border-slate-200 rounded-lg divide-y divide-slate-200">
          <div v-if="!activeRefList.length" class="p-4 text-center text-xs text-slate-500">
            No records yet.
          </div>
          <div
            v-for="item in activeRefList"
            :key="item.id"
            class="px-3 py-2 flex items-center justify-between text-xs hover:bg-slate-50"
          >
            <div>
              <div class="font-semibold text-slate-900">{{ item.name }}</div>
              <div class="text-slate-500">
                {{ item.books_count ?? 0 }} linked book(s)
              </div>
            </div>
            <div class="flex items-center gap-3">
              <button type="button" class="font-semibold text-[#991B1B] hover:underline" @click="editRefItem(item)">
                Edit
              </button>
              <button type="button" class="font-semibold text-rose-600 hover:underline" @click="requestDeleteRef(item)">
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
              class="rounded-lg border border-slate-300 px-4 py-2 text-xs font-semibold text-slate-700"
              @click="refModalOpen = false"
            >
              Close
            </button>
            <button
              type="submit"
              :disabled="saving"
              class="rounded-lg bg-[#991B1B] text-white px-4 py-2 text-xs font-semibold disabled:opacity-50"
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
