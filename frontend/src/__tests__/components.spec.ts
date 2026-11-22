import { describe, it, expect } from 'vitest';
import { mount } from '@vue/test-utils';
import StatusBadge from '@/components/ui/StatusBadge.vue';
import PaginationBar from '@/components/shared/PaginationBar.vue';
import ConfirmDialog from '@/components/ui/ConfirmDialog.vue';
import BaseModal from '@/components/ui/BaseModal.vue';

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
        });

        expect(wrapper.find('.modal-body-test').text()).toBe('Body Content');
        await wrapper.find('button[aria-label="Close modal"]').trigger('click');
        expect(wrapper.emitted('close')).toHaveLength(1);
    });
});
