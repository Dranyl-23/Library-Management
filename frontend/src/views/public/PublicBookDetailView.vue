<script setup lang="ts">
import { onMounted, ref } from 'vue';
import { useRoute, useRouter } from 'vue-router';
import { libraryApi } from '@/services/api/library.api';
import { useAuthStore } from '@/stores/auth.store';
import { useToastStore } from '@/stores/toast.store';
import StatusBadge from '@/components/ui/StatusBadge.vue';
import WavyText from '@/components/ui/WavyText.vue';
import type { PublicBook } from '@/types/library';

const route = useRoute();
const router = useRouter();
const authStore = useAuthStore();
const toastStore = useToastStore();

const loading = ref(true);
const reserving = ref(false);
const notFound = ref(false);
const book = ref<PublicBook | null>(null);

async function fetchBook() {
  loading.value = true;
  notFound.value = false;
  try {
    const res = await libraryApi.getPublicBook(String(route.params.id));
    book.value = res.data;
  } catch {
    notFound.value = true;
    book.value = null;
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
  router.push({ path: '/login', query: { redirect: '/member/books' } });
}

onMounted(fetchBook);
</script>

<template>
  <div class="w-full px-3 sm:px-5 lg:px-6 py-8 space-y-6">
    <RouterLink to="/catalog" class="btn-overtake-outline px-4 py-2 text-xs">
      &larr; Back to Public Catalog
    </RouterLink>

    <div v-if="loading" class="rounded-[30px] bg-[#f5f5f5] p-14 text-center text-sm text-[#6a6e6e]">
      Loading title details...
    </div>

    <div v-else-if="notFound || !book" class="rounded-[30px] bg-[#f5f5f5] border border-black/[0.06] p-14 text-center space-y-4">
      <h1 class="font-display text-2xl font-semibold text-[#0b0b0c]">Title Not Found</h1>
      <p class="text-xs text-[#6a6e6e]">This book may have been archived or does not exist in our active public catalog.</p>
      <RouterLink to="/catalog" class="btn-overtake-dark px-5 py-2.5 text-xs">
        Browse Active Catalog
      </RouterLink>
    </div>

    <div v-else class="rounded-[30px] bg-[#f5f5f5] border border-black/[0.07] p-6 sm:p-10">
      <div class="grid grid-cols-1 md:grid-cols-12 gap-8 items-start">
        <!-- Cover Panel -->
        <div class="md:col-span-4">
          <div class="aspect-[3/4] w-full max-w-[270px] mx-auto rounded-[24px] bg-[#122020] overflow-hidden border border-black/10 shadow-[0_20px_50px_rgba(11,11,12,0.16)] flex items-center justify-center">
            <img
              v-if="book.cover_image_url"
              :src="book.cover_image_url"
              :alt="book.title"
              class="w-full h-full object-cover"
            />
            <div v-else class="p-6 text-center space-y-3">
              <span class="inline-block rounded-full bg-[#9efc65] text-[#0b0b0c] px-3 py-0.5 text-[10px] font-bold uppercase tracking-widest">
                LibraCore
              </span>
              <div class="font-display text-lg font-semibold text-white leading-snug">{{ book.title }}</div>
            </div>
          </div>
        </div>

        <!-- Metadata & Availability Panel -->
        <div class="md:col-span-8 space-y-6">
          <div>
            <span class="eyebrow-pill">
              <span class="w-1.5 h-1.5 rounded-full bg-[#0b0b0c]" />
              <span>{{ book.category?.name || 'General Collection' }}</span>
            </span>
            <h1 class="font-display text-3xl sm:text-4xl font-semibold text-[#0b0b0c] mt-3 leading-tight">
              {{ book.title }}
            </h1>
            <p class="text-sm text-[#6a6e6e] font-medium mt-2">
              By {{ (book.authors || []).map((a) => a.name).join(', ') || 'Unknown Author' }}
            </p>
          </div>

          <p class="text-sm text-[#0b0b0c]/80 leading-relaxed">
            {{ book.description || 'No synopsis provided for this catalog title.' }}
          </p>

          <!-- Bibliographic Metadata -->
          <dl class="grid grid-cols-2 sm:grid-cols-3 gap-3.5 rounded-[22px] bg-white border border-black/[0.07] p-5 text-xs">
            <div>
              <dt class="text-[#6a6e6e] uppercase text-[10px] font-bold tracking-wider">ISBN</dt>
              <dd class="font-mono font-semibold text-[#0b0b0c] mt-1">{{ book.isbn || '—' }}</dd>
            </div>
            <div>
              <dt class="text-[#6a6e6e] uppercase text-[10px] font-bold tracking-wider">Publisher</dt>
              <dd class="font-semibold text-[#0b0b0c] mt-1">{{ book.publisher?.name || '—' }}</dd>
            </div>
            <div>
              <dt class="text-[#6a6e6e] uppercase text-[10px] font-bold tracking-wider">Year</dt>
              <dd class="font-semibold text-[#0b0b0c] mt-1">{{ book.publication_year || '—' }}</dd>
            </div>
            <div>
              <dt class="text-[#6a6e6e] uppercase text-[10px] font-bold tracking-wider">Edition</dt>
              <dd class="font-semibold text-[#0b0b0c] mt-1">{{ book.edition || 'Standard' }}</dd>
            </div>
            <div>
              <dt class="text-[#6a6e6e] uppercase text-[10px] font-bold tracking-wider">Language</dt>
              <dd class="font-semibold text-[#0b0b0c] mt-1">{{ book.language || 'English' }}</dd>
            </div>
            <div>
              <dt class="text-[#6a6e6e] uppercase text-[10px] font-bold tracking-wider">Shelf Status</dt>
              <dd class="mt-1">
                <span
                  class="inline-flex items-center rounded-full px-2.5 py-0.5 text-[11px] font-bold"
                  :class="(book.available_copies_count ?? 0) > 0 ? 'bg-[#9efc65]/50 text-[#0b0b0c]' : 'bg-[#ffbcfc]/50 text-[#0b0b0c]'"
                >
                  {{ book.available_copies_count ?? 0 }} / {{ book.total_copies_count ?? 0 }} available
                </span>
              </dd>
            </div>
          </dl>

          <!-- Physical Copy Status Summary (Privacy-Safe) -->
          <div v-if="book.copies && book.copies.length" class="space-y-2.5">
            <h2 class="text-xs font-bold uppercase tracking-wider text-[#6a6e6e]">Physical Copy Statuses</h2>
            <div class="flex flex-wrap gap-2">
              <div
                v-for="(copy, idx) in book.copies"
                :key="copy.id"
                class="inline-flex items-center gap-2 rounded-full border border-black/10 bg-white px-3.5 py-1.5 text-xs"
              >
                <span class="text-[#6a6e6e] font-semibold">Copy {{ idx + 1 }}</span>
                <StatusBadge :status="copy.status" />
              </div>
            </div>
          </div>

          <!-- Action CTA -->
          <div class="pt-2 flex flex-wrap items-center gap-3">
            <button
              v-if="authStore.isAuthenticated && authStore.isMember"
              type="button"
              :disabled="reserving"
              class="btn-overtake-dark pl-6 pr-2.5 py-2.5 text-sm"
              @click="handleMemberReserve"
            >
              <WavyText :text="reserving ? 'Placing Reservation...' : 'Reserve This Title'" />
              <span class="wavy-arrow w-7 h-7 rounded-full bg-[#9efc65] text-[#0b0b0c] inline-flex items-center justify-center text-xs font-bold" aria-hidden="true">&#8599;</span>
            </button>
            <RouterLink
              v-else-if="authStore.isAuthenticated"
              :to="authStore.portalHomeRoute"
              class="btn-overtake-dark px-6 py-3 text-sm"
            >
              <WavyText text="Manage in Staff Portal" />
            </RouterLink>
            <template v-else>
              <button
                type="button"
                class="btn-overtake-dark pl-6 pr-2.5 py-2.5 text-sm"
                @click="goSignInToReserve"
              >
                <WavyText text="Sign In to Reserve" />
                <span class="wavy-arrow w-7 h-7 rounded-full bg-[#9efc65] text-[#0b0b0c] inline-flex items-center justify-center text-xs font-bold" aria-hidden="true">&#8599;</span>
              </button>
              <RouterLink to="/register" class="btn-overtake-outline px-5 py-3 text-sm">
                <WavyText text="Apply for Membership" />
              </RouterLink>
            </template>
          </div>
        </div>
      </div>
    </div>
  </div>
</template>
