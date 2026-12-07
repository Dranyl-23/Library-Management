import { computed, ref } from 'vue';
import { defineStore } from 'pinia';
import { libraryApi } from '@/services/api/library.api';
import { getStoredAuthToken, setStoredAuthToken } from '@/services/api/client';
import { useNotificationsStore } from '@/stores/notifications.store';
import { useStaffBadgesStore } from '@/stores/staffBadges.store';
import type { RoleSlug, User } from '@/types/library';

export const useAuthStore = defineStore('auth', () => {
    const user = ref<User | null>(null);
    const initialized = ref<boolean>(false);
    const loading = ref<boolean>(false);

    const isAuthenticated = computed<boolean>(() => Boolean(user.value));
    const roleSlug = computed<RoleSlug | null>(() => user.value?.role?.slug || null);
    const permissions = computed<string[]>(() => user.value?.role?.permissions || []);

    const isAdmin = computed<boolean>(() => roleSlug.value === 'admin');
    const isLibrarian = computed<boolean>(() => roleSlug.value === 'librarian');
    const isMember = computed<boolean>(() => roleSlug.value === 'member');
    const isStaff = computed<boolean>(() => isAdmin.value || isLibrarian.value);

    const portalHomeRoute = computed<string>(() => {
        if (isAdmin.value) return '/admin/dashboard';
        if (isLibrarian.value) return '/librarian/dashboard';
        if (isMember.value) return '/member/dashboard';
        return '/login';
    });

    function hasPermission(permissionSlug: string): boolean {
        if (isAdmin.value) return true;
        return permissions.value.includes(permissionSlug);
    }

    async function initialize(): Promise<void> {
        if (initialized.value) return;
        const token = getStoredAuthToken();
        if (!token) {
            initialized.value = true;
            return;
        }
        try {
            const response = await libraryApi.me();
            user.value = response.data || (response as unknown as User);
        } catch {
            user.value = null;
            setStoredAuthToken(null);
        } finally {
            initialized.value = true;
        }
    }

    async function login(credentials: { email: string; password: string; device_name?: string }): Promise<User> {
        loading.value = true;
        try {
            const response = await libraryApi.login(credentials);
            const payload = response.data;
            setStoredAuthToken(payload.token);
            user.value = payload.user;
            initialized.value = true;
            return user.value;
        } finally {
            loading.value = false;
        }
    }

    function clearSession(): void {
        user.value = null;
        setStoredAuthToken(null);
        useNotificationsStore().reset();
        useStaffBadgesStore().reset();
    }

    async function logout(): Promise<void> {
        try {
            await libraryApi.logout();
        } catch {
            // Clear local session regardless of server error
        } finally {
            clearSession();
        }
    }

    async function refreshProfile(): Promise<User | null> {
        const response = await libraryApi.me();
        user.value = response.data || (response as unknown as User);
        return user.value;
    }

    return {
        user,
        initialized,
        loading,
        isAuthenticated,
        roleSlug,
        permissions,
        isAdmin,
        isLibrarian,
        isMember,
        isStaff,
        portalHomeRoute,
        hasPermission,
        initialize,
        login,
        logout,
        clearSession,
        refreshProfile,
    };
});
