import { ref } from 'vue';
import { createRouter, createWebHistory, type RouteRecordRaw } from 'vue-router';
import { useAuthStore } from '@/stores/auth.store';
import PortalLayout from '@/layouts/PortalLayout.vue';
import PublicLayout from '@/layouts/PublicLayout.vue';
import LoginView from '@/views/auth/LoginView.vue';
import type { RoleSlug } from '@/types/library';

export const isRouteNavigating = ref(false);
const CHUNK_RELOAD_KEY = 'folio_chunk_reload_attempted';

declare module 'vue-router' {
    interface RouteMeta {
        requiresAuth?: boolean;
        guestOnly?: boolean;
        roles?: RoleSlug[];
        title?: string;
    }
}

const routes: RouteRecordRaw[] = [
    // Public OPAC Portal Routes (Accessible to both guests and signed-in users)
    {
        path: '/',
        component: PublicLayout,
        children: [
            {
                path: '',
                name: 'public.home',
                component: () => import('@/views/public/PublicHomeView.vue'),
                meta: { title: 'Folio Public Catalog' },
            },
            {
                path: 'catalog',
                name: 'public.catalog',
                component: () => import('@/views/public/PublicCatalogView.vue'),
                meta: { title: 'Browse Public Catalog' },
            },
            {
                path: 'catalog/:id',
                name: 'public.book-detail',
                component: () => import('@/views/public/PublicBookDetailView.vue'),
                meta: { title: 'Book Details' },
            },
            {
                path: 'policies',
                name: 'public.policies',
                component: () => import('@/views/public/PublicPoliciesView.vue'),
                meta: { title: 'Library Policies & Hours' },
            },
        ],
    },

    // Authentication & Self-Registration Routes
    {
        path: '/login',
        name: 'auth.login',
        component: LoginView,
        meta: { guestOnly: true, title: 'Sign In' },
    },
    {
        path: '/register',
        name: 'auth.register',
        component: () => import('@/views/auth/RegisterView.vue'),
        meta: { guestOnly: true, title: 'Apply for Membership' },
    },
    {
        path: '/verify-email',
        name: 'auth.verify-email',
        component: () => import('@/views/auth/VerifyEmailView.vue'),
        meta: { title: 'Verify Email Address' },
    },
    {
        path: '/forgot-password',
        name: 'auth.forgot-password',
        component: () => import('@/views/auth/ForgotPasswordView.vue'),
        meta: { guestOnly: true, title: 'Forgot Password' },
    },
    {
        path: '/reset-password',
        name: 'auth.reset-password',
        component: () => import('@/views/auth/ResetPasswordView.vue'),
        meta: { guestOnly: true, title: 'Reset Password' },
    },

    // Administrator Portal Routes
    {
        path: '/admin',
        component: PortalLayout,
        meta: { requiresAuth: true, roles: ['admin'] },
        children: [
            { path: '', redirect: '/admin/dashboard' },
            {
                path: 'dashboard',
                name: 'admin.dashboard',
                component: () => import('@/views/admin/AdminDashboardView.vue'),
                meta: { title: 'Administrator Dashboard' },
            },
            {
                path: 'users',
                name: 'admin.users',
                component: () => import('@/views/admin/UsersManagementView.vue'),
                meta: { title: 'User Management' },
            },
            {
                path: 'roles',
                name: 'admin.roles',
                component: () => import('@/views/admin/RolesPermissionsView.vue'),
                meta: { title: 'Roles & Permissions' },
            },
            {
                path: 'books',
                name: 'admin.books',
                component: () => import('@/views/staff/BooksCatalogManageView.vue'),
                meta: { title: 'Book Catalog Management' },
            },
            {
                path: 'inventory',
                name: 'admin.inventory',
                component: () => import('@/views/staff/InventoryManagementView.vue'),
                meta: { title: 'Physical Inventory Management' },
            },
            {
                path: 'members',
                name: 'admin.members',
                component: () => import('@/views/staff/MembersManagementView.vue'),
                meta: { title: 'Member Management' },
            },
            {
                path: 'circulation',
                name: 'admin.circulation',
                component: () => import('@/views/staff/CirculationManagementView.vue'),
                meta: { title: 'Borrowing & Returning' },
            },
            {
                path: 'reservations',
                name: 'admin.reservations',
                component: () => import('@/views/staff/ReservationsManagementView.vue'),
                meta: { title: 'Reservations Queue' },
            },
            {
                path: 'fines',
                name: 'admin.fines',
                component: () => import('@/views/staff/FinesPaymentsView.vue'),
                meta: { title: 'Fines & Payments' },
            },
            {
                path: 'acquisitions',
                name: 'admin.acquisitions',
                component: () => import('@/views/staff/AcquisitionsManagementView.vue'),
                meta: { title: 'Acquisitions & Purchase Requests' },
            },
            {
                path: 'reports',
                name: 'admin.reports',
                component: () => import('@/views/staff/ReportsAnalyticsView.vue'),
                meta: { title: 'Reports & Analytics' },
            },
            {
                path: 'audit-logs',
                name: 'admin.audit-logs',
                component: () => import('@/views/admin/AuditLogsView.vue'),
                meta: { title: 'Audit Logs' },
            },
            {
                path: 'settings',
                name: 'admin.settings',
                component: () => import('@/views/admin/SystemSettingsView.vue'),
                meta: { title: 'System Settings' },
            },
            {
                path: 'notifications',
                name: 'admin.notifications',
                component: () => import('@/views/shared/NotificationsView.vue'),
                meta: { title: 'Notifications' },
            },
            {
                path: 'account',
                name: 'admin.account',
                component: () => import('@/views/shared/AccountSettingsView.vue'),
                meta: { title: 'Account & Security' },
            },
        ],
    },

    // Librarian Portal Routes
    {
        path: '/librarian',
        component: PortalLayout,
        meta: { requiresAuth: true, roles: ['librarian', 'admin'] },
        children: [
            { path: '', redirect: '/librarian/dashboard' },
            {
                path: 'dashboard',
                name: 'librarian.dashboard',
                component: () => import('@/views/librarian/LibrarianDashboardView.vue'),
                meta: { title: 'Librarian Dashboard' },
            },
            {
                path: 'catalog',
                name: 'librarian.catalog',
                component: () => import('@/views/staff/BooksCatalogManageView.vue'),
                meta: { title: 'Book Catalog' },
            },
            {
                path: 'members',
                name: 'librarian.members',
                component: () => import('@/views/staff/MembersManagementView.vue'),
                meta: { title: 'Member Registration' },
            },
            {
                path: 'circulation',
                name: 'librarian.circulation',
                component: () => import('@/views/staff/CirculationManagementView.vue'),
                meta: { title: 'Book Borrowing & Returning' },
            },
            {
                path: 'reservations',
                name: 'librarian.reservations',
                component: () => import('@/views/staff/ReservationsManagementView.vue'),
                meta: { title: 'Reservations Queue' },
            },
            {
                path: 'fines',
                name: 'librarian.fines',
                component: () => import('@/views/staff/FinesPaymentsView.vue'),
                meta: { title: 'Fines & Payments' },
            },
            {
                path: 'inventory',
                name: 'librarian.inventory',
                component: () => import('@/views/staff/InventoryManagementView.vue'),
                meta: { title: 'Physical Inventory' },
            },
            {
                path: 'acquisitions',
                name: 'librarian.acquisitions',
                component: () => import('@/views/staff/AcquisitionsManagementView.vue'),
                meta: { title: 'Acquisitions & Purchase Requests' },
            },
            {
                path: 'reports',
                name: 'librarian.reports',
                component: () => import('@/views/staff/ReportsAnalyticsView.vue'),
                meta: { title: 'Operational Reports' },
            },
            {
                path: 'notifications',
                name: 'librarian.notifications',
                component: () => import('@/views/shared/NotificationsView.vue'),
                meta: { title: 'Notifications' },
            },
            {
                path: 'account',
                name: 'librarian.account',
                component: () => import('@/views/shared/AccountSettingsView.vue'),
                meta: { title: 'Account & Security' },
            },
        ],
    },

    // Member Self-Service Portal Routes
    {
        path: '/member',
        component: PortalLayout,
        meta: { requiresAuth: true, roles: ['member'] },
        children: [
            { path: '', redirect: '/member/dashboard' },
            {
                path: 'dashboard',
                name: 'member.dashboard',
                component: () => import('@/views/member/MemberDashboardView.vue'),
                meta: { title: 'Member Dashboard' },
            },
            {
                path: 'books',
                name: 'member.books',
                component: () => import('@/views/member/BrowseBooksView.vue'),
                meta: { title: 'Browse & Search Books' },
            },
            {
                path: 'borrowings',
                name: 'member.borrowings',
                component: () => import('@/views/member/MyBorrowingsView.vue'),
                meta: { title: 'My Borrowings & History' },
            },
            {
                path: 'reservations',
                name: 'member.reservations',
                component: () => import('@/views/member/MyReservationsView.vue'),
                meta: { title: 'My Book Reservations' },
            },
            {
                path: 'fines',
                name: 'member.fines',
                component: () => import('@/views/member/MyFinesView.vue'),
                meta: { title: 'My Fines' },
            },
            {
                path: 'requests',
                name: 'member.requests',
                component: () => import('@/views/member/MyPurchaseRequestsView.vue'),
                meta: { title: 'My Purchase Requests' },
            },
            {
                path: 'notifications',
                name: 'member.notifications',
                component: () => import('@/views/shared/NotificationsView.vue'),
                meta: { title: 'Notifications' },
            },
            {
                path: 'profile',
                name: 'member.profile',
                component: () => import('@/views/member/ProfileManagementView.vue'),
                meta: { title: 'Profile Management' },
            },
        ],
    },

    // Catch-all 404 Route
    {
        path: '/:pathMatch(.*)*',
        name: 'not-found',
        component: () => import('@/views/NotFoundView.vue'),
        meta: { title: 'Page Not Found' },
    },
];

const router = createRouter({
    history: createWebHistory(),
    routes,
    scrollBehavior(to, from, savedPosition) {
        if (savedPosition) {
            return savedPosition;
        }
        if (to.hash) {
            return { el: to.hash, behavior: 'smooth' };
        }
        if (to.path === from.path) {
            return false;
        }
        return { left: 0, top: 0 };
    },
});

router.beforeEach(async (to, from) => {
    if (to.path !== from.path) {
        isRouteNavigating.value = true;
    }

    const authStore = useAuthStore();
    if (!authStore.initialized) {
        await authStore.initialize();
    }

    if (to.meta?.requiresAuth && !authStore.isAuthenticated) {
        return { path: '/login', query: { redirect: to.fullPath } };
    }

    if (to.meta?.guestOnly && authStore.isAuthenticated) {
        return { path: authStore.portalHomeRoute };
    }

    const allowedRoles = to.matched.flatMap((record) => record.meta?.roles || []);
    if (allowedRoles.length > 0 && (!authStore.roleSlug || !allowedRoles.includes(authStore.roleSlug))) {
        return { path: authStore.portalHomeRoute };
    }

    return true;
});

router.afterEach((to) => {
    isRouteNavigating.value = false;
    sessionStorage.removeItem(CHUNK_RELOAD_KEY);

    if (typeof document !== 'undefined') {
        const pageTitle = to.meta?.title;
        document.title = pageTitle
            ? pageTitle.includes('Folio')
                ? pageTitle
                : `${pageTitle} — Folio`
            : 'Folio — Library Management System';
    }
});

router.onError((error) => {
    isRouteNavigating.value = false;
    const message = error instanceof Error ? error.message : String(error);
    const isChunkError =
        message.includes('Failed to fetch dynamically imported module') ||
        message.includes('Importing a module script failed') ||
        message.includes('Loading chunk');

    if (isChunkError && typeof window !== 'undefined' && !sessionStorage.getItem(CHUNK_RELOAD_KEY)) {
        sessionStorage.setItem(CHUNK_RELOAD_KEY, '1');
        window.location.reload();
    }
});

export default router;
