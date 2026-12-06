<script setup lang="ts">
import { computed, onMounted, reactive, ref, watch } from 'vue';
import { useRoute, useRouter } from 'vue-router';
import { libraryApi } from '@/services/api/library.api';
import PaginationBar from '@/components/shared/PaginationBar.vue';
import CustomSelect from '@/components/ui/CustomSelect.vue';
import CustomCheckbox from '@/components/ui/CustomCheckbox.vue';
import WavyText from '@/components/ui/WavyText.vue';
import type { Author, Category, PaginationMeta, PublicBook, Publisher } from '@/types/library';

const route = useRoute();
const router = useRouter();

const loading = ref(true);
const books = ref<PublicBook[]>([]);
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

async function fetchBooks(page = 1) {
  loading.value = true;
  filters.page = page;
  try {
    const res = await libraryApi.getPublicBooks({
      page,
      per_page: 12,
      search: filters.search || undefined,
      category_id: filters.category_id || undefined,
      author_id: filters.author_id || undefined,
      publisher_id: filters.publisher_id || undefined,
      available_only: filters.available_only ? 1 : undefined,
      sort_by: filters.sort_by,
      sort_dir: filters.sort_dir,
    });
    books.value = res.data || [];
    meta.value = res.meta;
  } finally {
    loading.value = false;
  }
}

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
  await fetchBooks(1);
});
</script>

<template>
  <div class="w-full px-3 sm:px-5 lg:px-6 py-8 space-y-7">
    <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-4">
      <div>
        <div class="eyebrow-pill mb-3">
          <span class="w-1.5 h-1.5 rounded-full bg-[#0b0b0c]" />
          <span>Public Collection</span>
          <span class="w-1.5 h-1.5 rounded-full bg-[#0b0b0c]" />
        </div>
        <h1 class="font-display text-3xl sm:text-4xl font-semibold text-[#0b0b0c]">Public Book Catalog</h1>
        <p class="text-sm text-[#6a6e6e] mt-1.5">
          Search active library titles, inspect edition details, and verify real-time shelf availability.
        </p>
      </div>
      <div class="inline-flex items-center rounded-full bg-[#f5f5f5] border border-black/8 px-4 py-1.5 text-xs font-semibold text-[#0b0b0c]">
        Showing {{ books.length }} of {{ meta?.total ?? books.length }} active titles
      </div>
    </div>

    <!-- Search & Filter Bar -->
    <form
      class="rounded-[26px] bg-[#f5f5f5] border border-black/[0.07] p-5 space-y-4"
      @submit.prevent="fetchBooks(1)"
    >
      <div class="grid grid-cols-1 md:grid-cols-12 gap-3">
        <input
          v-model="filters.search"
          type="search"
          placeholder="Search title, ISBN, or author..."
          aria-label="Search books"
          class="md:col-span-5 rounded-full border border-black/10 bg-white px-4 py-2.5 text-sm text-[#0b0b0c] placeholder:text-[#6a6e6e] focus:border-[#0b0b0c] focus:outline-none"
        />
        <div class="md:col-span-3">
          <CustomSelect
            v-model="filters.category_id"
            :options="categoryOptions"
            variant="pill"
            min-width="w-full"
            aria-label="Filter by category"
            @change="fetchBooks(1)"
          />
        </div>
        <div class="md:col-span-2">
          <CustomSelect
            v-model="filters.author_id"
            :options="authorOptions"
            variant="pill"
            min-width="w-full"
            aria-label="Filter by author"
            @change="fetchBooks(1)"
          />
        </div>
        <div class="md:col-span-2">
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
        <div class="flex flex-wrap items-center gap-3">
          <CustomCheckbox
            v-model="filters.available_only"
            label="Available copies only"
            pill
            @change="fetchBooks(1)"
          />
          <div class="flex items-center gap-2 text-xs">
            <span class="text-[#6a6e6e] font-medium">Sort by:</span>
            <CustomSelect
              v-model="filters.sort_by"
              :options="sortByOptions"
              variant="pill"
              aria-label="Sort field"
              @change="fetchBooks(1)"
            />
            <CustomSelect
              v-model="filters.sort_dir"
              :options="sortDirOptions"
              variant="pill"
              aria-label="Sort direction"
              @change="fetchBooks(1)"
            />
          </div>
        </div>

        <div class="flex items-center gap-2">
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
    <div v-if="loading" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-4">
      <div v-for="n in 8" :key="n" class="h-44 rounded-[24px] bg-[#f5f5f5] animate-pulse" />
    </div>
    <div v-else-if="!books.length" class="rounded-[26px] bg-[#f5f5f5] border border-black/[0.06] p-14 text-center space-y-2">
      <div class="font-display text-base font-semibold text-[#0b0b0c]">No matching books found</div>
      <p class="text-xs text-[#6a6e6e]">Try clearing your filters or searching with different keywords.</p>
    </div>
    <div v-else class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-4">
      <RouterLink
        v-for="book in books"
        :key="book.id"
        :to="`/catalog/${book.id}`"
        class="group rounded-[24px] bg-white border border-black/[0.08] hover:border-[#0b0b0c] p-4 shadow-[0_2px_10px_rgba(11,11,12,0.025)] hover:shadow-[0_14px_34px_rgba(11,11,12,0.08)] flex gap-4 transition-all duration-300"
      >
        <div class="w-22 h-30 rounded-[16px] bg-[#122020] shrink-0 overflow-hidden flex items-center justify-center border border-black/8">
          <img
            v-if="book.cover_image_url"
            :src="book.cover_image_url"
            :alt="book.title"
            class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-300"
          />
          <span v-else class="text-[11px] font-display font-bold text-[#9efc65] text-center px-2 leading-tight">
            {{ book.title.slice(0, 18) }}
          </span>
        </div>

        <div class="min-w-0 flex-1 flex flex-col justify-between py-0.5">
          <div>
            <span class="inline-block rounded-full bg-[#f0f0f0] text-[#0b0b0c] px-2.5 py-0.5 text-[10px] font-bold uppercase tracking-wider">
              {{ book.category?.name || 'General' }}
            </span>
            <h2 class="font-display text-sm font-semibold text-[#0b0b0c] line-clamp-2 mt-2 leading-snug">
              {{ book.title }}
            </h2>
            <p class="text-xs text-[#6a6e6e] mt-1 truncate">
              {{ (book.authors || []).map((a) => a.name).join(', ') || 'Unknown Author' }}
            </p>
            <p class="text-[11px] text-neutral-400 mt-0.5 truncate">
              {{ book.publisher?.name || '' }}
              <span v-if="book.publication_year"> &middot; {{ book.publication_year }}</span>
              <span v-if="book.edition"> &middot; {{ book.edition }}</span>
            </p>
          </div>

          <div class="mt-3 pt-2.5 border-t border-black/[0.06] flex items-center justify-between text-xs">
            <span
              class="inline-flex items-center rounded-full px-2.5 py-0.5 text-[11px] font-semibold"
              :class="(book.available_copies_count ?? 0) > 0 ? 'bg-[#9efc65]/40 text-[#0b0b0c]' : 'bg-[#ffbcfc]/50 text-[#0b0b0c]'"
            >
              {{ book.available_copies_count ?? 0 }} / {{ book.total_copies_count ?? 0 }} available
            </span>
            <span class="font-semibold text-[#0b0b0c] group-hover:translate-x-0.5 transition-transform">
              View &#8599;
            </span>
          </div>
        </div>
      </RouterLink>
    </div>

    <div v-if="meta && meta.last_page > 1" class="rounded-[20px] overflow-hidden border border-black/[0.08]">
      <PaginationBar :meta="meta" @change="fetchBooks" />
    </div>
  </div>
</template>
