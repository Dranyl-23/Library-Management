<script setup lang="ts">
import { onMounted, ref } from 'vue';
import { useRoute, useRouter } from 'vue-router';
import { libraryApi } from '@/services/api/library.api';
import { useAuthStore } from '@/stores/auth.store';
import { useToastStore } from '@/stores/toast.store';
import StatusBadge from '@/components/ui/StatusBadge.vue';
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
  <div class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8 py-8 space-y-6">
    <RouterLink to="/catalog" class="inline-flex items-center gap-1.5 text-xs font-semibold text-slate-600 hover:text-[#991B1B]">
      &larr; Back to Public Catalog
    </RouterLink>

    <div v-if="loading" class="rounded-xl bg-white border border-slate-200 p-12 text-center text-sm text-slate-400">
      Loading title details...
    </div>

    <div v-else-if="notFound || !book" class="rounded-xl bg-white border border-slate-200 p-12 text-center space-y-3">
      <h1 class="text-lg font-bold text-slate-900">Title Not Found</h1>
      <p class="text-xs text-slate-500">This book may have been archived or does not exist in our active public catalog.</p>
      <RouterLink to="/catalog" class="inline-block rounded-lg bg-[#111C33] text-white px-4 py-2 text-xs font-semibold">
        Browse Active Catalog
      </RouterLink>
    </div>

    <div v-else class="rounded-2xl bg-white border border-slate-200 shadow-xs overflow-hidden">
      <div class="p-6 sm:p-8 grid grid-cols-1 md:grid-cols-12 gap-8">
        <!-- Cover Panel -->
        <div class="md:col-span-4">
          <div class="aspect-[3/4] w-full max-w-[260px] mx-auto rounded-xl bg-[#111C33] overflow-hidden border border-slate-200 shadow-sm flex items-center justify-center">
            <img
              v-if="book.cover_image_url"
              :src="book.cover_image_url"
              :alt="book.title"
              class="w-full h-full object-cover"
            />
            <div v-else class="p-6 text-center text-slate-200 space-y-2">
              <div class="text-[10px] uppercase tracking-widest text-rose-300 font-bold">LibraCore</div>
              <div class="text-base font-extrabold leading-snug">{{ book.title }}</div>
            </div>
          </div>
        </div>

        <!-- Metadata & Availability Panel -->
        <div class="md:col-span-8 space-y-5">
          <div>
            <span class="inline-flex items-center rounded-md bg-rose-50 text-[#991B1B] px-2.5 py-0.5 text-xs font-semibold">
              {{ book.category?.name || 'General Collection' }}
            </span>
            <h1 class="text-2xl sm:text-3xl font-extrabold text-[#0F172A] mt-2 leading-tight">
              {{ book.title }}
            </h1>
            <p class="text-sm text-slate-600 font-medium mt-1.5">
              By {{ (book.authors || []).map((a) => a.name).join(', ') || 'Unknown Author' }}
            </p>
          </div>

          <p class="text-sm text-slate-700 leading-relaxed">
            {{ book.description || 'No synopsis provided for this catalog title.' }}
          </p>

          <!-- Bibliographic Metadata -->
          <dl class="grid grid-cols-2 sm:grid-cols-3 gap-4 rounded-xl bg-slate-50 border border-slate-200 p-4 text-xs">
            <div>
              <dt class="text-slate-400 uppercase text-[10px] font-bold">ISBN</dt>
              <dd class="font-mono font-semibold text-slate-800 mt-0.5">{{ book.isbn || '—' }}</dd>
            </div>
            <div>
              <dt class="text-slate-400 uppercase text-[10px] font-bold">Publisher</dt>
              <dd class="font-semibold text-slate-800 mt-0.5">{{ book.publisher?.name || '—' }}</dd>
            </div>
            <div>
              <dt class="text-slate-400 uppercase text-[10px] font-bold">Publication Year</dt>
              <dd class="font-semibold text-slate-800 mt-0.5">{{ book.publication_year || '—' }}</dd>
            </div>
            <div>
              <dt class="text-slate-400 uppercase text-[10px] font-bold">Edition</dt>
              <dd class="font-semibold text-slate-800 mt-0.5">{{ book.edition || 'Standard' }}</dd>
            </div>
            <div>
              <dt class="text-slate-400 uppercase text-[10px] font-bold">Language</dt>
              <dd class="font-semibold text-slate-800 mt-0.5">{{ book.language || 'English' }}</dd>
            </div>
            <div>
              <dt class="text-slate-400 uppercase text-[10px] font-bold">Availability</dt>
              <dd
                class="font-bold mt-0.5"
                :class="(book.available_copies_count ?? 0) > 0 ? 'text-emerald-700' : 'text-amber-700'"
              >
                {{ book.available_copies_count ?? 0 }} of {{ book.total_copies_count ?? 0 }} copies available
              </dd>
            </div>
          </dl>

          <!-- Physical Copy Status Summary (Privacy-Safe) -->
          <div v-if="book.copies && book.copies.length" class="space-y-2">
            <h2 class="text-xs font-bold uppercase tracking-wider text-slate-500">Shelf Copy Statuses</h2>
            <div class="flex flex-wrap gap-2">
              <div
                v-for="(copy, idx) in book.copies"
                :key="copy.id"
                class="inline-flex items-center gap-2 rounded-lg border border-slate-200 bg-white px-3 py-1.5 text-xs"
              >
                <span class="text-slate-500 font-medium">Copy {{ idx + 1 }}</span>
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
              class="rounded-xl bg-gradient-to-r from-[#991B1B] to-[#7F1D1D] hover:from-[#7F1D1D] hover:to-[#631515] px-5 py-2.5 text-sm font-semibold text-white shadow-sm disabled:opacity-50 cursor-pointer"
              @click="handleMemberReserve"
            >
              {{ reserving ? 'Placing Reservation...' : 'Reserve This Title' }}
            </button>
            <RouterLink
              v-else-if="authStore.isAuthenticated"
              :to="authStore.portalHomeRoute"
              class="rounded-xl bg-[#111C33] hover:bg-slate-800 px-5 py-2.5 text-sm font-semibold text-white"
            >
              Manage in Staff Portal
            </RouterLink>
            <template v-else>
              <button
                type="button"
                class="rounded-xl bg-gradient-to-r from-[#991B1B] to-[#7F1D1D] hover:from-[#7F1D1D] hover:to-[#631515] px-5 py-2.5 text-sm font-semibold text-white shadow-sm cursor-pointer"
                @click="goSignInToReserve"
              >
                Sign In to Reserve
              </button>
              <RouterLink
                to="/register"
                class="rounded-xl border border-slate-300 hover:bg-slate-50 px-4 py-2.5 text-sm font-semibold text-slate-700"
              >
                Apply for Membership
              </RouterLink>
            </template>
          </div>
        </div>
      </div>
    </div>
  </div>
</template>
