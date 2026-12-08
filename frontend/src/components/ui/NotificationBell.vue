<script setup lang="ts">
import { computed, nextTick, onBeforeUnmount, onMounted, ref } from 'vue';
import { getActivePinia } from 'pinia';
import { libraryApi } from '@/services/api/library.api';
import { useFormatters } from '@/composables/useFormatters';
import { useAuthStore } from '@/stores/auth.store';
import { useNotificationsStore } from '@/stores/notifications.store';
import LoadingSpinner from '@/components/ui/LoadingSpinner.vue';
import type { AppNotification } from '@/types/library';

const { formatDateTime } = useFormatters();
const activePinia = getActivePinia();
const authStore = activePinia ? useAuthStore(activePinia) : null;
const notificationsStore = activePinia ? useNotificationsStore(activePinia) : null;

const open = ref(false);
const localLoading = ref(false);
const localMarkingAll = ref(false);
const markingId = ref<string | null>(null);
const localNotifications = ref<AppNotification[]>([]);
const localUnreadCount = ref(0);
const containerRef = ref<HTMLElement | null>(null);
const triggerRef = ref<HTMLButtonElement | null>(null);
const panelRef = ref<HTMLElement | null>(null);
const panelStyle = ref<Record<string, string>>({});
let pollTimer: number | null = null;

function updatePanelPosition() {
  if (typeof window === 'undefined' || !triggerRef.value) return;
  const rect = triggerRef.value.getBoundingClientRect();
  const edgePad = 12;
  const viewportWidth = window.innerWidth;
  const panelWidth = Math.min(384, viewportWidth - edgePad * 2);
  const left = Math.max(edgePad, Math.min(rect.right - panelWidth, viewportWidth - panelWidth - edgePad));
  const top = Math.min(rect.bottom + 8, window.innerHeight - 120);

  panelStyle.value = {
    top: `${Math.max(edgePad, top)}px`,
    left: `${left}px`,
    width: `${panelWidth}px`,
    zIndex: '9998',
  };
}

const notifications = computed(() =>
  notificationsStore ? notificationsStore.recentItems : localNotifications.value
);
const unreadCount = computed(() =>
  notificationsStore ? notificationsStore.unreadCount : localUnreadCount.value
);
const loading = computed(() =>
  notificationsStore ? notificationsStore.loading : localLoading.value
);
const markingAll = computed(() =>
  notificationsStore ? notificationsStore.markingAll : localMarkingAll.value
);

const allNotificationsRoute = computed(() => {
  if (authStore?.isAdmin) return '/admin/notifications';
  if (authStore?.isStaff) return '/librarian/notifications';
  return '/member/notifications';
});

async function fetchNotifications() {
  if (notificationsStore) {
    try {
      await notificationsStore.fetchRecent(10);
    } catch {
      // Keep bell silent on background refresh failure
    }
    return;
  }

  localLoading.value = true;
  try {
    const res = await libraryApi.getNotifications({ per_page: 10 });
    localNotifications.value = res.data || [];
    localUnreadCount.value = res.unread_count ?? 0;
  } catch {
    // Keep bell silent on background refresh failure
  } finally {
    localLoading.value = false;
  }
}

async function toggleOpen() {
  open.value = !open.value;
  if (open.value) {
    updatePanelPosition();
    await nextTick();
    updatePanelPosition();
    await fetchNotifications();
  }
}

async function markRead(item: AppNotification) {
  if (item.read_at || markingId.value === item.id) return;
  markingId.value = item.id;
  try {
    if (notificationsStore) {
      await notificationsStore.markAsRead(item.id);
    } else {
      await libraryApi.markNotificationRead(item.id);
      item.read_at = new Date().toISOString();
      localUnreadCount.value = Math.max(0, localUnreadCount.value - 1);
    }
  } catch {
    // ignore
  } finally {
    markingId.value = null;
  }
}

async function markAllRead() {
  if (markingAll.value) return;
  try {
    if (notificationsStore) {
      await notificationsStore.markAllAsRead();
    } else {
      localMarkingAll.value = true;
      await libraryApi.markAllNotificationsRead();
      const now = new Date().toISOString();
      localNotifications.value = localNotifications.value.map((n) => ({ ...n, read_at: n.read_at || now }));
      localUnreadCount.value = 0;
    }
  } catch {
    // ignore
  } finally {
    localMarkingAll.value = false;
  }
}

function handleDocumentClick(event: MouseEvent) {
  const target = event.target as Node;
  if (
    open.value &&
    containerRef.value &&
    !containerRef.value.contains(target) &&
    (!panelRef.value || !panelRef.value.contains(target))
  ) {
    open.value = false;
  }
}

function handleViewportUpdate() {
  if (open.value) updatePanelPosition();
}

onMounted(() => {
  fetchNotifications();
  document.addEventListener('click', handleDocumentClick);
  window.addEventListener('resize', handleViewportUpdate);
  window.addEventListener('scroll', handleViewportUpdate, true);
  pollTimer = window.setInterval(() => {
    if (!document.hidden && (!authStore || authStore.isAuthenticated)) {
      fetchNotifications();
    }
  }, 60000);
});

onBeforeUnmount(() => {
  document.removeEventListener('click', handleDocumentClick);
  window.removeEventListener('resize', handleViewportUpdate);
  window.removeEventListener('scroll', handleViewportUpdate, true);
  if (pollTimer !== null) {
    window.clearInterval(pollTimer);
  }
});
</script>

<template>
  <div ref="containerRef" class="relative shrink-0" @keydown.esc="open = false">
    <button
      ref="triggerRef"
      type="button"
      class="relative inline-flex items-center justify-center rounded-full border border-black/10 bg-surface hover:bg-[#eaeaea] w-9 h-9 text-ink transition-colors cursor-pointer"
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
        class="absolute -top-1 -right-1 inline-flex items-center justify-center min-w-4.5 h-4.5 px-1 rounded-full bg-lime text-[10px] font-bold text-ink ring-2 ring-white"
      >
        {{ unreadCount > 99 ? '99+' : unreadCount }}
      </span>
    </button>

    <Teleport to="body">
      <Transition
        enter-active-class="transition duration-150 ease-out"
        enter-from-class="opacity-0 scale-95 -translate-y-1"
        enter-to-class="opacity-100 scale-100 translate-y-0"
        leave-active-class="transition duration-100 ease-in"
        leave-from-class="opacity-100 scale-100 translate-y-0"
        leave-to-class="opacity-0 scale-95 -translate-y-1"
      >
        <div
          v-if="open"
          ref="panelRef"
          :style="panelStyle"
          class="fixed rounded-[20px] bg-white border border-black/10 shadow-[0_20px_50px_rgba(11,11,12,0.16)] overflow-hidden"
          role="region"
          aria-label="Notifications list"
          @keydown.esc="open = false"
        >
          <div class="px-4 py-3 border-b border-black/[0.07] bg-[#f7f7f7] flex items-center justify-between gap-2">
            <span class="text-xs font-bold uppercase tracking-wider text-ink">Notifications</span>
            <button
              v-if="unreadCount > 0"
              type="button"
              :disabled="markingAll"
              class="inline-flex items-center gap-1.5 text-xs font-semibold text-forest hover:underline whitespace-nowrap shrink-0 disabled:opacity-50 cursor-pointer"
              @click="markAllRead"
            >
              <LoadingSpinner v-if="markingAll" size-class="w-3 h-3" />
              <span>{{ markingAll ? 'Marking...' : 'Mark all read' }}</span>
            </button>
          </div>

          <div class="max-h-80 overflow-y-auto divide-y divide-black/6">
            <div v-if="loading && !notifications.length" class="p-4 space-y-3" aria-hidden="true">
              <div v-for="i in 3" :key="i" class="space-y-1.5">
                <div class="h-3 w-2/3 rounded-full skeleton-shimmer" />
                <div class="h-2.5 w-5/6 rounded-full skeleton-shimmer" />
              </div>
            </div>
            <div v-else-if="!notifications.length" class="p-6 text-center text-xs text-ink-muted">
              You have no notifications yet.
            </div>
            <template v-else>
              <button
                v-for="item in notifications"
                :key="item.id"
                type="button"
                :disabled="markingId === item.id"
                class="w-full text-left px-4 py-3 hover:bg-surface transition-colors flex items-start gap-2.5 disabled:opacity-60 cursor-pointer"
                :class="item.read_at ? 'bg-white' : 'bg-lime/15'"
                @click="markRead(item)"
              >
                <span
                  class="mt-1.5 w-2 h-2 rounded-full shrink-0"
                  :class="item.read_at ? 'bg-black/20' : 'bg-ink'"
                  aria-hidden="true"
                />
                <div class="min-w-0 flex-1">
                  <div class="text-xs font-semibold text-ink">{{ item.title }}</div>
                  <p class="text-xs text-ink-muted mt-0.5 leading-snug">{{ item.message }}</p>
                  <div class="text-[11px] text-ink-muted mt-1">{{ formatDateTime(item.created_at) }}</div>
                </div>
              </button>
            </template>
          </div>

          <div class="px-4 py-2.5 border-t border-black/[0.07] bg-[#f7f7f7] text-center">
            <RouterLink
              :to="allNotificationsRoute"
              class="text-xs font-semibold text-ink hover:underline"
              @click="open = false"
            >
              View all notifications &rarr;
            </RouterLink>
          </div>
        </div>
      </Transition>
    </Teleport>
  </div>
</template>
