<script setup lang="ts">
import { reactive, ref } from 'vue';
import { useAuthStore } from '@/stores/auth.store';
import { useToastStore } from '@/stores/toast.store';
import { libraryApi } from '@/services/api/library.api';
import StatusBadge from '@/components/ui/StatusBadge.vue';

const authStore = useAuthStore();
const toastStore = useToastStore();

const saving = ref(false);
const fieldErrors = ref<Record<string, string[]>>({});
const form = reactive({
  current_password: '',
  password: '',
  password_confirmation: '',
});

async function handlePasswordUpdate() {
  saving.value = true;
  fieldErrors.value = {};
  try {
    await libraryApi.updatePassword({ ...form });
    toastStore.success('Password updated successfully. All other active sessions have been revoked.');
    form.current_password = '';
    form.password = '';
    form.password_confirmation = '';
  } catch (err: any) {
    fieldErrors.value = err.validationErrors || {};
    toastStore.error(err.message || 'Unable to update password.');
  } finally {
    saving.value = false;
  }
}
</script>

<template>
  <div class="max-w-3xl space-y-6">
    <!-- Account Summary Card -->
    <div class="card-editorial p-6">
      <h2 class="font-display text-xl font-semibold text-[#0b0b0c]">Staff Account Details</h2>
      <p class="text-xs text-[#6a6e6e] mt-0.5">Review your active staff identity and assigned role privileges.</p>

      <dl class="mt-5 grid grid-cols-1 sm:grid-cols-2 gap-3.5 text-sm">
        <div class="rounded-2xl bg-[#f5f5f5] p-4">
          <dt class="text-[11px] font-semibold uppercase tracking-wider text-[#6a6e6e]">Full Name</dt>
          <dd class="font-semibold text-[#0b0b0c] mt-1">{{ authStore.user?.name }}</dd>
        </div>
        <div class="rounded-2xl bg-[#f5f5f5] p-4">
          <dt class="text-[11px] font-semibold uppercase tracking-wider text-[#6a6e6e]">Email Address</dt>
          <dd class="font-semibold text-[#0b0b0c] mt-1">{{ authStore.user?.email }}</dd>
        </div>
        <div class="rounded-2xl bg-[#f5f5f5] p-4">
          <dt class="text-[11px] font-semibold uppercase tracking-wider text-[#6a6e6e]">Assigned Role</dt>
          <dd class="mt-1 flex items-center gap-2">
            <span class="font-semibold text-[#0b0b0c]">{{ authStore.user?.role?.name || authStore.roleSlug }}</span>
            <StatusBadge :status="authStore.roleSlug" />
          </dd>
        </div>
        <div class="rounded-2xl bg-[#f5f5f5] p-4">
          <dt class="text-[11px] font-semibold uppercase tracking-wider text-[#6a6e6e]">Account Status</dt>
          <dd class="mt-1"><StatusBadge :status="authStore.user?.status" /></dd>
        </div>
      </dl>
    </div>

    <!-- Change Password Card -->
    <div class="card-editorial p-6">
      <h3 class="font-display text-lg font-semibold text-[#0b0b0c]">Change Password</h3>
      <p class="text-xs text-[#6a6e6e] mt-0.5">
        Use a strong password of at least 8 characters. Updating your password revokes other active API tokens.
      </p>

      <form class="mt-5 space-y-4 max-w-md" @submit.prevent="handlePasswordUpdate">
        <div>
          <label for="staff-cur-pw" class="block text-xs font-semibold text-[#0b0b0c] mb-1">Current Password *</label>
          <input
            id="staff-cur-pw"
            v-model="form.current_password"
            type="password"
            required
            autocomplete="current-password"
            class="w-full rounded-xl border border-black/14 bg-[#f5f5f5]/50 focus:bg-white focus:border-[#0b0b0c] px-3.5 py-2 text-sm focus:outline-none"
          />
          <p v-if="fieldErrors.current_password" class="text-xs text-rose-600 mt-1">{{ fieldErrors.current_password[0] }}</p>
        </div>

        <div>
          <label for="staff-new-pw" class="block text-xs font-semibold text-[#0b0b0c] mb-1">New Password (min 8 chars) *</label>
          <input
            id="staff-new-pw"
            v-model="form.password"
            type="password"
            required
            minlength="8"
            autocomplete="new-password"
            class="w-full rounded-xl border border-black/14 bg-[#f5f5f5]/50 focus:bg-white focus:border-[#0b0b0c] px-3.5 py-2 text-sm focus:outline-none"
          />
          <p v-if="fieldErrors.password" class="text-xs text-rose-600 mt-1">{{ fieldErrors.password[0] }}</p>
        </div>

        <div>
          <label for="staff-confirm-pw" class="block text-xs font-semibold text-[#0b0b0c] mb-1">Confirm New Password *</label>
          <input
            id="staff-confirm-pw"
            v-model="form.password_confirmation"
            type="password"
            required
            minlength="8"
            autocomplete="new-password"
            class="w-full rounded-xl border border-black/14 bg-[#f5f5f5]/50 focus:bg-white focus:border-[#0b0b0c] px-3.5 py-2 text-sm focus:outline-none"
          />
        </div>

        <button
          type="submit"
          :disabled="saving"
          class="btn-overtake-dark px-6 py-2.5 text-xs"
        >
          {{ saving ? 'Updating Password...' : 'Update Password' }}
        </button>
      </form>
    </div>
  </div>
</template>
