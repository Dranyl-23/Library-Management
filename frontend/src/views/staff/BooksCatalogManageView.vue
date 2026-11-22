<script setup lang="ts">
import { onMounted, reactive, ref } from 'vue';
import { libraryApi } from '@/services/api/library.api';
import { useAuthStore } from '@/stores/auth.store';
import { useToastStore } from '@/stores/toast.store';
import BaseModal from '@/components/ui/BaseModal.vue';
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
  available_only: false,
  page: 1,
});

const bookModalOpen = ref(false);
const refModalOpen = ref(false);
const editingBook = ref<any>(null);
const saving = ref(false);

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

const refForm = reactive({
  type: 'category',
  name: '',
  description: '',
});

async function loadCatalog(page = 1) {
  filters.page = page;
  loading.value = true;
  try {
    const [booksRes, catRes, authRes, pubRes] = await Promise.all([
      libraryApi.getBooks(filters),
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
    toastStore.error(err.message);
  } finally {
    saving.value = false;
  }
}

async function saveReference() {
  saving.value = true;
  try {
    if (refForm.type === 'category') {
      await libraryApi.createCategory({ name: refForm.name, description: refForm.description });
    } else if (refForm.type === 'author') {
      await libraryApi.createAuthor({ name: refForm.name, biography: refForm.description });
    } else {
      await libraryApi.createPublisher({ name: refForm.name, address: refForm.description });
    }
    toastStore.success(`Added new ${refForm.type}.`);
    refForm.name = '';
    refForm.description = '';
    refModalOpen.value = false;
    await loadCatalog(filters.page);
  } catch (err: any) {
    toastStore.error(err.message);
  } finally {
    saving.value = false;
  }
}

async function handleArchive(book: any) {
  try {
    await libraryApi.archiveBook(book.id);
    toastStore.success(`Archived "${book.title}".`);
    await loadCatalog(filters.page);
  } catch (err: any) {
    toastStore.error(err.message);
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
          @click="refModalOpen = true"
        >
          + Category / Author / Publisher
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
    <div class="bg-white rounded-xl border border-slate-200 p-4 flex flex-wrap items-center gap-3">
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
      <label class="inline-flex items-center gap-2 text-xs font-medium text-slate-700">
        <input v-model="filters.available_only" type="checkbox" @change="loadCatalog(1)" />
        Available Copies Only
      </label>
      <button
        type="button"
        class="rounded-lg bg-slate-900 text-white px-4 py-1.5 text-xs font-semibold"
        @click="loadCatalog(1)"
      >
        Search
      </button>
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
            <tr v-for="b in books" :key="b.id" class="hover:bg-slate-50">
              <td class="px-4 py-3">
                <div class="font-semibold text-slate-900">{{ b.title }}</div>
                <div class="text-xs text-slate-500">
                  ISBN: {{ b.isbn || 'N/A' }} • {{ b.edition || 'Standard' }} ({{ b.publication_year || '—' }})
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
              <td class="px-4 py-3 text-right space-x-3">
                <button
                  type="button"
                  class="text-xs font-semibold text-[#991B1B] hover:text-[#7F1D1D]"
                  @click="openEditBook(b)"
                >
                  Edit
                </button>
                <button
                  v-if="authStore.isAdmin"
                  type="button"
                  class="text-xs font-semibold text-rose-600 hover:text-rose-800"
                  @click="handleArchive(b)"
                >
                  Archive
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
          </div>
          <div>
            <label class="block text-xs font-semibold text-slate-700 mb-1">ISBN</label>
            <input
              v-model="bookForm.isbn"
              type="text"
              placeholder="9780132350884"
              class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"
            />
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
            class="rounded-lg bg-[#991B1B] text-white px-4 py-2 text-xs font-semibold"
          >
            {{ saving ? 'Saving...' : 'Save Title' }}
          </button>
        </div>
      </form>
    </BaseModal>

    <!-- Add Category / Author / Publisher Modal -->
    <BaseModal
      :open="refModalOpen"
      title="Add Catalog Reference Data"
      @close="refModalOpen = false"
    >
      <form class="space-y-4" @submit.prevent="saveReference">
        <div>
          <label class="block text-xs font-semibold text-slate-700 mb-1">Record Type</label>
          <select
            v-model="refForm.type"
            class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"
          >
            <option value="category">Category</option>
            <option value="author">Author</option>
            <option value="publisher">Publisher</option>
          </select>
        </div>
        <div>
          <label class="block text-xs font-semibold text-slate-700 mb-1">Name</label>
          <input
            v-model="refForm.name"
            type="text"
            required
            class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"
          />
        </div>
        <div>
          <label class="block text-xs font-semibold text-slate-700 mb-1">Description / Biography / Address</label>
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
            Cancel
          </button>
          <button
            type="submit"
            :disabled="saving"
            class="rounded-lg bg-[#991B1B] text-white px-4 py-2 text-xs font-semibold"
          >
            Save
          </button>
        </div>
      </form>
    </BaseModal>
  </div>
</template>
