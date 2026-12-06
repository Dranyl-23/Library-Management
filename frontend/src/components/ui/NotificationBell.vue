<script setup lang="ts">
import { computed, onBeforeUnmount, onMounted, ref } from 'vue';
import { getActivePinia } from 'pinia';
import { libraryApi } from '@/services/api/library.api';
import { useFormatters } from '@/composables/useFormatters';
import { useAuthStore } from '@/stores/auth.store';
import type { AppNotification } from '@/types/library';

const { formatDateTime } = useFormatters();
const authStore = getActivePinia() ? useAuthStore() : null;
const open = ref(false);
const loading = ref(false);
const notifications = ref<AppNotification[]>([]);
const unreadCount = ref(0);
const containerRef = ref<HTMLElement | null>(null);
let pollTimer: number | null = null;

const allNotificationsRoute = computed(() => {
  if (authStore?.isAdmin) return '/admin/notifications';
  if (authStore?.isLibrarian) return '/librarian/notifications';
  return '/member/notifications';
});

async function fetchNotifications() {
  loading.value = true;
  try {
    const res = await libraryApi.getNotifications({ per_page: 10 });
    notifications.value = res.data || [];
    unreadCount.value = res.unread_count ?? 0;
  } catch {
    // Keep bell silent on background refresh failure
  } finally {
    loading.value = false;
  }
}

async function toggleOpen() {
  open.value = !open.value;
  if (open.value) {
    await fetchNotifications();
  }
}

async function markRead(item: AppNotification) {
  if (item.read_at) return;
  try {
    await libraryApi.markNotificationRead(item.id);
    item.read_at = new Date().toISOString();
    unreadCount.value = Math.max(0, unreadCount.value - 1);
  } catch {
    // ignore
  }
}

async function markAllRead() {
  try {
    await libraryApi.markAllNotificationsRead();
    const now = new Date().toISOString();
    notifications.value = notifications.value.map((n) => ({ ...n, read_at: n.read_at || now }));
    unreadCount.value = 0;
  } catch {
    // ignore
  }
}

function handleDocumentClick(event: MouseEvent) {
  if (open.value && containerRef.value && !containerRef.value.contains(event.target as Node)) {
    open.value = false;
  }
}

onMounted(() => {
  fetchNotifications();
  document.addEventListener('click', handleDocumentClick);
  pollTimer = window.setInterval(() => {
    if (!document.hidden && (!authStore || authStore.isAuthenticated)) {
      fetchNotifications();
    }
  }, 60000);
});

onBeforeUnmount(() => {
  document.removeEventListener('click', handleDocumentClick);
  if (pollTimer !== null) {
    window.clearInterval(pollTimer);
  }
});
</script>

<template>
  <div ref="containerRef" class="relative" @keydown.esc="open = false">
    <button
      type="button"
      class="relative inline-flex items-center justify-center rounded-full border border-black/10 bg-[#f5f5f5] hover:bg-[#eaeaea] w-9 h-9 text-[#0b0b0c] transition-colors cursor-pointer"
      :aria-label="unreadCount > 0 ? `Notifications (${unreadCount} unread)` : 'Notifications'"
      :aria-expanded="open"
      aria-haspopup="true"
      @click="toggleOpen"
    >
      <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
        <path stroke-linecap="round" stroke-linejoin="round" d="M14.857 17.082a23.848 23.848 0 0 0 5.454-1.31A8.967 8.967 0 0 1 18 9.75V9A6 6 0 0 0 6 9v.75a8.967 8.967 0 0 1-2.312 6.022c1.733.64 3.56 1.085 5.455 1.31m5.714 0a24.255 24.255 0 0 1-5.714 0m5.714 0a3 3 0 1 1-5.714 0" />
      </svg>
      <span
        v-if="unreadCount > 0"
        class="absolute -top-1 -right-1 inline-flex items-center justify-center min-w-[18px] h-[18px] px-1 rounded-full bg-[#9efc65] text-[10px] font-bold text-[#0b0b0c] ring-2 ring-white"
      >
        {{ unreadCount > 99 ? '99+' : unreadCount }}
      </span>
    </button>

    <div
      v-if="open"
      class="absolute right-0 mt-2 w-80 sm:w-96 rounded-[20px] bg-white border border-black/10 shadow-[0_20px_50px_rgba(11,11,12,0.16)] z-40 overflow-hidden"
      role="region"
      aria-label="Notifications list"
    >
      <div class="px-4 py-3 border-b border-black/[0.07] bg-[#f7f7f7] flex items-center justify-between">
        <span class="text-xs font-bold uppercase tracking-wider text-[#0b0b0c]">Notifications</span>
        <button
          v-if="unreadCount > 0"
          type="button"
          class="text-xs font-semibold text-[#122020] hover:underline cursor-pointer"
          @click="markAllRead"
        >
          Mark all read
        </button>
      </div>

      <div class="max-h-80 overflow-y-auto divide-y divide-black/[0.06]">
        <div v-if="loading && !notifications.length" class="p-4 text-center text-xs text-[#6a6e6e]">
          Loading notifications...
        </div>
        <div v-else-if="!notifications.length" class="p-6 text-center text-xs text-[#6a6e6e]">
          You have no notifications yet.
        </div>
        <button
          v-for="item in notifications"
          :key="item.id"
          type="button"
          class="w-full text-left px-4 py-3 hover:bg-[#f5f5f5] transition-colors flex items-start gap-2.5 cursor-pointer"
          :class="item.read_at ? 'bg-white' : 'bg-[#9efc65]/15'"
          @click="markRead(item)"
        >
          <span
            class="mt-1.5 w-2 h-2 rounded-full shrink-0"
            :class="item.read_at ? 'bg-neutral-300' : 'bg-[#0b0b0c]'"
            aria-hidden="true"
          />
          <div class="min-w-0 flex-1">
            <div class="text-xs font-semibold text-[#0b0b0c]">{{ item.title }}</div>
            <p class="text-xs text-[#6a6e6e] mt-0.5 leading-snug">{{ item.message }}</p>
            <div class="text-[11px] text-neutral-400 mt-1">{{ formatDateTime(item.created_at) }}</div>
          </div>
        </button>
      </div>

      <div class="px-4 py-2.5 border-t border-black/[0.07] bg-[#f7f7f7] text-center">
        <RouterLink
          :to="allNotificationsRoute"
          class="text-xs font-semibold text-[#0b0b0c] hover:underline"
          @click="open = false"
        >
          View all notifications &rarr;
        </RouterLink>
      </div>
    </div>
  </div>
</template>
