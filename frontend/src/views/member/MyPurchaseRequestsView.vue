<script setup lang="ts">
import { onMounted, reactive, ref } from 'vue';
import { libraryApi } from '@/services/api/library.api';
import { useToastStore } from '@/stores/toast.store';
import { useFormatters } from '@/composables/useFormatters';
import StatusBadge from '@/components/ui/StatusBadge.vue';
import BaseModal from '@/components/ui/BaseModal.vue';
import PaginationBar from '@/components/shared/PaginationBar.vue';
import WavyText from '@/components/ui/WavyText.vue';
import TableSkeletonRows from '@/components/ui/TableSkeletonRows.vue';
import LoadingSpinner from '@/components/ui/LoadingSpinner.vue';
import EmptyState from '@/components/ui/EmptyState.vue';
import type { PaginationMeta, PurchaseRequest } from '@/types/library';

const toastStore = useToastStore();
const { formatDate } = useFormatters();

const requests = ref<PurchaseRequest[]>([]);
const meta = ref<PaginationMeta | null>(null);
const loading = ref(true);
const loadError = ref('');
const currentPage = ref(1);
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
  currentPage.value = page;
  loading.value = true;
  loadError.value = '';
  try {
    const res = await libraryApi.getPurchaseRequests({ page });
    requests.value = res.data || [];
    meta.value = res.meta || null;
  } catch (err: any) {
    loadError.value = err?.message || 'Unable to load purchase requests.';
    toastStore.error(loadError.value);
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
        <h2 class="font-display text-2xl font-semibold text-ink">Book Purchase Requests</h2>
        <p class="text-sm text-ink-muted">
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
        <table class="w-full min-w-150 text-left border-collapse text-sm">
          <thead>
            <tr class="border-b border-black/[0.07] bg-[#fafafa] text-[11px] font-semibold uppercase tracking-wider text-ink-muted">
              <th class="px-4 py-3.5 whitespace-nowrap">Suggested Title</th>
              <th class="px-4 py-3.5 whitespace-nowrap">Submitted</th>
              <th class="px-4 py-3.5 whitespace-nowrap">Library Notes</th>
              <th class="px-4 py-3.5 whitespace-nowrap">Status</th>
            </tr>
          </thead>
          <tbody class="divide-y divide-black/6">
            <TableSkeletonRows v-if="loading" :columns="4" :rows="4" />
            <tr v-else-if="loadError">
              <td colspan="4">
                <EmptyState
                  variant="error"
                  title="Unable to load purchase requests"
                  :description="loadError"
                  action-label="Retry"
                  @action="loadRequests(currentPage)"
                />
              </td>
            </tr>
            <tr v-else-if="!requests.length">
              <td colspan="4">
                <EmptyState
                  title="No purchase requests yet"
                  description="Can't find a title you need? Suggest a book for library acquisition."
                  action-label="+ Suggest a Book"
                  @action="modalOpen = true"
                />
              </td>
            </tr>
            <template v-else>
              <tr v-for="req in requests" :key="req.id" class="hover:bg-surface/60 transition-colors">
                <td class="px-4 py-3">
                  <div class="font-semibold text-ink">{{ req.title }}</div>
                  <div class="text-xs text-ink-muted">
                    {{ req.author || 'Unknown Author' }}
                    <span v-if="req.isbn"> &middot; ISBN: {{ req.isbn }}</span>
                  </div>
                </td>
                <td class="px-4 py-3 text-xs text-ink-muted whitespace-nowrap">{{ formatDate(req.created_at) }}</td>
                <td class="px-4 py-3 text-xs text-ink-muted">{{ req.review_notes || 'Pending librarian review' }}</td>
                <td class="px-4 py-3"><StatusBadge :status="req.status" /></td>
              </tr>
            </template>
          </tbody>
        </table>
      </div>
      <PaginationBar :meta="meta" @change="loadRequests" />
    </div>

    <BaseModal :open="modalOpen" title="Suggest a Book for Library Purchase" @close="modalOpen = false">
      <form class="space-y-3" @submit.prevent="submitRequest">
        <div>
          <label for="pr-title" class="block text-xs font-semibold text-ink mb-1">Book Title *</label>
          <input id="pr-title" v-model="form.title" type="text" required class="w-full rounded-xl border border-black/14 bg-surface/50 focus:bg-white focus:border-ink px-3.5 py-2 text-sm focus:outline-none" />
        </div>
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
          <div>
            <label for="pr-author" class="block text-xs font-semibold text-ink mb-1">Author</label>
            <input id="pr-author" v-model="form.author" type="text" class="w-full rounded-xl border border-black/14 bg-surface/50 focus:bg-white focus:border-ink px-3.5 py-2 text-sm focus:outline-none" />
          </div>
          <div>
            <label for="pr-isbn" class="block text-xs font-semibold text-ink mb-1">ISBN</label>
            <input id="pr-isbn" v-model="form.isbn" type="text" placeholder="Optional" class="w-full rounded-xl border border-black/14 bg-surface/50 focus:bg-white focus:border-ink px-3.5 py-2 text-sm focus:outline-none" />
          </div>
          <div>
            <label for="pr-publisher" class="block text-xs font-semibold text-ink mb-1">Publisher</label>
            <input id="pr-publisher" v-model="form.publisher" type="text" class="w-full rounded-xl border border-black/14 bg-surface/50 focus:bg-white focus:border-ink px-3.5 py-2 text-sm focus:outline-none" />
          </div>
          <div>
            <label for="pr-year" class="block text-xs font-semibold text-ink mb-1">Publication Year</label>
            <input id="pr-year" v-model="form.publication_year" type="number" class="w-full rounded-xl border border-black/14 bg-surface/50 focus:bg-white focus:border-ink px-3.5 py-2 text-sm focus:outline-none" />
          </div>
        </div>
        <div>
          <label for="pr-justification" class="block text-xs font-semibold text-ink mb-1">Why should the library acquire this book?</label>
          <textarea id="pr-justification" v-model="form.justification" rows="3" class="w-full rounded-xl border border-black/14 bg-surface/50 focus:bg-white focus:border-ink px-3.5 py-2 text-sm focus:outline-none" />
        </div>
        <div class="flex flex-wrap justify-end gap-2 pt-2">
          <button type="button" class="btn-overtake-outline px-4 py-2 text-xs" @click="modalOpen = false">
            Cancel
          </button>
          <button type="submit" :disabled="saving" class="btn-overtake-dark px-5 py-2 text-xs">
            <LoadingSpinner v-if="saving" size-class="w-3.5 h-3.5 text-lime" />
            <span>{{ saving ? 'Submitting...' : 'Submit Suggestion' }}</span>
          </button>
        </div>
      </form>
    </BaseModal>
  </div>
</template>
