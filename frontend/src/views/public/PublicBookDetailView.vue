<script setup lang="ts">
import { onMounted, ref, watch } from 'vue';
import { useRoute, useRouter } from 'vue-router';
import { libraryApi } from '@/services/api/library.api';
import { useAuthStore } from '@/stores/auth.store';
import { useSettingsStore } from '@/stores/settings.store';
import { useToastStore } from '@/stores/toast.store';
import StatusBadge from '@/components/ui/StatusBadge.vue';
import WavyText from '@/components/ui/WavyText.vue';
import BookCoverImage from '@/components/ui/BookCoverImage.vue';
import LoadingSpinner from '@/components/ui/LoadingSpinner.vue';
import type { PublicBook } from '@/types/library';

const route = useRoute();
const router = useRouter();
const authStore = useAuthStore();
const settingsStore = useSettingsStore();
const toastStore = useToastStore();

const loading = ref(true);
const reserving = ref(false);
const notFound = ref(false);
const loadError = ref('');
const book = ref<PublicBook | null>(null);

async function fetchBook() {
  loading.value = true;
  notFound.value = false;
  loadError.value = '';
  try {
    const res = await libraryApi.getPublicBook(String(route.params.id));
    book.value = res.data;
    if (typeof document !== 'undefined' && res.data?.title) {
      document.title = `${res.data.title} — Folio`;
    }
  } catch (err: any) {
    book.value = null;
    if (err?.status === 404) {
      notFound.value = true;
    } else {
      loadError.value = err?.message || 'Unable to load book details right now.';
    }
  } finally {
    loading.value = false;
  }
}

async function handleMemberReserve() {
  if (!book.value) return;
  reserving.value = true;
  try {
    await libraryApi.createReservation({ book_id: book.value.id });
    toastStore.success('Reservation placed! View your pickup status in My Reservations.');
    await fetchBook();
  } catch (err: any) {
    toastStore.error(err.message || 'Unable to reserve this title.');
  } finally {
    reserving.value = false;
  }
}

function goSignInToReserve() {
  router.push({ path: '/login', query: { redirect: route.fullPath } });
}

watch(
  () => route.params.id,
  (nextId, prevId) => {
    if (nextId && nextId !== prevId) {
      fetchBook();
    }
  }
);

onMounted(fetchBook);
</script>

<template>
  <div class="w-full px-3 sm:px-5 lg:px-6 py-8 space-y-6">
    <RouterLink to="/catalog" class="btn-overtake-outline px-4 py-2 text-xs">
      &larr; Back to Public Catalog
    </RouterLink>

    <div v-if="loading" class="rounded-[30px] bg-surface border border-black/[0.07] p-4 sm:p-8 lg:p-10" aria-hidden="true">
      <div class="grid grid-cols-1 md:grid-cols-12 gap-8 items-start">
        <div class="md:col-span-4">
          <div class="aspect-3/4 w-full max-w-67.5 mx-auto rounded-3xl skeleton-shimmer" />
        </div>
        <div class="md:col-span-8 space-y-5">
          <div class="h-6 w-36 rounded-full skeleton-shimmer" />
          <div class="h-9 w-3/4 rounded-2xl skeleton-shimmer" />
          <div class="h-4 w-1/3 rounded-full skeleton-shimmer" />
          <div class="space-y-2 pt-2">
            <div class="h-3.5 w-full rounded-full skeleton-shimmer" />
            <div class="h-3.5 w-5/6 rounded-full skeleton-shimmer" />
          </div>
          <div class="grid grid-cols-2 sm:grid-cols-3 gap-4 rounded-[22px] bg-white border border-black/6 p-5">
            <div v-for="i in 6" :key="i" class="space-y-2">
              <div class="h-2.5 w-16 rounded-full skeleton-shimmer" />
              <div class="h-4 w-24 rounded-full skeleton-shimmer" />
            </div>
          </div>
        </div>
      </div>
    </div>

    <div v-else-if="loadError" class="rounded-[30px] bg-surface border border-rose-200 p-6 sm:p-14 text-center space-y-4">
      <h1 class="font-display text-2xl font-semibold text-ink">Unable to Load Book Details</h1>
      <p class="text-xs text-ink-muted">{{ loadError }}</p>
      <div class="flex flex-wrap items-center justify-center gap-3">
        <button type="button" class="btn-overtake-dark px-5 py-2.5 text-xs" @click="fetchBook">
          Try Again
        </button>
        <RouterLink to="/catalog" class="btn-overtake-outline px-5 py-2.5 text-xs">
          Back to Catalog
        </RouterLink>
      </div>
    </div>

    <div v-else-if="notFound || !book" class="rounded-[30px] bg-surface border border-black/6 p-6 sm:p-14 text-center space-y-4">
      <h1 class="font-display text-2xl font-semibold text-ink">Title Not Found</h1>
      <p class="text-xs text-ink-muted">This book may have been archived or does not exist in our active public catalog.</p>
      <RouterLink to="/catalog" class="btn-overtake-dark px-5 py-2.5 text-xs">
        Browse Active Catalog
      </RouterLink>
    </div>

    <div v-else class="rounded-[30px] bg-surface border border-black/[0.07] p-4 sm:p-8 lg:p-10">
      <div class="grid grid-cols-1 md:grid-cols-12 gap-8 items-start">
        <!-- Cover Panel -->
        <div class="md:col-span-4">
          <div class="aspect-3/4 w-full max-w-67.5 mx-auto rounded-3xl bg-forest overflow-hidden border border-black/10 shadow-[0_20px_50px_rgba(11,11,12,0.16)]">
            <BookCoverImage
              :src="book.cover_image_url"
              :alt="book.title"
              :title="book.title"
              :subtitle="(book.authors || []).map((a) => a.name).join(', ')"
              eager
            />
          </div>
        </div>

        <!-- Metadata & Availability Panel -->
        <div class="md:col-span-8 space-y-6">
          <div>
            <span class="eyebrow-pill">
              <span class="w-1.5 h-1.5 rounded-full bg-ink" />
              <span>{{ book.category?.name || 'General Collection' }}</span>
            </span>
            <h1 class="font-display text-3xl sm:text-4xl font-semibold text-ink mt-3 leading-tight">
              {{ book.title }}
            </h1>
            <p class="text-sm text-ink-muted font-medium mt-2">
              By {{ (book.authors || []).map((a) => a.name).join(', ') || 'Unknown Author' }}
            </p>
          </div>

          <p class="text-sm text-ink/80 leading-relaxed">
            {{ book.description || 'No synopsis provided for this catalog title.' }}
          </p>

          <!-- Bibliographic Metadata -->
          <dl class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-3.5 rounded-[22px] bg-white border border-black/[0.07] p-4 sm:p-5 text-xs">
            <div class="min-w-0">
              <dt class="text-ink-muted uppercase text-[10px] font-bold tracking-wider">ISBN</dt>
              <dd class="font-mono font-semibold text-ink mt-1 break-all">{{ book.isbn || '—' }}</dd>
            </div>
            <div class="min-w-0">
              <dt class="text-ink-muted uppercase text-[10px] font-bold tracking-wider">Publisher</dt>
              <dd class="font-semibold text-ink mt-1">{{ book.publisher?.name || '—' }}</dd>
            </div>
            <div class="min-w-0">
              <dt class="text-ink-muted uppercase text-[10px] font-bold tracking-wider">Year</dt>
              <dd class="font-semibold text-ink mt-1">{{ book.publication_year || '—' }}</dd>
            </div>
            <div class="min-w-0">
              <dt class="text-ink-muted uppercase text-[10px] font-bold tracking-wider">Edition</dt>
              <dd class="font-semibold text-ink mt-1">{{ book.edition || 'Standard' }}</dd>
            </div>
            <div class="min-w-0">
              <dt class="text-ink-muted uppercase text-[10px] font-bold tracking-wider">Language</dt>
              <dd class="font-semibold text-ink mt-1">{{ book.language || 'English' }}</dd>
            </div>
            <div class="min-w-0">
              <dt class="text-ink-muted uppercase text-[10px] font-bold tracking-wider">Shelf Status</dt>
              <dd class="mt-1">
                <span
                  class="inline-flex items-center rounded-full px-2.5 py-0.5 text-[11px] font-bold whitespace-nowrap"
                  :class="(book.available_copies_count ?? 0) > 0 ? 'bg-lime/50 text-ink' : 'bg-lilac/50 text-ink'"
                >
                  {{ book.available_copies_count ?? 0 }} / {{ book.total_copies_count ?? 0 }} available
                </span>
              </dd>
            </div>
          </dl>

          <!-- Physical Copy Status Summary (Privacy-Safe) -->
          <div v-if="book.copies && book.copies.length" class="space-y-2.5">
            <h2 class="text-xs font-bold uppercase tracking-wider text-ink-muted">Physical Copy Statuses</h2>
            <div class="flex flex-wrap gap-2">
              <div
                v-for="(copy, idx) in book.copies"
                :key="copy.id"
                class="inline-flex items-center gap-2 rounded-full border border-black/10 bg-white px-3.5 py-1.5 text-xs"
              >
                <span class="text-ink-muted font-semibold whitespace-nowrap">Copy {{ idx + 1 }}</span>
                <StatusBadge :status="copy.status" />
              </div>
            </div>
          </div>

          <!-- Action CTA -->
          <div class="pt-2 flex flex-wrap items-center gap-3">
            <button
              v-if="authStore.isAuthenticated && authStore.isMember && authStore.hasPermission('reservations.self')"
              type="button"
              :disabled="reserving"
              class="btn-overtake-dark pl-6 pr-2.5 py-2.5 text-sm"
              @click="handleMemberReserve"
            >
              <LoadingSpinner v-if="reserving" size-class="w-4 h-4 text-lime" />
              <WavyText :text="reserving ? 'Placing Reservation...' : 'Reserve This Title'" />
              <span class="wavy-arrow w-7 h-7 rounded-full bg-lime text-ink inline-flex items-center justify-center text-xs font-bold" aria-hidden="true">&#8599;</span>
            </button>
            <RouterLink
              v-else-if="authStore.isAuthenticated"
              :to="authStore.portalHomeRoute"
              class="btn-overtake-dark px-6 py-3 text-sm"
            >
              <WavyText :text="authStore.isStaff ? 'Manage in Staff Portal' : 'Open My Portal'" />
            </RouterLink>
            <template v-else>
              <button
                type="button"
                class="btn-overtake-dark pl-6 pr-2.5 py-2.5 text-sm"
                @click="goSignInToReserve"
              >
                <WavyText text="Sign In to Reserve" />
                <span class="wavy-arrow w-7 h-7 rounded-full bg-lime text-ink inline-flex items-center justify-center text-xs font-bold" aria-hidden="true">&#8599;</span>
              </button>
              <RouterLink
                v-if="settingsStore.allowPublicRegistration"
                to="/register"
                class="btn-overtake-outline px-5 py-3 text-sm"
              >
                <WavyText text="Apply for Membership" />
              </RouterLink>
            </template>
          </div>
        </div>
      </div>
    </div>
  </div>
</template>
