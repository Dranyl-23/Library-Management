import { afterEach, describe, expect, it, vi } from 'vitest';
import { flushPromises, mount } from '@vue/test-utils';
import { createPinia, setActivePinia } from 'pinia';
import BookCoverImage from '@/components/ui/BookCoverImage.vue';
import TableSkeletonRows from '@/components/ui/TableSkeletonRows.vue';
import EmptyState from '@/components/ui/EmptyState.vue';
import PasswordStrengthMeter from '@/components/ui/PasswordStrengthMeter.vue';
import BaseModal from '@/components/ui/BaseModal.vue';
import CopyLabelPrintModal from '@/components/shared/CopyLabelPrintModal.vue';
import VerifyEmailView from '@/views/auth/VerifyEmailView.vue';
import { libraryApi } from '@/services/api/library.api';
import router from '@/router';

describe('Phase B UX, Resilience & Accessibility Components', () => {
  afterEach(() => {
    document.body.innerHTML = '';
    document.body.style.overflow = '';
    document.body.className = '';
    vi.restoreAllMocks();
  });

  it('BookCoverImage lazy-loads covers and falls back to Folio monogram on error', async () => {
    const wrapper = mount(BookCoverImage, {
      props: {
        src: 'https://example.test/broken-cover.jpg',
        title: 'Clean Code',
        subtitle: 'Software Engineering',
      },
    });

    const img = wrapper.get('img');
    expect(img.attributes('loading')).toBe('lazy');
    expect(img.attributes('alt')).toBe('Clean Code');
    expect(wrapper.find('.skeleton-shimmer').exists()).toBe(true);

    await img.trigger('error');
    expect(wrapper.find('img').exists()).toBe(false);
    expect(wrapper.text()).toContain('Folio');
    expect(wrapper.text()).toContain('Clean Code');
  });

  it('TableSkeletonRows renders the configured row and column matrix', () => {
    const wrapper = mount(TableSkeletonRows, {
      props: { columns: 5, rows: 4 },
    });

    expect(wrapper.findAll('tr')).toHaveLength(4);
    expect(wrapper.findAll('td')).toHaveLength(20);
    expect(wrapper.find('tr').attributes('aria-hidden')).toBe('true');
  });

  it('EmptyState distinguishes empty vs error ARIA roles and emits action', async () => {
    const empty = mount(EmptyState, {
      props: { title: 'No books found', description: 'Try adjusting filters.', actionLabel: 'Reset' },
    });
    expect(empty.get('[role="status"]').text()).toContain('No books found');
    await empty.get('button').trigger('click');
    expect(empty.emitted('action')).toHaveLength(1);

    const err = mount(EmptyState, {
      props: { variant: 'error', title: 'Load failed', actionLabel: 'Retry' },
    });
    expect(err.get('[role="alert"]').text()).toContain('Load failed');
  });

  it('PasswordStrengthMeter evaluates strength and flags mismatches', async () => {
    const wrapper = mount(PasswordStrengthMeter, {
      props: { password: 'abc', confirmPassword: '' },
    });
    expect(wrapper.text()).toContain('Strength: Weak');

    await wrapper.setProps({ password: 'Library2026!', confirmPassword: 'Different' });
    expect(wrapper.text()).toContain('Strength: Strong');
    expect(wrapper.get('[role="alert"]').text()).toContain('Passwords do not match.');

    await wrapper.setProps({ confirmPassword: 'Library2026!' });
    expect(wrapper.find('[role="alert"]').exists()).toBe(false);
  });

  it('BaseModal teleports to body, wires aria-labelledby, locks body scroll, and restores on close', async () => {
    const wrapper = mount(BaseModal, {
      props: { open: true, title: 'Inspect Book' },
      slots: { default: '<button type="button" class="inner-btn">Action</button>' },
      attachTo: document.body,
    });
    await flushPromises();

    const dialog = document.body.querySelector('[role="dialog"]');
    expect(dialog).not.toBeNull();
    const labelId = dialog?.getAttribute('aria-labelledby');
    expect(labelId).toBeTruthy();
    expect(document.getElementById(labelId!)?.textContent?.trim()).toBe('Inspect Book');
    expect(document.body.style.overflow).toBe('hidden');

    await wrapper.setProps({ open: false });
    await flushPromises();
    expect(document.body.style.overflow).toBe('');
    wrapper.unmount();
  });

  it('CopyLabelPrintModal scopes printing-copy-label class to active print lifecycle only', async () => {
    const printSpy = vi.spyOn(window, 'print').mockImplementation(() => {
      expect(document.body.classList.contains('printing-copy-label')).toBe(true);
    });

    const wrapper = mount(CopyLabelPrintModal, {
      props: {
        open: true,
        copy: {
          id: 1,
          book_id: 1,
          accession_number: 'ACC-2026-0001',
          barcode: 'BC-100001',
          condition: 'good',
          status: 'available',
          book: { id: 1, title: 'Clean Architecture', isbn: '9780134494166', language: 'English' },
        },
      },
      attachTo: document.body,
    });
    await flushPromises();

    expect(document.body.classList.contains('printing-copy-label')).toBe(false);
    const printButton = Array.from(document.body.querySelectorAll('button')).find((b) =>
      b.textContent?.includes('Print Label')
    );
    expect(printButton).toBeTruthy();
    printButton!.click();
    expect(printSpy).toHaveBeenCalledTimes(1);

    window.dispatchEvent(new Event('afterprint'));
    expect(document.body.classList.contains('printing-copy-label')).toBe(false);
    wrapper.unmount();
  });

  it('updates document.title dynamically on route navigation', async () => {
    vi.spyOn(window, 'scrollTo').mockImplementation(() => {});
    setActivePinia(createPinia());
    await router.push('/policies');
    await router.isReady();
    expect(document.title).toContain('Policies');
    expect(document.title).toContain('Folio');
  });

  it('VerifyEmailView adapts headline for immediately active accounts vs pending member approvals', async () => {
    vi.spyOn(window, 'scrollTo').mockImplementation(() => {});
    const pinia = createPinia();
    setActivePinia(pinia);

    vi.spyOn(libraryApi, 'verifyEmail').mockResolvedValueOnce({
      message: 'Your email address has been verified! You can now sign in to your Folio account.',
      data: { email_verified: true, requires_approval: false, status: 'active' },
    });

    await router.push('/verify-email?id=5&hash=abc&expires=9999999999&signature=sig');
    await router.isReady();

    const wrapper = mount(VerifyEmailView, {
      global: { plugins: [pinia, router] },
    });
    await flushPromises();

    expect(wrapper.text()).toContain('Email Verified — Ready to Sign In!');
    expect(wrapper.text()).toContain('You can now sign in to your Folio account.');
  });
});
