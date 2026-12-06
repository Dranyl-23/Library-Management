<script setup lang="ts">
import { onMounted, reactive, ref } from 'vue';
import { libraryApi } from '@/services/api/library.api';
import { useToastStore } from '@/stores/toast.store';
import { useFormatters } from '@/composables/useFormatters';
import StatusBadge from '@/components/ui/StatusBadge.vue';
import BaseModal from '@/components/ui/BaseModal.vue';
import PaginationBar from '@/components/shared/PaginationBar.vue';
import type { Category, PaginationMeta, PurchaseRequest } from '@/types/library';

const toastStore = useToastStore();
const { formatCurrency, formatDate } = useFormatters();

const requests = ref<PurchaseRequest[]>([]);
const categories = ref<Category[]>([]);
const meta = ref<PaginationMeta | null>(null);
const loading = ref(true);

const filters = reactive({
  status: '',
  search: '',
  page: 1,
});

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
    toastStore.error(err.message);
  } finally {
    loading.value = false;
  }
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
    await loadData(1);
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
    await loadData(filters.page);
  } catch (err: any) {
    toastStore.error(err.message);
  } finally {
    saving.value = false;
  }
}

onMounted(() => loadData(1));
</script>

<template>
  <div class="space-y-5">
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
      <div>
        <h2 class="text-xl font-bold text-slate-900">Acquisitions &amp; Book Purchase Requests</h2>
        <p class="text-sm text-slate-500">
          Review member and staff book acquisition requests, track vendor orders, and convert received titles into the catalog.
        </p>
      </div>
      <button
        type="button"
        class="rounded-lg bg-gradient-to-r from-[#991B1B] to-[#7F1D1D] hover:from-[#7F1D1D] hover:to-[#631515] text-white px-4 py-2 text-xs font-semibold cursor-pointer"
        @click="openCreate"
      >
        + New Acquisition Request
      </button>
    </div>

    <div class="bg-white rounded-xl border border-slate-200 p-4 flex flex-wrap items-center gap-3">
      <input
        v-model="filters.search"
        type="search"
        placeholder="Search title, author, or ISBN..."
        class="flex-1 min-w-[200px] rounded-lg border border-slate-300 px-3 py-1.5 text-sm"
        @keyup.enter="loadData(1)"
      />
      <select v-model="filters.status" class="rounded-lg border border-slate-300 px-3 py-1.5 text-sm" @change="loadData(1)">
        <option value="">All Statuses</option>
        <option value="pending">Pending</option>
        <option value="approved">Approved</option>
        <option value="ordered">Ordered</option>
        <option value="received">Received</option>
        <option value="rejected">Rejected</option>
      </select>
      <button type="button" class="rounded-lg bg-slate-900 text-white px-4 py-1.5 text-xs font-semibold cursor-pointer" @click="loadData(1)">
        Filter
      </button>
    </div>

    <div class="bg-white rounded-xl border border-slate-200 overflow-hidden">
      <div class="overflow-x-auto">
        <table class="w-full text-left border-collapse text-sm">
          <thead>
            <tr class="border-b border-slate-200 bg-slate-50 text-xs font-semibold uppercase text-slate-500">
              <th class="px-4 py-3">Requested Title</th>
              <th class="px-4 py-3">Requester</th>
              <th class="px-4 py-3">Est. Price</th>
              <th class="px-4 py-3">Status</th>
              <th class="px-4 py-3 text-right">Workflow Actions</th>
            </tr>
          </thead>
          <tbody class="divide-y divide-slate-200">
            <tr v-if="loading">
              <td colspan="5" class="px-4 py-8 text-center text-slate-400">Loading purchase requests...</td>
            </tr>
            <tr v-else-if="!requests.length">
              <td colspan="5" class="px-4 py-8 text-center text-slate-500">No purchase requests found.</td>
            </tr>
            <tr v-for="req in requests" :key="req.id" class="hover:bg-slate-50">
              <td class="px-4 py-3">
                <div class="font-semibold text-slate-900">{{ req.title }}</div>
                <div class="text-xs text-slate-500">
                  {{ req.author || 'Unknown Author' }}
                  <span v-if="req.isbn"> &middot; ISBN: {{ req.isbn }}</span>
                  <span v-if="req.publication_year"> &middot; {{ req.publication_year }}</span>
                </div>
                <div v-if="req.justification" class="text-xs text-slate-600 mt-1 line-clamp-2">{{ req.justification }}</div>
                <div v-if="req.created_book" class="text-[11px] font-semibold text-emerald-700 mt-1">
                  Added to Catalog (#{{ req.created_book.id }})
                </div>
              </td>
              <td class="px-4 py-3 text-xs text-slate-700">
                <div class="font-semibold">{{ req.requester?.name || 'User #' + req.requested_by_user_id }}</div>
                <div class="text-slate-400">{{ formatDate(req.created_at) }}</div>
              </td>
              <td class="px-4 py-3 text-xs font-semibold text-slate-800">
                {{ req.estimated_price ? formatCurrency(req.estimated_price) : '—' }}
              </td>
              <td class="px-4 py-3">
                <StatusBadge :status="req.status" />
                <div v-if="req.review_notes" class="text-[11px] text-slate-500 mt-1 max-w-[180px] truncate" :title="req.review_notes">
                  {{ req.review_notes }}
                </div>
              </td>
              <td class="px-4 py-3 text-right space-x-2 whitespace-nowrap">
                <button
                  v-if="req.status === 'pending'"
                  type="button"
                  class="rounded-md bg-sky-600 hover:bg-sky-700 text-white px-2.5 py-1 text-xs font-semibold cursor-pointer"
                  @click="openReview(req, 'approve')"
                >
                  Approve
                </button>
                <button
                  v-if="req.status === 'pending' || req.status === 'approved'"
                  type="button"
                  class="rounded-md bg-indigo-600 hover:bg-indigo-700 text-white px-2.5 py-1 text-xs font-semibold cursor-pointer"
                  @click="openReview(req, 'order')"
                >
                  Order
                </button>
                <button
                  v-if="req.status === 'approved' || req.status === 'ordered'"
                  type="button"
                  class="rounded-md bg-emerald-600 hover:bg-emerald-700 text-white px-2.5 py-1 text-xs font-semibold cursor-pointer"
                  @click="openReview(req, 'receive')"
                >
                  Mark Received
                </button>
                <button
                  v-if="req.status === 'pending' || req.status === 'approved'"
                  type="button"
                  class="rounded-md border border-rose-300 text-rose-700 hover:bg-rose-50 px-2.5 py-1 text-xs font-semibold cursor-pointer"
                  @click="openReview(req, 'reject')"
                >
                  Reject
                </button>
              </td>
            </tr>
          </tbody>
        </table>
      </div>
      <PaginationBar :meta="meta" @change="loadData" />
    </div>

    <!-- Create Request Modal -->
    <BaseModal :open="createOpen" title="Create Acquisition Purchase Request" @close="createOpen = false">
      <form class="space-y-3" @submit.prevent="submitCreate">
        <div>
          <label class="block text-xs font-semibold text-slate-700 mb-1">Book Title *</label>
          <input v-model="createForm.title" type="text" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm" />
        </div>
        <div class="grid grid-cols-2 gap-3">
          <div>
            <label class="block text-xs font-semibold text-slate-700 mb-1">Author</label>
            <input v-model="createForm.author" type="text" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm" />
          </div>
          <div>
            <label class="block text-xs font-semibold text-slate-700 mb-1">ISBN</label>
            <input v-model="createForm.isbn" type="text" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm" />
          </div>
          <div>
            <label class="block text-xs font-semibold text-slate-700 mb-1">Publisher</label>
            <input v-model="createForm.publisher" type="text" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm" />
          </div>
          <div>
            <label class="block text-xs font-semibold text-slate-700 mb-1">Est. Unit Price</label>
            <input v-model="createForm.estimated_price" type="number" step="0.01" min="0" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm" />
          </div>
        </div>
        <div>
          <label class="block text-xs font-semibold text-slate-700 mb-1">Acquisition Justification</label>
          <textarea v-model="createForm.justification" rows="2" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm" />
        </div>
        <div class="flex justify-end gap-2 pt-2">
          <button type="button" class="rounded-lg border border-slate-300 px-4 py-2 text-xs font-semibold" @click="createOpen = false">
            Cancel
          </button>
          <button type="submit" :disabled="saving" class="rounded-lg bg-[#991B1B] text-white px-4 py-2 text-xs font-semibold">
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
        <div class="rounded-lg bg-slate-50 p-3 text-xs text-slate-700">
          <div class="font-bold text-slate-900">{{ selectedReq.title }}</div>
          <div>{{ selectedReq.author || 'Unknown Author' }} &middot; Requested by {{ selectedReq.requester?.name }}</div>
        </div>

        <div v-if="reviewAction !== 'reject'">
          <label class="block text-xs font-semibold text-slate-700 mb-1">Estimated / Final Price</label>
          <input v-model="reviewForm.estimated_price" type="number" step="0.01" min="0" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm" />
        </div>

        <div v-if="reviewAction === 'receive' && !selectedReq.created_book_id" class="space-y-3 rounded-lg border border-emerald-200 bg-emerald-50/50 p-3">
          <label class="inline-flex items-center gap-2 text-xs font-semibold text-emerald-900 cursor-pointer">
            <input v-model="reviewForm.create_catalog_book" type="checkbox" class="rounded border-slate-300" />
            <span>Automatically add this title to the active Book Catalog</span>
          </label>
          <div v-if="reviewForm.create_catalog_book">
            <label class="block text-xs font-semibold text-slate-700 mb-1">Target Catalog Category *</label>
            <select v-model="reviewForm.category_id" required class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm">
              <option v-for="c in categories" :key="c.id" :value="String(c.id)">{{ c.name }}</option>
            </select>
          </div>
        </div>

        <div>
          <label class="block text-xs font-semibold text-slate-700 mb-1">Review Notes</label>
          <textarea v-model="reviewForm.review_notes" rows="2" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm" />
        </div>

        <div class="flex justify-end gap-2">
          <button type="button" class="rounded-lg border border-slate-300 px-4 py-2 text-xs font-semibold" @click="reviewOpen = false">
            Cancel
          </button>
          <button
            type="submit"
            :disabled="saving"
            class="rounded-lg px-4 py-2 text-xs font-semibold text-white cursor-pointer"
            :class="reviewAction === 'reject' ? 'bg-rose-600' : 'bg-[#991B1B]'"
          >
            {{ saving ? 'Updating...' : 'Confirm' }}
          </button>
        </div>
      </form>
    </BaseModal>
  </div>
</template>
