import { describe, it, expect, beforeEach, vi } from 'vitest';
import { mount, flushPromises } from '@vue/test-utils';
import { createPinia, setActivePinia } from 'pinia';
import { createRouter, createMemoryHistory } from 'vue-router';
import { libraryApi } from '@/services/api/library.api';
import { useAuthStore } from '@/stores/auth.store';
import { useSettingsStore } from '@/stores/settings.store';
import SystemSettingsView from '@/views/admin/SystemSettingsView.vue';
import AccountSettingsView from '@/views/shared/AccountSettingsView.vue';
import ProfileManagementView from '@/views/member/ProfileManagementView.vue';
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

  it('renders categorized Admin SystemSettingsView with live fine simulator and test email trigger', async () => {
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
    expect(wrapper.text()).toContain('Live Policy Simulator');
    // Default 5 late days - 1 grace day = 4 chargeable days * 15 = ₱60.00
    expect(wrapper.text()).toContain('₱60.00');
    expect(wrapper.text().toLowerCase()).toContain('resend');

    const sendBtn = wrapper.findAll('button').find((b) => b.text().includes('Send Test Email'));
    expect(sendBtn).toBeTruthy();
    await sendBtn!.trigger('click');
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
});
