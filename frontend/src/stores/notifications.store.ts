import { defineStore } from 'pinia';
import { ref } from 'vue';
import { libraryApi } from '@/services/api/library.api';
import { useAuthStore } from '@/stores/auth.store';
import type { AppNotification } from '@/types/library';

export const useNotificationsStore = defineStore('notifications', () => {
    const recentItems = ref<AppNotification[]>([]);
    const unreadCount = ref(0);
    const loading = ref(false);
    const markingAll = ref(false);

    async function fetchRecent(limit = 10): Promise<void> {
        const authStore = useAuthStore();
        const version = authStore.sessionVersion;
        loading.value = true;
        try {
            const res = await libraryApi.getNotifications({ per_page: limit });
            if (version !== authStore.sessionVersion || !authStore.isAuthenticated) return;
            recentItems.value = res.data || [];
            unreadCount.value = res.unread_count ?? 0;
        } finally {
            loading.value = false;
        }
    }

    function syncUnreadCount(count: number): void {
        unreadCount.value = Math.max(0, count);
    }

    async function markAsRead(id: string): Promise<void> {
        const res = await libraryApi.markNotificationRead(id);
        const now = new Date().toISOString();
        recentItems.value = recentItems.value.map((n) =>
            n.id === id ? { ...n, read_at: n.read_at || now } : n
        );
        if (typeof res.unread_count === 'number') {
            unreadCount.value = res.unread_count;
        } else {
            unreadCount.value = Math.max(0, unreadCount.value - 1);
        }
    }

    async function markAllAsRead(): Promise<void> {
        markingAll.value = true;
        try {
            await libraryApi.markAllNotificationsRead();
            const now = new Date().toISOString();
            recentItems.value = recentItems.value.map((n) => ({ ...n, read_at: n.read_at || now }));
            unreadCount.value = 0;
        } finally {
            markingAll.value = false;
        }
    }

    function reset(): void {
        recentItems.value = [];
        unreadCount.value = 0;
    }

    return {
        recentItems,
        unreadCount,
        loading,
        markingAll,
        fetchRecent,
        syncUnreadCount,
        markAsRead,
        markAllAsRead,
        reset,
    };
});
