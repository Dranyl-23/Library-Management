<script setup lang="ts">
import { onMounted, reactive, ref } from 'vue';
import { libraryApi } from '@/services/api/library.api';
import { useToastStore } from '@/stores/toast.store';
import { useFormatters } from '@/composables/useFormatters';
import BaseModal from '@/components/ui/BaseModal.vue';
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
    <div class="flex items-center justify-between">
      <div>
        <h2 class="text-xl font-bold text-slate-900">System Audit Trail</h2>
        <p class="text-sm text-slate-500">Immutable governance log of authentication, catalog, inventory, circulation, and financial actions.</p>
      </div>
      <button type="button" class="rounded-lg border border-slate-300 bg-white hover:bg-slate-50 px-3.5 py-2 text-xs font-semibold" @click="loadLogs(filters.page)">
        Refresh Logs
      </button>
    </div>

    <!-- Filter Bar -->
    <div class="bg-white rounded-xl border border-slate-200 p-4 flex flex-wrap items-end gap-3">
      <div class="flex-1 min-w-[200px]">
        <label class="block text-xs font-semibold text-slate-600 mb-1">Search Actor / Subject</label>
        <input
          v-model="filters.search"
          type="search"
          placeholder="Search actor name, email, action..."
          class="w-full rounded-lg border border-slate-300 px-3 py-1.5 text-sm"
          @keyup.enter="loadLogs(1)"
        />
      </div>
      <div>
        <label class="block text-xs font-semibold text-slate-600 mb-1">Action</label>
        <select v-model="filters.action" class="rounded-lg border border-slate-300 px-3 py-1.5 text-sm" @change="loadLogs(1)">
          <option value="">All Actions</option>
          <option v-for="act in commonActions" :key="act" :value="act">{{ act }}</option>
        </select>
      </div>
      <div>
        <label class="block text-xs font-semibold text-slate-600 mb-1">From Date</label>
        <input v-model="filters.from" type="date" class="rounded-lg border border-slate-300 px-3 py-1.5 text-sm" />
      </div>
      <div>
        <label class="block text-xs font-semibold text-slate-600 mb-1">To Date</label>
        <input v-model="filters.to" type="date" class="rounded-lg border border-slate-300 px-3 py-1.5 text-sm" />
      </div>
      <div class="flex items-center gap-2">
        <button type="button" class="rounded-lg bg-slate-900 text-white px-4 py-1.5 text-xs font-semibold" @click="loadLogs(1)">
          Filter
        </button>
        <button type="button" class="rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-xs font-semibold text-slate-700" @click="resetFilters">
          Reset
        </button>
      </div>
    </div>

    <div class="bg-white rounded-xl border border-slate-200 overflow-hidden">
      <div class="overflow-x-auto">
        <table class="w-full text-left border-collapse text-sm">
          <thead>
            <tr class="border-b border-slate-200 bg-slate-50 text-xs font-semibold uppercase text-slate-500">
              <th class="px-4 py-3">Timestamp</th>
              <th class="px-4 py-3">Actor</th>
              <th class="px-4 py-3">Action</th>
              <th class="px-4 py-3">Subject</th>
              <th class="px-4 py-3">IP Address</th>
              <th class="px-4 py-3 text-right">Details</th>
            </tr>
          </thead>
          <tbody class="divide-y divide-slate-200">
            <tr v-if="loading">
              <td colspan="6" class="px-4 py-8 text-center text-slate-400">Loading audit logs...</td>
            </tr>
            <tr v-else-if="!logs.length">
              <td colspan="6" class="px-4 py-8 text-center text-slate-500">No audit log events match your filter.</td>
            </tr>
            <tr v-for="log in logs" :key="log.id" class="hover:bg-slate-50">
              <td class="px-4 py-3 text-xs text-slate-600">{{ formatDateTime(log.created_at) }}</td>
              <td class="px-4 py-3 font-medium text-slate-900">
                {{ log.actor?.name || 'System / Guest' }}
                <div class="text-xs text-slate-500">{{ log.actor?.email || '' }}</div>
              </td>
              <td class="px-4 py-3">
                <span class="font-mono text-xs font-semibold rounded-md bg-slate-100 px-2 py-1 text-slate-800">
                  {{ log.action }}
                </span>
              </td>
              <td class="px-4 py-3 text-xs font-mono text-slate-600">
                {{ log.subject_type?.split('\\').pop() }} #{{ log.subject_id || '—' }}
              </td>
              <td class="px-4 py-3 text-xs font-mono text-slate-500">{{ log.ip_address || '127.0.0.1' }}</td>
              <td class="px-4 py-3 text-right">
                <button
                  type="button"
                  class="text-xs font-semibold text-[#991B1B] hover:underline cursor-pointer"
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
            <pre class="rounded-lg bg-slate-900 text-slate-100 p-3 text-[11px] overflow-x-auto max-h-72">{{ formatJson(inspectedLog.before_data) }}</pre>
          </div>
          <div>
            <div class="text-[11px] font-bold uppercase tracking-wider text-emerald-700 mb-1.5">After State</div>
            <pre class="rounded-lg bg-slate-900 text-slate-100 p-3 text-[11px] overflow-x-auto max-h-72">{{ formatJson(inspectedLog.after_data) }}</pre>
          </div>
        </div>
      </div>
    </BaseModal>
  </div>
</template>
