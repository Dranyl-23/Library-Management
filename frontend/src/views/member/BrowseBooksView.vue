<script setup lang="ts">
import { computed, onBeforeUnmount, onMounted, reactive, ref, watch } from 'vue';
import { libraryApi } from '@/services/api/library.api';
import { useAuthStore } from '@/stores/auth.store';
import { useToastStore } from '@/stores/toast.store';
import StatusBadge from '@/components/ui/StatusBadge.vue';
import BaseModal from '@/components/ui/BaseModal.vue';
import CustomSelect from '@/components/ui/CustomSelect.vue';
import CustomCheckbox from '@/components/ui/CustomCheckbox.vue';
import PaginationBar from '@/components/shared/PaginationBar.vue';
import BookCoverImage from '@/components/ui/BookCoverImage.vue';
import EmptyState from '@/components/ui/EmptyState.vue';
import LoadingSpinner from '@/components/ui/LoadingSpinner.vue';

const authStore = useAuthStore();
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
const loadError = ref<string | null>(null);

const filters = reactive({
  search: '',
  category_id: '',
  author_id: '',
  available_only: false,
  sort_by: 'title',
  sort_dir: 'asc',
  page: 1,
});

const hasActiveFilters = computed(
  () => Boolean(filters.search.trim() || filters.category_id || filters.author_id || filters.available_only)
);

const detailModalOpen = ref(false);
const selectedBook = ref<any>(null);
const loadingCopiesId = ref<number | null>(null);
const reservingBookId = ref<number | null>(null);

let searchTimer: ReturnType<typeof setTimeout> | null = null;
watch(
  () => filters.search,
  () => {
    if (searchTimer) clearTimeout(searchTimer);
    searchTimer = setTimeout(() => {
      loadBooks(1);
    }, 300);
  }
);

async function loadBooks(page = 1) {
  filters.page = page;
  loading.value = true;
  loadError.value = null;
  try {
    const [booksRes, catRes, authRes] = await Promise.all([
      libraryApi.getBooks({
        ...filters,
        sort_dir: filters.sort_by === 'title' ? 'asc' : 'desc',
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
    const message = err.message || 'Unable to load catalog books.';
    loadError.value = message;
    toastStore.error(message);
  } finally {
    loading.value = false;
  }
}

function resetFilters() {
  if (searchTimer) clearTimeout(searchTimer);
  filters.search = '';
  filters.category_id = '';
  filters.author_id = '';
  filters.available_only = false;
  filters.sort_by = 'title';
  loadBooks(1);
}

async function openDetails(book: any) {
  loadingCopiesId.value = book.id;
  try {
    const res = await libraryApi.getBook(book.id);
    selectedBook.value = res.data || res;
    detailModalOpen.value = true;
  } catch (err: any) {
    toastStore.error(err.message);
  } finally {
    loadingCopiesId.value = null;
  }
}

async function handleReserve(book: any) {
  reservingBookId.value = book.id;
  try {
    await libraryApi.createReservation({ book_id: book.id });
    toastStore.success(`Reservation placed for "${book.title}".`);
    detailModalOpen.value = false;
    await loadBooks(filters.page);
  } catch (err: any) {
    toastStore.error(err.message);
  } finally {
    reservingBookId.value = null;
  }
}

onMounted(() => loadBooks(1));
onBeforeUnmount(() => {
  if (searchTimer) clearTimeout(searchTimer);
});
</script>

<template>
  <div class="space-y-5">
    <div>
      <h2 class="font-display text-2xl font-semibold text-ink">Browse &amp; Search Library Catalog</h2>
      <p class="text-sm text-ink-muted mt-0.5">Explore catalog titles, inspect individual physical copy availability, and place reservations.</p>
    </div>

    <div class="card-editorial p-4 flex flex-wrap items-center gap-3">
      <input
        v-model="filters.search"
        type="search"
        aria-label="Search books by title, ISBN, or author"
        placeholder="Search by title, ISBN, or author..."
        class="w-full sm:w-auto sm:flex-1 sm:min-w-55 rounded-xl border border-black/14 bg-surface/50 focus:bg-white focus:border-ink px-3.5 py-2 text-sm focus:outline-none"
        @keyup.enter="loadBooks(1)"
      />
      <CustomSelect
        v-model="filters.category_id"
        :options="categoryOptions"
        aria-label="Filter by category"
        min-width="sm:min-w-41.25"
        @change="loadBooks(1)"
      />
      <CustomSelect
        v-model="filters.author_id"
        :options="authorOptions"
        aria-label="Filter by author"
        min-width="sm:min-w-38.75"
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
      <button
        v-if="hasActiveFilters"
        type="button"
        class="btn-overtake-outline px-4 py-2 text-xs"
        @click="resetFilters"
      >
        Reset
      </button>
      <button type="button" class="btn-overtake-dark px-5 py-2 text-xs" @click="loadBooks(1)">
        Search
      </button>
    </div>

    <div v-if="loading" class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 2xl:grid-cols-4 gap-4">
      <div v-for="n in 8" :key="n" class="card-editorial p-5 space-y-4">
        <div class="flex gap-3.5">
          <div class="w-16 h-22 rounded-xl skeleton-shimmer shrink-0" />
          <div class="flex-1 space-y-2 pt-1">
            <div class="h-3 w-20 rounded-full skeleton-shimmer" />
            <div class="h-4 w-full rounded-full skeleton-shimmer" />
            <div class="h-3 w-3/4 rounded-full skeleton-shimmer" />
          </div>
        </div>
        <div class="space-y-1.5">
          <div class="h-3 w-full rounded-full skeleton-shimmer" />
          <div class="h-3 w-5/6 rounded-full skeleton-shimmer" />
        </div>
        <div class="pt-3 border-t border-black/6 flex items-center justify-between">
          <div class="h-3 w-20 rounded-full skeleton-shimmer" />
          <div class="h-7 w-28 rounded-full skeleton-shimmer" />
        </div>
      </div>
    </div>

    <EmptyState
      v-else-if="loadError"
      variant="error"
      title="Could not load catalog"
      :description="loadError"
      action-label="Retry"
      @action="loadBooks(filters.page)"
    />

    <EmptyState
      v-else-if="!books.length"
      title="No matching books found"
      :description="hasActiveFilters ? 'Try broadening your search or clearing active filters.' : 'No active catalog titles are currently available.'"
      :action-label="hasActiveFilters ? 'Clear Filters' : undefined"
      @action="resetFilters"
    />

    <div v-else class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 2xl:grid-cols-4 gap-4">
      <div
        v-for="b in books"
        :key="b.id"
        class="card-editorial p-5 flex flex-col justify-between hover:border-ink/40 transition-all"
      >
        <div>
          <div class="flex gap-3.5">
            <div class="w-16 h-22 rounded-xl shrink-0 overflow-hidden border border-black/8">
              <BookCoverImage :src="b.cover_image_url" :title="b.title" compact />
            </div>
            <div class="min-w-0 flex-1">
              <div class="flex items-start justify-between gap-2">
                <span class="text-[11px] font-semibold text-teal-dark truncate">{{ b.category?.name }}</span>
                <span
                  class="rounded-full px-2.5 py-0.5 text-[11px] font-semibold shrink-0 whitespace-nowrap"
                  :class="b.available_copies_count > 0 ? 'bg-lime/35 text-forest' : 'bg-amber-50 text-amber-800'"
                >
                  {{ b.available_copies_count ?? 0 }} / {{ b.total_copies_count ?? 0 }}
                </span>
              </div>
              <h3 class="font-display text-sm font-semibold text-ink mt-1 line-clamp-2">{{ b.title }}</h3>
              <p class="text-xs text-ink-muted mt-0.5 truncate">
                By {{ (b.authors || []).map((a: any) => a.name).join(', ') || 'Unknown Author' }}
              </p>
            </div>
          </div>
          <p class="text-xs text-ink-muted mt-3 line-clamp-2 leading-relaxed">{{ b.description || 'No description provided.' }}</p>
        </div>

        <div class="mt-4 pt-3 border-t border-black/6 flex flex-wrap items-center justify-between gap-2">
          <span class="text-[11px] font-mono text-ink-muted truncate min-w-0">ISBN: {{ b.isbn || 'N/A' }}</span>
          <div class="flex items-center gap-2 shrink-0">
            <button
              type="button"
              :disabled="loadingCopiesId === b.id"
              class="btn-overtake-outline inline-flex items-center gap-1.5 px-3 py-1.5 text-xs disabled:opacity-50"
              @click="openDetails(b)"
            >
              <LoadingSpinner v-if="loadingCopiesId === b.id" size="xs" />
              {{ loadingCopiesId === b.id ? 'Loading...' : 'View Copies' }}
            </button>
            <button
              v-if="authStore.hasPermission('reservations.self')"
              type="button"
              :disabled="reservingBookId === b.id"
              class="btn-overtake-dark inline-flex items-center gap-1.5 px-3.5 py-1.5 text-xs disabled:opacity-50"
              @click="handleReserve(b)"
            >
              <LoadingSpinner v-if="reservingBookId === b.id" size="xs" />
              {{ reservingBookId === b.id ? 'Reserving...' : 'Reserve' }}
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
        <p class="text-ink-muted">{{ selectedBook.description }}</p>
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5 text-xs bg-surface p-3.5 rounded-2xl">
          <div><span class="font-semibold text-ink">ISBN:</span> {{ selectedBook.isbn || 'N/A' }}</div>
          <div><span class="font-semibold text-ink">Edition:</span> {{ selectedBook.edition || '—' }}</div>
          <div><span class="font-semibold text-ink">Publisher:</span> {{ selectedBook.publisher?.name || '—' }}</div>
          <div><span class="font-semibold text-ink">Year:</span> {{ selectedBook.publication_year || '—' }}</div>
        </div>

        <div>
          <h4 class="text-[11px] font-bold uppercase tracking-wider text-ink-muted mb-2">Individual Physical Copies</h4>
          <div class="divide-y divide-black/6 border border-black/8 rounded-2xl overflow-hidden">
            <div
              v-for="copy in selectedBook.copies || []"
              :key="copy.id"
              class="px-3.5 py-2.5 flex flex-wrap items-center justify-between gap-2 text-xs"
            >
              <div class="min-w-0">
                <span class="font-mono font-semibold text-ink">{{ copy.accession_number }}</span>
                <span class="text-ink-muted ml-2">({{ copy.barcode || 'No barcode' }})</span>
              </div>
              <div class="flex items-center gap-2 shrink-0">
                <StatusBadge :status="copy.condition" />
                <StatusBadge :status="copy.status" />
              </div>
            </div>
          </div>
        </div>

        <div class="flex flex-wrap justify-end gap-2 pt-2">
          <button type="button" class="btn-overtake-outline px-4 py-2 text-xs" @click="detailModalOpen = false">
            Close
          </button>
          <button
            v-if="authStore.hasPermission('reservations.self')"
            type="button"
            :disabled="reservingBookId === selectedBook.id"
            class="btn-overtake-dark inline-flex items-center gap-1.5 px-5 py-2 text-xs disabled:opacity-50"
            @click="handleReserve(selectedBook)"
          >
            <LoadingSpinner v-if="reservingBookId === selectedBook.id" size="xs" />
            {{ reservingBookId === selectedBook.id ? 'Placing...' : 'Place Reservation' }}
          </button>
        </div>
      </div>
    </BaseModal>
  </div>
</template>
