import { describe, it, expect, beforeEach, vi } from 'vitest';
import { mount } from '@vue/test-utils';
import { createPinia, setActivePinia } from 'pinia';
import { useSettingsStore } from '@/stores/settings.store';
import { useFormatters } from '@/composables/useFormatters';
import BarChart from '@/components/charts/BarChart.vue';
import LineChart from '@/components/charts/LineChart.vue';
import DonutChart from '@/components/charts/DonutChart.vue';
import CopyLabelPrintModal from '@/components/shared/CopyLabelPrintModal.vue';
import SearchableSelect from '@/components/shared/SearchableSelect.vue';

describe('Phase 8 Frontend Stores, SVG Charts & Shared Components', () => {
    beforeEach(() => {
        setActivePinia(createPinia());
    });

    it('formats currency dynamically from settings store currency symbol', () => {
        const settingsStore = useSettingsStore();
        const { formatCurrency } = useFormatters();

        expect(formatCurrency(25)).toBe('₱25.00');

        settingsStore.setCurrency('$', 'USD');
        expect(formatCurrency(1234.5)).toBe('$1,234.50');

        // Explicit override still works
        expect(formatCurrency(10, '€')).toBe('€10.00');
    });

    it('renders SVG BarChart, LineChart, and DonutChart cleanly with data and empty states', () => {
        const bar = mount(BarChart, {
            props: {
                title: 'Top books',
                items: [
                    { label: 'Clean Architecture', value: 12 },
                    { label: 'Refactoring', value: 8 },
                ],
                valueSuffix: ' loans',
            },
        });
        expect(bar.find('svg[role="img"]').exists()).toBe(true);
        expect(bar.text()).toContain('12 loans');

        const line = mount(LineChart, {
            props: {
                title: 'Monthly trend',
                labels: ['Oct', 'Nov', 'Dec'],
                series: [{ name: 'Borrowings', color: '#991B1B', values: [5, 9, 14] }],
            },
        });
        expect(line.find('polyline').exists()).toBe(true);
        expect(line.text()).toContain('Borrowings');

        const donut = mount(DonutChart, {
            props: {
                title: 'Inventory',
                slices: [
                    { label: 'Available', value: 6, color: '#10b981' },
                    { label: 'Borrowed', value: 4, color: '#4f46e5' },
                ],
                centerLabel: 'Copies',
            },
        });
        expect(donut.text()).toContain('10');
        expect(donut.text()).toContain('60%');
    });

    it('renders CopyLabelPrintModal with Code 39 SVG barcode and QR matrix SVG', () => {
        const wrapper = mount(CopyLabelPrintModal, {
            props: {
                open: true,
                copy: {
                    id: 1,
                    book_id: 1,
                    accession_number: 'ACC-2026-0001',
                    barcode: 'BC-89000001',
                    condition: 'new',
                    status: 'available',
                    book: {
                        id: 1,
                        title: 'Clean Architecture',
                        language: 'English',
                    },
                },
            },
            global: {
                stubs: {
                    Teleport: true,
                },
            },
        });

        expect(wrapper.text()).toContain('ACC-2026-0001');
        expect(wrapper.text()).toContain('*BC-89000001*');
        expect(wrapper.findAll('svg[role="img"]').length).toBe(2);
    });

    it('fetches and selects options in SearchableSelect', async () => {
        const fetcher = vi.fn().mockResolvedValue([
            { value: 42, label: 'MBR-2026-0042 — Juan Dela Cruz', sublabel: 'juan@example.com' },
        ]);

        const wrapper = mount(SearchableSelect, {
            props: {
                modelValue: '',
                fetcher,
                placeholder: 'Find member',
            },
            global: {
                stubs: {
                    Teleport: true,
                },
            },
        });

        await wrapper.find('input').trigger('focus');
        await new Promise((r) => setTimeout(r, 10));
        expect(fetcher).toHaveBeenCalledTimes(1);

        const optionBtn = wrapper.find('[role="option"]');
        expect(optionBtn.exists()).toBe(true);
        await optionBtn.trigger('click');

        expect(wrapper.emitted('update:modelValue')?.[0]).toEqual([42]);
    });
});
