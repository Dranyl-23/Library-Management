<script setup lang="ts">
import { reactive, ref } from 'vue';
import { useAuthStore } from '@/stores/auth.store';
import { useToastStore } from '@/stores/toast.store';
import { libraryApi } from '@/services/api/library.api';
import StatusBadge from '@/components/ui/StatusBadge.vue';
import LoadingSpinner from '@/components/ui/LoadingSpinner.vue';
import PasswordStrengthMeter from '@/components/ui/PasswordStrengthMeter.vue';

const authStore = useAuthStore();
const toastStore = useToastStore();

const saving = ref(false);
const showCurrentPassword = ref(false);
const showNewPassword = ref(false);
const showConfirmPassword = ref(false);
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
    showCurrentPassword.value = false;
    showNewPassword.value = false;
    showConfirmPassword.value = false;
  } catch (err: any) {
    fieldErrors.value = err.validationErrors || {};
    toastStore.error(err.message || 'Unable to update password.');
  } finally {
    saving.value = false;
  }
}
</script>

<template>
  <div class="w-full space-y-6">
    <!-- Account Summary Card -->
    <div class="card-editorial p-6">
      <h2 class="font-display text-xl font-semibold text-ink">Staff Account Details</h2>
      <p class="text-xs text-ink-muted mt-0.5">Review your active staff identity and assigned role privileges.</p>

      <dl class="mt-5 grid grid-cols-1 sm:grid-cols-2 gap-3.5 text-sm">
        <div class="rounded-2xl bg-surface p-4">
          <dt class="text-[11px] font-semibold uppercase tracking-wider text-ink-muted">Full Name</dt>
          <dd class="font-semibold text-ink mt-1">{{ authStore.user?.name }}</dd>
        </div>
        <div class="rounded-2xl bg-surface p-4">
          <dt class="text-[11px] font-semibold uppercase tracking-wider text-ink-muted">Email Address</dt>
          <dd class="mt-1 flex flex-wrap items-center gap-2">
            <span class="font-semibold text-ink">{{ authStore.user?.email }}</span>
            <span
              v-if="authStore.user?.email_verified_at || authStore.user?.email_verified"
              class="rounded-full bg-lime/35 text-forest px-2.5 py-0.5 text-[11px] font-semibold"
            >
              Verified
            </span>
            <span
              v-else
              class="rounded-full bg-amber-50 text-amber-800 px-2.5 py-0.5 text-[11px] font-semibold"
            >
              Unverified
            </span>
          </dd>
        </div>
        <div class="rounded-2xl bg-surface p-4">
          <dt class="text-[11px] font-semibold uppercase tracking-wider text-ink-muted">Assigned Role</dt>
          <dd class="mt-1 flex items-center gap-2">
            <span class="font-semibold text-ink">{{ authStore.user?.role?.name || authStore.roleSlug }}</span>
            <StatusBadge :status="authStore.roleSlug" />
          </dd>
        </div>
        <div class="rounded-2xl bg-surface p-4">
          <dt class="text-[11px] font-semibold uppercase tracking-wider text-ink-muted">Account Status</dt>
          <dd class="mt-1"><StatusBadge :status="authStore.user?.status" /></dd>
        </div>
      </dl>
    </div>

    <!-- Change Password Card -->
    <div class="card-editorial p-6">
      <h3 class="font-display text-lg font-semibold text-ink">Change Password</h3>
      <p class="text-xs text-ink-muted mt-0.5">
        Use a strong password of at least 8 characters. Updating your password revokes other active API tokens.
      </p>

      <form class="mt-5 space-y-4 max-w-md" @submit.prevent="handlePasswordUpdate">
        <div>
          <label for="staff-cur-pw" class="block text-xs font-semibold text-ink mb-1">Current Password *</label>
          <div class="relative">
            <input
              id="staff-cur-pw"
              v-model="form.current_password"
              :type="showCurrentPassword ? 'text' : 'password'"
              required
              autocomplete="current-password"
              class="w-full rounded-xl border border-black/14 bg-surface/50 focus:bg-white focus:border-ink pl-3.5 pr-10 py-2 text-sm focus:outline-none"
            />
            <button
              type="button"
              :aria-label="showCurrentPassword ? 'Hide current password' : 'Show current password'"
              class="absolute inset-y-0 right-0 flex items-center pr-3 text-ink-muted hover:text-ink transition-colors cursor-pointer"
              @click="showCurrentPassword = !showCurrentPassword"
            >
              <svg
                v-if="!showCurrentPassword"
                xmlns="http://www.w3.org/2000/svg"
                fill="none"
                viewBox="0 0 24 24"
                stroke-width="1.8"
                stroke="currentColor"
                class="w-4 h-4"
              >
                <path stroke-linecap="round" stroke-linejoin="round" d="M2.036 12.322a1.012 1.012 0 0 1 0-.639C3.423 7.51 7.36 4.5 12 4.5c4.638 0 8.573 3.007 9.963 7.178.07.207.07.431 0 .639C20.577 16.49 16.64 19.5 12 19.5c-4.638 0-8.573-3.007-9.963-7.178Z" />
                <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 1 1-6 0 3 3 0 0 1 6 0Z" />
              </svg>
              <svg
                v-else
                xmlns="http://www.w3.org/2000/svg"
                fill="none"
                viewBox="0 0 24 24"
                stroke-width="1.8"
                stroke="currentColor"
                class="w-4 h-4"
              >
                <path stroke-linecap="round" stroke-linejoin="round" d="M3.98 8.223A10.477 10.477 0 0 0 1.934 12C3.226 16.338 7.244 19.5 12 19.5c.993 0 1.953-.138 2.863-.395M6.228 6.228A10.451 10.451 0 0 1 12 4.5c4.756 0 8.773 3.162 10.065 7.498a10.522 10.522 0 0 1-4.293 5.774M6.228 6.228 3 3m3.228 3.228 3.65 3.65m7.894 7.894L21 21m-3.228-3.228-3.65-3.65m0 0a3 3 0 1 0-4.243-4.243m4.242 4.242L9.88 9.88" />
              </svg>
            </button>
          </div>
          <p v-if="fieldErrors.current_password" class="text-xs text-rose-600 mt-1">{{ fieldErrors.current_password[0] }}</p>
        </div>

        <div>
          <label for="staff-new-pw" class="block text-xs font-semibold text-ink mb-1">New Password (min 8 chars) *</label>
          <div class="relative">
            <input
              id="staff-new-pw"
              v-model="form.password"
              :type="showNewPassword ? 'text' : 'password'"
              required
              minlength="8"
              autocomplete="new-password"
              class="w-full rounded-xl border border-black/14 bg-surface/50 focus:bg-white focus:border-ink pl-3.5 pr-10 py-2 text-sm focus:outline-none"
            />
            <button
              type="button"
              :aria-label="showNewPassword ? 'Hide new password' : 'Show new password'"
              class="absolute inset-y-0 right-0 flex items-center pr-3 text-ink-muted hover:text-ink transition-colors cursor-pointer"
              @click="showNewPassword = !showNewPassword"
            >
              <svg
                v-if="!showNewPassword"
                xmlns="http://www.w3.org/2000/svg"
                fill="none"
                viewBox="0 0 24 24"
                stroke-width="1.8"
                stroke="currentColor"
                class="w-4 h-4"
              >
                <path stroke-linecap="round" stroke-linejoin="round" d="M2.036 12.322a1.012 1.012 0 0 1 0-.639C3.423 7.51 7.36 4.5 12 4.5c4.638 0 8.573 3.007 9.963 7.178.07.207.07.431 0 .639C20.577 16.49 16.64 19.5 12 19.5c-4.638 0-8.573-3.007-9.963-7.178Z" />
                <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 1 1-6 0 3 3 0 0 1 6 0Z" />
              </svg>
              <svg
                v-else
                xmlns="http://www.w3.org/2000/svg"
                fill="none"
                viewBox="0 0 24 24"
                stroke-width="1.8"
                stroke="currentColor"
                class="w-4 h-4"
              >
                <path stroke-linecap="round" stroke-linejoin="round" d="M3.98 8.223A10.477 10.477 0 0 0 1.934 12C3.226 16.338 7.244 19.5 12 19.5c.993 0 1.953-.138 2.863-.395M6.228 6.228A10.451 10.451 0 0 1 12 4.5c4.756 0 8.773 3.162 10.065 7.498a10.522 10.522 0 0 1-4.293 5.774M6.228 6.228 3 3m3.228 3.228 3.65 3.65m7.894 7.894L21 21m-3.228-3.228-3.65-3.65m0 0a3 3 0 1 0-4.243-4.243m4.242 4.242L9.88 9.88" />
              </svg>
            </button>
          </div>
          <p v-if="fieldErrors.password" class="text-xs text-rose-600 mt-1">{{ fieldErrors.password[0] }}</p>
          <PasswordStrengthMeter
            :password="form.password"
            :confirm-password="form.password_confirmation"
          />
        </div>

        <div>
          <label for="staff-confirm-pw" class="block text-xs font-semibold text-ink mb-1">Confirm New Password *</label>
          <div class="relative">
            <input
              id="staff-confirm-pw"
              v-model="form.password_confirmation"
              :type="showConfirmPassword ? 'text' : 'password'"
              required
              minlength="8"
              autocomplete="new-password"
              class="w-full rounded-xl border border-black/14 bg-surface/50 focus:bg-white focus:border-ink pl-3.5 pr-10 py-2 text-sm focus:outline-none"
            />
            <button
              type="button"
              :aria-label="showConfirmPassword ? 'Hide confirm new password' : 'Show confirm new password'"
              class="absolute inset-y-0 right-0 flex items-center pr-3 text-ink-muted hover:text-ink transition-colors cursor-pointer"
              @click="showConfirmPassword = !showConfirmPassword"
            >
              <svg
                v-if="!showConfirmPassword"
                xmlns="http://www.w3.org/2000/svg"
                fill="none"
                viewBox="0 0 24 24"
                stroke-width="1.8"
                stroke="currentColor"
                class="w-4 h-4"
              >
                <path stroke-linecap="round" stroke-linejoin="round" d="M2.036 12.322a1.012 1.012 0 0 1 0-.639C3.423 7.51 7.36 4.5 12 4.5c4.638 0 8.573 3.007 9.963 7.178.07.207.07.431 0 .639C20.577 16.49 16.64 19.5 12 19.5c-4.638 0-8.573-3.007-9.963-7.178Z" />
                <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 1 1-6 0 3 3 0 0 1 6 0Z" />
              </svg>
              <svg
                v-else
                xmlns="http://www.w3.org/2000/svg"
                fill="none"
                viewBox="0 0 24 24"
                stroke-width="1.8"
                stroke="currentColor"
                class="w-4 h-4"
              >
                <path stroke-linecap="round" stroke-linejoin="round" d="M3.98 8.223A10.477 10.477 0 0 0 1.934 12C3.226 16.338 7.244 19.5 12 19.5c.993 0 1.953-.138 2.863-.395M6.228 6.228A10.451 10.451 0 0 1 12 4.5c4.756 0 8.773 3.162 10.065 7.498a10.522 10.522 0 0 1-4.293 5.774M6.228 6.228 3 3m3.228 3.228 3.65 3.65m7.894 7.894L21 21m-3.228-3.228-3.65-3.65m0 0a3 3 0 1 0-4.243-4.243m4.242 4.242L9.88 9.88" />
              </svg>
            </button>
          </div>
        </div>

        <button
          type="submit"
          :disabled="saving"
          class="btn-overtake-dark inline-flex items-center gap-1.5 px-6 py-2.5 text-xs disabled:opacity-50"
        >
          <LoadingSpinner v-if="saving" size="xs" />
          {{ saving ? 'Updating Password...' : 'Update Password' }}
        </button>
      </form>
    </div>
  </div>
</template>
