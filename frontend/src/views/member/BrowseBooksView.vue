<script setup lang="ts">
import { computed, onMounted, reactive, ref } from 'vue';
import { libraryApi } from '@/services/api/library.api';
import { useToastStore } from '@/stores/toast.store';
import StatusBadge from '@/components/ui/StatusBadge.vue';
import BaseModal from '@/components/ui/BaseModal.vue';
import CustomSelect from '@/components/ui/CustomSelect.vue';
import CustomCheckbox from '@/components/ui/CustomCheckbox.vue';
import PaginationBar from '@/components/shared/PaginationBar.vue';

const toastStore = useToastStore();
const books = ref<any[]>([]);
const categories = ref<any[]>([]);
const authors = ref<any[]>([]);
const categoryOptions = computed(() => [
  { value: '', label: 'All Categories' },
  ...categories.value.map((c) => ({ value: c.id, label: c.name })),
]);
const authorOptions = computed(() => [
  { value: '', label: 'All Authors' },
  ...authors.value.map((a) => ({ value: a.id, label: a.name })),
]);
const sortOptions = [
  { value: 'title', label: 'Sort: Title' },
  { value: 'publication_year', label: 'Sort: Year' },
  { value: 'created_at', label: 'Sort: Newest' },
];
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
      <h2 class="font-display text-2xl font-semibold text-[#0b0b0c]">Browse &amp; Search Library Catalog</h2>
      <p class="text-sm text-[#6a6e6e] mt-0.5">Explore catalog titles, inspect individual physical copy availability, and place reservations.</p>
    </div>

    <div class="card-editorial p-4 flex flex-wrap items-center gap-3">
      <input
        v-model="filters.search"
        type="search"
        placeholder="Search by title, ISBN, or author..."
        class="flex-1 min-w-[220px] rounded-xl border border-black/14 bg-[#f5f5f5]/50 focus:bg-white focus:border-[#0b0b0c] px-3.5 py-2 text-sm focus:outline-none"
        @keyup.enter="loadBooks(1)"
      />
      <CustomSelect
        v-model="filters.category_id"
        :options="categoryOptions"
        aria-label="Filter by category"
        min-width="min-w-[165px]"
        @change="loadBooks(1)"
      />
      <CustomSelect
        v-model="filters.author_id"
        :options="authorOptions"
        aria-label="Filter by author"
        min-width="min-w-[155px]"
        @change="loadBooks(1)"
      />
      <CustomSelect
        v-model="filters.sort_by"
        :options="sortOptions"
        variant="compact"
        aria-label="Sort books"
        @change="loadBooks(1)"
      />
      <CustomCheckbox
        v-model="filters.available_only"
        label="Available Now"
        pill
        @change="loadBooks(1)"
      />
      <button type="button" class="btn-overtake-dark px-5 py-2 text-xs" @click="loadBooks(1)">
        Search
      </button>
    </div>

    <div v-if="loading" class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-4">
      <div v-for="n in 8" :key="n" class="h-48 rounded-[24px] bg-black/[0.06] animate-pulse" />
    </div>

    <div v-else-if="!books.length" class="card-editorial p-10 text-center text-sm text-[#6a6e6e]">
      No books matched your search criteria.
    </div>

    <div v-else class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-4">
      <div
        v-for="b in books"
        :key="b.id"
        class="card-editorial p-5 flex flex-col justify-between hover:border-[#0b0b0c]/40 transition-all"
      >
        <div>
          <div class="flex gap-3.5">
            <div class="w-16 h-22 rounded-xl bg-[#122020] shrink-0 overflow-hidden flex items-center justify-center border border-black/[0.08]">
              <img v-if="b.cover_image_url" :src="b.cover_image_url" :alt="b.title" class="w-full h-full object-cover" />
              <span v-else class="text-[10px] font-bold text-[#9efc65] px-1 text-center leading-tight">{{ b.title.slice(0, 14) }}</span>
            </div>
            <div class="min-w-0 flex-1">
              <div class="flex items-start justify-between gap-2">
                <span class="text-[11px] font-semibold text-[#2fa179] truncate">{{ b.category?.name }}</span>
                <span
                  class="rounded-full px-2.5 py-0.5 text-[11px] font-semibold shrink-0"
                  :class="b.available_copies_count > 0 ? 'bg-[#9efc65]/35 text-[#122020]' : 'bg-amber-50 text-amber-800'"
                >
                  {{ b.available_copies_count ?? 0 }} / {{ b.total_copies_count ?? 0 }}
                </span>
              </div>
              <h3 class="font-display text-sm font-semibold text-[#0b0b0c] mt-1 line-clamp-2">{{ b.title }}</h3>
              <p class="text-xs text-[#6a6e6e] mt-0.5 truncate">
                By {{ (b.authors || []).map((a: any) => a.name).join(', ') || 'Unknown Author' }}
              </p>
            </div>
          </div>
          <p class="text-xs text-[#6a6e6e] mt-3 line-clamp-2 leading-relaxed">{{ b.description || 'No description provided.' }}</p>
        </div>

        <div class="mt-4 pt-3 border-t border-black/[0.06] flex items-center justify-between gap-2">
          <span class="text-[11px] font-mono text-[#6a6e6e]">ISBN: {{ b.isbn || 'N/A' }}</span>
          <div class="flex items-center gap-2">
            <button
              type="button"
              class="btn-overtake-outline px-3 py-1.5 text-xs"
              @click="openDetails(b)"
            >
              View Copies
            </button>
            <button
              type="button"
              :disabled="reserving"
              class="btn-overtake-dark px-3.5 py-1.5 text-xs"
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
        <p class="text-[#6a6e6e]">{{ selectedBook.description }}</p>
        <div class="grid grid-cols-2 gap-2.5 text-xs bg-[#f5f5f5] p-3.5 rounded-2xl">
          <div><span class="font-semibold text-[#0b0b0c]">ISBN:</span> {{ selectedBook.isbn || 'N/A' }}</div>
          <div><span class="font-semibold text-[#0b0b0c]">Edition:</span> {{ selectedBook.edition || '—' }}</div>
          <div><span class="font-semibold text-[#0b0b0c]">Publisher:</span> {{ selectedBook.publisher?.name || '—' }}</div>
          <div><span class="font-semibold text-[#0b0b0c]">Year:</span> {{ selectedBook.publication_year || '—' }}</div>
        </div>

        <div>
          <h4 class="text-[11px] font-bold uppercase tracking-wider text-[#6a6e6e] mb-2">Individual Physical Copies</h4>
          <div class="divide-y divide-black/[0.06] border border-black/[0.08] rounded-2xl overflow-hidden">
            <div
              v-for="copy in selectedBook.copies || []"
              :key="copy.id"
              class="px-3.5 py-2.5 flex items-center justify-between text-xs"
            >
              <div>
                <span class="font-mono font-semibold text-[#0b0b0c]">{{ copy.accession_number }}</span>
                <span class="text-[#6a6e6e] ml-2">({{ copy.barcode || 'No barcode' }})</span>
              </div>
              <div class="flex items-center gap-2">
                <StatusBadge :status="copy.condition" />
                <StatusBadge :status="copy.status" />
              </div>
            </div>
          </div>
        </div>

        <div class="flex justify-end gap-2 pt-2">
          <button type="button" class="btn-overtake-outline px-4 py-2 text-xs" @click="detailModalOpen = false">
            Close
          </button>
          <button
            type="button"
            :disabled="reserving"
            class="btn-overtake-dark px-5 py-2 text-xs"
            @click="handleReserve(selectedBook)"
          >
            Place Reservation
          </button>
        </div>
      </div>
    </BaseModal>
  </div>
</template>
