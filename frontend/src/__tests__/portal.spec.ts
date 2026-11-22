import { describe, it, expect, beforeEach } from 'vitest';
import { setActivePinia, createPinia } from 'pinia';
import { useAuthStore } from '@/stores/auth.store';
import { useFormatters } from '@/composables/useFormatters';

describe('Library Management Frontend Architecture Tests (TypeScript)', () => {
    beforeEach(() => {
        setActivePinia(createPinia());
        sessionStorage.clear();
    });

    it('resolves role portal home route accurately for admin, librarian, and member', () => {
        const authStore = useAuthStore();
        expect(authStore.isAuthenticated).toBe(false);
        expect(authStore.portalHomeRoute).toBe('/login');

        authStore.user = {
            id: 1,
            name: 'Admin',
            email: 'admin@library.local',
            status: 'active',
            role: { id: 1, name: 'Administrator', slug: 'admin', permissions: [] },
        };
        expect(authStore.isAdmin).toBe(true);
        expect(authStore.portalHomeRoute).toBe('/admin/dashboard');

        authStore.user = {
            id: 2,
            name: 'Librarian',
            email: 'librarian@library.local',
            status: 'active',
            role: { id: 2, name: 'Librarian', slug: 'librarian', permissions: ['catalog.manage'] },
        };
        expect(authStore.isLibrarian).toBe(true);
        expect(authStore.hasPermission('catalog.manage')).toBe(true);
        expect(authStore.hasPermission('fines.waive')).toBe(false);
        expect(authStore.portalHomeRoute).toBe('/librarian/dashboard');

        authStore.user = {
            id: 3,
            name: 'Member',
            email: 'member@library.local',
            status: 'active',
            role: { id: 3, name: 'Member', slug: 'member', permissions: ['catalog.view'] },
        };
        expect(authStore.isMember).toBe(true);
        expect(authStore.portalHomeRoute).toBe('/member/dashboard');
    });

    it('formats currency values in PHP decimal format accurately', () => {
        const { formatCurrency } = useFormatters();
        expect(formatCurrency('30.00')).toBe('₱30.00');
        expect(formatCurrency(1250.5)).toBe('₱1,250.50');
    });
});
