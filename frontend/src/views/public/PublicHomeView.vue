<script setup lang="ts">
import { computed, onBeforeUnmount, onMounted, ref } from 'vue';
import { useRouter } from 'vue-router';
import { libraryApi } from '@/services/api/library.api';
import { useSettingsStore } from '@/stores/settings.store';
import { useAuthStore } from '@/stores/auth.store';
import { useFormatters } from '@/composables/useFormatters';
import libraryBg from '@/assets/library-sunlit-reading-space.webp';
import libraryQuietStudy from '@/assets/library-quiet-study.webp';
import libraryMezzanine from '@/assets/library-mezzanine-stacks.webp';
import libraryReadingLounge from '@/assets/library-reading-lounge.webp';
import WavyText from '@/components/ui/WavyText.vue';
import BookCoverImage from '@/components/ui/BookCoverImage.vue';
import EmptyState from '@/components/ui/EmptyState.vue';
import type { Category, PublicBook } from '@/types/library';

const router = useRouter();
const settingsStore = useSettingsStore();
const authStore = useAuthStore();
const { formatCurrency } = useFormatters();

const heroSlides = [
  {
    src: libraryBg,
    alt: 'Folio Main Reading Space and Sunlit Book Stacks',
    caption: 'Reading Room & Study Commons',
  },
  {
    src: libraryQuietStudy,
    alt: 'Quiet Study Tables with Reading Lamps',
    caption: 'Quiet Study Tables & Desk Lamps',
  },
  {
    src: libraryMezzanine,
    alt: 'Upper Mezzanine Book Stacks and Architectural Gallery',
    caption: 'Upper Mezzanine Book Stacks',
  },
  {
    src: libraryReadingLounge,
    alt: 'Sunlit Library Reading Lounge and Bookcases',
    caption: 'Sunlit Reading Lounge',
  },
] as const;

const currentSlideIndex = ref(0);
const slideshowPaused = ref(false);
const prefersReducedMotion = ref(false);
let slideshowTimer: ReturnType<typeof setInterval> | null = null;

const activeSlide = computed(() => heroSlides[currentSlideIndex.value] ?? heroSlides[0]);

function goToSlide(index: number) {
  currentSlideIndex.value = index;
  restartSlideshowTimer();
}

function restartSlideshowTimer() {
  if (slideshowTimer) {
    clearInterval(slideshowTimer);
    slideshowTimer = null;
  }
  if (prefersReducedMotion.value) return;
  slideshowTimer = setInterval(() => {
    if (!slideshowPaused.value) {
      currentSlideIndex.value = (currentSlideIndex.value + 1) % heroSlides.length;
    }
  }, 4800);
}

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
  prefersReducedMotion.value =
    typeof window !== 'undefined' &&
    typeof window.matchMedia === 'function' &&
    window.matchMedia('(prefers-reduced-motion: reduce)').matches;
  restartSlideshowTimer();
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

onBeforeUnmount(() => {
  if (slideshowTimer) {
    clearInterval(slideshowTimer);
    slideshowTimer = null;
  }
});
</script>

<template>
  <div class="bg-white">
    <!-- Overtake-Style Inset Light Hero Canvas (#f5f5f5, 30px radius, vertical architectural grid) -->
    <section class="px-3 sm:px-4 lg:px-5 pt-3">
      <div class="w-full rounded-[30px] bg-surface bg-editorial-grid-light border border-black/6 px-4 sm:px-6 lg:px-8 pt-12 sm:pt-16 pb-5 sm:pb-7">
        <div class="max-w-4xl mx-auto text-center space-y-6">
          <!-- Eyebrow Pill -->
          <div class="eyebrow-pill mx-auto">
            <span class="w-1.5 h-1.5 rounded-full bg-ink" />
            <span>Online Public Access Catalog (OPAC)</span>
            <span class="w-1.5 h-1.5 rounded-full bg-ink" />
          </div>

          <!-- Bold Switzer Display Headline -->
          <h1 class="font-display text-4xl sm:text-6xl lg:text-[68px] font-semibold tracking-[-0.03em] leading-[1.08] text-ink">
            Discover knowledge
            <span class="inline-flex items-center gap-1.5 align-middle rounded-full bg-ink px-3 py-1.5 mx-1 -translate-y-0.75">
              <span class="w-7 h-7 sm:w-8 sm:h-8 rounded-full bg-lime text-ink inline-flex items-center justify-center">
                <svg class="w-4 h-4 sm:w-4.5 sm:h-4.5" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
                  <path d="M11.25 4.533A9.707 9.707 0 0 0 6 3a9.735 9.735 0 0 0-3.25.555.75.75 0 0 0-.5.707v14.25a.75.75 0 0 0 1 .707A8.237 8.237 0 0 1 6 18.75c1.995 0 3.823.707 5.25 1.886V4.533ZM12.75 20.636A8.214 8.214 0 0 1 18 18.75c.966 0 1.89.166 2.75.47a.75.75 0 0 0 1-.708V4.262a.75.75 0 0 0-.5-.707A9.735 9.735 0 0 0 18 3a9.707 9.707 0 0 0-5.25 1.533v16.103Z" />
                </svg>
              </span>
              <span class="text-lime text-base sm:text-xl font-bold tracking-widest pr-1">&raquo;</span>
            </span>
            faster than ever.
          </h1>

          <!-- Subtitle with Signature Inline Colored Keyword Pills -->
          <p class="text-base sm:text-lg text-ink-muted max-w-2xl mx-auto leading-[1.7] font-medium">
            Explore {{ settingsStore.libraryInfo?.library_name || 'Folio Library' }} with
            <span class="inline-block rounded-lg bg-lilac text-ink font-semibold px-2.5 py-0.5 mx-0.5">instant search,</span>
            <span class="inline-block rounded-lg bg-white border border-black/10 text-ink font-semibold px-2.5 py-0.5 mx-0.5">real-time shelf availability,</span>
            and
            <span class="inline-block rounded-lg bg-ink text-white font-semibold px-2.5 py-0.5 mx-0.5">transparent policies</span>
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
              class="flex-1 bg-transparent px-4 py-2.5 text-sm text-ink placeholder:text-ink-muted focus:outline-none"
            />
            <button
              type="submit"
              class="btn-overtake-dark pl-5 pr-2 py-2 text-xs shrink-0"
            >
              <WavyText text="Search Catalog" />
              <span class="wavy-arrow w-7 h-7 rounded-full bg-white text-ink inline-flex items-center justify-center text-xs font-bold" aria-hidden="true">&#8599;</span>
            </button>
          </form>
        </div>

        <!-- Asymmetric 2-Column Hero Bento Row -->
        <div class="mt-10 sm:mt-12 grid grid-cols-1 lg:grid-cols-12 gap-4 items-stretch">
          <!-- Left Photo Slideshow Bento Card -->
          <div
            class="lg:col-span-7 relative rounded-3xl overflow-hidden min-h-70 sm:min-h-90 border border-black/8 shadow-xs bg-forest"
            role="region"
            aria-roledescription="carousel"
            aria-label="Library spaces slideshow"
            @mouseenter="slideshowPaused = true"
            @mouseleave="slideshowPaused = false"
          >
            <img
              v-for="(slide, index) in heroSlides"
              :key="slide.alt"
              :src="slide.src"
              :alt="slide.alt"
              :loading="index === 0 ? 'eager' : 'lazy'"
              decoding="async"
              class="absolute inset-0 w-full h-full object-cover object-center transition-all duration-1000 ease-out"
              :class="index === currentSlideIndex ? 'opacity-100 scale-100 z-0' : 'opacity-0 scale-105 pointer-events-none z-0'"
              :aria-hidden="index !== currentSlideIndex"
            />
            <div class="absolute inset-0 z-10 bg-linear-to-t from-ink/75 via-ink/15 to-transparent pointer-events-none" />

            <!-- Minimal Slideshow Controls (Top-Right Dots) -->
            <div
              class="absolute top-4 right-4 z-20 flex items-center gap-1.5 rounded-full bg-ink/45 backdrop-blur-md border border-white/15 px-2.5 py-1.5"
              role="tablist"
              aria-label="Select library photo"
            >
              <button
                v-for="(slide, index) in heroSlides"
                :key="slide.caption"
                type="button"
                role="tab"
                :aria-selected="index === currentSlideIndex"
                :aria-label="`Show slide ${index + 1}: ${slide.caption}`"
                class="h-1.5 rounded-full transition-all duration-500 cursor-pointer"
                :class="index === currentSlideIndex ? 'w-6 bg-lime' : 'w-1.5 bg-white/55 hover:bg-white/85'"
                @click="goToSlide(index)"
              />
            </div>

            <div class="absolute bottom-5 left-5 right-5 z-20 flex flex-wrap items-end justify-between gap-3 text-white">
              <div>
                <div class="text-xs text-white/80 font-medium transition-opacity duration-500">
                  {{ activeSlide.caption }}
                </div>
                <div class="font-display text-lg sm:text-xl font-semibold mt-0.5">
                  {{ settingsStore.libraryInfo?.address || 'Main Academic Library Building' }}
                </div>
              </div>
              <RouterLink
                to="/policies"
                class="rounded-full bg-white/18 hover:bg-white/28 backdrop-blur-md border border-white/25 px-4 py-1.5 text-xs font-semibold text-white transition-colors whitespace-nowrap shrink-0"
              >
                <WavyText text="Hours & Rules →" />
              </RouterLink>
            </div>
          </div>

          <!-- Right Deep Forest-Teal Telemetry Bento Card (#122020) -->
          <div class="lg:col-span-5 rounded-3xl bg-forest text-white p-6 sm:p-7 flex flex-col justify-between border border-white/10 shadow-sm">
            <div>
              <div class="flex items-center justify-between gap-2">
                <span class="text-xs font-semibold uppercase tracking-wider text-[#b7bcbc]">Live Collection</span>
                <!-- Signature Overtake Lime Dot-Matrix Accent -->
                <div class="grid grid-cols-5 gap-1" aria-hidden="true">
                  <span
                    v-for="i in 10"
                    :key="i"
                    class="w-1.5 h-1.5 rounded-full"
                    :class="i % 3 === 0 ? 'bg-white/25' : 'bg-lime'"
                  />
                </div>
              </div>

              <div class="mt-4">
                <div class="font-display text-5xl sm:text-6xl font-semibold tracking-tight text-lime leading-none">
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
                <div class="font-display text-3xl sm:text-4xl font-semibold text-lilac leading-none">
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
                <span class="w-2.5 h-6 rounded-sm bg-lilac/70" />
                <span class="w-2.5 h-11 rounded-sm bg-lilac" />
                <span class="w-2.5 h-9 rounded-sm bg-lime" />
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
            <span class="w-1.5 h-1.5 rounded-full bg-ink" />
            <span>Curated Shelves</span>
            <span class="w-1.5 h-1.5 rounded-full bg-ink" />
          </div>
          <h2 class="font-display text-3xl sm:text-4xl font-medium text-ink">Browse by Subject Category</h2>
        </div>
        <RouterLink to="/catalog" class="btn-overtake-outline px-4 py-2 text-xs self-start sm:self-auto">
          <WavyText text="View All Titles →" />
        </RouterLink>
      </div>

      <div v-if="loading && !categories.length" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4" aria-hidden="true">
        <div
          v-for="n in 6"
          :key="`cat-sk-${n}`"
          class="rounded-[22px] border border-black/6 bg-surface p-6 min-h-37.5 flex flex-col justify-between"
        >
          <div class="flex items-center justify-between">
            <div class="h-6 w-20 rounded-full skeleton-shimmer" />
            <div class="h-8 w-8 rounded-full skeleton-shimmer" />
          </div>
          <div class="space-y-2 mt-4">
            <div class="h-5 w-2/3 rounded-full skeleton-shimmer" />
            <div class="h-3 w-full rounded-full skeleton-shimmer" />
          </div>
        </div>
      </div>

      <div v-else-if="categories.length" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
        <RouterLink
          v-for="cat in categories"
          :key="cat.id"
          :to="{ path: '/catalog', query: { category_id: String(cat.id) } }"
          class="group rounded-[22px] bg-surface hover:bg-ink border border-black/6 p-6 transition-all duration-300 flex flex-col justify-between min-h-37.5"
        >
          <div class="flex items-start justify-between gap-3">
            <span class="rounded-full bg-white group-hover:bg-lime text-ink px-3 py-1 text-[11px] font-bold transition-colors whitespace-nowrap shrink-0">
              {{ cat.active_books_count ?? cat.books_count ?? 0 }} titles
            </span>
            <span class="w-8 h-8 rounded-full bg-white/80 group-hover:bg-white/15 text-ink group-hover:text-lime inline-flex items-center justify-center text-xs font-bold transition-colors shrink-0">
              &#8599;
            </span>
          </div>
          <div class="mt-4">
            <h3 class="font-display text-lg font-semibold text-ink group-hover:text-white transition-colors">
              {{ cat.name }}
            </h3>
            <p class="text-xs text-ink-muted group-hover:text-[#b7bcbc] mt-1.5 line-clamp-2 transition-colors">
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
            <span class="w-1.5 h-1.5 rounded-full bg-ink" />
            <span>New Arrivals</span>
            <span class="w-1.5 h-1.5 rounded-full bg-ink" />
          </div>
          <h2 class="font-display text-3xl sm:text-4xl font-medium text-ink">Recent Additions to the Collection</h2>
        </div>
        <RouterLink to="/catalog?sort_by=created_at&sort_dir=desc" class="btn-overtake-dark pl-5 pr-2 py-2 text-xs self-start sm:self-auto">
          <WavyText text="Explore Catalog" />
          <span class="wavy-arrow w-6 h-6 rounded-full bg-white text-ink inline-flex items-center justify-center text-[11px] font-bold" aria-hidden="true">&#8599;</span>
        </RouterLink>
      </div>

      <div v-if="loading" class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-5" aria-hidden="true">
        <div
          v-for="n in 6"
          :key="`book-sk-${n}`"
          class="flex gap-4 rounded-3xl border border-black/8 bg-white p-4"
        >
          <div class="w-22 h-30 rounded-2xl shrink-0 skeleton-shimmer" />
          <div class="flex-1 flex flex-col justify-between py-1">
            <div class="space-y-2">
              <div class="h-4 w-20 rounded-full skeleton-shimmer" />
              <div class="h-4 w-5/6 rounded-full skeleton-shimmer" />
              <div class="h-3 w-2/3 rounded-full skeleton-shimmer" />
            </div>
            <div class="h-5 w-28 rounded-full skeleton-shimmer" />
          </div>
        </div>
      </div>
      <div v-else-if="!newArrivals.length" class="rounded-3xl bg-surface border border-black/6">
        <EmptyState
          title="No catalog titles available yet"
          description="Check back soon as librarians publish new books to the public collection."
        />
      </div>
      <div v-else class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-5">
        <RouterLink
          v-for="book in newArrivals"
          :key="book.id"
          :to="`/catalog/${book.id}`"
          class="group flex gap-4 rounded-3xl border border-black/8 bg-white hover:border-ink p-4 shadow-[0_2px_10px_rgba(11,11,12,0.03)] hover:shadow-[0_12px_30px_rgba(11,11,12,0.08)] transition-all duration-300"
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
              <h3 class="font-display text-sm font-semibold text-ink line-clamp-2 mt-2 leading-snug">
                {{ book.title }}
              </h3>
              <p class="text-xs text-ink-muted mt-1 truncate">
                {{ (book.authors || []).map((a) => a.name).join(', ') || 'Unknown Author' }}
              </p>
            </div>
            <div class="mt-3 flex flex-wrap items-center justify-between gap-2 text-xs">
              <span
                class="rounded-full px-2.5 py-0.5 text-[11px] font-semibold whitespace-nowrap shrink-0"
                :class="(book.available_copies_count ?? 0) > 0 ? 'bg-lime/40 text-ink' : 'bg-lilac/50 text-ink'"
              >
                {{ book.available_copies_count ?? 0 }} / {{ book.total_copies_count ?? 0 }} available
              </span>
              <span class="text-ink-muted font-medium whitespace-nowrap shrink-0">{{ book.publication_year || '' }}</span>
            </div>
          </div>
        </RouterLink>
      </div>
    </section>

    <!-- Signature Dark Charcoal Editorial Policy Band (#0b0b0c, 30px radius) -->
    <section class="px-3 sm:px-4 lg:px-5 pb-6">
      <div class="w-full rounded-[30px] bg-ink bg-editorial-grid-dark text-white px-5 sm:px-12 py-10 sm:py-16">
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 items-center">
          <div class="lg:col-span-6 space-y-4">
            <div class="eyebrow-pill-dark">
              <span class="w-1.5 h-1.5 rounded-full bg-lime" />
              <span>Transparent Circulation Rules</span>
              <span class="w-1.5 h-1.5 rounded-full bg-lime" />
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
                v-else-if="settingsStore.allowPublicRegistration"
                to="/register"
                class="btn-overtake-lime px-5 py-2.5 text-xs"
              >
                <WavyText text="Apply for Membership →" />
              </RouterLink>
              <RouterLink
                to="/policies"
                class="rounded-full border border-white/20 hover:bg-white/10 px-5 py-2.5 text-xs font-semibold text-white transition-colors whitespace-nowrap shrink-0"
              >
                <WavyText text="Read Full Policies" />
              </RouterLink>
            </div>
          </div>

          <div class="lg:col-span-6 grid grid-cols-1 sm:grid-cols-2 gap-3.5">
            <div class="rounded-[22px] bg-charcoal border border-white/10 p-4 sm:p-5">
              <div class="text-[11px] font-semibold uppercase tracking-wider text-[#b7bcbc]">Max Active Loans</div>
              <div class="font-display text-3xl sm:text-4xl font-semibold text-lime mt-2">
                {{ settingsStore.policies?.max_active_loans ?? 3 }}
              </div>
              <div class="text-xs text-[#b7bcbc] mt-1">Concurrent titles per member</div>
            </div>
            <div class="rounded-[22px] bg-charcoal border border-white/10 p-4 sm:p-5">
              <div class="text-[11px] font-semibold uppercase tracking-wider text-[#b7bcbc]">Loan Period</div>
              <div class="font-display text-3xl sm:text-4xl font-semibold text-white mt-2">
                {{ settingsStore.policies?.loan_duration_days ?? 7 }}d
              </div>
              <div class="text-xs text-[#b7bcbc] mt-1">Up to {{ settingsStore.policies?.max_renewals ?? 1 }} renewal(s)</div>
            </div>
            <div class="rounded-[22px] bg-charcoal border border-white/10 p-4 sm:p-5">
              <div class="text-[11px] font-semibold uppercase tracking-wider text-[#b7bcbc]">Daily Fine Rate</div>
              <div class="font-display text-3xl sm:text-4xl font-semibold text-lilac mt-2">
                {{ formatCurrency(settingsStore.policies?.daily_fine_rate ?? 10) }}
              </div>
              <div class="text-xs text-[#b7bcbc] mt-1">Per overdue day</div>
            </div>
            <div class="rounded-[22px] bg-charcoal border border-white/10 p-4 sm:p-5">
              <div class="text-[11px] font-semibold uppercase tracking-wider text-[#b7bcbc]">Hold Window</div>
              <div class="font-display text-3xl sm:text-4xl font-semibold text-lime mt-2">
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
