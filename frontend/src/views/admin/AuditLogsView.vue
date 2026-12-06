<script setup lang="ts">
import { onMounted, reactive, ref } from 'vue';
import { libraryApi } from '@/services/api/library.api';
import { useToastStore } from '@/stores/toast.store';
import { useFormatters } from '@/composables/useFormatters';
import BaseModal from '@/components/ui/BaseModal.vue';
import CustomSelect from '@/components/ui/CustomSelect.vue';
import CustomDatePicker from '@/components/ui/CustomDatePicker.vue';
import PaginationBar from '@/components/shared/PaginationBar.vue';
import type { AuditLog, PaginationMeta } from '@/types/library';

const toastStore = useToastStore();
const { formatDateTime } = useFormatters();
const logs = ref<AuditLog[]>([]);
const meta = ref<PaginationMeta | null>(null);
const loading = ref(true);
const inspectedLog = ref<AuditLog | null>(null);

const filters = reactive({
  search: '',
  action: '',
  from: '',
  to: '',
  page: 1,
  per_page: 25,
});

const commonActions = [
  'auth.login',
  'auth.login_failed',
  'auth.logout',
  'auth.password_updated',
  'auth.password_reset_requested',
  'auth.password_reset_completed',
  'auth.email_verified',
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
    toastStore.error(err.message);
  } finally {
    loading.value = false;
  }
}

function resetFilters() {
  filters.search = '';
  filters.action = '';
  filters.from = '';
  filters.to = '';
  loadLogs(1);
}

onMounted(() => loadLogs(1));
</script>

<template>
  <div class="space-y-5">
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
      <div>
        <h2 class="font-display text-2xl font-semibold text-[#0b0b0c]">System Audit Trail</h2>
        <p class="text-sm text-[#6a6e6e]">Immutable governance log of authentication, catalog, inventory, circulation, and financial actions.</p>
      </div>
      <button type="button" class="btn-overtake-outline px-4 py-2 text-xs self-start sm:self-auto" @click="loadLogs(filters.page)">
        Refresh Logs
      </button>
    </div>

    <!-- Filter Bar -->
    <div class="card-editorial p-4 flex flex-wrap items-end gap-3">
      <div class="flex-1 min-w-[200px]">
        <label class="block text-xs font-semibold text-[#6a6e6e] mb-1">Search Actor / Subject</label>
        <input
          v-model="filters.search"
          type="search"
          placeholder="Search actor name, email, action..."
          class="w-full rounded-xl border border-black/14 bg-[#f5f5f5]/50 focus:bg-white focus:border-[#0b0b0c] px-3.5 py-2 text-sm focus:outline-none"
          @keyup.enter="loadLogs(1)"
        />
      </div>
      <div>
        <label class="block text-xs font-semibold text-[#6a6e6e] mb-1">Action</label>
        <CustomSelect
          v-model="filters.action"
          :options="actionOptions"
          searchable
          aria-label="Filter by audit action"
          min-width="min-w-[210px]"
          @change="loadLogs(1)"
        />
      </div>
      <div>
        <label class="block text-xs font-semibold text-[#6a6e6e] mb-1">From Date</label>
        <CustomDatePicker v-model="filters.from" placeholder="Start date" aria-label="From date" />
      </div>
      <div>
        <label class="block text-xs font-semibold text-[#6a6e6e] mb-1">To Date</label>
        <CustomDatePicker v-model="filters.to" placeholder="End date" aria-label="To date" />
      </div>
      <div class="flex items-center gap-2">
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
        <table class="w-full text-left border-collapse text-sm">
          <thead>
            <tr class="border-b border-black/[0.07] bg-[#fafafa] text-[11px] font-semibold uppercase tracking-wider text-[#6a6e6e]">
              <th class="px-4 py-3.5">Timestamp</th>
              <th class="px-4 py-3.5">Actor</th>
              <th class="px-4 py-3.5">Action</th>
              <th class="px-4 py-3.5">Subject</th>
              <th class="px-4 py-3.5">IP Address</th>
              <th class="px-4 py-3.5 text-right">Details</th>
            </tr>
          </thead>
          <tbody class="divide-y divide-black/[0.06]">
            <tr v-if="loading">
              <td colspan="6" class="px-4 py-8 text-center text-[#6a6e6e]">Loading audit logs...</td>
            </tr>
            <tr v-else-if="!logs.length">
              <td colspan="6" class="px-4 py-8 text-center text-[#6a6e6e]">No audit log events match your filter.</td>
            </tr>
            <tr v-for="log in logs" :key="log.id" class="hover:bg-[#f5f5f5]/60 transition-colors">
              <td class="px-4 py-3 text-xs text-[#6a6e6e]">{{ formatDateTime(log.created_at) }}</td>
              <td class="px-4 py-3 font-medium text-[#0b0b0c]">
                {{ log.actor?.name || 'System / Guest' }}
                <div class="text-xs text-[#6a6e6e]">{{ log.actor?.email || '' }}</div>
              </td>
              <td class="px-4 py-3">
                <span class="font-mono text-xs font-semibold rounded-full bg-[#f5f5f5] border border-black/[0.07] px-2.5 py-1 text-[#0b0b0c]">
                  {{ log.action }}
                </span>
              </td>
              <td class="px-4 py-3 text-xs font-mono text-[#6a6e6e]">
                {{ log.subject_type?.split('\\').pop() }} #{{ log.subject_id || '—' }}
              </td>
              <td class="px-4 py-3 text-xs font-mono text-[#6a6e6e]">{{ log.ip_address || '127.0.0.1' }}</td>
              <td class="px-4 py-3 text-right">
                <button
                  type="button"
                  class="rounded-full bg-[#f5f5f5] hover:bg-[#0b0b0c] hover:text-white px-3 py-1 text-xs font-semibold text-[#0b0b0c] transition-colors cursor-pointer"
                  @click="inspectedLog = log"
                >
                  Inspect Diff
                </button>
              </td>
            </tr>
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
        <div class="grid grid-cols-2 sm:grid-cols-3 gap-3 rounded-lg bg-slate-50 border border-slate-200 p-3">
          <div>
            <div class="text-[10px] uppercase font-bold text-slate-400">Timestamp</div>
            <div class="font-semibold text-slate-800 mt-0.5">{{ formatDateTime(inspectedLog.created_at) }}</div>
          </div>
          <div>
            <div class="text-[10px] uppercase font-bold text-slate-400">Actor</div>
            <div class="font-semibold text-slate-800 mt-0.5">{{ inspectedLog.actor?.name || 'System / Guest' }}</div>
          </div>
          <div>
            <div class="text-[10px] uppercase font-bold text-slate-400">IP Address</div>
            <div class="font-mono text-slate-800 mt-0.5">{{ inspectedLog.ip_address || '—' }}</div>
          </div>
          <div class="col-span-2 sm:col-span-3">
            <div class="text-[10px] uppercase font-bold text-slate-400">User Agent</div>
            <div class="font-mono text-[11px] text-slate-600 mt-0.5 break-all">{{ inspectedLog.user_agent || '—' }}</div>
          </div>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
          <div>
            <div class="text-[11px] font-bold uppercase tracking-wider text-rose-700 mb-1.5">Before State</div>
            <pre class="rounded-2xl bg-[#122020] text-[#f0f0f0] p-4 text-[11px] overflow-x-auto max-h-72">{{ formatJson(inspectedLog.before_data) }}</pre>
          </div>
          <div>
            <div class="text-[11px] font-bold uppercase tracking-wider text-[#2fa179] mb-1.5">After State</div>
            <pre class="rounded-2xl bg-[#122020] text-[#9efc65] p-4 text-[11px] overflow-x-auto max-h-72">{{ formatJson(inspectedLog.after_data) }}</pre>
          </div>
        </div>
      </div>
    </BaseModal>
  </div>
</template>
