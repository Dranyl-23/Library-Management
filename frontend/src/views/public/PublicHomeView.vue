<script setup lang="ts">
import { onMounted, ref } from 'vue';
import { useRouter } from 'vue-router';
import { libraryApi } from '@/services/api/library.api';
import { useSettingsStore } from '@/stores/settings.store';
import { useAuthStore } from '@/stores/auth.store';
import { useFormatters } from '@/composables/useFormatters';
import libraryBg from '@/assets/Modern Library with Sunlit Reading Space.png';
import WavyText from '@/components/ui/WavyText.vue';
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
  <div class="bg-white">
    <!-- Overtake-Style Inset Light Hero Canvas (#f5f5f5, 30px radius, vertical architectural grid) -->
    <section class="px-3 sm:px-4 lg:px-5 pt-3">
      <div class="w-full rounded-[30px] bg-[#f5f5f5] bg-editorial-grid-light border border-black/[0.06] px-4 sm:px-6 lg:px-8 pt-12 sm:pt-16 pb-5 sm:pb-7">
        <div class="max-w-4xl mx-auto text-center space-y-6">
          <!-- Eyebrow Pill -->
          <div class="eyebrow-pill mx-auto">
            <span class="w-1.5 h-1.5 rounded-full bg-[#0b0b0c]" />
            <span>Online Public Access Catalog (OPAC)</span>
            <span class="w-1.5 h-1.5 rounded-full bg-[#0b0b0c]" />
          </div>

          <!-- Bold Switzer Display Headline -->
          <h1 class="font-display text-4xl sm:text-6xl lg:text-[68px] font-semibold tracking-[-0.03em] leading-[1.08] text-[#0b0b0c]">
            Discover knowledge
            <span class="inline-flex items-center gap-1.5 align-middle rounded-full bg-[#0b0b0c] px-3 py-1.5 mx-1 translate-y-[-3px]">
              <span class="w-7 h-7 sm:w-8 sm:h-8 rounded-full bg-[#9efc65] text-[#0b0b0c] inline-flex items-center justify-center text-sm font-bold">&#9733;</span>
              <span class="text-[#9efc65] text-base sm:text-xl font-bold tracking-widest pr-1">&raquo;</span>
            </span>
            faster than ever.
          </h1>

          <!-- Subtitle with Signature Inline Colored Keyword Pills -->
          <p class="text-base sm:text-lg text-[#6a6e6e] max-w-2xl mx-auto leading-[1.7] font-medium">
            Explore {{ settingsStore.libraryInfo?.library_name || 'LibraCore Institutional Library' }} with
            <span class="inline-block rounded-lg bg-[#ffbcfc] text-[#0b0b0c] font-semibold px-2.5 py-0.5 mx-0.5">instant search,</span>
            <span class="inline-block rounded-lg bg-white border border-black/10 text-[#0b0b0c] font-semibold px-2.5 py-0.5 mx-0.5">real-time shelf availability,</span>
            and
            <span class="inline-block rounded-lg bg-[#0b0b0c] text-white font-semibold px-2.5 py-0.5 mx-0.5">transparent policies</span>
            — no login required.
          </p>

          <!-- Pill Search Bar -->
          <form
            class="max-w-2xl mx-auto pt-2 flex flex-col sm:flex-row items-stretch sm:items-center gap-2 rounded-[26px] sm:rounded-full bg-white p-2 border border-black/10 shadow-[0_12px_36px_rgba(11,11,12,0.07)]"
            @submit.prevent="handleHeroSearch"
          >
            <input
              v-model="searchQuery"
              type="search"
              placeholder="Search by book title, author name, or ISBN..."
              aria-label="Search library catalog"
              class="flex-1 bg-transparent px-4 py-2.5 text-sm text-[#0b0b0c] placeholder:text-[#6a6e6e] focus:outline-none"
            />
            <button
              type="submit"
              class="btn-overtake-dark pl-5 pr-2 py-2 text-xs shrink-0"
            >
              <WavyText text="Search Catalog" />
              <span class="wavy-arrow w-7 h-7 rounded-full bg-white text-[#0b0b0c] inline-flex items-center justify-center text-xs font-bold" aria-hidden="true">&#8599;</span>
            </button>
          </form>
        </div>

        <!-- Asymmetric 2-Column Hero Bento Row -->
        <div class="mt-10 sm:mt-12 grid grid-cols-1 lg:grid-cols-12 gap-4 items-stretch">
          <!-- Left Photo Bento Card -->
          <div class="lg:col-span-7 relative rounded-[24px] overflow-hidden min-h-[280px] sm:min-h-[360px] border border-black/8 shadow-xs group">
            <img
              :src="libraryBg"
              alt="LibraCore Institutional Reading Space"
              class="w-full h-full object-cover object-center group-hover:scale-[1.02] transition-transform duration-500"
            />
            <div class="absolute inset-0 bg-gradient-to-t from-[#0b0b0c]/75 via-[#0b0b0c]/15 to-transparent" />
            <div class="absolute top-4 left-4 inline-flex items-center gap-2 rounded-full bg-white/20 backdrop-blur-md border border-white/25 px-3.5 py-1.5 text-[11px] font-semibold text-white">
              <span class="w-2 h-2 rounded-full bg-[#9efc65]" />
              <span>Live Physical Inventory</span>
            </div>
            <div class="absolute bottom-5 left-5 right-5 flex flex-wrap items-end justify-between gap-3 text-white">
              <div>
                <div class="text-xs text-white/75 font-medium">Reading Room &amp; Study Commons</div>
                <div class="font-display text-lg sm:text-xl font-semibold mt-0.5">
                  {{ settingsStore.libraryInfo?.address || 'Main Academic Library Building' }}
                </div>
              </div>
              <RouterLink
                to="/policies"
                class="rounded-full bg-white/18 hover:bg-white/28 backdrop-blur-md border border-white/25 px-4 py-1.5 text-xs font-semibold text-white transition-colors"
              >
                <WavyText text="Hours & Rules →" />
              </RouterLink>
            </div>
          </div>

          <!-- Right Deep Forest-Teal Telemetry Bento Card (#122020) -->
          <div class="lg:col-span-5 rounded-[24px] bg-[#122020] text-white p-6 sm:p-7 flex flex-col justify-between border border-white/10 shadow-sm">
            <div>
              <div class="flex items-center justify-between gap-2">
                <span class="text-xs font-semibold uppercase tracking-wider text-[#b7bcbc]">Live Collection</span>
                <!-- Signature Overtake Lime Dot-Matrix Accent -->
                <div class="grid grid-cols-5 gap-1" aria-hidden="true">
                  <span
                    v-for="i in 10"
                    :key="i"
                    class="w-1.5 h-1.5 rounded-full"
                    :class="i % 3 === 0 ? 'bg-white/25' : 'bg-[#9efc65]'"
                  />
                </div>
              </div>

              <div class="mt-4">
                <div class="font-display text-5xl sm:text-6xl font-semibold tracking-tight text-[#9efc65] leading-none">
                  {{ settingsStore.publicStats?.total_titles ?? 0 }}
                </div>
                <div class="text-xs text-[#b7bcbc] font-medium mt-2">
                  Active Catalog Titles Ready to Explore
                </div>
              </div>
            </div>

            <div class="my-5 border-t border-white/12" />

            <div class="flex items-end justify-between gap-4">
              <div>
                <div class="font-display text-3xl sm:text-4xl font-semibold text-[#ffbcfc] leading-none">
                  {{ settingsStore.publicStats?.available_copies ?? 0 }}
                </div>
                <div class="text-xs text-[#b7bcbc] mt-1.5">
                  Available Physical Copies &middot; {{ settingsStore.publicStats?.total_categories ?? 0 }} Subjects
                </div>
              </div>

              <!-- Signature Mini Bar Accent -->
              <div class="flex items-end gap-1.5 h-12" aria-hidden="true">
                <span class="w-2.5 h-5 rounded-sm bg-white/20" />
                <span class="w-2.5 h-8 rounded-sm bg-white/30" />
                <span class="w-2.5 h-6 rounded-sm bg-[#ffbcfc]/70" />
                <span class="w-2.5 h-11 rounded-sm bg-[#ffbcfc]" />
                <span class="w-2.5 h-9 rounded-sm bg-[#9efc65]" />
              </div>
            </div>
          </div>
        </div>
      </div>
    </section>

    <!-- Featured Subject Categories -->
    <section class="w-full px-3 sm:px-5 lg:px-6 py-14">
      <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-4 mb-8">
        <div>
          <div class="eyebrow-pill mb-3">
            <span class="w-1.5 h-1.5 rounded-full bg-[#0b0b0c]" />
            <span>Curated Shelves</span>
            <span class="w-1.5 h-1.5 rounded-full bg-[#0b0b0c]" />
          </div>
          <h2 class="font-display text-3xl sm:text-4xl font-medium text-[#0b0b0c]">Browse by Subject Category</h2>
        </div>
        <RouterLink to="/catalog" class="btn-overtake-outline px-4 py-2 text-xs self-start sm:self-auto">
          <WavyText text="View All Titles →" />
        </RouterLink>
      </div>

      <div v-if="categories.length" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
        <RouterLink
          v-for="cat in categories"
          :key="cat.id"
          :to="{ path: '/catalog', query: { category_id: String(cat.id) } }"
          class="group rounded-[22px] bg-[#f5f5f5] hover:bg-[#0b0b0c] border border-black/[0.06] p-6 transition-all duration-300 flex flex-col justify-between min-h-[150px]"
        >
          <div class="flex items-start justify-between gap-3">
            <span class="rounded-full bg-white group-hover:bg-[#9efc65] text-[#0b0b0c] px-3 py-1 text-[11px] font-bold transition-colors">
              {{ cat.active_books_count ?? cat.books_count ?? 0 }} titles
            </span>
            <span class="w-8 h-8 rounded-full bg-white/80 group-hover:bg-white/15 text-[#0b0b0c] group-hover:text-[#9efc65] inline-flex items-center justify-center text-xs font-bold transition-colors">
              &#8599;
            </span>
          </div>
          <div class="mt-4">
            <h3 class="font-display text-lg font-semibold text-[#0b0b0c] group-hover:text-white transition-colors">
              {{ cat.name }}
            </h3>
            <p class="text-xs text-[#6a6e6e] group-hover:text-[#b7bcbc] mt-1.5 line-clamp-2 transition-colors">
              {{ cat.description || 'Explore available titles and editions in this subject collection.' }}
            </p>
          </div>
        </RouterLink>
      </div>
    </section>

    <!-- Recent Additions Editorial Grid -->
    <section class="w-full px-3 sm:px-5 lg:px-6 pb-14">
      <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-4 mb-8">
        <div>
          <div class="eyebrow-pill mb-3">
            <span class="w-1.5 h-1.5 rounded-full bg-[#0b0b0c]" />
            <span>New Arrivals</span>
            <span class="w-1.5 h-1.5 rounded-full bg-[#0b0b0c]" />
          </div>
          <h2 class="font-display text-3xl sm:text-4xl font-medium text-[#0b0b0c]">Recent Additions to the Collection</h2>
        </div>
        <RouterLink to="/catalog?sort_by=created_at&sort_dir=desc" class="btn-overtake-dark pl-5 pr-2 py-2 text-xs self-start sm:self-auto">
          <WavyText text="Explore Catalog" />
          <span class="wavy-arrow w-6 h-6 rounded-full bg-white text-[#0b0b0c] inline-flex items-center justify-center text-[11px] font-bold" aria-hidden="true">&#8599;</span>
        </RouterLink>
      </div>

      <div v-if="loading" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-5">
        <div v-for="n in 3" :key="n" class="h-44 rounded-[24px] bg-[#f5f5f5] animate-pulse" />
      </div>
      <div v-else-if="!newArrivals.length" class="rounded-[24px] bg-[#f5f5f5] p-10 text-center text-sm text-[#6a6e6e]">
        No catalog titles available yet.
      </div>
      <div v-else class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-5">
        <RouterLink
          v-for="book in newArrivals"
          :key="book.id"
          :to="`/catalog/${book.id}`"
          class="group flex gap-4 rounded-[24px] border border-black/[0.08] bg-white hover:border-[#0b0b0c] p-4 shadow-[0_2px_10px_rgba(11,11,12,0.03)] hover:shadow-[0_12px_30px_rgba(11,11,12,0.08)] transition-all duration-300"
        >
          <div class="w-22 h-30 rounded-[16px] bg-[#122020] shrink-0 overflow-hidden flex items-center justify-center border border-black/8">
            <img
              v-if="book.cover_image_url"
              :src="book.cover_image_url"
              :alt="book.title"
              class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-300"
            />
            <span v-else class="text-[11px] font-display font-bold text-[#9efc65] text-center px-2 leading-tight">
              {{ book.title.slice(0, 20) }}
            </span>
          </div>
          <div class="min-w-0 flex-1 flex flex-col justify-between py-0.5">
            <div>
              <span class="inline-block rounded-full bg-[#f0f0f0] text-[#0b0b0c] px-2.5 py-0.5 text-[10px] font-bold uppercase tracking-wider">
                {{ book.category?.name || 'General' }}
              </span>
              <h3 class="font-display text-sm font-semibold text-[#0b0b0c] line-clamp-2 mt-2 leading-snug">
                {{ book.title }}
              </h3>
              <p class="text-xs text-[#6a6e6e] mt-1 truncate">
                {{ (book.authors || []).map((a) => a.name).join(', ') || 'Unknown Author' }}
              </p>
            </div>
            <div class="mt-3 flex items-center justify-between text-xs">
              <span
                class="rounded-full px-2.5 py-0.5 text-[11px] font-semibold"
                :class="(book.available_copies_count ?? 0) > 0 ? 'bg-[#9efc65]/40 text-[#0b0b0c]' : 'bg-[#ffbcfc]/50 text-[#0b0b0c]'"
              >
                {{ book.available_copies_count ?? 0 }} / {{ book.total_copies_count ?? 0 }} available
              </span>
              <span class="text-[#6a6e6e] font-medium">{{ book.publication_year || '' }}</span>
            </div>
          </div>
        </RouterLink>
      </div>
    </section>

    <!-- Signature Dark Charcoal Editorial Policy Band (#0b0b0c, 30px radius) -->
    <section class="px-3 sm:px-4 lg:px-5 pb-6">
      <div class="w-full rounded-[30px] bg-[#0b0b0c] bg-editorial-grid-dark text-white px-6 sm:px-12 py-12 sm:py-16">
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 items-center">
          <div class="lg:col-span-6 space-y-4">
            <div class="eyebrow-pill-dark">
              <span class="w-1.5 h-1.5 rounded-full bg-[#9efc65]" />
              <span>Transparent Circulation Rules</span>
              <span class="w-1.5 h-1.5 rounded-full bg-[#9efc65]" />
            </div>
            <h2 class="font-display text-3xl sm:text-5xl font-semibold leading-[1.08] tracking-tight">
              Simple borrowing. Clear policies.
            </h2>
            <p class="text-sm text-[#b7bcbc] leading-relaxed max-w-lg">
              Every loan duration, renewal allowance, reservation hold window, and fine rate is enforced transparently and visible upfront.
            </p>
            <div class="pt-2 flex flex-wrap gap-3">
              <RouterLink
                v-if="authStore.isAuthenticated"
                :to="authStore.portalHomeRoute"
                class="btn-overtake-lime px-5 py-2.5 text-xs"
              >
                <WavyText text="Open My Portal →" />
              </RouterLink>
              <RouterLink
                v-else
                to="/register"
                class="btn-overtake-lime px-5 py-2.5 text-xs"
              >
                <WavyText text="Apply for Membership →" />
              </RouterLink>
              <RouterLink
                to="/policies"
                class="rounded-full border border-white/20 hover:bg-white/10 px-5 py-2.5 text-xs font-semibold text-white transition-colors"
              >
                <WavyText text="Read Full Policies" />
              </RouterLink>
            </div>
          </div>

          <div class="lg:col-span-6 grid grid-cols-2 gap-3.5">
            <div class="rounded-[22px] bg-[#161617] border border-white/10 p-5">
              <div class="text-[11px] font-semibold uppercase tracking-wider text-[#b7bcbc]">Max Active Loans</div>
              <div class="font-display text-4xl font-semibold text-[#9efc65] mt-2">
                {{ settingsStore.policies?.max_active_loans ?? 3 }}
              </div>
              <div class="text-xs text-[#b7bcbc] mt-1">Concurrent titles per member</div>
            </div>
            <div class="rounded-[22px] bg-[#161617] border border-white/10 p-5">
              <div class="text-[11px] font-semibold uppercase tracking-wider text-[#b7bcbc]">Loan Period</div>
              <div class="font-display text-4xl font-semibold text-white mt-2">
                {{ settingsStore.policies?.loan_duration_days ?? 7 }}d
              </div>
              <div class="text-xs text-[#b7bcbc] mt-1">Up to {{ settingsStore.policies?.max_renewals ?? 1 }} renewal(s)</div>
            </div>
            <div class="rounded-[22px] bg-[#161617] border border-white/10 p-5">
              <div class="text-[11px] font-semibold uppercase tracking-wider text-[#b7bcbc]">Daily Fine Rate</div>
              <div class="font-display text-3xl sm:text-4xl font-semibold text-[#ffbcfc] mt-2">
                {{ formatCurrency(settingsStore.policies?.daily_fine_rate ?? 10) }}
              </div>
              <div class="text-xs text-[#b7bcbc] mt-1">Per overdue day</div>
            </div>
            <div class="rounded-[22px] bg-[#161617] border border-white/10 p-5">
              <div class="text-[11px] font-semibold uppercase tracking-wider text-[#b7bcbc]">Hold Window</div>
              <div class="font-display text-4xl font-semibold text-[#9efc65] mt-2">
                {{ settingsStore.policies?.reservation_hold_hours ?? 48 }}h
              </div>
              <div class="text-xs text-[#b7bcbc] mt-1">Pickup hold reservation time</div>
            </div>
          </div>
        </div>
      </div>
    </section>
  </div>
</template>
