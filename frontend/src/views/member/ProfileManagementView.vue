<script setup lang="ts">
import { computed, onMounted, reactive, ref } from 'vue';
import { useRouter } from 'vue-router';
import { libraryApi } from '@/services/api/library.api';
import { useAuthStore } from '@/stores/auth.store';
import { useToastStore } from '@/stores/toast.store';
import LoadingSpinner from '@/components/ui/LoadingSpinner.vue';
import PasswordStrengthMeter from '@/components/ui/PasswordStrengthMeter.vue';

const router = useRouter();
const authStore = useAuthStore();
const toastStore = useToastStore();

const savingProfile = ref(false);
const savingPassword = ref(false);
const profileErrors = ref<Record<string, string[]>>({});
const passwordErrors = ref<Record<string, string[]>>({});
const showCurrentPassword = ref(false);
const showNewPassword = ref(false);
const showConfirmPassword = ref(false);
const showEmailPassword = ref(false);

const profileForm = reactive({
  first_name: '',
  last_name: '',
  email: '',
  current_password: '',
  contact_number: '',
  address: '',
});

const passwordForm = reactive({
  current_password: '',
  password: '',
  password_confirmation: '',
});

const emailChanged = computed(
  () =>
    profileForm.email.trim().toLowerCase() !==
    (authStore.user?.email || '').trim().toLowerCase()
);

onMounted(() => {
  const member = authStore.user?.member;
  profileForm.first_name = member?.first_name || '';
  profileForm.last_name = member?.last_name || '';
  profileForm.email = authStore.user?.email || '';
  profileForm.contact_number = member?.contact_number || '';
  profileForm.address = member?.address || '';
});

async function updateProfile() {
  const memberId = authStore.user?.member?.id;
  if (!memberId) return;
  const didChangeEmail = emailChanged.value;
  savingProfile.value = true;
  profileErrors.value = {};
  try {
    const payload: Record<string, unknown> = {
      first_name: profileForm.first_name,
      last_name: profileForm.last_name,
      email: profileForm.email,
      contact_number: profileForm.contact_number,
      address: profileForm.address,
    };
    if (didChangeEmail) {
      payload.current_password = profileForm.current_password;
    }
    await libraryApi.updateMember(memberId, payload);
    profileForm.current_password = '';
    if (didChangeEmail) {
      toastStore.success('Email updated. Please verify your new email address before signing back in.');
      authStore.clearSession();
      router.push({ path: '/login', query: { email_changed: '1' } });
      return;
    }
    await authStore.refreshProfile();
    toastStore.success('Profile details updated.');
  } catch (err: any) {
    profileErrors.value = err.validationErrors || {};
    toastStore.error(err.message);
  } finally {
    savingProfile.value = false;
  }
}

async function changePassword() {
  savingPassword.value = true;
  passwordErrors.value = {};
  try {
    await libraryApi.updatePassword(passwordForm);
    passwordForm.current_password = '';
    passwordForm.password = '';
    passwordForm.password_confirmation = '';
    showCurrentPassword.value = false;
    showNewPassword.value = false;
    showConfirmPassword.value = false;
    toastStore.success('Password updated successfully.');
  } catch (err: any) {
    passwordErrors.value = err.validationErrors || {};
    toastStore.error(err.message);
  } finally {
    savingPassword.value = false;
  }
}
</script>

<template>
  <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
    <!-- Profile Form -->
    <form class="card-editorial p-6 space-y-4" @submit.prevent="updateProfile">
      <div>
        <h2 class="font-display text-lg font-semibold text-ink">My Member Profile</h2>
        <p class="text-xs text-ink-muted">Update your personal contact information.</p>
      </div>
      <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
        <div>
          <label for="profile-first-name" class="block text-xs font-semibold text-ink mb-1">First Name</label>
          <input
            id="profile-first-name"
            v-model="profileForm.first_name"
            type="text"
            required
            class="w-full rounded-xl border border-black/14 bg-surface/50 focus:bg-white focus:border-ink px-3.5 py-2 text-sm text-ink focus:outline-none"
          />
        </div>
        <div>
          <label for="profile-last-name" class="block text-xs font-semibold text-ink mb-1">Last Name</label>
          <input
            id="profile-last-name"
            v-model="profileForm.last_name"
            type="text"
            required
            class="w-full rounded-xl border border-black/14 bg-surface/50 focus:bg-white focus:border-ink px-3.5 py-2 text-sm text-ink focus:outline-none"
          />
        </div>
      </div>
      <div>
        <label for="profile-email" class="block text-xs font-semibold text-ink mb-1">Email Address</label>
        <input
          id="profile-email"
          v-model="profileForm.email"
          type="email"
          required
          class="w-full rounded-xl border border-black/14 bg-surface/50 focus:bg-white focus:border-ink px-3.5 py-2 text-sm text-ink focus:outline-none"
        />
        <p v-if="profileErrors.email" class="text-xs text-rose-600 mt-1">{{ profileErrors.email[0] }}</p>
      </div>
      <div v-if="emailChanged" class="rounded-2xl bg-surface border border-black/8 p-3.5 space-y-1.5">
        <label for="profile-email-password" class="block text-xs font-semibold text-ink">
          Current Password Required to Change Email *
        </label>
        <div class="relative">
          <input
            id="profile-email-password"
            v-model="profileForm.current_password"
            :type="showEmailPassword ? 'text' : 'password'"
            required
            autocomplete="current-password"
            placeholder="Enter your current password"
            class="w-full rounded-xl border border-black/14 bg-white focus:border-ink pl-3.5 pr-10 py-2 text-sm text-ink focus:outline-none"
          />
          <button
            type="button"
            :aria-label="showEmailPassword ? 'Hide current password' : 'Show current password'"
            class="absolute inset-y-0 right-0 flex items-center pr-3 text-ink-muted hover:text-ink transition-colors cursor-pointer"
            @click="showEmailPassword = !showEmailPassword"
          >
            <svg v-if="!showEmailPassword" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" class="w-4 h-4">
              <path stroke-linecap="round" stroke-linejoin="round" d="M2.036 12.322a1.012 1.012 0 0 1 0-.639C3.423 7.51 7.36 4.5 12 4.5c4.638 0 8.573 3.007 9.963 7.178.07.207.07.431 0 .639C20.577 16.49 16.64 19.5 12 19.5c-4.638 0-8.573-3.007-9.963-7.178Z" />
              <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 1 1-6 0 3 3 0 0 1 6 0Z" />
            </svg>
            <svg v-else xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" class="w-4 h-4">
              <path stroke-linecap="round" stroke-linejoin="round" d="M3.98 8.223A10.477 10.477 0 0 0 1.934 12C3.226 16.338 7.244 19.5 12 19.5c.993 0 1.953-.138 2.863-.395M6.228 6.228A10.451 10.451 0 0 1 12 4.5c4.756 0 8.773 3.162 10.065 7.498a10.522 10.522 0 0 1-4.293 5.774M6.228 6.228 3 3m3.228 3.228 3.65 3.65m7.894 7.894L21 21m-3.228-3.228-3.65-3.65m0 0a3 3 0 1 0-4.243-4.243m4.242 4.242L9.88 9.88" />
            </svg>
          </button>
        </div>
        <p class="text-[11px] text-ink-muted">Changing your email will send a fresh verification link and require you to sign in again after verifying.</p>
      </div>
      <div>
        <label for="profile-contact" class="block text-xs font-semibold text-ink mb-1">Contact Number</label>
        <input
          id="profile-contact"
          v-model="profileForm.contact_number"
          type="text"
          required
          class="w-full rounded-xl border border-black/14 bg-surface/50 focus:bg-white focus:border-ink px-3.5 py-2 text-sm text-ink focus:outline-none"
        />
        <p v-if="profileErrors.contact_number" class="text-xs text-rose-600 mt-1">{{ profileErrors.contact_number[0] }}</p>
      </div>
      <div>
        <label for="profile-address" class="block text-xs font-semibold text-ink mb-1">Address</label>
        <input
          id="profile-address"
          v-model="profileForm.address"
          type="text"
          required
          class="w-full rounded-xl border border-black/14 bg-surface/50 focus:bg-white focus:border-ink px-3.5 py-2 text-sm text-ink focus:outline-none"
        />
        <p v-if="profileErrors.address" class="text-xs text-rose-600 mt-1">{{ profileErrors.address[0] }}</p>
      </div>
      <button type="submit" :disabled="savingProfile" class="btn-overtake-dark px-5 py-2.5 text-xs">
        <LoadingSpinner v-if="savingProfile" size-class="w-3.5 h-3.5 text-lime" />
        <span>{{ savingProfile ? 'Saving...' : 'Update Profile' }}</span>
      </button>
    </form>

    <!-- Password Form -->
    <form class="card-editorial p-6 space-y-4" @submit.prevent="changePassword">
      <div>
        <h2 class="font-display text-lg font-semibold text-ink">Change Account Password</h2>
        <p class="text-xs text-ink-muted">Use a strong password of at least 8 characters.</p>
      </div>
      <div>
        <label for="member-current-pw" class="block text-xs font-semibold text-ink mb-1">Current Password</label>
        <div class="relative">
          <input
            id="member-current-pw"
            v-model="passwordForm.current_password"
            :type="showCurrentPassword ? 'text' : 'password'"
            required
            autocomplete="current-password"
            class="w-full rounded-xl border border-black/14 bg-surface/50 focus:bg-white focus:border-ink pl-3.5 pr-10 py-2 text-sm text-ink focus:outline-none"
          />
          <button
            type="button"
            :aria-label="showCurrentPassword ? 'Hide current password' : 'Show current password'"
            class="absolute inset-y-0 right-0 flex items-center pr-3 text-ink-muted hover:text-ink transition-colors cursor-pointer"
            @click="showCurrentPassword = !showCurrentPassword"
          >
            <svg v-if="!showCurrentPassword" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" class="w-4 h-4">
              <path stroke-linecap="round" stroke-linejoin="round" d="M2.036 12.322a1.012 1.012 0 0 1 0-.639C3.423 7.51 7.36 4.5 12 4.5c4.638 0 8.573 3.007 9.963 7.178.07.207.07.431 0 .639C20.577 16.49 16.64 19.5 12 19.5c-4.638 0-8.573-3.007-9.963-7.178Z" />
              <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 1 1-6 0 3 3 0 0 1 6 0Z" />
            </svg>
            <svg v-else xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" class="w-4 h-4">
              <path stroke-linecap="round" stroke-linejoin="round" d="M3.98 8.223A10.477 10.477 0 0 0 1.934 12C3.226 16.338 7.244 19.5 12 19.5c.993 0 1.953-.138 2.863-.395M6.228 6.228A10.451 10.451 0 0 1 12 4.5c4.756 0 8.773 3.162 10.065 7.498a10.522 10.522 0 0 1-4.293 5.774M6.228 6.228 3 3m3.228 3.228 3.65 3.65m7.894 7.894L21 21m-3.228-3.228-3.65-3.65m0 0a3 3 0 1 0-4.243-4.243m4.242 4.242L9.88 9.88" />
            </svg>
          </button>
        </div>
        <p v-if="passwordErrors.current_password" class="text-xs text-rose-600 mt-1">{{ passwordErrors.current_password[0] }}</p>
      </div>
      <div>
        <label for="member-new-pw" class="block text-xs font-semibold text-ink mb-1">New Password</label>
        <div class="relative">
          <input
            id="member-new-pw"
            v-model="passwordForm.password"
            :type="showNewPassword ? 'text' : 'password'"
            required
            minlength="8"
            autocomplete="new-password"
            class="w-full rounded-xl border border-black/14 bg-surface/50 focus:bg-white focus:border-ink pl-3.5 pr-10 py-2 text-sm text-ink focus:outline-none"
          />
          <button
            type="button"
            :aria-label="showNewPassword ? 'Hide new password' : 'Show new password'"
            class="absolute inset-y-0 right-0 flex items-center pr-3 text-ink-muted hover:text-ink transition-colors cursor-pointer"
            @click="showNewPassword = !showNewPassword"
          >
            <svg v-if="!showNewPassword" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" class="w-4 h-4">
              <path stroke-linecap="round" stroke-linejoin="round" d="M2.036 12.322a1.012 1.012 0 0 1 0-.639C3.423 7.51 7.36 4.5 12 4.5c4.638 0 8.573 3.007 9.963 7.178.07.207.07.431 0 .639C20.577 16.49 16.64 19.5 12 19.5c-4.638 0-8.573-3.007-9.963-7.178Z" />
              <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 1 1-6 0 3 3 0 0 1 6 0Z" />
            </svg>
            <svg v-else xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" class="w-4 h-4">
              <path stroke-linecap="round" stroke-linejoin="round" d="M3.98 8.223A10.477 10.477 0 0 0 1.934 12C3.226 16.338 7.244 19.5 12 19.5c.993 0 1.953-.138 2.863-.395M6.228 6.228A10.451 10.451 0 0 1 12 4.5c4.756 0 8.773 3.162 10.065 7.498a10.522 10.522 0 0 1-4.293 5.774M6.228 6.228 3 3m3.228 3.228 3.65 3.65m7.894 7.894L21 21m-3.228-3.228-3.65-3.65m0 0a3 3 0 1 0-4.243-4.243m4.242 4.242L9.88 9.88" />
            </svg>
          </button>
        </div>
        <p v-if="passwordErrors.password" class="text-xs text-rose-600 mt-1">{{ passwordErrors.password[0] }}</p>
        <PasswordStrengthMeter
          :password="passwordForm.password"
          :confirm-password="passwordForm.password_confirmation"
        />
      </div>
      <div>
        <label for="member-confirm-pw" class="block text-xs font-semibold text-ink mb-1">Confirm New Password</label>
        <div class="relative">
          <input
            id="member-confirm-pw"
            v-model="passwordForm.password_confirmation"
            :type="showConfirmPassword ? 'text' : 'password'"
            required
            minlength="8"
            autocomplete="new-password"
            class="w-full rounded-xl border border-black/14 bg-surface/50 focus:bg-white focus:border-ink pl-3.5 pr-10 py-2 text-sm text-ink focus:outline-none"
          />
          <button
            type="button"
            :aria-label="showConfirmPassword ? 'Hide confirmed password' : 'Show confirmed password'"
            class="absolute inset-y-0 right-0 flex items-center pr-3 text-ink-muted hover:text-ink transition-colors cursor-pointer"
            @click="showConfirmPassword = !showConfirmPassword"
          >
            <svg v-if="!showConfirmPassword" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" class="w-4 h-4">
              <path stroke-linecap="round" stroke-linejoin="round" d="M2.036 12.322a1.012 1.012 0 0 1 0-.639C3.423 7.51 7.36 4.5 12 4.5c4.638 0 8.573 3.007 9.963 7.178.07.207.07.431 0 .639C20.577 16.49 16.64 19.5 12 19.5c-4.638 0-8.573-3.007-9.963-7.178Z" />
              <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 1 1-6 0 3 3 0 0 1 6 0Z" />
            </svg>
            <svg v-else xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" class="w-4 h-4">
              <path stroke-linecap="round" stroke-linejoin="round" d="M3.98 8.223A10.477 10.477 0 0 0 1.934 12C3.226 16.338 7.244 19.5 12 19.5c.993 0 1.953-.138 2.863-.395M6.228 6.228A10.451 10.451 0 0 1 12 4.5c4.756 0 8.773 3.162 10.065 7.498a10.522 10.522 0 0 1-4.293 5.774M6.228 6.228 3 3m3.228 3.228 3.65 3.65m7.894 7.894L21 21m-3.228-3.228-3.65-3.65m0 0a3 3 0 1 0-4.243-4.243m4.242 4.242L9.88 9.88" />
            </svg>
          </button>
        </div>
      </div>
      <button type="submit" :disabled="savingPassword" class="btn-overtake-dark px-5 py-2.5 text-xs">
        <LoadingSpinner v-if="savingPassword" size-class="w-3.5 h-3.5 text-lime" />
        <span>{{ savingPassword ? 'Updating...' : 'Change Password' }}</span>
      </button>
    </form>
  </div>
</template>
