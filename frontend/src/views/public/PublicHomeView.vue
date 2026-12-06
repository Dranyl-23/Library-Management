<script setup lang="ts">
import { onMounted, ref } from 'vue';
import { useRouter } from 'vue-router';
import { libraryApi } from '@/services/api/library.api';
import { useSettingsStore } from '@/stores/settings.store';
import { useAuthStore } from '@/stores/auth.store';
import { useFormatters } from '@/composables/useFormatters';
import libraryBg from '@/assets/Modern Library with Sunlit Reading Space.png';
import type { Category, PublicBook } from '@/types/library';

const router = useRouter();
const settingsStore = useSettingsStore();
const authStore = useAuthStore();
const { formatCurrency } = useFormatters();

const searchQuery = ref('');
const categories = ref<Category[]>([]);
const newArrivals = ref<PublicBook[]>([]);
const loading = ref(true);

function handleHeroSearch() {
  router.push({
    path: '/catalog',
    query: searchQuery.value.trim() ? { search: searchQuery.value.trim() } : {},
  });
}

onMounted(async () => {
  loading.value = true;
  try {
    await settingsStore.loadPublicPolicies();
    const [catRes, booksRes] = await Promise.all([
      libraryApi.getPublicCategories(),
      libraryApi.getPublicBooks({ sort_by: 'created_at', sort_dir: 'desc', per_page: 6 }),
    ]);
    categories.value = (catRes.data || []).slice(0, 6);
    newArrivals.value = booksRes.data || [];
  } catch {
    // Render graceful empty states if API is unreachable
  } finally {
    loading.value = false;
  }
});
</script>

<template>
  <div>
    <!-- Hero Section -->
    <section class="relative overflow-hidden bg-[#0B1325] text-white">
      <div class="absolute inset-0">
        <img
          :src="libraryBg"
          alt="LibraCore Institutional Reading Space"
          class="w-full h-full object-cover object-center opacity-35"
        />
        <div class="absolute inset-0 bg-gradient-to-r from-[#0B1325]/95 via-[#111C33]/85 to-[#111C33]/65" />
      </div>

      <div class="relative max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-16 sm:py-22">
        <div class="max-w-3xl space-y-5">
          <div class="inline-flex items-center gap-2 rounded-full bg-white/10 border border-white/15 px-3.5 py-1 text-xs font-semibold text-rose-200">
            <span>Online Public Access Catalog (OPAC)</span>
          </div>
          <h1 class="text-3xl sm:text-5xl font-extrabold tracking-tight leading-tight">
            {{ settingsStore.libraryInfo?.library_name || 'LibraCore Institutional Library' }}
          </h1>
          <p class="text-base sm:text-lg text-slate-200 leading-relaxed max-w-2xl">
            {{ settingsStore.libraryInfo?.tagline || 'Search our physical collection, check real-time shelf availability, and review institutional borrowing policies — no login required.' }}
          </p>

          <!-- Instant Hero Search Bar -->
          <form class="pt-2 flex flex-col sm:flex-row gap-2.5 max-w-2xl" @submit.prevent="handleHeroSearch">
            <input
              v-model="searchQuery"
              type="search"
              placeholder="Search by book title, author name, or ISBN..."
              aria-label="Search library catalog"
              class="flex-1 rounded-xl bg-white px-4 py-3.5 text-sm text-slate-900 placeholder:text-slate-400 shadow-lg focus:outline-none focus:ring-2 focus:ring-[#DC2626]"
            />
            <button
              type="submit"
              class="rounded-xl bg-gradient-to-r from-[#991B1B] to-[#7F1D1D] hover:from-[#7F1D1D] hover:to-[#631515] px-6 py-3.5 text-sm font-semibold text-white shadow-lg transition-all cursor-pointer"
            >
              Search Catalog
            </button>
          </form>

          <!-- Live Stats Strip -->
          <div class="pt-4 grid grid-cols-3 gap-4 max-w-lg">
            <div class="rounded-xl bg-white/10 border border-white/10 px-4 py-3 backdrop-blur-xs">
              <div class="text-2xl font-extrabold text-white">{{ settingsStore.publicStats?.total_titles ?? 0 }}</div>
              <div class="text-[11px] uppercase tracking-wider text-slate-300 font-semibold">Active Titles</div>
            </div>
            <div class="rounded-xl bg-white/10 border border-white/10 px-4 py-3 backdrop-blur-xs">
              <div class="text-2xl font-extrabold text-emerald-300">{{ settingsStore.publicStats?.available_copies ?? 0 }}</div>
              <div class="text-[11px] uppercase tracking-wider text-slate-300 font-semibold">Available Copies</div>
            </div>
            <div class="rounded-xl bg-white/10 border border-white/10 px-4 py-3 backdrop-blur-xs">
              <div class="text-2xl font-extrabold text-rose-300">{{ settingsStore.publicStats?.total_categories ?? 0 }}</div>
              <div class="text-[11px] uppercase tracking-wider text-slate-300 font-semibold">Categories</div>
            </div>
          </div>
        </div>
      </div>
    </section>

    <!-- Featured Categories -->
    <section class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-12">
      <div class="flex items-center justify-between mb-6">
        <div>
          <h2 class="text-xl font-extrabold text-[#0F172A]">Browse by Subject Category</h2>
          <p class="text-xs text-slate-500 mt-0.5">Explore curated subject shelves across our active catalog.</p>
        </div>
        <RouterLink to="/catalog" class="text-xs font-semibold text-[#991B1B] hover:underline">
          View full catalog &rarr;
        </RouterLink>
      </div>

      <div v-if="categories.length" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
        <RouterLink
          v-for="cat in categories"
          :key="cat.id"
          :to="{ path: '/catalog', query: { category_id: String(cat.id) } }"
          class="group rounded-xl bg-white border border-slate-200 hover:border-[#991B1B]/50 p-5 shadow-2xs transition-all"
        >
          <div class="flex items-start justify-between gap-2">
            <h3 class="text-sm font-bold text-slate-900 group-hover:text-[#991B1B] transition-colors">
              {{ cat.name }}
            </h3>
            <span class="rounded-full bg-slate-100 text-slate-700 px-2.5 py-0.5 text-[11px] font-bold shrink-0">
              {{ cat.active_books_count ?? cat.books_count ?? 0 }} titles
            </span>
          </div>
          <p class="text-xs text-slate-500 mt-1.5 line-clamp-2">
            {{ cat.description || 'Browse available titles and editions in this subject collection.' }}
          </p>
        </RouterLink>
      </div>
    </section>

    <!-- New Arrivals Grid -->
    <section class="bg-white border-y border-slate-200 py-12">
      <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="flex items-center justify-between mb-6">
          <div>
            <h2 class="text-xl font-extrabold text-[#0F172A]">Recent Additions to the Collection</h2>
            <p class="text-xs text-slate-500 mt-0.5">Click any title to inspect metadata and real-time shelf availability.</p>
          </div>
          <RouterLink to="/catalog?sort_by=created_at&sort_dir=desc" class="text-xs font-semibold text-[#991B1B] hover:underline">
            Explore all &rarr;
          </RouterLink>
        </div>

        <div v-if="loading" class="text-sm text-slate-400 py-8 text-center">Loading catalog titles...</div>
        <div v-else-if="!newArrivals.length" class="text-sm text-slate-500 py-8 text-center">
          No catalog titles available yet.
        </div>
        <div v-else class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-5">
          <RouterLink
            v-for="book in newArrivals"
            :key="book.id"
            :to="`/catalog/${book.id}`"
            class="group flex gap-4 rounded-xl border border-slate-200 bg-[#F8FAFC] hover:bg-white hover:border-[#991B1B]/50 p-4 shadow-2xs transition-all"
          >
            <div class="w-20 h-28 rounded-lg bg-[#111C33] shrink-0 overflow-hidden flex items-center justify-center border border-slate-200">
              <img
                v-if="book.cover_image_url"
                :src="book.cover_image_url"
                :alt="book.title"
                class="w-full h-full object-cover"
              />
              <span v-else class="text-xs font-bold text-slate-300 text-center px-1.5 leading-tight">
                {{ book.title.slice(0, 18) }}
              </span>
            </div>
            <div class="min-w-0 flex-1 flex flex-col justify-between">
              <div>
                <span class="text-[10px] font-bold uppercase tracking-wider text-[#991B1B]">
                  {{ book.category?.name || 'General' }}
                </span>
                <h3 class="text-sm font-bold text-slate-900 group-hover:text-[#991B1B] line-clamp-2 mt-0.5">
                  {{ book.title }}
                </h3>
                <p class="text-xs text-slate-500 mt-1 truncate">
                  {{ (book.authors || []).map((a) => a.name).join(', ') || 'Unknown Author' }}
                </p>
              </div>
              <div class="mt-3 flex items-center justify-between text-xs">
                <span
                  class="font-semibold"
                  :class="(book.available_copies_count ?? 0) > 0 ? 'text-emerald-700' : 'text-amber-700'"
                >
                  {{ book.available_copies_count ?? 0 }} / {{ book.total_copies_count ?? 0 }} available
                </span>
                <span class="text-slate-400">{{ book.publication_year || '' }}</span>
              </div>
            </div>
          </RouterLink>
        </div>
      </div>
    </section>

    <!-- Borrowing Policy Highlights & Membership CTA -->
    <section class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-12">
      <div class="rounded-2xl bg-[#111C33] text-white p-8 grid grid-cols-1 lg:grid-cols-12 gap-8 items-center shadow-lg">
        <div class="lg:col-span-7 space-y-3">
          <h2 class="text-2xl font-extrabold">Ready to Borrow or Reserve Titles?</h2>
          <p class="text-sm text-slate-300 leading-relaxed">
            Registered members may borrow up to
            <strong class="text-white">{{ settingsStore.policies?.max_active_loans ?? 3 }} books</strong>
            for <strong class="text-white">{{ settingsStore.policies?.loan_duration_days ?? 7 }} days</strong>
            with up to <strong class="text-white">{{ settingsStore.policies?.max_renewals ?? 1 }} renewal(s)</strong>.
            Overdue fine rate is
            <strong class="text-white">{{ formatCurrency(settingsStore.policies?.daily_fine_rate ?? 10) }}/day</strong>.
          </p>
          <div class="flex flex-wrap gap-3 pt-2">
            <RouterLink
              v-if="authStore.isAuthenticated"
              :to="authStore.portalHomeRoute"
              class="rounded-xl bg-[#991B1B] hover:bg-[#7F1D1D] px-5 py-2.5 text-xs font-semibold text-white"
            >
              Open My Portal
            </RouterLink>
            <template v-else>
              <RouterLink
                to="/register"
                class="rounded-xl bg-[#991B1B] hover:bg-[#7F1D1D] px-5 py-2.5 text-xs font-semibold text-white"
              >
                Apply for Library Membership
              </RouterLink>
              <RouterLink
                to="/login"
                class="rounded-xl border border-white/25 hover:bg-white/10 px-5 py-2.5 text-xs font-semibold text-white"
              >
                Sign In to Existing Account
              </RouterLink>
            </template>
            <RouterLink
              to="/policies"
              class="rounded-xl border border-white/15 hover:bg-white/10 px-5 py-2.5 text-xs font-semibold text-slate-200"
            >
              Read Full Policies &amp; Hours
            </RouterLink>
          </div>
        </div>
        <div class="lg:col-span-5 rounded-xl bg-white/10 border border-white/10 p-5 space-y-2 text-xs">
          <div class="font-bold uppercase tracking-wider text-rose-300 text-[11px]">Library Hours &amp; Desk</div>
          <p class="text-slate-200">{{ settingsStore.libraryInfo?.opening_hours }}</p>
          <p class="text-slate-300">{{ settingsStore.libraryInfo?.address }}</p>
          <p class="text-slate-300">
            {{ settingsStore.libraryInfo?.contact_email }} &middot; {{ settingsStore.libraryInfo?.contact_phone }}
          </p>
        </div>
      </div>
    </section>
  </div>
</template>
