<script setup lang="ts">
import { onMounted, reactive, ref } from 'vue';
import { libraryApi } from '@/services/api/library.api';
import { useAuthStore } from '@/stores/auth.store';
import { useToastStore } from '@/stores/toast.store';

const authStore = useAuthStore();
const toastStore = useToastStore();

const savingProfile = ref(false);
const savingPassword = ref(false);
const profileErrors = ref<Record<string, string[]>>({});
const passwordErrors = ref<Record<string, string[]>>({});
const showCurrentPassword = ref(false);
const showNewPassword = ref(false);
const showConfirmPassword = ref(false);

const profileForm = reactive({
  first_name: '',
  last_name: '',
  email: '',
  contact_number: '',
  address: '',
});

const passwordForm = reactive({
  current_password: '',
  password: '',
  password_confirmation: '',
});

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
  savingProfile.value = true;
  profileErrors.value = {};
  try {
    await libraryApi.updateMember(memberId, profileForm);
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
        <h3 class="font-display text-lg font-semibold text-[#0b0b0c]">My Member Profile</h3>
        <p class="text-xs text-[#6a6e6e]">Update your personal contact information.</p>
      </div>
      <div class="grid grid-cols-2 gap-3">
        <div>
          <label class="block text-xs font-semibold text-[#0b0b0c] mb-1">First Name</label>
          <input v-model="profileForm.first_name" type="text" required class="w-full rounded-xl border border-black/14 bg-[#f5f5f5]/50 focus:bg-white focus:border-[#0b0b0c] px-3.5 py-2 text-sm focus:outline-none" />
        </div>
        <div>
          <label class="block text-xs font-semibold text-[#0b0b0c] mb-1">Last Name</label>
          <input v-model="profileForm.last_name" type="text" required class="w-full rounded-xl border border-black/14 bg-[#f5f5f5]/50 focus:bg-white focus:border-[#0b0b0c] px-3.5 py-2 text-sm focus:outline-none" />
        </div>
      </div>
      <div>
        <label class="block text-xs font-semibold text-[#0b0b0c] mb-1">Email Address</label>
        <input v-model="profileForm.email" type="email" required class="w-full rounded-xl border border-black/14 bg-[#f5f5f5]/50 focus:bg-white focus:border-[#0b0b0c] px-3.5 py-2 text-sm focus:outline-none" />
        <p v-if="profileErrors.email" class="text-xs text-rose-600 mt-1">{{ profileErrors.email[0] }}</p>
      </div>
      <div>
        <label class="block text-xs font-semibold text-[#0b0b0c] mb-1">Contact Number</label>
        <input v-model="profileForm.contact_number" type="text" required class="w-full rounded-xl border border-black/14 bg-[#f5f5f5]/50 focus:bg-white focus:border-[#0b0b0c] px-3.5 py-2 text-sm focus:outline-none" />
        <p v-if="profileErrors.contact_number" class="text-xs text-rose-600 mt-1">{{ profileErrors.contact_number[0] }}</p>
      </div>
      <div>
        <label class="block text-xs font-semibold text-[#0b0b0c] mb-1">Address</label>
        <input v-model="profileForm.address" type="text" required class="w-full rounded-xl border border-black/14 bg-[#f5f5f5]/50 focus:bg-white focus:border-[#0b0b0c] px-3.5 py-2 text-sm focus:outline-none" />
        <p v-if="profileErrors.address" class="text-xs text-rose-600 mt-1">{{ profileErrors.address[0] }}</p>
      </div>
      <button type="submit" :disabled="savingProfile" class="btn-overtake-dark px-5 py-2.5 text-xs">
        {{ savingProfile ? 'Saving...' : 'Update Profile' }}
      </button>
    </form>

    <!-- Password Form -->
    <form class="card-editorial p-6 space-y-4" @submit.prevent="changePassword">
      <div>
        <h3 class="font-display text-lg font-semibold text-[#0b0b0c]">Change Account Password</h3>
        <p class="text-xs text-[#6a6e6e]">Use a strong password of at least 8 characters.</p>
      </div>
      <div>
        <label class="block text-xs font-semibold text-[#0b0b0c] mb-1">Current Password</label>
        <div class="relative">
          <input
            v-model="passwordForm.current_password"
            :type="showCurrentPassword ? 'text' : 'password'"
            required
            class="w-full rounded-xl border border-black/14 bg-[#f5f5f5]/50 focus:bg-white focus:border-[#0b0b0c] pl-3.5 pr-10 py-2 text-sm focus:outline-none"
          />
          <button
            type="button"
            :aria-label="showCurrentPassword ? 'Hide current password' : 'Show current password'"
            class="absolute inset-y-0 right-0 flex items-center pr-3 text-slate-400 hover:text-slate-600"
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
        <label class="block text-xs font-semibold text-slate-700 mb-1">New Password</label>
        <div class="relative">
          <input
            v-model="passwordForm.password"
            :type="showNewPassword ? 'text' : 'password'"
            required
            minlength="8"
            class="w-full rounded-lg border border-slate-300 pl-3 pr-10 py-2 text-sm"
          />
          <button
            type="button"
            :aria-label="showNewPassword ? 'Hide new password' : 'Show new password'"
            class="absolute inset-y-0 right-0 flex items-center pr-3 text-slate-400 hover:text-slate-600"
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
      </div>
      <div>
        <label class="block text-xs font-semibold text-slate-700 mb-1">Confirm New Password</label>
        <div class="relative">
          <input
            v-model="passwordForm.password_confirmation"
            :type="showConfirmPassword ? 'text' : 'password'"
            required
            minlength="8"
            class="w-full rounded-lg border border-slate-300 pl-3 pr-10 py-2 text-sm"
          />
          <button
            type="button"
            :aria-label="showConfirmPassword ? 'Hide confirmed password' : 'Show confirmed password'"
            class="absolute inset-y-0 right-0 flex items-center pr-3 text-slate-400 hover:text-slate-600"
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
        {{ savingPassword ? 'Updating...' : 'Change Password' }}
      </button>
    </form>
  </div>
</template>
