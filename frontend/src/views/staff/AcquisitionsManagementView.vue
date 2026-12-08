<script setup lang="ts">
import { computed, onBeforeUnmount, onMounted, reactive, ref, watch } from 'vue';
import { libraryApi } from '@/services/api/library.api';
import { useAuthStore } from '@/stores/auth.store';
import { useToastStore } from '@/stores/toast.store';
import { useStaffBadgesStore } from '@/stores/staffBadges.store';
import { useFormatters } from '@/composables/useFormatters';
import StatusBadge from '@/components/ui/StatusBadge.vue';
import BaseModal from '@/components/ui/BaseModal.vue';
import CustomSelect from '@/components/ui/CustomSelect.vue';
import CustomCheckbox from '@/components/ui/CustomCheckbox.vue';
import WavyText from '@/components/ui/WavyText.vue';
import PaginationBar from '@/components/shared/PaginationBar.vue';
import TableSkeletonRows from '@/components/ui/TableSkeletonRows.vue';
import EmptyState from '@/components/ui/EmptyState.vue';
import LoadingSpinner from '@/components/ui/LoadingSpinner.vue';
import type { Category, PaginationMeta, PurchaseRequest } from '@/types/library';

const authStore = useAuthStore();
const toastStore = useToastStore();
const staffBadgesStore = useStaffBadgesStore();
const { formatCurrency, formatDate } = useFormatters();

function canReviewRequest(req: PurchaseRequest): boolean {
  if (!authStore.hasPermission('acquisitions.manage')) return false;
  return authStore.isAdmin || req.requested_by_user_id !== authStore.user?.id;
}

const requests = ref<PurchaseRequest[]>([]);
const categories = ref<Category[]>([]);
const statusFilterOptions = [
  { value: '', label: 'All Statuses' },
  { value: 'pending', label: 'Pending' },
  { value: 'approved', label: 'Approved' },
  { value: 'ordered', label: 'Ordered' },
  { value: 'received', label: 'Received' },
  { value: 'rejected', label: 'Rejected' },
];
const categoryOptions = computed(() =>
  categories.value.map((c) => ({ value: String(c.id), label: c.name }))
);
const meta = ref<PaginationMeta | null>(null);
const loading = ref(true);
const loadError = ref<string | null>(null);

const filters = reactive({
  status: '',
  search: '',
  page: 1,
});

const hasActiveFilters = computed(() => Boolean(filters.search.trim() || filters.status));

let searchTimer: ReturnType<typeof setTimeout> | null = null;
watch(
  () => filters.search,
  () => {
    if (searchTimer) clearTimeout(searchTimer);
    searchTimer = setTimeout(() => {
      loadData(1);
    }, 300);
  }
);

const createOpen = ref(false);
const reviewOpen = ref(false);
const saving = ref(false);
const selectedReq = ref<PurchaseRequest | null>(null);
const reviewAction = ref<'approve' | 'order' | 'receive' | 'reject'>('approve');

const createForm = reactive({
  title: '',
  author: '',
  isbn: '',
  publisher: '',
  publication_year: '',
  estimated_price: '',
  justification: '',
});

const reviewForm = reactive({
  review_notes: '',
  estimated_price: '',
  create_catalog_book: true,
  category_id: '',
});

async function loadData(page = 1) {
  filters.page = page;
  loading.value = true;
  loadError.value = null;
  try {
    const [reqRes, catRes] = await Promise.all([
      libraryApi.getPurchaseRequests({
        page,
        status: filters.status || undefined,
        search: filters.search || undefined,
      }),
      categories.value.length ? Promise.resolve({ data: categories.value }) : libraryApi.getCategories(),
    ]);
    requests.value = reqRes.data || [];
    meta.value = reqRes.meta || null;
    categories.value = catRes.data || [];
  } catch (err: any) {
    const message = err.message || 'Unable to load purchase requests.';
    loadError.value = message;
    toastStore.error(message);
  } finally {
    loading.value = false;
  }
}

function resetFilters() {
  if (searchTimer) clearTimeout(searchTimer);
  filters.search = '';
  filters.status = '';
  loadData(1);
}

function openCreate() {
  createForm.title = '';
  createForm.author = '';
  createForm.isbn = '';
  createForm.publisher = '';
  createForm.publication_year = '';
  createForm.estimated_price = '';
  createForm.justification = '';
  createOpen.value = true;
}

async function submitCreate() {
  saving.value = true;
  try {
    await libraryApi.createPurchaseRequest({
      title: createForm.title,
      author: createForm.author || null,
      isbn: createForm.isbn || null,
      publisher: createForm.publisher || null,
      publication_year: createForm.publication_year ? Number(createForm.publication_year) : null,
      estimated_price: createForm.estimated_price ? Number(createForm.estimated_price) : null,
      justification: createForm.justification || null,
    });
    toastStore.success('Purchase request created.');
    createOpen.value = false;
    await Promise.all([loadData(1), staffBadgesStore.fetchCounts()]);
  } catch (err: any) {
    toastStore.error(err.message);
  } finally {
    saving.value = false;
  }
}

function openReview(req: PurchaseRequest, action: 'approve' | 'order' | 'receive' | 'reject') {
  selectedReq.value = req;
  reviewAction.value = action;
  reviewForm.review_notes = req.review_notes || '';
  reviewForm.estimated_price = req.estimated_price || '';
  reviewForm.create_catalog_book = action === 'receive' && !req.created_book_id;
  reviewForm.category_id = categories.value[0] ? String(categories.value[0].id) : '';
  reviewOpen.value = true;
}

async function submitReview() {
  if (!selectedReq.value) return;
  saving.value = true;
  try {
    const payload: Record<string, unknown> = {
      review_notes: reviewForm.review_notes || null,
      estimated_price: reviewForm.estimated_price ? Number(reviewForm.estimated_price) : null,
    };

    if (reviewAction.value === 'receive') {
      payload.create_catalog_book = reviewForm.create_catalog_book;
      if (reviewForm.create_catalog_book) {
        payload.category_id = Number(reviewForm.category_id);
      }
      await libraryApi.receivePurchaseRequest(selectedReq.value.id, payload);
      toastStore.success(
        reviewForm.create_catalog_book
          ? 'Acquisition marked received and catalog title created!'
          : 'Acquisition marked as received.'
      );
    } else if (reviewAction.value === 'approve') {
      await libraryApi.approvePurchaseRequest(selectedReq.value.id, payload);
      toastStore.success('Purchase request approved.');
    } else if (reviewAction.value === 'order') {
      await libraryApi.orderPurchaseRequest(selectedReq.value.id, payload);
      toastStore.success('Purchase request marked as ordered.');
    } else {
      await libraryApi.rejectPurchaseRequest(selectedReq.value.id, payload);
      toastStore.success('Purchase request rejected.');
    }

    reviewOpen.value = false;
    await Promise.all([loadData(filters.page), staffBadgesStore.fetchCounts()]);
  } catch (err: any) {
    toastStore.error(err.message);
  } finally {
    saving.value = false;
  }
}

onMounted(() => {
  loadData(1);
  staffBadgesStore.fetchCounts();
});
onBeforeUnmount(() => {
  if (searchTimer) clearTimeout(searchTimer);
});
</script>

<template>
  <div class="space-y-5">
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
      <div>
        <h2 class="font-display text-2xl font-semibold text-ink">Acquisitions &amp; Book Purchase Requests</h2>
        <p class="text-sm text-ink-muted">
          Review member and staff book acquisition requests, track vendor orders, and convert received titles into the catalog.
        </p>
      </div>
      <button
        v-if="authStore.hasPermission('acquisitions.request')"
        type="button"
        class="btn-overtake-dark px-5 py-2.5 text-xs self-start sm:self-auto"
        @click="openCreate"
      >
        <WavyText text="+ New Acquisition Request" />
      </button>
    </div>

    <div class="card-editorial p-4 flex flex-wrap items-center gap-3">
      <input
        v-model="filters.search"
        type="search"
        aria-label="Search purchase requests by title, author, or ISBN"
        placeholder="Search title, author, or ISBN..."
        class="w-full sm:w-auto sm:flex-1 sm:min-w-50 rounded-xl border border-black/14 bg-surface/50 focus:bg-white focus:border-ink px-3.5 py-2 text-sm focus:outline-none"
        @keyup.enter="loadData(1)"
      />
      <CustomSelect
        v-model="filters.status"
        :options="statusFilterOptions"
        aria-label="Filter by request status"
        min-width="sm:min-w-40"
        @change="loadData(1)"
      />
      <button
        v-if="hasActiveFilters"
        type="button"
        class="btn-overtake-outline px-4 py-2 text-xs"
        @click="resetFilters"
      >
        Reset
      </button>
      <button type="button" class="btn-overtake-dark px-5 py-2 text-xs" @click="loadData(1)">
        Filter
      </button>
    </div>

    <div class="card-editorial overflow-hidden">
      <div class="overflow-x-auto">
        <table class="w-full min-w-200 text-left border-collapse text-sm">
          <thead>
            <tr class="border-b border-black/[0.07] bg-[#fafafa] text-[11px] font-semibold uppercase tracking-wider text-ink-muted">
              <th class="px-4 py-3.5 whitespace-nowrap">Requested Title</th>
              <th class="px-4 py-3.5 whitespace-nowrap">Requester</th>
              <th class="px-4 py-3.5 whitespace-nowrap">Est. Price</th>
              <th class="px-4 py-3.5 whitespace-nowrap">Status</th>
              <th class="px-4 py-3.5 text-right whitespace-nowrap">Workflow Actions</th>
            </tr>
          </thead>
          <tbody class="divide-y divide-black/6">
            <TableSkeletonRows v-if="loading" :columns="5" :rows="6" />
            <tr v-else-if="loadError">
              <td colspan="5" class="p-4">
                <EmptyState
                  variant="error"
                  compact
                  title="Failed to load acquisition requests"
                  :description="loadError"
                  action-label="Retry"
                  @action="loadData(filters.page)"
                />
              </td>
            </tr>
            <tr v-else-if="!requests.length">
              <td colspan="5" class="p-4">
                <EmptyState
                  compact
                  title="No purchase requests found"
                  :description="hasActiveFilters ? 'Try clearing your active search or status filters.' : 'Create a new acquisition request or wait for member suggestions.'"
                  :action-label="hasActiveFilters ? 'Clear Filters' : undefined"
                  @action="resetFilters"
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
                    <span v-if="req.publication_year"> &middot; {{ req.publication_year }}</span>
                  </div>
                  <div v-if="req.justification" class="text-xs text-ink-muted mt-1 line-clamp-2">{{ req.justification }}</div>
                  <div v-if="req.created_book" class="text-[11px] font-semibold text-teal-dark mt-1">
                    Added to Catalog (#{{ req.created_book.id }})
                  </div>
                </td>
                <td class="px-4 py-3 text-xs text-ink">
                  <div class="font-semibold">{{ req.requester?.name || 'User #' + req.requested_by_user_id }}</div>
                  <div class="text-ink-muted whitespace-nowrap">{{ formatDate(req.created_at) }}</div>
                </td>
                <td class="px-4 py-3 text-xs font-semibold text-ink whitespace-nowrap">
                  {{ req.estimated_price ? formatCurrency(req.estimated_price) : '—' }}
                </td>
                <td class="px-4 py-3">
                  <StatusBadge :status="req.status" />
                  <div v-if="req.review_notes" class="text-[11px] text-ink-muted mt-1 max-w-45 truncate" :title="req.review_notes">
                    {{ req.review_notes }}
                  </div>
                </td>
                <td class="px-4 py-3 text-right whitespace-nowrap">
                  <div v-if="canReviewRequest(req)" class="inline-flex items-center justify-end gap-1.5">
                    <button
                      v-if="req.status === 'pending'"
                      type="button"
                      class="rounded-full bg-forest hover:bg-ink text-white px-3 py-1 text-xs font-semibold whitespace-nowrap shrink-0 cursor-pointer"
                      @click="openReview(req, 'approve')"
                    >
                      Approve
                    </button>
                    <button
                      v-if="req.status === 'pending' || req.status === 'approved'"
                      type="button"
                      class="rounded-full bg-surface hover:bg-ink hover:text-white border border-black/10 text-ink px-3 py-1 text-xs font-semibold whitespace-nowrap shrink-0 transition-colors cursor-pointer"
                      @click="openReview(req, 'order')"
                    >
                      Order
                    </button>
                    <button
                      v-if="req.status === 'approved' || req.status === 'ordered'"
                      type="button"
                      class="btn-overtake-lime px-3 py-1 text-xs"
                      @click="openReview(req, 'receive')"
                    >
                      Mark Received
                    </button>
                    <button
                      v-if="req.status === 'pending' || req.status === 'approved'"
                      type="button"
                      class="rounded-full border border-rose-300 text-rose-700 hover:bg-rose-50 px-3 py-1 text-xs font-semibold whitespace-nowrap shrink-0 cursor-pointer"
                      @click="openReview(req, 'reject')"
                    >
                      Reject
                    </button>
                  </div>
                  <span
                    v-else-if="req.requested_by_user_id === authStore.user?.id && (req.status === 'pending' || req.status === 'approved' || req.status === 'ordered')"
                    class="text-[11px] font-medium text-ink-muted"
                  >
                    Awaiting peer review
                  </span>
                </td>
              </tr>
            </template>
          </tbody>
        </table>
      </div>
      <PaginationBar :meta="meta" @change="loadData" />
    </div>

    <!-- Create Request Modal -->
    <BaseModal :open="createOpen" title="Create Acquisition Purchase Request" @close="createOpen = false">
      <form class="space-y-3" @submit.prevent="submitCreate">
        <div>
          <label for="acq-title-input" class="block text-xs font-semibold text-ink mb-1">Book Title *</label>
          <input id="acq-title-input" v-model="createForm.title" type="text" required class="w-full rounded-xl border border-black/14 bg-surface/50 focus:bg-white focus:border-ink px-3.5 py-2 text-sm focus:outline-none" />
        </div>
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
          <div>
            <label for="acq-author-input" class="block text-xs font-semibold text-ink mb-1">Author</label>
            <input id="acq-author-input" v-model="createForm.author" type="text" class="w-full rounded-xl border border-black/14 bg-surface/50 focus:bg-white focus:border-ink px-3.5 py-2 text-sm focus:outline-none" />
          </div>
          <div>
            <label for="acq-isbn-input" class="block text-xs font-semibold text-ink mb-1">ISBN</label>
            <input id="acq-isbn-input" v-model="createForm.isbn" type="text" class="w-full rounded-xl border border-black/14 bg-surface/50 focus:bg-white focus:border-ink px-3.5 py-2 text-sm focus:outline-none" />
          </div>
          <div>
            <label for="acq-publisher-input" class="block text-xs font-semibold text-ink mb-1">Publisher</label>
            <input id="acq-publisher-input" v-model="createForm.publisher" type="text" class="w-full rounded-xl border border-black/14 bg-surface/50 focus:bg-white focus:border-ink px-3.5 py-2 text-sm focus:outline-none" />
          </div>
          <div>
            <label for="acq-year-input" class="block text-xs font-semibold text-ink mb-1">Publication Year</label>
            <input id="acq-year-input" v-model="createForm.publication_year" type="number" min="1500" max="2100" placeholder="e.g. 2025" class="w-full rounded-xl border border-black/14 bg-surface/50 focus:bg-white focus:border-ink px-3.5 py-2 text-sm focus:outline-none" />
          </div>
          <div class="sm:col-span-2">
            <label for="acq-price-input" class="block text-xs font-semibold text-ink mb-1">Est. Unit Price</label>
            <input id="acq-price-input" v-model="createForm.estimated_price" type="number" step="0.01" min="0" class="w-full rounded-xl border border-black/14 bg-surface/50 focus:bg-white focus:border-ink px-3.5 py-2 text-sm focus:outline-none" />
          </div>
        </div>
        <div>
          <label for="acq-justification-input" class="block text-xs font-semibold text-ink mb-1">Acquisition Justification</label>
          <textarea id="acq-justification-input" v-model="createForm.justification" rows="2" class="w-full rounded-xl border border-black/14 bg-surface/50 focus:bg-white focus:border-ink px-3.5 py-2 text-sm focus:outline-none" />
        </div>
        <div class="flex flex-wrap justify-end gap-2 pt-2">
          <button type="button" class="btn-overtake-outline px-4 py-2 text-xs" @click="createOpen = false">
            Cancel
          </button>
          <button type="submit" :disabled="saving" class="btn-overtake-dark inline-flex items-center gap-1.5 px-5 py-2 text-xs disabled:opacity-50">
            <LoadingSpinner v-if="saving" size="xs" />
            {{ saving ? 'Submitting...' : 'Submit Request' }}
          </button>
        </div>
      </form>
    </BaseModal>

    <!-- Review Transition Modal -->
    <BaseModal
      :open="reviewOpen"
      :title="`Update Purchase Request: ${reviewAction.toUpperCase()}`"
      @close="reviewOpen = false"
    >
      <form v-if="selectedReq" class="space-y-4" @submit.prevent="submitReview">
        <div class="rounded-2xl bg-surface border border-black/8 p-3.5 text-xs text-ink-muted space-y-0.5">
          <div class="font-bold text-ink">{{ selectedReq.title }}</div>
          <div>{{ selectedReq.author || 'Unknown Author' }} &middot; Requested by {{ selectedReq.requester?.name }}</div>
        </div>

        <div v-if="reviewAction !== 'reject'">
          <label for="review-price-input" class="block text-xs font-semibold text-ink mb-1">Estimated / Final Price</label>
          <input id="review-price-input" v-model="reviewForm.estimated_price" type="number" step="0.01" min="0" class="w-full rounded-xl border border-black/14 bg-surface/50 focus:bg-white focus:border-ink px-3.5 py-2 text-sm focus:outline-none" />
        </div>

        <div v-if="reviewAction === 'receive' && !selectedReq.created_book_id" class="space-y-3 rounded-2xl border border-teal/30 bg-lime/20 p-3.5">
          <CustomCheckbox
            v-model="reviewForm.create_catalog_book"
            label="Automatically add this title to the active Book Catalog"
          />
          <div v-if="reviewForm.create_catalog_book">
            <span class="block text-xs font-semibold text-ink mb-1">Target Catalog Category *</span>
            <CustomSelect
              v-model="reviewForm.category_id"
              :options="categoryOptions"
              min-width="w-full"
              aria-label="Target catalog category"
            />
          </div>
        </div>

        <div>
          <label for="review-notes-input" class="block text-xs font-semibold text-ink mb-1">Review Notes</label>
          <textarea id="review-notes-input" v-model="reviewForm.review_notes" rows="2" class="w-full rounded-xl border border-black/14 bg-surface/50 focus:bg-white focus:border-ink px-3.5 py-2 text-sm focus:outline-none" />
        </div>

        <div class="flex flex-wrap justify-end gap-2">
          <button type="button" class="btn-overtake-outline px-4 py-2 text-xs" @click="reviewOpen = false">
            Cancel
          </button>
          <button
            type="submit"
            :disabled="saving"
            class="inline-flex items-center gap-1.5 rounded-full px-5 py-2 text-xs font-semibold text-white whitespace-nowrap disabled:opacity-50 cursor-pointer"
            :class="reviewAction === 'reject' ? 'bg-rose-600 hover:bg-rose-700' : 'bg-ink hover:bg-forest'"
          >
            <LoadingSpinner v-if="saving" size="xs" />
            {{ saving ? 'Updating...' : 'Confirm' }}
          </button>
        </div>
      </form>
    </BaseModal>
  </div>
</template>
