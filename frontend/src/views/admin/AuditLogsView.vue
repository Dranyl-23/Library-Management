<script setup lang="ts">
import { onMounted, ref } from 'vue';
import { libraryApi } from '@/services/api/library.api';
import { useFormatters } from '@/composables/useFormatters';

const { formatDateTime } = useFormatters();
const logs = ref<any[]>([]);
const loading = ref(true);

async function loadLogs() {
  loading.value = true;
  try {
    const res = await libraryApi.getAuditLogs({ per_page: 50 });
    logs.value = res.data || [];
  } finally {
    loading.value = false;
  }
}

onMounted(loadLogs);
</script>

<template>
  <div class="space-y-5">
    <div class="flex items-center justify-between">
      <div>
        <h2 class="text-xl font-bold text-slate-900">System Audit Trail</h2>
        <p class="text-sm text-slate-500">Immutable governance log of authentication, catalog, inventory, circulation, and financial actions.</p>
      </div>
      <button type="button" class="rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-xs font-semibold" @click="loadLogs">
        Refresh Logs
      </button>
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
            </tr>
          </thead>
          <tbody class="divide-y divide-slate-200">
            <tr v-if="loading">
              <td colspan="5" class="px-4 py-8 text-center text-slate-400">Loading audit logs...</td>
            </tr>
            <tr v-else-if="!logs.length">
              <td colspan="5" class="px-4 py-8 text-center text-slate-500">No audit log events found.</td>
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
            </tr>
          </tbody>
        </table>
      </div>
    </div>
  </div>
</template>
