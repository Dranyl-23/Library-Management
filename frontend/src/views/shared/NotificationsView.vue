<script setup lang="ts">
import { onMounted, ref } from 'vue';
import { libraryApi } from '@/services/api/library.api';
import { useToastStore } from '@/stores/toast.store';
import { useNotificationsStore } from '@/stores/notifications.store';
import { useFormatters } from '@/composables/useFormatters';
import PaginationBar from '@/components/shared/PaginationBar.vue';
import CustomCheckbox from '@/components/ui/CustomCheckbox.vue';
import LoadingSpinner from '@/components/ui/LoadingSpinner.vue';
import EmptyState from '@/components/ui/EmptyState.vue';
import type { AppNotification, PaginationMeta } from '@/types/library';

const toastStore = useToastStore();
const notificationsStore = useNotificationsStore();
const { formatDateTime } = useFormatters();

const loading = ref(true);
const loadError = ref('');
const markingAll = ref(false);
const markingId = ref<string | null>(null);
const notifications = ref<AppNotification[]>([]);
const meta = ref<PaginationMeta | undefined>();
const unreadCount = ref(0);
const unreadOnly = ref(false);
const currentPage = ref(1);

async function fetchNotifications(page = 1) {
  loading.value = true;
  loadError.value = '';
  currentPage.value = page;
  try {
    const res = await libraryApi.getNotifications({
      page,
      per_page: 20,
      unread_only: unreadOnly.value ? 1 : undefined,
    });
    notifications.value = res.data || [];
    meta.value = res.meta;
    unreadCount.value = res.unread_count ?? 0;
    notificationsStore.syncUnreadCount(unreadCount.value);
  } catch (err: any) {
    loadError.value = err?.message || 'Unable to load notifications.';
    toastStore.error(loadError.value);
  } finally {
    loading.value = false;
  }
}

async function markRead(item: AppNotification) {
  if (item.read_at || markingId.value === item.id) return;
  markingId.value = item.id;
  try {
    await notificationsStore.markAsRead(item.id);
    item.read_at = new Date().toISOString();
    unreadCount.value = notificationsStore.unreadCount;
  } catch (err: any) {
    toastStore.error(err.message || 'Unable to mark notification as read.');
  } finally {
    markingId.value = null;
  }
}

async function markAllRead() {
  if (markingAll.value) return;
  markingAll.value = true;
  try {
    await notificationsStore.markAllAsRead();
    const now = new Date().toISOString();
    notifications.value = notifications.value.map((n) => ({ ...n, read_at: n.read_at || now }));
    unreadCount.value = 0;
    toastStore.success('All notifications marked as read.');
    if (unreadOnly.value) {
      await fetchNotifications(1);
    }
  } catch (err: any) {
    toastStore.error(err.message || 'Unable to mark all as read.');
  } finally {
    markingAll.value = false;
  }
}

onMounted(() => fetchNotifications(1));
</script>

<template>
  <div class="space-y-6">
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
      <div>
        <h2 class="font-display text-2xl font-semibold text-ink">Notification Center</h2>
        <p class="text-xs text-ink-muted mt-0.5">
          Circulation alerts, due-soon reminders, reservation pickup holds, and purchase request updates.
        </p>
      </div>
      <div class="flex flex-wrap items-center gap-3">
        <CustomCheckbox
          v-model="unreadOnly"
          :label="`Unread only (${unreadCount})`"
          pill
          @change="fetchNotifications(1)"
        />
        <button
          v-if="unreadCount > 0"
          type="button"
          :disabled="markingAll"
          class="btn-overtake-dark px-4 py-2 text-xs"
          @click="markAllRead"
        >
          <LoadingSpinner v-if="markingAll" size-class="w-3.5 h-3.5 text-lime" />
          <span>{{ markingAll ? 'Marking...' : 'Mark All Read' }}</span>
        </button>
      </div>
    </div>

    <div class="card-editorial overflow-hidden divide-y divide-black/6">
      <div v-if="loading" class="p-6 space-y-4" aria-hidden="true">
        <div v-for="i in 5" :key="`notif-sk-${i}`" class="flex items-start gap-3">
          <div class="w-2.5 h-2.5 mt-1.5 rounded-full skeleton-shimmer shrink-0" />
          <div class="flex-1 space-y-2">
            <div class="h-4 w-1/3 rounded-full skeleton-shimmer" />
            <div class="h-3 w-3/4 rounded-full skeleton-shimmer" />
            <div class="h-2.5 w-28 rounded-full skeleton-shimmer" />
          </div>
        </div>
      </div>

      <EmptyState
        v-else-if="loadError"
        variant="error"
        title="Unable to load notifications"
        :description="loadError"
        action-label="Retry"
        @action="fetchNotifications(currentPage)"
      />

      <EmptyState
        v-else-if="!notifications.length"
        :title="unreadOnly ? 'All caught up!' : 'No notifications yet'"
        :description="
          unreadOnly
            ? 'You have no unread notifications right now.'
            : 'Circulation reminders, reservation updates, and acquisition notices will appear here.'
        "
        :action-label="unreadOnly ? 'Show All Notifications' : ''"
        @action="unreadOnly = false; fetchNotifications(1)"
      />

      <template v-else>
        <div
          v-for="item in notifications"
          :key="item.id"
          class="p-4 sm:px-6 sm:py-5 flex flex-col sm:flex-row sm:items-start justify-between gap-3 sm:gap-4 transition-colors"
          :class="item.read_at ? 'bg-white' : 'bg-lime/15'"
        >
          <div class="flex items-start gap-3 min-w-0">
            <span
              class="mt-1.5 w-2.5 h-2.5 rounded-full shrink-0"
              :class="item.read_at ? 'bg-black/15' : 'bg-forest ring-2 ring-lime'"
              aria-hidden="true"
            />
            <div class="min-w-0">
              <div class="flex flex-wrap items-center gap-2">
                <h3 class="font-display text-sm font-semibold text-ink">{{ item.title }}</h3>
                <span class="rounded-full bg-surface border border-black/6 text-ink-muted px-2.5 py-0.5 text-[10px] font-semibold uppercase whitespace-nowrap">
                  {{ item.category.replace(/_/g, ' ') }}
                </span>
              </div>
              <p class="text-xs text-ink-muted mt-1 leading-relaxed">{{ item.message }}</p>
              <div class="text-[11px] text-ink-muted mt-1.5">{{ formatDateTime(item.created_at) }}</div>
            </div>
          </div>

          <button
            v-if="!item.read_at"
            type="button"
            :disabled="markingId === item.id"
            class="self-end sm:self-start shrink-0 btn-overtake-outline px-3 py-1 text-xs disabled:opacity-50"
            @click="markRead(item)"
          >
            <LoadingSpinner v-if="markingId === item.id" size-class="w-3 h-3" />
            <span>{{ markingId === item.id ? 'Saving...' : 'Mark Read' }}</span>
          </button>
        </div>
      </template>
    </div>

    <PaginationBar v-if="meta && meta.last_page > 1" :meta="meta" @change="fetchNotifications" />
  </div>
</template>
