import { describe, it, expect, vi } from 'vitest';
import { mount, flushPromises } from '@vue/test-utils';
import { createPinia } from 'pinia';
import { libraryApi } from '@/services/api/library.api';
import CustomSelect from '@/components/ui/CustomSelect.vue';
import CustomMultiSelect from '@/components/ui/CustomMultiSelect.vue';
import CustomDatePicker from '@/components/ui/CustomDatePicker.vue';
import CustomCheckbox from '@/components/ui/CustomCheckbox.vue';
import WavyText from '@/components/ui/WavyText.vue';
import RegisterView from '@/views/auth/RegisterView.vue';

describe('Custom Overtake Form Controls', () => {
  it('opens CustomSelect menu, filters options, and emits selected value', async () => {
    const wrapper = mount(CustomSelect, {
      props: {
        modelValue: 'good',
        searchable: true,
        options: [
          { value: 'new', label: 'New' },
          { value: 'good', label: 'Good' },
          { value: 'damaged', label: 'Damaged' },
        ],
      },
      global: {
        stubs: { Teleport: true },
      },
    });

    expect(wrapper.find('button[role="combobox"]').text()).toContain('Good');

    await wrapper.find('button[role="combobox"]').trigger('click');
    const options = wrapper.findAll('[role="option"]');
    expect(options.length).toBe(3);

    await wrapper.find('input[type="text"]').setValue('dam');
    const filtered = wrapper.findAll('[role="option"]');
    expect(filtered.length).toBe(1);
    await filtered[0].trigger('click');

    expect(wrapper.emitted('update:modelValue')?.[0]).toEqual(['damaged']);
    expect(wrapper.emitted('change')?.[0]).toEqual(['damaged']);
  });

  it('positions searchable CustomSelect with fixed coordinates on open and focuses search with preventScroll', async () => {
    const focusSpy = vi.spyOn(HTMLElement.prototype, 'focus');
    const options = Array.from({ length: 12 }, (_, idx) => ({
      value: String(idx + 1),
      label: `Category ${idx + 1}`,
    }));

    const wrapper = mount(CustomSelect, {
      props: {
        modelValue: '',
        options,
        placeholder: 'All Categories',
      },
      global: {
        stubs: { Teleport: true },
      },
    });

    await wrapper.find('button[role="combobox"]').trigger('click');

    const listbox = wrapper.find('[role="listbox"]');
    expect(listbox.exists()).toBe(true);
    expect(listbox.classes()).toContain('fixed');
    expect((listbox.element as HTMLElement).style.position).toBe('fixed');

    expect(focusSpy).toHaveBeenCalledWith({ preventScroll: true });
    focusSpy.mockRestore();
  });

  it('auto right-aligns CustomSelect when opened near the right edge of the viewport', async () => {
    const origClientWidth = Object.getOwnPropertyDescriptor(document.documentElement, 'clientWidth');
    Object.defineProperty(document.documentElement, 'clientWidth', {
      configurable: true,
      value: 1263,
    });

    const wrapper = mount(CustomSelect, {
      props: {
        modelValue: '',
        searchable: true,
        options: [
          { value: '', label: 'All Publishers' },
          { value: '1', label: 'Ateneo de Manila University Press' },
          { value: '2', label: 'Addison-Wesley Professional' },
        ],
      },
      global: {
        stubs: { Teleport: true },
      },
    });

    const triggerEl = wrapper.find('button[role="combobox"]').element as HTMLElement;
    vi.spyOn(triggerEl, 'getBoundingClientRect').mockReturnValue({
      left: 1080,
      right: 1245,
      top: 160,
      bottom: 200,
      width: 165,
      height: 40,
      x: 1080,
      y: 160,
      toJSON: () => ({}),
    });

    await wrapper.find('button[role="combobox"]').trigger('click');

    const listboxEl = wrapper.find('[role="listbox"]').element as HTMLElement;
    expect(listboxEl.style.left).toBe('auto');
    expect(listboxEl.style.right).toBe('18px');

    if (origClientWidth) {
      Object.defineProperty(document.documentElement, 'clientWidth', origClientWidth);
    } else {
      delete (document.documentElement as any).clientWidth;
    }
    vi.restoreAllMocks();
  });

  it('toggles password visibility eye buttons in RegisterView', async () => {
    vi.spyOn(libraryApi, 'getPublicPolicies').mockResolvedValue({
      data: {
        policies: { allow_public_registration: true },
        library: {},
        stats: {},
      },
    } as any);

    const wrapper = mount(RegisterView, {
      global: {
        plugins: [createPinia()],
        stubs: { RouterLink: true },
      },
    });
    await flushPromises();

    const passwordInput = wrapper.find('#reg-password');
    const confirmInput = wrapper.find('#reg-password-confirm');
    expect(passwordInput.attributes('type')).toBe('password');
    expect(confirmInput.attributes('type')).toBe('password');

    await wrapper.find('button[aria-label="Show password"]').trigger('click');
    expect(passwordInput.attributes('type')).toBe('text');
    expect(wrapper.find('button[aria-label="Hide password"]').exists()).toBe(true);

    await wrapper.find('button[aria-label="Show confirm password"]').trigger('click');
    expect(confirmInput.attributes('type')).toBe('text');
    expect(wrapper.find('button[aria-label="Hide confirm password"]').exists()).toBe(true);

    await wrapper.find('button[aria-label="Hide password"]').trigger('click');
    expect(passwordInput.attributes('type')).toBe('password');
  });

  it('toggles multiple tags in CustomMultiSelect', async () => {
    const wrapper = mount(CustomMultiSelect, {
      props: {
        modelValue: [1],
        options: [
          { value: 1, label: 'Robert C. Martin' },
          { value: 2, label: 'Martin Fowler' },
        ],
      },
      global: {
        stubs: { Teleport: true },
      },
    });

    expect(wrapper.text()).toContain('Robert C. Martin');
    await wrapper.find('[role="combobox"]').trigger('click');
    const opts = wrapper.findAll('[role="option"]');
    await opts[1].trigger('click');

    expect(wrapper.emitted('update:modelValue')?.[0]).toEqual([[1, 2]]);
  });

  it('opens CustomDatePicker calendar and emits ISO date on Today or preset click', async () => {
    const wrapper = mount(CustomDatePicker, {
      props: {
        modelValue: '',
        placeholder: 'Start date',
        showDuePresets: true,
      },
      global: {
        stubs: { Teleport: true },
      },
    });

    expect(wrapper.text()).toContain('Start date');
    await wrapper.find('button[aria-haspopup="dialog"]').trigger('click');
    expect(wrapper.find('[role="dialog"]').exists()).toBe(true);

    const todayBtn = wrapper.findAll('button').find((b) => b.text().trim() === 'Today');
    expect(todayBtn).toBeTruthy();
    await todayBtn!.trigger('click');

    const emitted = wrapper.emitted('update:modelValue')?.[0]?.[0] as string;
    expect(emitted).toMatch(/^\d{4}-\d{2}-\d{2}$/);
  });

  it('toggles CustomCheckbox state and emits update/change events', async () => {
    const wrapper = mount(CustomCheckbox, {
      props: {
        modelValue: false,
        label: 'Available Now',
        pill: true,
      },
    });

    expect(wrapper.text()).toContain('Available Now');
    const input = wrapper.find('input[type="checkbox"]');
    await input.setValue(true);

    expect(wrapper.emitted('update:modelValue')?.[0]).toEqual([true]);
    expect(wrapper.emitted('change')?.[0]).toEqual([true]);
  });

  it('splits characters with staggered wave delays in WavyText while keeping accessible label intact', () => {
    const wrapper = mount(WavyText, {
      props: {
        text: 'Sign In',
        staggerMs: 20,
      },
    });

    expect(wrapper.find('.sr-only').text()).toBe('Sign In');
    const slots = wrapper.findAll('.wavy-char-slot');
    expect(slots.length).toBe(7);
    expect(slots[2].attributes('style')).toContain('--wavy-delay: 40ms');
  });
});
