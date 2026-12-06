import { describe, it, expect } from 'vitest';
import { mount } from '@vue/test-utils';
import CustomSelect from '@/components/ui/CustomSelect.vue';
import CustomMultiSelect from '@/components/ui/CustomMultiSelect.vue';
import CustomDatePicker from '@/components/ui/CustomDatePicker.vue';
import CustomCheckbox from '@/components/ui/CustomCheckbox.vue';
import WavyText from '@/components/ui/WavyText.vue';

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
