<script setup lang="ts">
import { onMounted, reactive, ref } from 'vue';
import { libraryApi } from '@/services/api/library.api';
import { useToastStore } from '@/stores/toast.store';
import { useFormatters } from '@/composables/useFormatters';
import StatusBadge from '@/components/ui/StatusBadge.vue';
import BaseModal from '@/components/ui/BaseModal.vue';
import PaginationBar from '@/components/shared/PaginationBar.vue';
import WavyText from '@/components/ui/WavyText.vue';
import type { PaginationMeta, PurchaseRequest } from '@/types/library';

const toastStore = useToastStore();
const { formatDate } = useFormatters();

const requests = ref<PurchaseRequest[]>([]);
const meta = ref<PaginationMeta | null>(null);
const loading = ref(true);
const modalOpen = ref(false);
const saving = ref(false);

const form = reactive({
  title: '',
  author: '',
  isbn: '',
  publisher: '',
  publication_year: '',
  justification: '',
});

async function loadRequests(page = 1) {
  loading.value = true;
  try {
    const res = await libraryApi.getPurchaseRequests({ page });
    requests.value = res.data || [];
    meta.value = res.meta || null;
  } catch (err: any) {
    toastStore.error(err.message);
  } finally {
    loading.value = false;
  }
}

async function submitRequest() {
  saving.value = true;
  try {
    await libraryApi.createPurchaseRequest({
      title: form.title,
      author: form.author || null,
      isbn: form.isbn || null,
      publisher: form.publisher || null,
      publication_year: form.publication_year ? Number(form.publication_year) : null,
      justification: form.justification || null,
    });
    toastStore.success('Book acquisition request submitted! Librarians will review your suggestion.');
    modalOpen.value = false;
    form.title = '';
    form.author = '';
    form.isbn = '';
    form.publisher = '';
    form.publication_year = '';
    form.justification = '';
    await loadRequests(1);
  } catch (err: any) {
    toastStore.error(err.message);
  } finally {
    saving.value = false;
  }
}

onMounted(() => loadRequests(1));
</script>

<template>
  <div class="space-y-5">
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
      <div>
        <h2 class="font-display text-2xl font-semibold text-[#0b0b0c]">Book Purchase Requests</h2>
        <p class="text-sm text-[#6a6e6e]">
          Can't find a title in the catalog? Suggest a book for library acquisition and track librarian review status.
        </p>
      </div>
      <button
        type="button"
        class="btn-overtake-dark px-5 py-2.5 text-xs self-start sm:self-auto"
        @click="modalOpen = true"
      >
        <WavyText text="+ Suggest a Book" />
      </button>
    </div>

    <div class="card-editorial overflow-hidden">
      <div class="overflow-x-auto">
        <table class="w-full text-left border-collapse text-sm">
          <thead>
            <tr class="border-b border-black/[0.07] bg-[#fafafa] text-[11px] font-semibold uppercase tracking-wider text-[#6a6e6e]">
              <th class="px-4 py-3.5">Suggested Title</th>
              <th class="px-4 py-3.5">Submitted</th>
              <th class="px-4 py-3.5">Library Notes</th>
              <th class="px-4 py-3.5">Status</th>
            </tr>
          </thead>
          <tbody class="divide-y divide-black/[0.06]">
            <tr v-if="loading">
              <td colspan="4" class="px-4 py-8 text-center text-[#6a6e6e]">Loading your requests...</td>
            </tr>
            <tr v-else-if="!requests.length">
              <td colspan="4" class="px-4 py-8 text-center text-[#6a6e6e]">You have not submitted any book purchase requests yet.</td>
            </tr>
            <tr v-for="req in requests" :key="req.id" class="hover:bg-[#f5f5f5]/60 transition-colors">
              <td class="px-4 py-3">
                <div class="font-semibold text-[#0b0b0c]">{{ req.title }}</div>
                <div class="text-xs text-[#6a6e6e]">
                  {{ req.author || 'Unknown Author' }}
                  <span v-if="req.isbn"> &middot; ISBN: {{ req.isbn }}</span>
                </div>
              </td>
              <td class="px-4 py-3 text-xs text-[#6a6e6e]">{{ formatDate(req.created_at) }}</td>
              <td class="px-4 py-3 text-xs text-[#6a6e6e]">{{ req.review_notes || 'Pending librarian review' }}</td>
              <td class="px-4 py-3"><StatusBadge :status="req.status" /></td>
            </tr>
          </tbody>
        </table>
      </div>
      <PaginationBar :meta="meta" @change="loadRequests" />
    </div>

    <BaseModal :open="modalOpen" title="Suggest a Book for Library Purchase" @close="modalOpen = false">
      <form class="space-y-3" @submit.prevent="submitRequest">
        <div>
          <label class="block text-xs font-semibold text-[#0b0b0c] mb-1">Book Title *</label>
          <input v-model="form.title" type="text" required class="w-full rounded-xl border border-black/14 px-3.5 py-2 text-sm" />
        </div>
        <div class="grid grid-cols-2 gap-3">
          <div>
            <label class="block text-xs font-semibold text-[#0b0b0c] mb-1">Author</label>
            <input v-model="form.author" type="text" class="w-full rounded-xl border border-black/14 px-3.5 py-2 text-sm" />
          </div>
          <div>
            <label class="block text-xs font-semibold text-[#0b0b0c] mb-1">ISBN</label>
            <input v-model="form.isbn" type="text" placeholder="Optional" class="w-full rounded-xl border border-black/14 px-3.5 py-2 text-sm" />
          </div>
          <div>
            <label class="block text-xs font-semibold text-[#0b0b0c] mb-1">Publisher</label>
            <input v-model="form.publisher" type="text" class="w-full rounded-xl border border-black/14 px-3.5 py-2 text-sm" />
          </div>
          <div>
            <label class="block text-xs font-semibold text-[#0b0b0c] mb-1">Publication Year</label>
            <input v-model="form.publication_year" type="number" class="w-full rounded-xl border border-black/14 px-3.5 py-2 text-sm" />
          </div>
        </div>
        <div>
          <label class="block text-xs font-semibold text-[#0b0b0c] mb-1">Why should the library acquire this book?</label>
          <textarea v-model="form.justification" rows="3" class="w-full rounded-xl border border-black/14 px-3.5 py-2 text-sm" />
        </div>
        <div class="flex justify-end gap-2 pt-2">
          <button type="button" class="btn-overtake-outline px-4 py-2 text-xs" @click="modalOpen = false">
            Cancel
          </button>
          <button type="submit" :disabled="saving" class="btn-overtake-dark px-5 py-2 text-xs">
            {{ saving ? 'Submitting...' : 'Submit Suggestion' }}
          </button>
        </div>
      </form>
    </BaseModal>
  </div>
</template>
