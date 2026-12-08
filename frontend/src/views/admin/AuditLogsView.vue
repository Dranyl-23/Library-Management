<script setup lang="ts">
import { computed, onBeforeUnmount, onMounted, reactive, ref, watch } from 'vue';
import { libraryApi } from '@/services/api/library.api';
import { useToastStore } from '@/stores/toast.store';
import { useFormatters } from '@/composables/useFormatters';
import BaseModal from '@/components/ui/BaseModal.vue';
import CustomSelect from '@/components/ui/CustomSelect.vue';
import CustomDatePicker from '@/components/ui/CustomDatePicker.vue';
import PaginationBar from '@/components/shared/PaginationBar.vue';
import TableSkeletonRows from '@/components/ui/TableSkeletonRows.vue';
import EmptyState from '@/components/ui/EmptyState.vue';
import LoadingSpinner from '@/components/ui/LoadingSpinner.vue';
import AppIcon from '@/components/ui/AppIcon.vue';
import type { AuditLog, PaginationMeta } from '@/types/library';

const toastStore = useToastStore();
const { formatDateTime } = useFormatters();
const logs = ref<AuditLog[]>([]);
const meta = ref<PaginationMeta | null>(null);
const loading = ref(true);
const loadError = ref<string | null>(null);
const inspectedLog = ref<AuditLog | null>(null);

const filters = reactive({
  search: '',
  action: '',
  from: '',
  to: '',
  page: 1,
  per_page: 25,
});

const hasActiveFilters = computed(() => Boolean(filters.search.trim() || filters.action || filters.from || filters.to));

let searchTimer: ReturnType<typeof setTimeout> | null = null;
watch(
  () => filters.search,
  () => {
    if (searchTimer) clearTimeout(searchTimer);
    searchTimer = setTimeout(() => {
      loadLogs(1);
    }, 300);
  }
);

const commonActions = [
  'auth.login',
  'auth.login_failed',
  'auth.login_blocked_inactive',
  'auth.login_blocked_pending',
  'auth.login_blocked_unverified',
  'auth.logout',
  'auth.password_updated',
  'auth.password_reset_requested',
  'auth.password_reset_completed',
  'auth.email_verified',
  'auth.verification_resent',
  'auth.verification_resent_by_admin',
  'auth.verification_resent_by_staff',
  'auth.profile_updated',
  'auth.preferences_updated',
  'auth.session_revoked',
  'auth.sessions_revoked',
  'user.created',
  'user.updated',
  'role.created',
  'role.permissions_updated',
  'category.created',
  'category.updated',
  'category.deleted',
  'author.created',
  'author.updated',
  'author.deleted',
  'publisher.created',
  'publisher.updated',
  'publisher.deleted',
  'book.created',
  'book.updated',
  'book.archived',
  'book.restored',
  'book.cover_updated',
  'book.cover_removed',
  'book_copy.registered',
  'book_copy.updated',
  'member.registered',
  'member.self_registered',
  'member.approved',
  'member.rejected',
  'member.updated',
  'borrowing.checked_out',
  'borrowing.returned',
  'borrowing.renewed',
  'reservation.placed',
  'reservation.cancelled',
  'reservation.expired',
  'fine.assessed',
  'fine.payment_recorded',
  'fine.waived',
  'payment.voided',
  'payment_intent.created',
  'payment_intent.completed',
  'purchase_request.created',
  'purchase_request.approved',
  'purchase_request.ordered',
  'purchase_request.received',
  'purchase_request.rejected',
  'system_settings.updated',
  'system_settings.reset_defaults',
  'system_settings.test_email_sent',
  'report.exported',
];

const actionOptions = [
  { value: '', label: 'All Actions' },
  ...commonActions.map((act) => ({ value: act, label: act })),
];

function formatJson(data: Record<string, unknown> | null | undefined): string {
  if (!data || Object.keys(data).length === 0) return 'None';
  return JSON.stringify(data, null, 2);
}

async function loadLogs(page = 1) {
  filters.page = page;
  loading.value = true;
  loadError.value = null;
  try {
    const params: Record<string, unknown> = {
      page: filters.page,
      per_page: filters.per_page,
    };
    if (filters.search.trim()) params.search = filters.search.trim();
    if (filters.action) params.action = filters.action;
    if (filters.from) params.from = filters.from;
    if (filters.to) params.to = filters.to;

    const res = await libraryApi.getAuditLogs(params);
    logs.value = res.data || [];
    meta.value = res.meta || null;
  } catch (err: any) {
    const message = err.message || 'Unable to load audit logs.';
    loadError.value = message;
    toastStore.error(message);
  } finally {
    loading.value = false;
  }
}

function resetFilters() {
  if (searchTimer) clearTimeout(searchTimer);
  filters.search = '';
  filters.action = '';
  filters.from = '';
  filters.to = '';
  loadLogs(1);
}

onMounted(() => loadLogs(1));
onBeforeUnmount(() => {
  if (searchTimer) clearTimeout(searchTimer);
});
</script>

<template>
  <div class="space-y-5">
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
      <div>
        <h2 class="font-display text-2xl font-semibold text-ink">System Audit Trail</h2>
        <p class="text-sm text-ink-muted">Immutable governance log of authentication, catalog, inventory, circulation, and financial actions.</p>
      </div>
      <button
        type="button"
        :disabled="loading"
        class="btn-overtake-outline inline-flex items-center gap-1.5 px-4 py-2 text-xs self-start sm:self-auto disabled:opacity-50"
        @click="loadLogs(filters.page)"
      >
        <LoadingSpinner v-if="loading" size="xs" />
        <AppIcon v-else name="refresh" size-class="w-3.5 h-3.5" />
        {{ loading ? 'Refreshing...' : 'Refresh Logs' }}
      </button>
    </div>

    <!-- Filter Bar -->
    <div class="card-editorial p-4 flex flex-wrap items-end gap-3">
      <div class="w-full sm:w-auto sm:flex-1 sm:min-w-50">
        <label for="audit-search-input" class="block text-xs font-semibold text-ink-muted mb-1">Search Actor / Subject</label>
        <input
          id="audit-search-input"
          v-model="filters.search"
          type="search"
          placeholder="Search actor name, email, action..."
          class="w-full rounded-xl border border-black/14 bg-surface/50 focus:bg-white focus:border-ink px-3.5 py-2 text-sm focus:outline-none"
          @keyup.enter="loadLogs(1)"
        />
      </div>
      <div class="w-full sm:w-auto">
        <span class="block text-xs font-semibold text-ink-muted mb-1">Action</span>
        <CustomSelect
          v-model="filters.action"
          :options="actionOptions"
          searchable
          aria-label="Filter by audit action"
          min-width="sm:min-w-52.5"
          @change="loadLogs(1)"
        />
      </div>
      <div class="w-full sm:w-auto">
        <span class="block text-xs font-semibold text-ink-muted mb-1">From Date</span>
        <CustomDatePicker v-model="filters.from" placeholder="Start date" aria-label="From date" class="w-full sm:w-auto" />
      </div>
      <div class="w-full sm:w-auto">
        <span class="block text-xs font-semibold text-ink-muted mb-1">To Date</span>
        <CustomDatePicker v-model="filters.to" placeholder="End date" aria-label="To date" class="w-full sm:w-auto" />
      </div>
      <div class="flex flex-wrap items-center gap-2">
        <button type="button" class="btn-overtake-dark px-5 py-2 text-xs" @click="loadLogs(1)">
          Filter
        </button>
        <button type="button" class="btn-overtake-outline px-4 py-2 text-xs" @click="resetFilters">
          Reset
        </button>
      </div>
    </div>

    <div class="card-editorial overflow-hidden">
      <div class="overflow-x-auto">
        <table class="w-full min-w-215 text-left border-collapse text-sm">
          <thead>
            <tr class="border-b border-black/[0.07] bg-[#fafafa] text-[11px] font-semibold uppercase tracking-wider text-ink-muted">
              <th class="px-4 py-3.5 whitespace-nowrap">Timestamp</th>
              <th class="px-4 py-3.5 whitespace-nowrap">Actor</th>
              <th class="px-4 py-3.5 whitespace-nowrap">Action</th>
              <th class="px-4 py-3.5 whitespace-nowrap">Subject</th>
              <th class="px-4 py-3.5 whitespace-nowrap">IP Address</th>
              <th class="px-4 py-3.5 text-right whitespace-nowrap">Details</th>
            </tr>
          </thead>
          <tbody class="divide-y divide-black/6">
            <TableSkeletonRows v-if="loading" :columns="6" :rows="8" />
            <tr v-else-if="loadError">
              <td colspan="6" class="p-4">
                <EmptyState
                  variant="error"
                  compact
                  title="Failed to load audit logs"
                  :description="loadError"
                  action-label="Retry"
                  @action="loadLogs(filters.page)"
                />
              </td>
            </tr>
            <tr v-else-if="!logs.length">
              <td colspan="6" class="p-4">
                <EmptyState
                  compact
                  title="No audit events matched"
                  :description="hasActiveFilters ? 'Try clearing or widening your date and action filters.' : 'Audit events will appear here as actions occur.'"
                  :action-label="hasActiveFilters ? 'Reset Filters' : undefined"
                  @action="resetFilters"
                />
              </td>
            </tr>
            <template v-else>
              <tr v-for="log in logs" :key="log.id" class="hover:bg-surface/60 transition-colors">
                <td class="px-4 py-3 text-xs text-ink-muted whitespace-nowrap">{{ formatDateTime(log.created_at) }}</td>
                <td class="px-4 py-3 font-medium text-ink">
                  {{ log.actor?.name || 'System / Guest' }}
                  <div class="text-xs text-ink-muted">{{ log.actor?.email || '' }}</div>
                </td>
                <td class="px-4 py-3">
                  <span class="inline-block whitespace-nowrap font-mono text-xs font-semibold rounded-full bg-surface border border-black/[0.07] px-2.5 py-1 text-ink">
                    {{ log.action }}
                  </span>
                </td>
                <td class="px-4 py-3 text-xs font-mono text-ink-muted whitespace-nowrap">
                  {{ log.subject_type?.split('\\').pop() }} #{{ log.subject_id || '—' }}
                </td>
                <td class="px-4 py-3 text-xs font-mono text-ink-muted whitespace-nowrap">{{ log.ip_address || '127.0.0.1' }}</td>
                <td class="px-4 py-3 text-right whitespace-nowrap">
                  <button
                    type="button"
                    class="rounded-full bg-surface hover:bg-ink hover:text-white px-3 py-1 text-xs font-semibold text-ink whitespace-nowrap transition-colors cursor-pointer"
                    @click="inspectedLog = log"
                  >
                    Inspect Diff
                  </button>
                </td>
              </tr>
            </template>
          </tbody>
        </table>
      </div>
      <PaginationBar :meta="meta" @change="loadLogs" />
    </div>

    <BaseModal
      :open="Boolean(inspectedLog)"
      :title="inspectedLog ? `Audit Event #${inspectedLog.id} — ${inspectedLog.action}` : 'Audit Event Diff'"
      max-width="max-w-3xl"
      @close="inspectedLog = null"
    >
      <div v-if="inspectedLog" class="space-y-4 text-xs">
        <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 rounded-2xl bg-surface border border-black/8 p-3.5">
          <div>
            <div class="text-[10px] uppercase font-bold text-ink-muted">Timestamp</div>
            <div class="font-semibold text-ink mt-0.5">{{ formatDateTime(inspectedLog.created_at) }}</div>
          </div>
          <div>
            <div class="text-[10px] uppercase font-bold text-ink-muted">Actor</div>
            <div class="font-semibold text-ink mt-0.5">{{ inspectedLog.actor?.name || 'System / Guest' }}</div>
          </div>
          <div>
            <div class="text-[10px] uppercase font-bold text-ink-muted">IP Address</div>
            <div class="font-mono text-ink mt-0.5">{{ inspectedLog.ip_address || '—' }}</div>
          </div>
          <div class="sm:col-span-3">
            <div class="text-[10px] uppercase font-bold text-ink-muted">User Agent</div>
            <div class="font-mono text-[11px] text-ink-muted mt-0.5 break-all">{{ inspectedLog.user_agent || '—' }}</div>
          </div>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
          <div class="min-w-0">
            <div class="text-[11px] font-bold uppercase tracking-wider text-rose-700 mb-1.5">Before State</div>
            <pre class="rounded-2xl bg-forest text-[#f0f0f0] p-3 sm:p-4 text-[11px] overflow-x-auto max-h-72 custom-scrollbar">{{ formatJson(inspectedLog.before_data) }}</pre>
          </div>
          <div class="min-w-0">
            <div class="text-[11px] font-bold uppercase tracking-wider text-teal-dark mb-1.5">After State</div>
            <pre class="rounded-2xl bg-forest text-lime p-3 sm:p-4 text-[11px] overflow-x-auto max-h-72 custom-scrollbar">{{ formatJson(inspectedLog.after_data) }}</pre>
          </div>
        </div>
      </div>
    </BaseModal>
  </div>
</template>
