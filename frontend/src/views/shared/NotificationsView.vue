<script setup lang="ts">
import { onMounted, ref } from 'vue';
import { libraryApi } from '@/services/api/library.api';
import { useToastStore } from '@/stores/toast.store';
import { useFormatters } from '@/composables/useFormatters';
import PaginationBar from '@/components/shared/PaginationBar.vue';
import type { AppNotification, PaginationMeta } from '@/types/library';

const toastStore = useToastStore();
const { formatDateTime } = useFormatters();

const loading = ref(true);
const notifications = ref<AppNotification[]>([]);
const meta = ref<PaginationMeta | undefined>();
const unreadCount = ref(0);
const unreadOnly = ref(false);

async function fetchNotifications(page = 1) {
  loading.value = true;
  try {
    const res = await libraryApi.getNotifications({
      page,
      per_page: 20,
      unread_only: unreadOnly.value ? 1 : undefined,
    });
    notifications.value = res.data || [];
    meta.value = res.meta;
    unreadCount.value = res.unread_count ?? 0;
  } catch (err: any) {
    toastStore.error(err.message || 'Unable to load notifications.');
  } finally {
    loading.value = false;
  }
}

async function markRead(item: AppNotification) {
  if (item.read_at) return;
  try {
    await libraryApi.markNotificationRead(item.id);
    item.read_at = new Date().toISOString();
    unreadCount.value = Math.max(0, unreadCount.value - 1);
  } catch (err: any) {
    toastStore.error(err.message || 'Unable to mark notification as read.');
  }
}

async function markAllRead() {
  try {
    await libraryApi.markAllNotificationsRead();
    const now = new Date().toISOString();
    notifications.value = notifications.value.map((n) => ({ ...n, read_at: n.read_at || now }));
    unreadCount.value = 0;
    toastStore.success('All notifications marked as read.');
    if (unreadOnly.value) {
      await fetchNotifications(1);
    }
  } catch (err: any) {
    toastStore.error(err.message || 'Unable to mark all as read.');
  }
}

onMounted(() => fetchNotifications(1));
</script>

<template>
  <div class="space-y-6">
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
      <div>
        <h2 class="text-xl font-bold text-[#0F172A]">Notification Center</h2>
        <p class="text-xs text-slate-500 mt-0.5">
          Circulation alerts, due-soon reminders, reservation pickup holds, and purchase request updates.
        </p>
      </div>
      <div class="flex items-center gap-3">
        <label class="inline-flex items-center gap-2 text-xs font-medium text-slate-700 cursor-pointer">
          <input v-model="unreadOnly" type="checkbox" class="rounded border-slate-300" @change="fetchNotifications(1)" />
          <span>Unread only ({{ unreadCount }})</span>
        </label>
        <button
          v-if="unreadCount > 0"
          type="button"
          class="rounded-lg bg-[#991B1B] hover:bg-[#7F1D1D] text-white px-3.5 py-2 text-xs font-semibold cursor-pointer"
          @click="markAllRead"
        >
          Mark All Read
        </button>
      </div>
    </div>

    <div class="rounded-xl bg-white border border-slate-200 shadow-xs overflow-hidden divide-y divide-slate-100">
      <div v-if="loading" class="p-10 text-center text-sm text-slate-400">Loading notifications...</div>
      <div v-else-if="!notifications.length" class="p-10 text-center text-sm text-slate-500">
        {{ unreadOnly ? 'No unread notifications right now.' : 'You have no notifications yet.' }}
      </div>
      <div
        v-for="item in notifications"
        :key="item.id"
        class="p-4 sm:px-6 flex items-start justify-between gap-4 transition-colors"
        :class="item.read_at ? 'bg-white' : 'bg-rose-50/40'"
      >
        <div class="flex items-start gap-3 min-w-0">
          <span
            class="mt-1.5 w-2.5 h-2.5 rounded-full shrink-0"
            :class="item.read_at ? 'bg-slate-300' : 'bg-[#991B1B]'"
          />
          <div class="min-w-0">
            <div class="flex flex-wrap items-center gap-2">
              <h3 class="text-sm font-bold text-slate-900">{{ item.title }}</h3>
              <span class="rounded bg-slate-100 text-slate-600 px-2 py-0.5 text-[10px] font-semibold uppercase">
                {{ item.category.replace(/_/g, ' ') }}
              </span>
            </div>
            <p class="text-xs text-slate-600 mt-1 leading-relaxed">{{ item.message }}</p>
            <div class="text-[11px] text-slate-400 mt-1.5">{{ formatDateTime(item.created_at) }}</div>
          </div>
        </div>

        <button
          v-if="!item.read_at"
          type="button"
          class="shrink-0 rounded-md border border-slate-300 hover:bg-slate-50 px-2.5 py-1 text-xs font-semibold text-slate-700 cursor-pointer"
          @click="markRead(item)"
        >
          Mark Read
        </button>
      </div>
    </div>

    <PaginationBar v-if="meta && meta.last_page > 1" :meta="meta" @change="fetchNotifications" />
  </div>
</template>
