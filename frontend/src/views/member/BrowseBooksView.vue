<script setup lang="ts">
import { onMounted, reactive, ref } from 'vue';
import { libraryApi } from '@/services/api/library.api';
import { useToastStore } from '@/stores/toast.store';
import StatusBadge from '@/components/ui/StatusBadge.vue';
import BaseModal from '@/components/ui/BaseModal.vue';
import PaginationBar from '@/components/shared/PaginationBar.vue';

const toastStore = useToastStore();
const books = ref<any[]>([]);
const categories = ref<any[]>([]);
const authors = ref<any[]>([]);
const meta = ref<any>(null);
const loading = ref(true);

const filters = reactive({
  search: '',
  category_id: '',
  author_id: '',
  available_only: false,
  sort_by: 'title',
  sort_dir: 'asc',
  page: 1,
});

const detailModalOpen = ref(false);
const selectedBook = ref<any>(null);
const reserving = ref(false);

async function loadBooks(page = 1) {
  filters.page = page;
  loading.value = true;
  try {
    const [booksRes, catRes, authRes] = await Promise.all([
      libraryApi.getBooks({
        ...filters,
        available_only: filters.available_only ? 1 : undefined,
      }),
      categories.value.length ? Promise.resolve({ data: categories.value }) : libraryApi.getCategories(),
      authors.value.length ? Promise.resolve({ data: authors.value }) : libraryApi.getAuthors(),
    ]);
    books.value = booksRes.data || [];
    meta.value = booksRes.meta || null;
    categories.value = catRes.data || [];
    authors.value = authRes.data || [];
  } catch (err: any) {
    toastStore.error(err.message);
  } finally {
    loading.value = false;
  }
}

async function openDetails(book: any) {
  try {
    const res = await libraryApi.getBook(book.id);
    selectedBook.value = res.data || res;
    detailModalOpen.value = true;
  } catch (err: any) {
    toastStore.error(err.message);
  }
}

async function handleReserve(book: any) {
  reserving.value = true;
  try {
    await libraryApi.createReservation({ book_id: book.id });
    toastStore.success(`Reservation placed for "${book.title}".`);
    detailModalOpen.value = false;
    await loadBooks(filters.page);
  } catch (err: any) {
    toastStore.error(err.message);
  } finally {
    reserving.value = false;
  }
}

onMounted(() => loadBooks(1));
</script>

<template>
  <div class="space-y-5">
    <div>
      <h2 class="text-xl font-bold text-slate-900">Browse & Search Library Catalog</h2>
      <p class="text-sm text-slate-500">Explore catalog titles, inspect individual physical copy availability, and place reservations.</p>
    </div>

    <div class="bg-white rounded-xl border border-slate-200 p-4 flex flex-wrap items-center gap-3">
      <input
        v-model="filters.search"
        type="search"
        placeholder="Search by title, ISBN, or author..."
        class="flex-1 min-w-[220px] rounded-lg border border-slate-300 px-3 py-1.5 text-sm"
        @keyup.enter="loadBooks(1)"
      />
      <select v-model="filters.category_id" class="rounded-lg border border-slate-300 px-3 py-1.5 text-sm" @change="loadBooks(1)">
        <option value="">All Categories</option>
        <option v-for="c in categories" :key="c.id" :value="c.id">{{ c.name }}</option>
      </select>
      <select v-model="filters.author_id" class="rounded-lg border border-slate-300 px-3 py-1.5 text-sm" @change="loadBooks(1)">
        <option value="">All Authors</option>
        <option v-for="a in authors" :key="a.id" :value="a.id">{{ a.name }}</option>
      </select>
      <select v-model="filters.sort_by" class="rounded-lg border border-slate-300 px-2.5 py-1.5 text-xs" @change="loadBooks(1)">
        <option value="title">Sort: Title</option>
        <option value="publication_year">Sort: Year</option>
        <option value="created_at">Sort: Newest</option>
      </select>
      <label class="inline-flex items-center gap-2 text-xs font-medium text-slate-700">
        <input v-model="filters.available_only" type="checkbox" @change="loadBooks(1)" />
        Available Now
      </label>
      <button type="button" class="rounded-lg bg-[#991B1B] text-white px-4 py-1.5 text-xs font-semibold" @click="loadBooks(1)">
        Search
      </button>
    </div>

    <div v-if="loading" class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
      <div v-for="n in 6" :key="n" class="h-44 rounded-xl bg-slate-200 animate-pulse" />
    </div>

    <div v-else-if="!books.length" class="bg-white rounded-xl border border-slate-200 p-8 text-center text-sm text-slate-500">
      No books matched your search criteria.
    </div>

    <div v-else class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
      <div
        v-for="b in books"
        :key="b.id"
        class="bg-white rounded-xl border border-slate-200 p-5 flex flex-col justify-between hover:border-[#991B1B]/60 transition-colors"
      >
        <div>
          <div class="flex gap-3">
            <div class="w-16 h-22 rounded-lg bg-[#111C33] shrink-0 overflow-hidden flex items-center justify-center border border-slate-200">
              <img v-if="b.cover_image_url" :src="b.cover_image_url" :alt="b.title" class="w-full h-full object-cover" />
              <span v-else class="text-[10px] font-bold text-slate-300 px-1 text-center leading-tight">{{ b.title.slice(0, 14) }}</span>
            </div>
            <div class="min-w-0 flex-1">
              <div class="flex items-start justify-between gap-2">
                <span class="text-xs font-semibold text-[#991B1B] truncate">{{ b.category?.name }}</span>
                <span
                  class="rounded-md px-2 py-0.5 text-[11px] font-semibold shrink-0"
                  :class="b.available_copies_count > 0 ? 'bg-emerald-50 text-emerald-700' : 'bg-amber-50 text-amber-700'"
                >
                  {{ b.available_copies_count ?? 0 }} / {{ b.total_copies_count ?? 0 }}
                </span>
              </div>
              <h3 class="text-sm font-bold text-slate-900 mt-1 line-clamp-2">{{ b.title }}</h3>
              <p class="text-xs text-slate-500 mt-0.5 truncate">
                By {{ (b.authors || []).map((a: any) => a.name).join(', ') || 'Unknown Author' }}
              </p>
            </div>
          </div>
          <p class="text-xs text-slate-600 mt-2.5 line-clamp-2">{{ b.description || 'No description provided.' }}</p>
        </div>

        <div class="mt-4 pt-3 border-t border-slate-100 flex items-center justify-between">
          <span class="text-xs font-mono text-slate-400">ISBN: {{ b.isbn || 'N/A' }}</span>
          <div class="flex items-center gap-2">
            <button
              type="button"
              class="rounded-lg border border-slate-300 px-3 py-1.5 text-xs font-semibold text-slate-700 hover:bg-slate-50"
              @click="openDetails(b)"
            >
              View Copies
            </button>
            <button
              type="button"
              :disabled="reserving"
              class="rounded-lg bg-gradient-to-r from-[#991B1B] to-[#7F1D1D] hover:from-[#7F1D1D] hover:to-[#631515] text-white px-3 py-1.5 text-xs font-semibold"
              @click="handleReserve(b)"
            >
              Reserve
            </button>
          </div>
        </div>
      </div>
    </div>

    <PaginationBar :meta="meta" @change="loadBooks" />

    <!-- Book Details & Individual Physical Copies Modal -->
    <BaseModal
      :open="detailModalOpen"
      :title="selectedBook?.title || 'Book Details'"
      max-width="max-w-xl"
      @close="detailModalOpen = false"
    >
      <div v-if="selectedBook" class="space-y-4 text-sm">
        <p class="text-slate-600">{{ selectedBook.description }}</p>
        <div class="grid grid-cols-2 gap-2 text-xs bg-slate-50 p-3 rounded-lg">
          <div><span class="font-semibold">ISBN:</span> {{ selectedBook.isbn || 'N/A' }}</div>
          <div><span class="font-semibold">Edition:</span> {{ selectedBook.edition || '—' }}</div>
          <div><span class="font-semibold">Publisher:</span> {{ selectedBook.publisher?.name || '—' }}</div>
          <div><span class="font-semibold">Year:</span> {{ selectedBook.publication_year || '—' }}</div>
        </div>

        <div>
          <h4 class="text-xs font-bold uppercase text-slate-500 mb-2">Individual Physical Copies</h4>
          <div class="divide-y divide-slate-200 border border-slate-200 rounded-lg">
            <div
              v-for="copy in selectedBook.copies || []"
              :key="copy.id"
              class="px-3 py-2 flex items-center justify-between text-xs"
            >
              <div>
                <span class="font-mono font-semibold text-slate-900">{{ copy.accession_number }}</span>
                <span class="text-slate-400 ml-2">({{ copy.barcode || 'No barcode' }})</span>
              </div>
              <div class="flex items-center gap-2">
                <StatusBadge :status="copy.condition" />
                <StatusBadge :status="copy.status" />
              </div>
            </div>
          </div>
        </div>

        <div class="flex justify-end gap-2 pt-2">
          <button type="button" class="rounded-lg border border-slate-300 px-4 py-2 text-xs font-semibold" @click="detailModalOpen = false">
            Close
          </button>
          <button
            type="button"
            :disabled="reserving"
            class="rounded-lg bg-[#991B1B] text-white px-4 py-2 text-xs font-semibold"
            @click="handleReserve(selectedBook)"
          >
            Place Reservation
          </button>
        </div>
      </div>
    </BaseModal>
  </div>
</template>
