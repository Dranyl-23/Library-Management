import { defineStore } from 'pinia';
import { ref } from 'vue';
import { libraryApi } from '@/services/api/library.api';
import { useAuthStore } from '@/stores/auth.store';

export const useStaffBadgesStore = defineStore('staffBadges', () => {
    const pendingMembers = ref(0);
    const pendingVerifiedMembers = ref(0);
    const pendingPurchaseRequests = ref(0);
    const loading = ref(false);

    async function fetchCounts(): Promise<void> {
        const authStore = useAuthStore();
        const version = authStore.sessionVersion;
        loading.value = true;
        try {
            const res = await libraryApi.getPendingCounts();
            if (version !== authStore.sessionVersion || !authStore.isAuthenticated) return;
            pendingMembers.value = Math.max(0, res.data?.pending_members ?? 0);
            pendingVerifiedMembers.value = Math.max(0, res.data?.pending_verified_members ?? 0);
            pendingPurchaseRequests.value = Math.max(0, res.data?.pending_purchase_requests ?? 0);
        } catch {
            // Keep badge polling silent on transient network errors
        } finally {
            loading.value = false;
        }
    }

    function reset(): void {
        pendingMembers.value = 0;
        pendingVerifiedMembers.value = 0;
        pendingPurchaseRequests.value = 0;
    }

    return {
        pendingMembers,
        pendingVerifiedMembers,
        pendingPurchaseRequests,
        loading,
        fetchCounts,
        reset,
    };
});
