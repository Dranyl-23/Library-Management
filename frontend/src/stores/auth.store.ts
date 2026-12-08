import { computed, ref } from 'vue';
import { defineStore } from 'pinia';
import { libraryApi } from '@/services/api/library.api';
import { getStoredAuthToken, setStoredAuthToken } from '@/services/api/client';
import { useNotificationsStore } from '@/stores/notifications.store';
import { useStaffBadgesStore } from '@/stores/staffBadges.store';
import { useToastStore } from '@/stores/toast.store';
import type { RoleSlug, User } from '@/types/library';

const STAFF_PORTAL_PERMISSIONS = [
    'reports.view',
    'circulation.view_all',
    'catalog.manage',
    'catalog.archive',
    'members.view',
    'members.manage',
    'inventory.view',
    'inventory.manage',
    'reservations.view_all',
    'reservations.manage',
    'fines.view_all',
    'fines.assess',
    'fines.collect_payment',
    'acquisitions.view',
    'acquisitions.manage',
    'users.view',
    'users.manage',
    'roles.manage',
    'settings.manage',
    'audit_logs.view',
] as const;

export const useAuthStore = defineStore('auth', () => {
    const user = ref<User | null>(null);
    const initialized = ref<boolean>(false);
    const loading = ref<boolean>(false);
    const sessionVersion = ref<number>(0);

    const isAuthenticated = computed<boolean>(() => Boolean(user.value));
    const roleSlug = computed<RoleSlug | null>(() => user.value?.role?.slug || null);
    const permissions = computed<string[]>(() => user.value?.role?.permissions || []);

    const isAdmin = computed<boolean>(() => roleSlug.value === 'admin');
    const isLibrarian = computed<boolean>(() => roleSlug.value === 'librarian');
    const isMember = computed<boolean>(() => roleSlug.value === 'member');

    function hasPermission(permissionSlug: string): boolean {
        if (isAdmin.value) return true;
        return permissions.value.includes(permissionSlug);
    }

    function hasAnyPermission(permissionSlugs: readonly string[]): boolean {
        if (isAdmin.value) return true;
        return permissionSlugs.some((slug) => permissions.value.includes(slug));
    }

    const isStaff = computed<boolean>(
        () => isAdmin.value || isLibrarian.value || hasAnyPermission(STAFF_PORTAL_PERMISSIONS)
    );

    const portalHomeRoute = computed<string>(() => {
        if (isAdmin.value) return '/admin/dashboard';
        if (isStaff.value) return '/librarian/dashboard';
        if (
            isMember.value ||
            hasAnyPermission(['circulation.view_own', 'fines.view_own', 'reservations.self', 'members.self'])
        ) {
            return '/member/dashboard';
        }
        if (isAuthenticated.value) return '/';
        return '/login';
    });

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
            sessionVersion.value += 1;
            useNotificationsStore().reset();
            useStaffBadgesStore().reset();
            setStoredAuthToken(payload.token);
            user.value = payload.user;
            initialized.value = true;
            return user.value;
        } finally {
            loading.value = false;
        }
    }

    function clearSession(): void {
        sessionVersion.value += 1;
        user.value = null;
        setStoredAuthToken(null);
        useNotificationsStore().reset();
        useStaffBadgesStore().reset();
        useToastStore().toasts.splice(0);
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
        const version = sessionVersion.value;
        const response = await libraryApi.me();
        if (version !== sessionVersion.value) return null;
        user.value = response.data || (response as unknown as User);
        return user.value;
    }

    return {
        user,
        initialized,
        loading,
        sessionVersion,
        isAuthenticated,
        roleSlug,
        permissions,
        isAdmin,
        isLibrarian,
        isMember,
        isStaff,
        portalHomeRoute,
        hasPermission,
        hasAnyPermission,
        initialize,
        login,
        logout,
        clearSession,
        refreshProfile,
    };
});
