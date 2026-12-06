<script setup lang="ts">
import { onMounted, reactive, ref } from 'vue';
import { libraryApi } from '@/services/api/library.api';
import { useToastStore } from '@/stores/toast.store';
import { useFormatters } from '@/composables/useFormatters';
import StatusBadge from '@/components/ui/StatusBadge.vue';
import BaseModal from '@/components/ui/BaseModal.vue';
import PaginationBar from '@/components/shared/PaginationBar.vue';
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
        <h2 class="text-xl font-bold text-slate-900">Book Purchase Requests</h2>
        <p class="text-sm text-slate-500">
          Can't find a title in the catalog? Suggest a book for library acquisition and track librarian review status.
        </p>
      </div>
      <button
        type="button"
        class="rounded-lg bg-gradient-to-r from-[#991B1B] to-[#7F1D1D] hover:from-[#7F1D1D] hover:to-[#631515] text-white px-4 py-2 text-xs font-semibold cursor-pointer"
        @click="modalOpen = true"
      >
        + Suggest a Book
      </button>
    </div>

    <div class="bg-white rounded-xl border border-slate-200 overflow-hidden">
      <div class="overflow-x-auto">
        <table class="w-full text-left border-collapse text-sm">
          <thead>
            <tr class="border-b border-slate-200 bg-slate-50 text-xs font-semibold uppercase text-slate-500">
              <th class="px-4 py-3">Suggested Title</th>
              <th class="px-4 py-3">Submitted</th>
              <th class="px-4 py-3">Library Notes</th>
              <th class="px-4 py-3">Status</th>
            </tr>
          </thead>
          <tbody class="divide-y divide-slate-200">
            <tr v-if="loading">
              <td colspan="4" class="px-4 py-8 text-center text-slate-400">Loading your requests...</td>
            </tr>
            <tr v-else-if="!requests.length">
              <td colspan="4" class="px-4 py-8 text-center text-slate-500">You have not submitted any book purchase requests yet.</td>
            </tr>
            <tr v-for="req in requests" :key="req.id" class="hover:bg-slate-50">
              <td class="px-4 py-3">
                <div class="font-semibold text-slate-900">{{ req.title }}</div>
                <div class="text-xs text-slate-500">
                  {{ req.author || 'Unknown Author' }}
                  <span v-if="req.isbn"> &middot; ISBN: {{ req.isbn }}</span>
                </div>
              </td>
              <td class="px-4 py-3 text-xs text-slate-600">{{ formatDate(req.created_at) }}</td>
              <td class="px-4 py-3 text-xs text-slate-600">{{ req.review_notes || 'Pending librarian review' }}</td>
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
          <label class="block text-xs font-semibold text-slate-700 mb-1">Book Title *</label>
          <input v-model="form.title" type="text" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm" />
        </div>
        <div class="grid grid-cols-2 gap-3">
          <div>
            <label class="block text-xs font-semibold text-slate-700 mb-1">Author</label>
            <input v-model="form.author" type="text" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm" />
          </div>
          <div>
            <label class="block text-xs font-semibold text-slate-700 mb-1">ISBN</label>
            <input v-model="form.isbn" type="text" placeholder="Optional" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm" />
          </div>
          <div>
            <label class="block text-xs font-semibold text-slate-700 mb-1">Publisher</label>
            <input v-model="form.publisher" type="text" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm" />
          </div>
          <div>
            <label class="block text-xs font-semibold text-slate-700 mb-1">Publication Year</label>
            <input v-model="form.publication_year" type="number" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm" />
          </div>
        </div>
        <div>
          <label class="block text-xs font-semibold text-slate-700 mb-1">Why should the library acquire this book?</label>
          <textarea v-model="form.justification" rows="3" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm" />
        </div>
        <div class="flex justify-end gap-2 pt-2">
          <button type="button" class="rounded-lg border border-slate-300 px-4 py-2 text-xs font-semibold" @click="modalOpen = false">
            Cancel
          </button>
          <button type="submit" :disabled="saving" class="rounded-lg bg-[#991B1B] text-white px-4 py-2 text-xs font-semibold">
            {{ saving ? 'Submitting...' : 'Submit Suggestion' }}
          </button>
        </div>
      </form>
    </BaseModal>
  </div>
</template>
