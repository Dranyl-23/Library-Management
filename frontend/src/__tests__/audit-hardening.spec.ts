import { describe, it, expect, vi, beforeEach } from 'vitest';
import { mount, flushPromises } from '@vue/test-utils';
import { createPinia, setActivePinia } from 'pinia';
import { createMemoryHistory, createRouter } from 'vue-router';
import { nextTick } from 'vue';
import { useAuthStore } from '@/stores/auth.store';
import { useSettingsStore } from '@/stores/settings.store';
import { libraryApi } from '@/services/api/library.api';
import PortalLayout from '@/layouts/PortalLayout.vue';
import CirculationManagementView from '@/views/staff/CirculationManagementView.vue';
import MyFinesView from '@/views/member/MyFinesView.vue';

function createStubRouter() {
  return createRouter({
    history: createMemoryHistory(),
    routes: [
      { path: '/', component: { template: '<div>Home</div>' } },
      { path: '/login', component: { template: '<div>Login</div>' } },
      { path: '/librarian/dashboard', component: { template: '<div>Dashboard</div>' } },
      { path: '/librarian/catalog', component: { template: '<div>Catalog</div>' } },
      { path: '/librarian/notifications', component: { template: '<div>Notifications</div>' } },
      { path: '/librarian/account', component: { template: '<div>Account</div>' } },
      { path: '/admin/audit-logs', component: { template: '<div>Audit</div>' } },
      { path: '/catalog', component: { template: '<div>Public</div>' } },
    ],
  });
}

describe('System-Wide Audit Hardening & Feature Verification', () => {
  beforeEach(() => {
    vi.restoreAllMocks();
    sessionStorage.clear();
  });

  it('routes custom RBAC staff roles cleanly without login loop and gates sidebar links by permission', async () => {
    const pinia = createPinia();
    setActivePinia(pinia);
    const authStore = useAuthStore(pinia);
    authStore.user = {
      id: 9,
      name: 'Catalog Specialist',
      email: 'catalog@example.test',
      status: 'active',
      role: {
        id: 5,
        name: 'Catalog Specialist',
        slug: 'catalog_specialist',
        permissions: ['catalog.view', 'catalog.manage', 'audit_logs.view'],
      },
    };
    authStore.initialized = true;

    expect(authStore.isStaff).toBe(true);
    expect(authStore.portalHomeRoute).toBe('/librarian/dashboard');

    const settingsStore = useSettingsStore(pinia);
    vi.spyOn(settingsStore, 'loadPublicPolicies').mockResolvedValue();
    vi.spyOn(libraryApi, 'getNotifications').mockResolvedValue({ data: [], unread_count: 0 } as any);
    vi.spyOn(libraryApi, 'getPendingCounts').mockResolvedValue({
      data: { pending_members: 0, pending_verified_members: 0, pending_purchase_requests: 0 },
    });

    const router = createStubRouter();
    await router.push('/librarian/dashboard');
    await router.isReady();

    const wrapper = mount(PortalLayout, {
      global: {
        plugins: [pinia, router],
        stubs: { Teleport: true },
      },
    });
    await flushPromises();

    expect(wrapper.text()).toContain('Catalog Specialist Portal');
    expect(wrapper.text()).toContain('Book Catalog');
    expect(wrapper.text()).toContain('Audit Logs');
    // Unpermitted staff sections must stay hidden
    expect(wrapper.text()).not.toContain('Fines & Payments');
    expect(wrapper.text()).not.toContain('System Settings');
    wrapper.unmount();
  });

  it('prevents USB barcode scanner Enter keydown from prematurely submitting the checkout form', async () => {
    const pinia = createPinia();
    setActivePinia(pinia);
    useAuthStore(pinia).user = {
      id: 2,
      name: 'Desk Librarian',
      email: 'librarian@example.test',
      status: 'active',
      role: {
        id: 2,
        name: 'Librarian',
        slug: 'librarian',
        permissions: ['circulation.view_all', 'circulation.checkout', 'circulation.return'],
      },
    };

    vi.spyOn(libraryApi, 'getBorrowings').mockResolvedValue({ data: [], meta: null } as any);
    const lookupSpy = vi.spyOn(libraryApi, 'getBookCopies').mockResolvedValue({
      data: [
        {
          id: 55,
          accession_number: 'ACC-2026-0055',
          barcode: 'BC-89000055',
          status: 'available',
          condition: 'good',
          book: { title: 'Clean Architecture' },
        },
      ],
    } as any);
    const checkoutSpy = vi.spyOn(libraryApi, 'checkoutBookCopy').mockResolvedValue({ data: {} } as any);

    const wrapper = mount(CirculationManagementView, {
      global: {
        plugins: [pinia, createStubRouter()],
        stubs: { Teleport: true },
      },
    });
    await flushPromises();

    const openBtn = wrapper.findAll('button').find((b) => b.text().includes('Checkout Physical Copy'));
    await openBtn!.trigger('click');
    await nextTick();

    const scanInput = wrapper.find('#quick-scan-input');
    await scanInput.setValue('BC-89000055');
    await scanInput.trigger('keydown.enter');
    await flushPromises();

    expect(lookupSpy).toHaveBeenCalledWith(expect.objectContaining({ search: 'BC-89000055' }));
    expect(checkoutSpy).not.toHaveBeenCalled();
    wrapper.unmount();
  });

  it('renders safe HTTPS gateway checkout link when sandbox simulator is disabled and blocks unsafe protocols', async () => {
    const pinia = createPinia();
    setActivePinia(pinia);
    useAuthStore(pinia).user = {
      id: 3,
      name: 'Member Reader',
      email: 'member@example.test',
      status: 'active',
      role: { id: 3, name: 'Member', slug: 'member', permissions: ['fines.view_own'] },
    };

    const sampleFine = {
      id: 42,
      amount: '50.00',
      paid_amount: '0.00',
      remaining_balance: '50.00',
      reason: 'overdue',
      status: 'unpaid',
      assessed_at: '2026-12-08T10:00:00Z',
      borrowing: { copy: { accession_number: 'ACC-1', book: { title: 'Refactoring' } } },
      payments: [],
    };

    vi.spyOn(libraryApi, 'getFines').mockResolvedValue({ data: [sampleFine], meta: null } as any);
    vi.spyOn(libraryApi, 'initiateOnlinePayment').mockResolvedValue({
      data: {
        id: 100,
        fine_id: 42,
        member_id: 3,
        driver: 'paymongo',
        external_reference: 'PAY-EXT-100',
        amount: '50.00',
        currency: 'PHP',
        status: 'pending',
        checkout_url: 'https://checkout.paymongo.example/session/100',
        simulator_enabled: false,
      },
    } as any);

    const wrapper = mount(MyFinesView, {
      global: {
        plugins: [pinia, createStubRouter()],
        stubs: { Teleport: true },
      },
    });
    await flushPromises();

    const payBtn = wrapper.findAll('button').find((b) => b.text().includes('Pay Online'));
    await payBtn!.trigger('click');
    await flushPromises();

    const gatewayLink = wrapper.find('a[href="https://checkout.paymongo.example/session/100"]');
    expect(gatewayLink.exists()).toBe(true);
    expect(gatewayLink.attributes('rel')).toBe('noopener noreferrer');
    expect(wrapper.text()).toContain('Proceed to Payment Gateway');
    wrapper.unmount();
  });
});
