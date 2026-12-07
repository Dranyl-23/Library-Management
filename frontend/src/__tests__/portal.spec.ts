import { describe, it, expect, beforeEach, vi } from 'vitest';
import { mount, flushPromises } from '@vue/test-utils';
import { setActivePinia, createPinia } from 'pinia';
import { createRouter, createMemoryHistory } from 'vue-router';
import { useAuthStore } from '@/stores/auth.store';
import { useStaffBadgesStore } from '@/stores/staffBadges.store';
import { useNotificationsStore } from '@/stores/notifications.store';
import { useFormatters } from '@/composables/useFormatters';
import { libraryApi } from '@/services/api/library.api';
import PortalLayout from '@/layouts/PortalLayout.vue';

describe('Library Management Frontend Architecture Tests (TypeScript)', () => {
    beforeEach(() => {
        setActivePinia(createPinia());
        sessionStorage.clear();
        vi.restoreAllMocks();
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

    it('renders live sidebar pending approval badges for staff and flips active badge contrast', async () => {
        const pinia = createPinia();
        setActivePinia(pinia);

        const authStore = useAuthStore(pinia);
        authStore.user = {
            id: 1,
            name: 'Library Administrator',
            email: 'libraryadmin@g.edu.ph',
            status: 'active',
            role: { id: 1, name: 'Administrator', slug: 'admin', permissions: [] },
        };

        vi.spyOn(libraryApi, 'getPendingCounts').mockResolvedValue({
            data: {
                pending_members: 3,
                pending_verified_members: 2,
                pending_purchase_requests: 120,
            },
        });
        vi.spyOn(libraryApi, 'getNotifications').mockResolvedValue({
            data: [],
            unread_count: 4,
        });

        const router = createRouter({
            history: createMemoryHistory(),
            routes: [
                { path: '/admin/members', component: { template: '<div>Members</div>' }, meta: { title: 'Member Management' } },
                { path: '/:pathMatch(.*)*', component: { template: '<div>Other</div>' } },
            ],
        });
        await router.push('/admin/members');
        await router.isReady();

        const wrapper = mount(PortalLayout, {
            global: {
                plugins: [pinia, router],
                stubs: {
                    Teleport: true,
                    NotificationBell: { template: '<div />' },
                },
            },
        });

        const notificationsStore = useNotificationsStore(pinia);
        notificationsStore.syncUnreadCount(4);

        await flushPromises();

        const staffBadgesStore = useStaffBadgesStore(pinia);
        expect(staffBadgesStore.pendingMembers).toBe(3);

        const memberBadge = wrapper.find('[aria-label="3 pending membership approvals (2 email verified)"]');
        expect(memberBadge.exists()).toBe(true);
        expect(memberBadge.text()).toBe('3');
        expect(memberBadge.classes()).toContain('bg-ink');
        expect(memberBadge.classes()).toContain('text-lime');

        const acquisitionBadge = wrapper.find('[aria-label="120 pending purchase requests"]');
        expect(acquisitionBadge.exists()).toBe(true);
        expect(acquisitionBadge.text()).toBe('99+');
        expect(acquisitionBadge.classes()).toContain('bg-lime');
        expect(acquisitionBadge.classes()).toContain('text-ink');

        const notifBadge = wrapper.find('[aria-label="4 unread notifications"]');
        expect(notifBadge.exists()).toBe(true);
        expect(notifBadge.text()).toBe('4');

        wrapper.unmount();
    });
});
