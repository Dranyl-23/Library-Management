<script setup lang="ts">
import { computed, onBeforeUnmount, onMounted, reactive, ref, watch } from 'vue';
import { useRoute, useRouter } from 'vue-router';
import { libraryApi } from '@/services/api/library.api';
import PaginationBar from '@/components/shared/PaginationBar.vue';
import CustomSelect from '@/components/ui/CustomSelect.vue';
import CustomCheckbox from '@/components/ui/CustomCheckbox.vue';
import WavyText from '@/components/ui/WavyText.vue';
import BookCoverImage from '@/components/ui/BookCoverImage.vue';
import EmptyState from '@/components/ui/EmptyState.vue';
import type { Author, Category, PaginationMeta, PublicBook, Publisher } from '@/types/library';

const route = useRoute();
const router = useRouter();

const loading = ref(true);
const loadError = ref('');
const books = ref<PublicBook[]>([]);
let searchDebounce: number | null = null;
const meta = ref<PaginationMeta | undefined>();
const categories = ref<Category[]>([]);
const authors = ref<Author[]>([]);
const publishers = ref<Publisher[]>([]);

const categoryOptions = computed(() => [
  { value: '', label: 'All Categories' },
  ...categories.value.map((c) => ({ value: String(c.id), label: c.name })),
]);
const authorOptions = computed(() => [
  { value: '', label: 'All Authors' },
  ...authors.value.map((a) => ({ value: String(a.id), label: a.name })),
]);
const publisherOptions = computed(() => [
  { value: '', label: 'All Publishers' },
  ...publishers.value.map((p) => ({ value: String(p.id), label: p.name })),
]);
const sortByOptions = [
  { value: 'title', label: 'Title' },
  { value: 'publication_year', label: 'Publication Year' },
  { value: 'created_at', label: 'Recently Added' },
];
const sortDirOptions = [
  { value: 'asc', label: 'Asc' },
  { value: 'desc', label: 'Desc' },
];

const filters = reactive({
  search: typeof route.query.search === 'string' ? route.query.search : '',
  category_id: typeof route.query.category_id === 'string' ? route.query.category_id : '',
  author_id: typeof route.query.author_id === 'string' ? route.query.author_id : '',
  publisher_id: typeof route.query.publisher_id === 'string' ? route.query.publisher_id : '',
  available_only: route.query.available_only === '1',
  sort_by: typeof route.query.sort_by === 'string' ? route.query.sort_by : 'title',
  sort_dir: typeof route.query.sort_dir === 'string' ? route.query.sort_dir : 'asc',
  page: 1,
});

function syncQueryParams() {
  const query: Record<string, string> = {};
  if (filters.search.trim()) query.search = filters.search.trim();
  if (filters.category_id) query.category_id = filters.category_id;
  if (filters.author_id) query.author_id = filters.author_id;
  if (filters.publisher_id) query.publisher_id = filters.publisher_id;
  if (filters.available_only) query.available_only = '1';
  if (filters.sort_by !== 'title') query.sort_by = filters.sort_by;
  if (filters.sort_dir !== 'asc') query.sort_dir = filters.sort_dir;
  if (filters.page > 1) query.page = String(filters.page);
  router.replace({ path: '/catalog', query });
}

async function fetchBooks(page = 1, syncUrl = true) {
  loading.value = true;
  loadError.value = '';
  filters.page = page;
  if (syncUrl) {
    syncQueryParams();
  }
  try {
    const res = await libraryApi.getPublicBooks({
      page,
      per_page: 12,
      search: filters.search.trim() || undefined,
      category_id: filters.category_id || undefined,
      author_id: filters.author_id || undefined,
      publisher_id: filters.publisher_id || undefined,
      available_only: filters.available_only ? 1 : undefined,
      sort_by: filters.sort_by,
      sort_dir: filters.sort_dir,
    });
    books.value = res.data || [];
    meta.value = res.meta;
  } catch (err: any) {
    books.value = [];
    loadError.value = err?.message || 'Unable to load the public catalog right now.';
  } finally {
    loading.value = false;
  }
}

watch(
  () => filters.search,
  () => {
    if (searchDebounce !== null) window.clearTimeout(searchDebounce);
    searchDebounce = window.setTimeout(() => {
      fetchBooks(1);
    }, 300);
  }
);

onBeforeUnmount(() => {
  if (searchDebounce !== null) window.clearTimeout(searchDebounce);
});

function resetFilters() {
  filters.search = '';
  filters.category_id = '';
  filters.author_id = '';
  filters.publisher_id = '';
  filters.available_only = false;
  filters.sort_by = 'title';
  filters.sort_dir = 'asc';
  router.replace({ path: '/catalog' });
  fetchBooks(1);
}

watch(
  () => route.query.category_id,
  (val) => {
    if (typeof val === 'string' && val !== filters.category_id) {
      filters.category_id = val;
      fetchBooks(1);
    }
  }
);

onMounted(async () => {
  const [catRes, authRes, pubRes] = await Promise.all([
    libraryApi.getPublicCategories().catch(() => ({ data: [] })),
    libraryApi.getPublicAuthors().catch(() => ({ data: [] })),
    libraryApi.getPublicPublishers().catch(() => ({ data: [] })),
  ]);
  categories.value = catRes.data || [];
  authors.value = authRes.data || [];
  publishers.value = pubRes.data || [];
  await fetchBooks(Number(route.query.page) || 1, false);
});
</script>

<template>
  <div class="w-full px-3 sm:px-5 lg:px-6 py-8 space-y-7">
    <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-4">
      <div>
        <div class="eyebrow-pill mb-3">
          <span class="w-1.5 h-1.5 rounded-full bg-ink" />
          <span>Public Collection</span>
          <span class="w-1.5 h-1.5 rounded-full bg-ink" />
        </div>
        <h1 class="font-display text-3xl sm:text-4xl font-semibold text-ink">Public Book Catalog</h1>
        <p class="text-sm text-ink-muted mt-1.5">
          Search active library titles, inspect edition details, and verify real-time shelf availability.
        </p>
      </div>
      <div class="inline-flex items-center self-start sm:self-auto whitespace-nowrap shrink-0 rounded-full bg-surface border border-black/8 px-4 py-1.5 text-xs font-semibold text-ink">
        Showing {{ books.length }} of {{ meta?.total ?? books.length }} active titles
      </div>
    </div>

    <!-- Search & Filter Bar -->
    <form
      class="rounded-[26px] bg-surface border border-black/[0.07] p-4 sm:p-5 space-y-4"
      @submit.prevent="fetchBooks(1)"
    >
      <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-12 gap-3">
        <input
          v-model="filters.search"
          type="search"
          placeholder="Search title, ISBN, or author..."
          aria-label="Search books"
          class="sm:col-span-2 lg:col-span-5 rounded-full border border-black/10 bg-white px-4 py-2.5 text-sm text-ink placeholder:text-ink-muted focus:border-ink focus:outline-none"
        />
        <div class="lg:col-span-3">
          <CustomSelect
            v-model="filters.category_id"
            :options="categoryOptions"
            variant="pill"
            min-width="w-full"
            aria-label="Filter by category"
            @change="fetchBooks(1)"
          />
        </div>
        <div class="lg:col-span-2">
          <CustomSelect
            v-model="filters.author_id"
            :options="authorOptions"
            variant="pill"
            min-width="w-full"
            aria-label="Filter by author"
            @change="fetchBooks(1)"
          />
        </div>
        <div class="lg:col-span-2">
          <CustomSelect
            v-model="filters.publisher_id"
            :options="publisherOptions"
            variant="pill"
            min-width="w-full"
            aria-label="Filter by publisher"
            @change="fetchBooks(1)"
          />
        </div>
      </div>

      <div class="flex flex-wrap items-center justify-between gap-3 pt-1">
        <div class="flex flex-wrap items-center gap-3 w-full sm:w-auto">
          <CustomCheckbox
            v-model="filters.available_only"
            label="Available copies only"
            pill
            @change="fetchBooks(1)"
          />
          <div class="flex flex-wrap items-center gap-2 text-xs w-full sm:w-auto">
            <span class="text-ink-muted font-medium whitespace-nowrap shrink-0">Sort by:</span>
            <CustomSelect
              v-model="filters.sort_by"
              :options="sortByOptions"
              variant="pill"
              min-width="flex-1 sm:flex-none sm:w-auto"
              aria-label="Sort field"
              @change="fetchBooks(1)"
            />
            <CustomSelect
              v-model="filters.sort_dir"
              :options="sortDirOptions"
              variant="pill"
              min-width="flex-1 sm:flex-none sm:w-auto"
              aria-label="Sort direction"
              @change="fetchBooks(1)"
            />
          </div>
        </div>

        <div class="flex flex-wrap items-center justify-end gap-2 w-full sm:w-auto">
          <button
            type="button"
            class="btn-overtake-outline px-4 py-2 text-xs"
            @click="resetFilters"
          >
            <WavyText text="Reset" />
          </button>
          <button
            type="submit"
            class="btn-overtake-dark px-5 py-2 text-xs"
          >
            <WavyText text="Apply Search" />
          </button>
        </div>
      </div>
    </form>

    <!-- Results Grid -->
    <div v-if="loading" class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 2xl:grid-cols-4 gap-4" aria-hidden="true">
      <div
        v-for="n in 8"
        :key="`cat-book-sk-${n}`"
        class="rounded-3xl bg-white border border-black/8 p-4 flex gap-4"
      >
        <div class="w-22 h-30 rounded-2xl shrink-0 skeleton-shimmer" />
        <div class="flex-1 flex flex-col justify-between py-1">
          <div class="space-y-2">
            <div class="h-4 w-20 rounded-full skeleton-shimmer" />
            <div class="h-4 w-5/6 rounded-full skeleton-shimmer" />
            <div class="h-3 w-2/3 rounded-full skeleton-shimmer" />
          </div>
          <div class="h-5 w-24 rounded-full skeleton-shimmer" />
        </div>
      </div>
    </div>
    <div v-else-if="loadError" class="rounded-[26px] bg-surface border border-black/6">
      <EmptyState
        variant="error"
        title="Unable to load books"
        :description="loadError"
        action-label="Retry"
        @action="fetchBooks(filters.page, false)"
      />
    </div>
    <div v-else-if="!books.length" class="rounded-[26px] bg-surface border border-black/6">
      <EmptyState
        title="No matching books found"
        description="Try clearing your filters or searching with different keywords."
        action-label="Reset Filters"
        @action="resetFilters"
      />
    </div>
    <div v-else class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 2xl:grid-cols-4 gap-4">
      <RouterLink
        v-for="book in books"
        :key="book.id"
        :to="`/catalog/${book.id}`"
        class="group rounded-3xl bg-white border border-black/8 hover:border-ink p-4 shadow-[0_2px_10px_rgba(11,11,12,0.025)] hover:shadow-[0_14px_34px_rgba(11,11,12,0.08)] flex gap-4 transition-all duration-300"
      >
        <div class="w-22 h-30 rounded-2xl bg-forest shrink-0 overflow-hidden border border-black/8">
          <BookCoverImage
            :src="book.cover_image_url"
            :alt="book.title"
            :title="book.title"
            compact
            img-class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-300"
          />
        </div>

        <div class="min-w-0 flex-1 flex flex-col justify-between py-0.5">
          <div>
            <span class="inline-block rounded-full bg-[#f0f0f0] text-ink px-2.5 py-0.5 text-[10px] font-bold uppercase tracking-wider">
              {{ book.category?.name || 'General' }}
            </span>
            <h2 class="font-display text-sm font-semibold text-ink line-clamp-2 mt-2 leading-snug">
              {{ book.title }}
            </h2>
            <p class="text-xs text-ink-muted mt-1 truncate">
              {{ (book.authors || []).map((a) => a.name).join(', ') || 'Unknown Author' }}
            </p>
            <p class="text-[11px] text-ink-muted mt-0.5 truncate">
              {{ book.publisher?.name || '' }}
              <span v-if="book.publication_year"> &middot; {{ book.publication_year }}</span>
              <span v-if="book.edition"> &middot; {{ book.edition }}</span>
            </p>
          </div>

          <div class="mt-3 pt-2.5 border-t border-black/6 flex flex-wrap items-center justify-between gap-2 text-xs">
            <span
              class="inline-flex items-center rounded-full px-2.5 py-0.5 text-[11px] font-semibold whitespace-nowrap shrink-0"
              :class="(book.available_copies_count ?? 0) > 0 ? 'bg-lime/40 text-ink' : 'bg-lilac/50 text-ink'"
            >
              {{ book.available_copies_count ?? 0 }} / {{ book.total_copies_count ?? 0 }} available
            </span>
            <span class="font-semibold text-ink group-hover:translate-x-0.5 transition-transform whitespace-nowrap shrink-0">
              View &#8599;
            </span>
          </div>
        </div>
      </RouterLink>
    </div>

    <div v-if="meta && meta.last_page > 1" class="rounded-[20px] overflow-hidden border border-black/8">
      <PaginationBar :meta="meta" @change="fetchBooks" />
    </div>
  </div>
</template>
