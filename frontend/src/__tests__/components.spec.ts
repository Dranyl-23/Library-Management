import { describe, it, expect, vi } from 'vitest';
import { flushPromises, mount } from '@vue/test-utils';
import StatusBadge from '@/components/ui/StatusBadge.vue';
import PaginationBar from '@/components/shared/PaginationBar.vue';
import ConfirmDialog from '@/components/ui/ConfirmDialog.vue';
import BaseModal from '@/components/ui/BaseModal.vue';
import NotificationBell from '@/components/ui/NotificationBell.vue';
import { libraryApi } from '@/services/api/library.api';

describe('Shared UI Components', () => {
    it('renders StatusBadge labels for known and fallback statuses', () => {
        const ready = mount(StatusBadge, { props: { status: 'ready_for_pickup' } });
        expect(ready.text()).toBe('Ready for Pickup');

        const overdue = mount(StatusBadge, { props: { status: 'overdue' } });
        expect(overdue.text()).toBe('Overdue');

        const unknown = mount(StatusBadge, { props: { status: 'custom_state' } });
        expect(unknown.text()).toBe('custom state');
    });

    it('renders PaginationBar only when multiple pages exist and emits page changes', async () => {
        const singlePage = mount(PaginationBar, {
            props: { meta: { current_page: 1, last_page: 1, per_page: 15, total: 5 } },
        });
        expect(singlePage.text()).toBe('');

        const multiPage = mount(PaginationBar, {
            props: { meta: { current_page: 2, last_page: 4, per_page: 15, total: 55 } },
        });
        expect(multiPage.text()).toContain('Showing page 2 of 4 (55 total records)');

        const buttons = multiPage.findAll('button');
        await buttons[0].trigger('click');
        await buttons[1].trigger('click');

        expect(multiPage.emitted('change')).toEqual([[1], [3]]);
    });

    it('emits confirm and cancel events from ConfirmDialog', async () => {
        const wrapper = mount(ConfirmDialog, {
            props: {
                open: true,
                title: 'Archive Book',
                message: 'Are you sure you want to archive this title?',
                confirmLabel: 'Archive Now',
            },
            global: {
                stubs: {
                    Teleport: true,
                },
            },
        });

        expect(wrapper.find('[role="alertdialog"]').exists()).toBe(true);
        expect(wrapper.text()).toContain('Archive Book');

        const buttons = wrapper.findAll('button');
        await buttons[0].trigger('click');
        await buttons[1].trigger('click');

        expect(wrapper.emitted('cancel')).toHaveLength(1);
        expect(wrapper.emitted('confirm')).toHaveLength(1);
    });

    it('renders BaseModal slot content and emits close', async () => {
        const wrapper = mount(BaseModal, {
            props: { open: true, title: 'Edit Record' },
            slots: { default: '<p class="modal-body-test">Body Content</p>' },
            global: {
                stubs: {
                    Teleport: true,
                },
            },
        });

        expect(wrapper.find('.modal-body-test').text()).toBe('Body Content');
        await wrapper.find('button[aria-label="Close modal"]').trigger('click');
        expect(wrapper.emitted('close')).toHaveLength(1);
    });

    it('renders NotificationBell unread badge and marks all read', async () => {
        vi.spyOn(libraryApi, 'getNotifications').mockResolvedValue({
            data: [
                {
                    id: 'notif-1',
                    category: 'reservation_ready',
                    title: 'Reservation Ready for Pickup',
                    message: 'Clean Architecture is ready for pickup.',
                    data: {},
                    read_at: null,
                    created_at: '2026-11-22T09:00:00Z',
                },
            ],
            unread_count: 1,
        });
        vi.spyOn(libraryApi, 'markAllNotificationsRead').mockResolvedValue({
            message: 'All notifications marked as read.',
            unread_count: 0,
        });

        const wrapper = mount(NotificationBell, {
            global: {
                stubs: {
                    Teleport: true,
                },
            },
        });
        await flushPromises();

        expect(wrapper.text()).toContain('1');
        await wrapper.find('button[aria-haspopup="true"]').trigger('click');
        await flushPromises();

        expect(wrapper.text()).toContain('Reservation Ready for Pickup');
        await wrapper.get('button:not([aria-haspopup])').trigger('click');
        await flushPromises();

        expect(libraryApi.markAllNotificationsRead).toHaveBeenCalledTimes(1);
    });
});
