import { describe, it, expect, beforeEach, vi } from 'vitest';
import { setActivePinia, createPinia } from 'pinia';
import type { RouteLocationNormalized } from 'vue-router';
import router from '@/router';
import { useAuthStore } from '@/stores/auth.store';
import apiClient, {
    getStoredAuthToken,
    registerUnauthorizedHandler,
    setStoredAuthToken,
} from '@/services/api/client';

describe('Router Guards and API Client Interceptors', () => {
    beforeEach(async () => {
        setActivePinia(createPinia());
        sessionStorage.clear();
        window.scrollTo = vi.fn();
        registerUnauthorizedHandler(null);
        await router.push('/login');
        await router.isReady();
    });

    it('redirects unauthenticated users from protected routes to /login with redirect query', async () => {
        const authStore = useAuthStore();
        authStore.initialized = true;
        authStore.user = null;

        await router.push('/admin/dashboard');
        expect(router.currentRoute.value.path).toBe('/login');
        expect(router.currentRoute.value.query.redirect).toBe('/admin/dashboard');
    });

    it('enforces role portal boundaries and resolves unknown routes to NotFound', async () => {
        const authStore = useAuthStore();
        authStore.initialized = true;
        authStore.user = {
            id: 3,
            name: 'Member User',
            email: 'member@library.local',
            status: 'active',
            role: { id: 3, name: 'Member', slug: 'member', permissions: ['catalog.view'] },
        };

        await router.push('/admin/users');
        expect(router.currentRoute.value.path).toBe('/member/dashboard');

        await router.push('/login');
        expect(router.currentRoute.value.path).toBe('/member/dashboard');

        await router.push('/does-not-exist/page');
        expect(router.currentRoute.value.name).toBe('not-found');
    });

    it('allows guests on forgot-password and reset-password routes and redirects authenticated users', async () => {
        const authStore = useAuthStore();
        authStore.initialized = true;
        authStore.user = null;

        await router.push('/forgot-password');
        expect(router.currentRoute.value.name).toBe('auth.forgot-password');

        await router.push('/reset-password?token=abc&email=member@library.local');
        expect(router.currentRoute.value.name).toBe('auth.reset-password');

        authStore.user = {
            id: 1,
            name: 'Admin',
            email: 'admin@library.local',
            status: 'active',
            role: { id: 1, name: 'Administrator', slug: 'admin', permissions: [] },
        };

        await router.push('/forgot-password');
        expect(router.currentRoute.value.path).toBe('/admin/dashboard');
    });

    it('allows both guests and signed-in users on public OPAC routes while restricting /register to guests', async () => {
        const authStore = useAuthStore();
        authStore.initialized = true;
        authStore.user = null;

        await router.push('/');
        expect(router.currentRoute.value.name).toBe('public.home');

        await router.push('/catalog');
        expect(router.currentRoute.value.name).toBe('public.catalog');

        await router.push('/catalog/1');
        expect(router.currentRoute.value.name).toBe('public.book-detail');

        await router.push('/policies');
        expect(router.currentRoute.value.name).toBe('public.policies');

        await router.push('/register');
        expect(router.currentRoute.value.name).toBe('auth.register');

        await router.push('/verify-email');
        expect(router.currentRoute.value.name).toBe('auth.verify-email');

        // Signed-in members can still browse /catalog freely, while /register redirects to portal
        authStore.user = {
            id: 3,
            name: 'Member User',
            email: 'member@library.local',
            status: 'active',
            role: { id: 3, name: 'Member', slug: 'member', permissions: ['catalog.view'] },
        };

        await router.push('/catalog');
        expect(router.currentRoute.value.name).toBe('public.catalog');

        await router.push('/register');
        expect(router.currentRoute.value.path).toBe('/member/dashboard');
    });

    it('clears stored bearer token and fires unauthorized handler on 401 for protected endpoints', async () => {
        const onUnauthorized = vi.fn();
        registerUnauthorizedHandler(onUnauthorized);
        setStoredAuthToken('1|lc_validtoken');
        expect(getStoredAuthToken()).toBe('1|lc_validtoken');

        // Invoke registered axios response error interceptor directly
        const responseInterceptors = (apiClient.interceptors.response as unknown as {
            handlers: Array<{ rejected?: (err: unknown) => Promise<never> }>;
        }).handlers;
        const rejectHandler = responseInterceptors[0]?.rejected;
        expect(rejectHandler).toBeDefined();

        // Login 401 should NOT trigger session-expired redirect handler
        await expect(
            rejectHandler!({
                response: { status: 401, data: { message: 'Invalid credentials', error_code: 'INVALID_CREDENTIALS' } },
                config: { url: '/auth/login' },
                message: 'Request failed',
            })
        ).rejects.toMatchObject({ status: 401, errorCode: 'INVALID_CREDENTIALS' });
        expect(onUnauthorized).not.toHaveBeenCalled();

        // Protected endpoint 401 clears token and triggers handler
        setStoredAuthToken('1|lc_expiredtoken');
        await expect(
            rejectHandler!({
                response: { status: 401, data: { message: 'Unauthenticated.', error_code: 'UNAUTHENTICATED' } },
                config: { url: '/books' },
                message: 'Request failed',
            })
        ).rejects.toMatchObject({ status: 401, errorCode: 'UNAUTHENTICATED' });

        expect(getStoredAuthToken()).toBeNull();
        expect(onUnauthorized).toHaveBeenCalledTimes(1);
    });

    it('scrolls to the top when navigating to /catalog from another page while preserving saved history position', () => {
        const scrollBehavior = router.options.scrollBehavior;
        expect(scrollBehavior).toBeDefined();

        const homeRoute = router.resolve('/') as unknown as RouteLocationNormalized;
        const catalogRoute = router.resolve('/catalog') as unknown as RouteLocationNormalized;
        const exploreCatalogRoute = router.resolve('/catalog?sort_by=created_at&sort_dir=desc') as unknown as RouteLocationNormalized;
        const filteredCatalogRoute = router.resolve('/catalog?category_id=2') as unknown as RouteLocationNormalized;

        expect(scrollBehavior!(catalogRoute, homeRoute, null)).toEqual({ left: 0, top: 0 });
        expect(scrollBehavior!(exploreCatalogRoute, homeRoute, null)).toEqual({ left: 0, top: 0 });
        expect(scrollBehavior!(filteredCatalogRoute, catalogRoute, null)).toBe(false);
        expect(scrollBehavior!(catalogRoute, homeRoute, { left: 0, top: 420 })).toEqual({ left: 0, top: 420 });
    });
});
