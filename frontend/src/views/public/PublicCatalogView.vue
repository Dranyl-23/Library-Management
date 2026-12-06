<script setup lang="ts">
import { onMounted, reactive, ref, watch } from 'vue';
import { useRoute, useRouter } from 'vue-router';
import { libraryApi } from '@/services/api/library.api';
import PaginationBar from '@/components/shared/PaginationBar.vue';
import type { Author, Category, PaginationMeta, PublicBook, Publisher } from '@/types/library';

const route = useRoute();
const router = useRouter();

const loading = ref(true);
const books = ref<PublicBook[]>([]);
const meta = ref<PaginationMeta | undefined>();
const categories = ref<Category[]>([]);
const authors = ref<Author[]>([]);
const publishers = ref<Publisher[]>([]);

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
  <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8 space-y-6">
    <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-4">
      <div>
        <h1 class="text-2xl font-extrabold text-[#0F172A]">Public Book Catalog</h1>
        <p class="text-xs text-slate-500 mt-1">
          Search active library titles, inspect edition details, and verify real-time shelf availability.
        </p>
      </div>
      <div class="text-xs text-slate-500 font-medium">
        Showing {{ books.length }} of {{ meta?.total ?? books.length }} active titles
      </div>
    </div>

    <!-- Search & Filter Card -->
    <form
      class="rounded-xl bg-white border border-slate-200 p-4 shadow-2xs space-y-3"
      @submit.prevent="fetchBooks(1)"
    >
      <div class="grid grid-cols-1 md:grid-cols-12 gap-3">
        <input
          v-model="filters.search"
          type="search"
          placeholder="Search title, ISBN, or author..."
          aria-label="Search books"
          class="md:col-span-5 rounded-lg border border-slate-300 px-3.5 py-2 text-sm focus:border-[#991B1B] focus:outline-none"
        />
        <select
          v-model="filters.category_id"
          aria-label="Filter by category"
          class="md:col-span-3 rounded-lg border border-slate-300 px-3 py-2 text-sm bg-white"
          @change="fetchBooks(1)"
        >
          <option value="">All Categories</option>
          <option v-for="c in categories" :key="c.id" :value="String(c.id)">{{ c.name }}</option>
        </select>
        <select
          v-model="filters.author_id"
          aria-label="Filter by author"
          class="md:col-span-2 rounded-lg border border-slate-300 px-3 py-2 text-sm bg-white"
          @change="fetchBooks(1)"
        >
          <option value="">All Authors</option>
          <option v-for="a in authors" :key="a.id" :value="String(a.id)">{{ a.name }}</option>
        </select>
        <select
          v-model="filters.publisher_id"
          aria-label="Filter by publisher"
          class="md:col-span-2 rounded-lg border border-slate-300 px-3 py-2 text-sm bg-white"
          @change="fetchBooks(1)"
        >
          <option value="">All Publishers</option>
          <option v-for="p in publishers" :key="p.id" :value="String(p.id)">{{ p.name }}</option>
        </select>
      </div>

      <div class="flex flex-wrap items-center justify-between gap-3 pt-1">
        <div class="flex flex-wrap items-center gap-4">
          <label class="inline-flex items-center gap-2 text-xs font-medium text-slate-700 cursor-pointer">
            <input v-model="filters.available_only" type="checkbox" class="rounded border-slate-300 text-[#991B1B]" @change="fetchBooks(1)" />
            <span>Available copies only</span>
          </label>
          <div class="flex items-center gap-2 text-xs">
            <span class="text-slate-500">Sort by:</span>
            <select
              v-model="filters.sort_by"
              class="rounded-md border border-slate-300 px-2 py-1 text-xs bg-white"
              @change="fetchBooks(1)"
            >
              <option value="title">Title</option>
              <option value="publication_year">Publication Year</option>
              <option value="created_at">Recently Added</option>
            </select>
            <select
              v-model="filters.sort_dir"
              class="rounded-md border border-slate-300 px-2 py-1 text-xs bg-white"
              @change="fetchBooks(1)"
            >
              <option value="asc">Asc</option>
              <option value="desc">Desc</option>
            </select>
          </div>
        </div>

        <div class="flex items-center gap-2">
          <button
            type="button"
            class="rounded-lg border border-slate-300 px-3 py-1.5 text-xs font-medium text-slate-600 hover:bg-slate-50 cursor-pointer"
            @click="resetFilters"
          >
            Reset
          </button>
          <button
            type="submit"
            class="rounded-lg bg-[#111C33] hover:bg-[#1e293b] text-white px-4 py-1.5 text-xs font-semibold cursor-pointer"
          >
            Apply Search
          </button>
        </div>
      </div>
    </form>

    <!-- Results Grid -->
    <div v-if="loading" class="rounded-xl bg-white border border-slate-200 p-12 text-center text-sm text-slate-400">
      Loading public catalog...
    </div>
    <div v-else-if="!books.length" class="rounded-xl bg-white border border-slate-200 p-12 text-center space-y-2">
      <div class="text-sm font-bold text-slate-800">No matching books found</div>
      <p class="text-xs text-slate-500">Try clearing your filters or searching with different keywords.</p>
    </div>
    <div v-else class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-5">
      <RouterLink
        v-for="book in books"
        :key="book.id"
        :to="`/catalog/${book.id}`"
        class="group rounded-xl bg-white border border-slate-200 hover:border-[#991B1B]/50 p-4 shadow-2xs flex gap-4 transition-all"
      >
        <div class="w-20 h-28 rounded-lg bg-[#111C33] shrink-0 overflow-hidden flex items-center justify-center border border-slate-200">
          <img
            v-if="book.cover_image_url"
            :src="book.cover_image_url"
            :alt="book.title"
            class="w-full h-full object-cover"
          />
          <span v-else class="text-[11px] font-bold text-slate-300 text-center px-1.5 leading-tight">
            {{ book.title.slice(0, 18) }}
          </span>
        </div>

        <div class="min-w-0 flex-1 flex flex-col justify-between">
          <div>
            <div class="text-[10px] font-bold uppercase tracking-wider text-[#991B1B]">
              {{ book.category?.name || 'General' }}
            </div>
            <h2 class="text-sm font-bold text-slate-900 group-hover:text-[#991B1B] line-clamp-2 mt-0.5">
              {{ book.title }}
            </h2>
            <p class="text-xs text-slate-600 mt-1 truncate">
              {{ (book.authors || []).map((a) => a.name).join(', ') || 'Unknown Author' }}
            </p>
            <p class="text-[11px] text-slate-400 mt-0.5 truncate">
              {{ book.publisher?.name || '' }}
              <span v-if="book.publication_year"> &middot; {{ book.publication_year }}</span>
              <span v-if="book.edition"> &middot; {{ book.edition }}</span>
            </p>
          </div>

          <div class="mt-3 pt-2 border-t border-slate-100 flex items-center justify-between text-xs">
            <span
              class="inline-flex items-center rounded-md px-2 py-0.5 text-[11px] font-semibold"
              :class="(book.available_copies_count ?? 0) > 0 ? 'bg-emerald-50 text-emerald-700' : 'bg-amber-50 text-amber-700'"
            >
              {{ book.available_copies_count ?? 0 }} of {{ book.total_copies_count ?? 0 }} available
            </span>
            <span class="text-[#991B1B] font-semibold group-hover:translate-x-0.5 transition-transform">
              Details &rarr;
            </span>
          </div>
        </div>
      </RouterLink>
    </div>

    <PaginationBar v-if="meta && meta.last_page > 1" :meta="meta" @change="fetchBooks" />
  </div>
</template>
