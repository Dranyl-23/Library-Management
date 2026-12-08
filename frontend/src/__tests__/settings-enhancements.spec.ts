import { describe, it, expect, beforeEach, vi } from 'vitest';
import { nextTick } from 'vue';
import { mount, flushPromises } from '@vue/test-utils';
import { createPinia, setActivePinia } from 'pinia';
import { createRouter, createMemoryHistory } from 'vue-router';
import { libraryApi } from '@/services/api/library.api';
import { useAuthStore } from '@/stores/auth.store';
import { useSettingsStore } from '@/stores/settings.store';
import PortalLayout from '@/layouts/PortalLayout.vue';
import SystemSettingsView from '@/views/admin/SystemSettingsView.vue';
import AccountSettingsView from '@/views/shared/AccountSettingsView.vue';
import ProfileManagementView from '@/views/member/ProfileManagementView.vue';
import CirculationManagementView from '@/views/staff/CirculationManagementView.vue';
import FinesPaymentsView from '@/views/staff/FinesPaymentsView.vue';
import SessionsAndSecurityCard from '@/components/shared/SessionsAndSecurityCard.vue';

function createTestRouter() {
  return createRouter({
    history: createMemoryHistory(),
    routes: [
      { path: '/', component: { template: '<div />' } },
      { path: '/admin/settings', component: { template: '<div />' } },
      { path: '/login', component: { template: '<div />' } },
    ],
  });
}

describe('Role Settings & Account Enhancements', () => {
  beforeEach(() => {
    setActivePinia(createPinia());
    vi.restoreAllMocks();
  });

  it('renders categorized Admin SystemSettingsView with institutional branding and test email trigger', async () => {
    const pinia = createPinia();
    setActivePinia(pinia);
    const authStore = useAuthStore(pinia);
    authStore.user = {
      id: 1,
      name: 'System Admin',
      email: 'admin@library.local',
      status: 'active',
      role: { id: 1, name: 'Administrator', slug: 'admin', permissions: [] },
    };

    vi.spyOn(libraryApi, 'getSettings').mockResolvedValue({
      data: [
        { setting_key: 'library_name', setting_value: { value: 'Folio Library' } },
        { setting_key: 'daily_fine_rate', setting_value: { value: '15.00' } },
        { setting_key: 'fine_grace_period_days', setting_value: { value: 1 } },
        { setting_key: 'currency_symbol', setting_value: { value: '₱' } },
        { setting_key: 'allow_public_registration', setting_value: { value: true } },
      ],
      meta: { mail_mailer: 'resend', mail_from_address: 'noreply@mail.chainbudget.cc' },
    });
    vi.spyOn(libraryApi, 'getSettingsHistory').mockResolvedValue({ data: [] });
    const sendTestSpy = vi.spyOn(libraryApi, 'sendTestEmail').mockResolvedValue({
      message: 'Diagnostic test email sent.',
      data: { recipient_email: 'admin@library.local', mail_mailer: 'resend' },
    });

    const wrapper = mount(SystemSettingsView, {
      global: {
        plugins: [pinia, createTestRouter()],
        stubs: { Teleport: true },
      },
    });
    await flushPromises();

    expect(wrapper.text()).toContain('Institutional Profile & Public Branding');
    expect(wrapper.text()).toContain('Circulation, Renewal & Fine Policies');
    expect(wrapper.text()).not.toContain('Live Policy Simulator');
    expect(wrapper.text().toLowerCase()).toContain('resend');

    const diagForm = wrapper.findAll('form').find((f) => f.find('#diagnostic-email-input').exists());
    expect(diagForm).toBeTruthy();
    await diagForm!.trigger('submit');
    await flushPromises();
    expect(sendTestSpy).toHaveBeenCalledWith({ recipient_email: 'admin@library.local' });

    wrapper.unmount();
  });

  it('renders Librarian AccountSettingsView with permissions matrix, policy reference, and desk preferences', async () => {
    const pinia = createPinia();
    setActivePinia(pinia);
    const authStore = useAuthStore(pinia);
    authStore.user = {
      id: 2,
      name: 'Desk Librarian',
      email: 'librarian@library.local',
      email_verified: true,
      status: 'active',
      preferences: {
        email_due_soon: true,
        email_reservations: true,
        email_purchase_requests: true,
        email_staff_alerts: true,
        desk_table_density: 'comfortable',
        desk_auto_focus_scanner: true,
        desk_auto_print_receipt: false,
      },
      role: {
        id: 2,
        name: 'Librarian',
        slug: 'librarian',
        permissions: ['catalog.manage', 'circulation.checkout', 'fines.collect_payment'],
      },
    };

    const settingsStore = useSettingsStore(pinia);
    vi.spyOn(settingsStore, 'loadPublicPolicies').mockResolvedValue();
    vi.spyOn(libraryApi, 'getActiveSessions').mockResolvedValue({ data: [] });
    vi.spyOn(libraryApi, 'getSecurityActivity').mockResolvedValue({ data: [] });
    const prefsSpy = vi.spyOn(libraryApi, 'updateAccountPreferences').mockResolvedValue({
      message: 'Preferences saved.',
      data: authStore.user,
    });
    vi.spyOn(authStore, 'refreshProfile').mockResolvedValue(authStore.user);

    const wrapper = mount(AccountSettingsView, {
      global: {
        plugins: [pinia, createTestRouter()],
        stubs: { Teleport: true },
      },
    });
    await flushPromises();

    expect(wrapper.text()).toContain('Active Institutional Policies');
    expect(wrapper.text()).toContain('My Assigned Permissions');
    expect(wrapper.text()).toContain('circulation');

    const compactBtn = wrapper.findAll('button').find((b) => b.text().trim() === 'Compact');
    await compactBtn!.trigger('click');
    const savePrefsBtn = wrapper.findAll('button').find((b) => b.text().includes('Save Preferences'));
    await savePrefsBtn!.trigger('click');
    await flushPromises();

    expect(prefsSpy).toHaveBeenCalledWith(expect.objectContaining({ desk_table_density: 'compact' }));

    wrapper.unmount();
  });

  it('renders Member ProfileManagementView with Digital Library ID modal and notification preferences', async () => {
    const pinia = createPinia();
    setActivePinia(pinia);
    const authStore = useAuthStore(pinia);
    authStore.user = {
      id: 3,
      name: 'Juan Dela Cruz',
      email: 'juan@g.edu.ph',
      email_verified: true,
      status: 'active',
      preferences: {
        email_due_soon: true,
        email_reservations: true,
        email_purchase_requests: true,
        email_staff_alerts: true,
        desk_table_density: 'comfortable',
        desk_auto_focus_scanner: true,
        desk_auto_print_receipt: false,
      },
      role: { id: 3, name: 'Member', slug: 'member', permissions: ['members.self'] },
      member: {
        id: 10,
        user_id: 3,
        member_number: 'MBR-2026-0001',
        student_id: '2026-00123',
        first_name: 'Juan',
        last_name: 'Dela Cruz',
        full_name: 'Juan Dela Cruz',
        contact_number: '+639171234567',
        address: 'Manila',
        course: 'BS Computer Science',
        year_level: '3rd Year',
        membership_status: 'active',
        registered_at: '2026-06-01T00:00:00Z',
      },
    };

    const settingsStore = useSettingsStore(pinia);
    vi.spyOn(settingsStore, 'loadPublicPolicies').mockResolvedValue();
    vi.spyOn(libraryApi, 'getDashboardSummary').mockResolvedValue({
      data: { active_borrowings_count: 1, active_reservations_count: 2, unpaid_fines_total: '0.00' },
    });
    vi.spyOn(libraryApi, 'getActiveSessions').mockResolvedValue({ data: [] });
    vi.spyOn(libraryApi, 'getSecurityActivity').mockResolvedValue({ data: [] });

    const wrapper = mount(ProfileManagementView, {
      global: {
        plugins: [pinia, createTestRouter()],
        stubs: { Teleport: true },
      },
    });
    await flushPromises();

    expect(wrapper.text()).toContain('MBR-2026-0001');
    expect(wrapper.text()).toContain('BS Computer Science');
    expect(wrapper.text()).toContain('Email Notification Preferences');

    // Open Digital Library Card modal and confirm barcode renders
    const cardBtn = wrapper.findAll('button').find((b) => b.text().includes('Digital Library Card'));
    expect(cardBtn).toBeTruthy();
    await cardBtn!.trigger('click');
    await flushPromises();

    expect(wrapper.text()).toContain('Official Member Pass');
    expect(wrapper.find('svg[aria-label="Member barcode MBR-2026-0001"]').exists()).toBe(true);

    wrapper.unmount();
  });

  it('lists active sessions and allows revoking another device in SessionsAndSecurityCard', async () => {
    const pinia = createPinia();
    setActivePinia(pinia);

    vi.spyOn(libraryApi, 'getActiveSessions').mockResolvedValue({
      data: [
        { id: 10, name: 'chrome-win', is_current: true, created_at: '2026-12-07T10:00:00Z' },
        { id: 11, name: 'library-kiosk', is_current: false, created_at: '2026-12-06T09:00:00Z' },
      ],
    });
    vi.spyOn(libraryApi, 'getSecurityActivity').mockResolvedValue({
      data: [
        { id: 1, action: 'auth.login', ip_address: '127.0.0.1', user_agent: 'Chrome/120 Windows', created_at: '2026-12-07T10:00:00Z' },
      ],
    });
    const revokeSpy = vi.spyOn(libraryApi, 'revokeSession').mockResolvedValue({ message: 'Session revoked.' });

    const wrapper = mount(SessionsAndSecurityCard, {
      global: {
        plugins: [pinia],
        stubs: { Teleport: true },
      },
    });
    await flushPromises();

    expect(wrapper.text()).toContain('Current Session');
    expect(wrapper.text()).toContain('library-kiosk');
    expect(wrapper.text()).toContain('Sign Out Other Devices (1)');
    expect(wrapper.text()).toContain('Chrome on Windows');

    const revokeBtn = wrapper.findAll('button').find((b) => b.text().trim() === 'Revoke');
    await revokeBtn!.trigger('click');
    await flushPromises();
    expect(revokeSpy).toHaveBeenCalledWith(11);

    wrapper.unmount();
  });

  it('toggles density-compact class on PortalLayout based on desk_table_density preference', async () => {
    const pinia = createPinia();
    setActivePinia(pinia);
    const authStore = useAuthStore(pinia);
    authStore.user = {
      id: 2,
      name: 'Desk Librarian',
      email: 'librarian@library.local',
      status: 'active',
      preferences: {
        email_due_soon: true,
        email_reservations: true,
        email_purchase_requests: true,
        email_staff_alerts: true,
        desk_table_density: 'compact',
        desk_auto_focus_scanner: true,
        desk_auto_print_receipt: false,
      },
      role: { id: 2, name: 'Librarian', slug: 'librarian', permissions: ['circulation.checkout'] },
    };

    const settingsStore = useSettingsStore(pinia);
    vi.spyOn(settingsStore, 'loadPublicPolicies').mockResolvedValue();
    vi.spyOn(libraryApi, 'getNotifications').mockResolvedValue({ data: [], unread_count: 0 } as any);
    vi.spyOn(libraryApi, 'getPendingCounts').mockResolvedValue({
      data: { pending_members: 0, pending_verified_members: 0, pending_purchase_requests: 0 },
    });

    const router = createTestRouter();
    await router.push('/');
    await router.isReady();

    const wrapper = mount(PortalLayout, {
      global: {
        plugins: [pinia, router],
        stubs: { Teleport: true },
      },
    });
    await flushPromises();

    expect(wrapper.classes()).toContain('density-compact');

    authStore.user = {
      ...authStore.user,
      preferences: { ...authStore.user.preferences!, desk_table_density: 'comfortable' },
    };
    await nextTick();
    expect(wrapper.classes()).not.toContain('density-compact');

    wrapper.unmount();
  });

  it('honors desk_auto_focus_scanner when opening the Circulation checkout modal', async () => {
    vi.spyOn(libraryApi, 'getBorrowings').mockResolvedValue({ data: [], meta: null } as any);

    // Case 1: enabled -> focuses #quick-scan-input
    const piniaOn = createPinia();
    setActivePinia(piniaOn);
    useAuthStore(piniaOn).user = {
      id: 2,
      name: 'Desk Librarian',
      email: 'librarian@library.local',
      status: 'active',
      preferences: {
        email_due_soon: true,
        email_reservations: true,
        email_purchase_requests: true,
        email_staff_alerts: true,
        desk_table_density: 'comfortable',
        desk_auto_focus_scanner: true,
        desk_auto_print_receipt: false,
      },
      role: { id: 2, name: 'Librarian', slug: 'librarian', permissions: ['circulation.checkout'] },
    };

    const wrapperOn = mount(CirculationManagementView, {
      attachTo: document.body,
      global: {
        plugins: [piniaOn, createTestRouter()],
        stubs: { Teleport: true },
      },
    });
    await flushPromises();

    const checkoutBtnOn = wrapperOn.findAll('button').find((b) => b.text().includes('Checkout Physical Copy'));
    await checkoutBtnOn!.trigger('click');
    await nextTick();
    await nextTick();
    await flushPromises();

    expect(document.activeElement?.id).toBe('quick-scan-input');
    wrapperOn.unmount();

    // Case 2: disabled -> does NOT focus #quick-scan-input
    const piniaOff = createPinia();
    setActivePinia(piniaOff);
    useAuthStore(piniaOff).user = {
      id: 2,
      name: 'Desk Librarian',
      email: 'librarian@library.local',
      status: 'active',
      preferences: {
        email_due_soon: true,
        email_reservations: true,
        email_purchase_requests: true,
        email_staff_alerts: true,
        desk_table_density: 'comfortable',
        desk_auto_focus_scanner: false,
        desk_auto_print_receipt: false,
      },
      role: { id: 2, name: 'Librarian', slug: 'librarian', permissions: ['circulation.checkout'] },
    };

    const wrapperOff = mount(CirculationManagementView, {
      attachTo: document.body,
      global: {
        plugins: [piniaOff, createTestRouter()],
        stubs: { Teleport: true },
      },
    });
    await flushPromises();

    const checkoutBtnOff = wrapperOff.findAll('button').find((b) => b.text().includes('Checkout Physical Copy'));
    await checkoutBtnOff!.trigger('click');
    await nextTick();
    await nextTick();
    await flushPromises();

    expect(document.activeElement?.id).not.toBe('quick-scan-input');
    wrapperOff.unmount();
  });

  it('automatically opens payment receipt preview only when desk_auto_print_receipt is enabled', async () => {
    const sampleFine = {
      id: 77,
      amount: '45.00',
      paid_amount: '0.00',
      remaining_balance: '45.00',
      reason: 'overdue',
      status: 'unpaid',
      assessed_at: '2026-12-08T10:00:00Z',
      member: { full_name: 'Juan Dela Cruz', member_number: 'MBR-2026-0001' },
      borrowing: { copy: { accession_number: 'ACC-2026-0001', book: { title: 'Clean Code' } } },
      payments: [],
    };

    vi.spyOn(libraryApi, 'getFines').mockResolvedValue({ data: [sampleFine], meta: null } as any);
    vi.spyOn(libraryApi, 'recordFinePayment').mockResolvedValue({
      data: { id: 901, reference_number: 'OR-901' },
    } as any);
    const receiptSpy = vi
      .spyOn(libraryApi, 'downloadPaymentReceipt')
      .mockResolvedValue(new Blob(['%PDF-1.4'], { type: 'application/pdf' }));

    const createUrlSpy = vi.spyOn(URL, 'createObjectURL').mockReturnValue('blob:mock-receipt');
    const revokeUrlSpy = vi.spyOn(URL, 'revokeObjectURL').mockImplementation(() => {});
    const openSpy = vi.spyOn(window, 'open').mockReturnValue({} as Window);

    // Case 1: desk_auto_print_receipt = true
    const piniaOn = createPinia();
    setActivePinia(piniaOn);
    useAuthStore(piniaOn).user = {
      id: 2,
      name: 'Desk Librarian',
      email: 'librarian@library.local',
      status: 'active',
      preferences: {
        email_due_soon: true,
        email_reservations: true,
        email_purchase_requests: true,
        email_staff_alerts: true,
        desk_table_density: 'comfortable',
        desk_auto_focus_scanner: true,
        desk_auto_print_receipt: true,
      },
      role: { id: 2, name: 'Librarian', slug: 'librarian', permissions: ['fines.collect_payment'] },
    };

    const wrapperOn = mount(FinesPaymentsView, {
      global: {
        plugins: [piniaOn, createTestRouter()],
        stubs: { Teleport: true },
      },
    });
    await flushPromises();

    const payBtnOn = wrapperOn.findAll('button').find((b) => b.text().includes('Record Payment'));
    expect(payBtnOn).toBeTruthy();
    await payBtnOn!.trigger('click');
    await flushPromises();

    const paymentFormOn = wrapperOn.find('form');
    await paymentFormOn.trigger('submit');
    await flushPromises();

    expect(receiptSpy).toHaveBeenCalledWith(901);
    expect(openSpy).toHaveBeenCalledWith('blob:mock-receipt', '_blank', 'noopener,noreferrer');
    wrapperOn.unmount();

    // Case 2: desk_auto_print_receipt = false
    receiptSpy.mockClear();
    openSpy.mockClear();

    const piniaOff = createPinia();
    setActivePinia(piniaOff);
    useAuthStore(piniaOff).user = {
      id: 2,
      name: 'Desk Librarian',
      email: 'librarian@library.local',
      status: 'active',
      preferences: {
        email_due_soon: true,
        email_reservations: true,
        email_purchase_requests: true,
        email_staff_alerts: true,
        desk_table_density: 'comfortable',
        desk_auto_focus_scanner: true,
        desk_auto_print_receipt: false,
      },
      role: { id: 2, name: 'Librarian', slug: 'librarian', permissions: ['fines.collect_payment'] },
    };

    const wrapperOff = mount(FinesPaymentsView, {
      global: {
        plugins: [piniaOff, createTestRouter()],
        stubs: { Teleport: true },
      },
    });
    await flushPromises();

    const payBtnOff = wrapperOff.findAll('button').find((b) => b.text().includes('Record Payment'));
    await payBtnOff!.trigger('click');
    await flushPromises();

    await wrapperOff.find('form').trigger('submit');
    await flushPromises();

    expect(receiptSpy).not.toHaveBeenCalled();
    expect(openSpy).not.toHaveBeenCalled();
    createUrlSpy.mockRestore();
    revokeUrlSpy.mockRestore();
    wrapperOff.unmount();
  });
});
