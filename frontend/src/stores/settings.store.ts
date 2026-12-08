import { defineStore } from 'pinia';
import { computed, ref } from 'vue';
import { libraryApi } from '@/services/api/library.api';
import type { PublicPoliciesPayload } from '@/types/library';

export const useSettingsStore = defineStore('settings', () => {
    const publicData = ref<PublicPoliciesPayload | null>(null);
    const loaded = ref(false);
    const loading = ref(false);

    const currencySymbol = computed(() => publicData.value?.policies.currency_symbol || '₱');
    const currencyCode = computed(() => publicData.value?.policies.currency_code || 'PHP');
    const policies = computed(() => publicData.value?.policies || null);
    const libraryInfo = computed(() => publicData.value?.library || null);
    const publicStats = computed(() => publicData.value?.stats || null);
    const allowPublicRegistration = computed(
        () => publicData.value?.policies.allow_public_registration !== false
    );

    async function loadPublicPolicies(force = false): Promise<void> {
        if ((loaded.value || loading.value) && !force) return;
        loading.value = true;
        try {
            const res = await libraryApi.getPublicPolicies();
            publicData.value = res.data;
            loaded.value = true;
        } catch {
            // Keep graceful defaults when offline or unseeded
        } finally {
            loading.value = false;
        }
    }

    function setCurrency(symbol: string, code?: string): void {
        if (!publicData.value) {
            publicData.value = {
                policies: {
                    max_active_loans: 3,
                    loan_duration_days: 7,
                    max_renewals: 1,
                    renewal_duration_days: 7,
                    daily_fine_rate: '10.00',
                    fine_grace_period_days: 0,
                    max_unpaid_fine_threshold: '0.00',
                    reservation_hold_hours: 48,
                    max_active_reservations: 3,
                    currency_code: code || 'PHP',
                    currency_symbol: symbol || '₱',
                },
                library: {
                    library_name: 'Folio Library',
                    tagline: '',
                    opening_hours: '',
                    contact_email: '',
                    contact_phone: '',
                    address: '',
                },
                stats: { total_titles: 0, available_copies: 0, total_categories: 0 },
            };
        } else {
            publicData.value.policies.currency_symbol = symbol || '₱';
            if (code) {
                publicData.value.policies.currency_code = code;
            }
        }
    }

    return {
        publicData,
        loaded,
        loading,
        currencySymbol,
        currencyCode,
        policies,
        libraryInfo,
        publicStats,
        allowPublicRegistration,
        loadPublicPolicies,
        setCurrency,
    };
});
