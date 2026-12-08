<script setup lang="ts">
import { computed, onMounted, reactive, ref } from 'vue';
import { useRouter } from 'vue-router';
import { useAuthStore } from '@/stores/auth.store';
import { useSettingsStore } from '@/stores/settings.store';
import { useToastStore } from '@/stores/toast.store';
import { useFormatters } from '@/composables/useFormatters';
import { libraryApi } from '@/services/api/library.api';
import StatusBadge from '@/components/ui/StatusBadge.vue';
import LoadingSpinner from '@/components/ui/LoadingSpinner.vue';
import PasswordStrengthMeter from '@/components/ui/PasswordStrengthMeter.vue';
import SessionsAndSecurityCard from '@/components/shared/SessionsAndSecurityCard.vue';

const router = useRouter();
const authStore = useAuthStore();
const settingsStore = useSettingsStore();
const toastStore = useToastStore();
const { formatCurrency } = useFormatters();

const securityCardRef = ref<InstanceType<typeof SessionsAndSecurityCard> | null>(null);

// Staff Profile Form
const savingProfile = ref(false);
const showEmailPassword = ref(false);
const profileErrors = ref<Record<string, string[]>>({});
const profileForm = reactive({
  name: '',
  email: '',
  current_password: '',
});

const emailChanged = computed(
  () =>
    profileForm.email.trim().toLowerCase() !==
    (authStore.user?.email || '').trim().toLowerCase()
);

// Change Password Form
const savingPassword = ref(false);
const showCurrentPassword = ref(false);
const showNewPassword = ref(false);
const showConfirmPassword = ref(false);
const passwordErrors = ref<Record<string, string[]>>({});
const passwordForm = reactive({
  current_password: '',
  password: '',
  password_confirmation: '',
});

// Staff Desk & Alert Preferences
const savingPrefs = ref(false);
const prefs = reactive<{
  desk_table_density: 'comfortable' | 'compact';
  desk_auto_focus_scanner: boolean;
  desk_auto_print_receipt: boolean;
  email_staff_alerts: boolean;
}>({
  desk_table_density: 'comfortable',
  desk_auto_focus_scanner: true,
  desk_auto_print_receipt: false,
  email_staff_alerts: true,
});

// Grouped Permissions Summary for Staff / Librarian
const groupedPermissions = computed(() => {
  const groups: Record<string, string[]> = {};
  for (const slug of authStore.permissions) {
    const [mod, action] = slug.split('.');
    const moduleName = (mod || 'general').replace(/_/g, ' ');
    if (!groups[moduleName]) groups[moduleName] = [];
    groups[moduleName].push((action || slug).replace(/_/g, ' '));
  }
  return Object.entries(groups);
});

function syncFromAuth() {
  profileForm.name = authStore.user?.name || '';
  profileForm.email = authStore.user?.email || '';
  profileForm.current_password = '';
  const p = authStore.user?.preferences;
  prefs.desk_table_density = p?.desk_table_density === 'compact' ? 'compact' : 'comfortable';
  prefs.desk_auto_focus_scanner = p?.desk_auto_focus_scanner ?? true;
  prefs.desk_auto_print_receipt = p?.desk_auto_print_receipt ?? false;
  prefs.email_staff_alerts = p?.email_staff_alerts ?? true;
}

async function handleProfileUpdate() {
  savingProfile.value = true;
  profileErrors.value = {};
  const didChangeEmail = emailChanged.value;
  try {
    const payload: { name: string; email: string; current_password?: string } = {
      name: profileForm.name.trim(),
      email: profileForm.email.trim(),
    };
    if (didChangeEmail) {
      payload.current_password = profileForm.current_password;
    }

    const res = await libraryApi.updateAccountProfile(payload);
    profileForm.current_password = '';

    if (res.email_changed || didChangeEmail) {
      toastStore.success('Email updated. Please verify your new email address before signing back in.');
      authStore.clearSession();
      router.push({ path: '/login', query: { email_changed: '1' } });
      return;
    }

    await authStore.refreshProfile();
    syncFromAuth();
    securityCardRef.value?.reload();
    toastStore.success('Staff account details updated.');
  } catch (err: any) {
    profileErrors.value = err.validationErrors || {};
    toastStore.error(err.message || 'Unable to update staff profile.');
  } finally {
    savingProfile.value = false;
  }
}

async function handlePasswordUpdate() {
  savingPassword.value = true;
  passwordErrors.value = {};
  try {
    await libraryApi.updatePassword({ ...passwordForm });
    toastStore.success('Password updated successfully. All other active sessions have been revoked.');
    passwordForm.current_password = '';
    passwordForm.password = '';
    passwordForm.password_confirmation = '';
    showCurrentPassword.value = false;
    showNewPassword.value = false;
    showConfirmPassword.value = false;
    securityCardRef.value?.reload();
  } catch (err: any) {
    passwordErrors.value = err.validationErrors || {};
    toastStore.error(err.message || 'Unable to update password.');
  } finally {
    savingPassword.value = false;
  }
}

async function savePreferences() {
  savingPrefs.value = true;
  try {
    const res = await libraryApi.updateAccountPreferences({
      desk_table_density: prefs.desk_table_density,
      desk_auto_focus_scanner: prefs.desk_auto_focus_scanner,
      desk_auto_print_receipt: prefs.desk_auto_print_receipt,
      email_staff_alerts: prefs.email_staff_alerts,
    });
    if (authStore.user && res.data?.preferences) {
      authStore.user = { ...authStore.user, preferences: res.data.preferences };
    }
    await authStore.refreshProfile();
    toastStore.success('Desk & notification preferences saved.');
  } catch (err: any) {
    toastStore.error(err.message || 'Unable to save preferences.');
  } finally {
    savingPrefs.value = false;
  }
}

onMounted(() => {
  syncFromAuth();
  settingsStore.loadPublicPolicies();
});
</script>

<template>
  <div class="w-full space-y-6">
    <!-- Top Row: Editable Staff Identity + Change Password -->
    <div class="grid grid-cols-1 xl:grid-cols-2 gap-6">
      <!-- Editable Staff Account Card -->
      <form class="card-editorial p-4 sm:p-6 space-y-5" @submit.prevent="handleProfileUpdate">
        <div class="flex flex-wrap items-start justify-between gap-3">
          <div class="min-w-0">
            <h2 class="font-display text-xl font-semibold text-ink">Staff Identity &amp; Account</h2>
            <p class="text-xs text-ink-muted mt-0.5">
              Update your display name or sign-in email and inspect your active role status.
            </p>
          </div>
          <div class="flex flex-wrap items-center gap-2 shrink-0">
            <StatusBadge :status="authStore.roleSlug" />
            <StatusBadge :status="authStore.user?.status" />
          </div>
        </div>

        <div class="space-y-4">
          <div>
            <label for="staff-name" class="block text-xs font-semibold text-ink mb-1">Full Name *</label>
            <input
              id="staff-name"
              v-model="profileForm.name"
              type="text"
              required
              minlength="2"
              maxlength="120"
              class="w-full rounded-xl border border-black/14 bg-surface/50 focus:bg-white focus:border-ink px-3.5 py-2 text-sm text-ink focus:outline-none"
            />
            <p v-if="profileErrors.name" class="text-xs text-rose-600 mt-1">{{ profileErrors.name[0] }}</p>
          </div>

          <div>
            <div class="flex items-center justify-between gap-2 mb-1">
              <label for="staff-email" class="block text-xs font-semibold text-ink">Email Address *</label>
              <span
                v-if="authStore.user?.email_verified_at || authStore.user?.email_verified"
                class="rounded-full bg-lime/35 text-forest px-2.5 py-0.5 text-[10px] font-bold uppercase tracking-wider whitespace-nowrap shrink-0"
              >
                Verified
              </span>
              <span
                v-else
                class="rounded-full bg-amber-50 text-amber-800 px-2.5 py-0.5 text-[10px] font-bold uppercase tracking-wider whitespace-nowrap shrink-0"
              >
                Unverified
              </span>
            </div>
            <input
              id="staff-email"
              v-model="profileForm.email"
              type="email"
              required
              class="w-full rounded-xl border border-black/14 bg-surface/50 focus:bg-white focus:border-ink px-3.5 py-2 text-sm text-ink focus:outline-none"
            />
            <p v-if="profileErrors.email" class="text-xs text-rose-600 mt-1">{{ profileErrors.email[0] }}</p>
          </div>

          <div v-if="emailChanged" class="rounded-2xl bg-surface border border-black/8 p-3.5 space-y-1.5">
            <label for="staff-email-pw" class="block text-xs font-semibold text-ink">
              Current Password Required to Change Email *
            </label>
            <div class="relative">
              <input
                id="staff-email-pw"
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
            <p v-if="profileErrors.current_password" class="text-xs text-rose-600">
              {{ profileErrors.current_password[0] }}
            </p>
            <p class="text-[11px] text-ink-muted">
              Updating your email sends a verification link to the new address and signs out all active sessions.
            </p>
          </div>
        </div>

        <button
          type="submit"
          :disabled="savingProfile"
          class="btn-overtake-dark inline-flex items-center gap-1.5 px-5 py-2.5 text-xs disabled:opacity-50"
        >
          <LoadingSpinner v-if="savingProfile" size="xs" />
          <span>{{ savingProfile ? 'Saving...' : 'Save Account Details' }}</span>
        </button>
      </form>

      <!-- Change Password Card -->
      <div class="card-editorial p-4 sm:p-6">
        <h3 class="font-display text-lg font-semibold text-ink">Change Password</h3>
        <p class="text-xs text-ink-muted mt-0.5">
          Use a strong password of at least 8 characters. Updating your password automatically revokes other active sessions.
        </p>

        <form class="mt-5 space-y-4" @submit.prevent="handlePasswordUpdate">
          <div>
            <label for="staff-cur-pw" class="block text-xs font-semibold text-ink mb-1">Current Password *</label>
            <div class="relative">
              <input
                id="staff-cur-pw"
                v-model="passwordForm.current_password"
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
            <label for="staff-new-pw" class="block text-xs font-semibold text-ink mb-1">New Password (min 8 chars) *</label>
            <div class="relative">
              <input
                id="staff-new-pw"
                v-model="passwordForm.password"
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
            <label for="staff-confirm-pw" class="block text-xs font-semibold text-ink mb-1">Confirm New Password *</label>
            <div class="relative">
              <input
                id="staff-confirm-pw"
                v-model="passwordForm.password_confirmation"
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

          <button
            type="submit"
            :disabled="savingPassword"
            class="btn-overtake-dark inline-flex items-center gap-1.5 px-6 py-2.5 text-xs disabled:opacity-50"
          >
            <LoadingSpinner v-if="savingPassword" size="xs" />
            <span>{{ savingPassword ? 'Updating Password...' : 'Update Password' }}</span>
          </button>
        </form>
      </div>
    </div>

    <!-- Second Row: Desk Workflow Preferences + Institutional Policy Quick Reference -->
    <div class="grid grid-cols-1 xl:grid-cols-2 gap-6">
      <!-- Desk & Operational Alert Preferences -->
      <div class="card-editorial p-4 sm:p-6 space-y-5">
        <div>
          <h3 class="font-display text-lg font-semibold text-ink">Circulation Desk &amp; Alert Preferences</h3>
          <p class="text-xs text-ink-muted mt-0.5">
            Personalize your workstation workflow and operational queue notifications.
          </p>
        </div>

        <div class="space-y-3.5">
          <!-- Table Density -->
          <div class="rounded-2xl bg-surface/65 border border-black/8 p-4 flex flex-col sm:flex-row sm:items-center justify-between gap-3 sm:gap-4">
            <div class="min-w-0">
              <div class="text-sm font-semibold text-ink">Table Row Density</div>
              <p class="text-xs text-ink-muted">Choose compact rows for high-volume circulation tables.</p>
            </div>
            <div class="inline-flex rounded-full bg-white border border-black/10 p-1 self-start sm:self-auto shrink-0">
              <button
                type="button"
                class="rounded-full px-3 py-1 text-xs font-semibold whitespace-nowrap transition-colors cursor-pointer"
                :class="prefs.desk_table_density === 'comfortable' ? 'bg-ink text-lime' : 'text-ink-muted hover:text-ink'"
                @click="prefs.desk_table_density = 'comfortable'"
              >
                Comfortable
              </button>
              <button
                type="button"
                class="rounded-full px-3 py-1 text-xs font-semibold whitespace-nowrap transition-colors cursor-pointer"
                :class="prefs.desk_table_density === 'compact' ? 'bg-ink text-lime' : 'text-ink-muted hover:text-ink'"
                @click="prefs.desk_table_density = 'compact'"
              >
                Compact
              </button>
            </div>
          </div>

          <!-- Auto-focus scanner -->
          <div class="rounded-2xl bg-surface/65 border border-black/8 p-4 flex items-center justify-between gap-4">
            <div>
              <div class="text-sm font-semibold text-ink">Auto-Focus Barcode Scanner Fields</div>
              <p class="text-xs text-ink-muted">Keep copy barcode and member ID fields ready for USB scanner input.</p>
            </div>
            <button
              type="button"
              role="switch"
              :aria-checked="prefs.desk_auto_focus_scanner"
              aria-label="Toggle auto-focus barcode scanner fields"
              class="relative inline-flex h-6 w-11 shrink-0 items-center rounded-full transition-colors cursor-pointer"
              :class="prefs.desk_auto_focus_scanner ? 'bg-ink' : 'bg-black/20'"
              @click="prefs.desk_auto_focus_scanner = !prefs.desk_auto_focus_scanner"
            >
              <span
                class="inline-block h-4 w-4 transform rounded-full transition-transform"
                :class="prefs.desk_auto_focus_scanner ? 'translate-x-6 bg-lime' : 'translate-x-1 bg-white'"
              />
            </button>
          </div>

          <!-- Auto-print receipt -->
          <div class="rounded-2xl bg-surface/65 border border-black/8 p-4 flex items-center justify-between gap-4">
            <div>
              <div class="text-sm font-semibold text-ink">Auto-Open Receipt Preview After Payment</div>
              <p class="text-xs text-ink-muted">Prompt receipt download/print right after collecting a fine at the desk.</p>
            </div>
            <button
              type="button"
              role="switch"
              :aria-checked="prefs.desk_auto_print_receipt"
              aria-label="Toggle auto-open receipt preview"
              class="relative inline-flex h-6 w-11 shrink-0 items-center rounded-full transition-colors cursor-pointer"
              :class="prefs.desk_auto_print_receipt ? 'bg-ink' : 'bg-black/20'"
              @click="prefs.desk_auto_print_receipt = !prefs.desk_auto_print_receipt"
            >
              <span
                class="inline-block h-4 w-4 transform rounded-full transition-transform"
                :class="prefs.desk_auto_print_receipt ? 'translate-x-6 bg-lime' : 'translate-x-1 bg-white'"
              />
            </button>
          </div>

          <!-- Staff queue email alerts -->
          <div class="rounded-2xl bg-surface/65 border border-black/8 p-4 flex items-center justify-between gap-4">
            <div>
              <div class="text-sm font-semibold text-ink">Operational Approval Alerts</div>
              <p class="text-xs text-ink-muted">Receive alerts for pending membership approvals and new acquisition requests.</p>
            </div>
            <button
              type="button"
              role="switch"
              :aria-checked="prefs.email_staff_alerts"
              aria-label="Toggle operational approval alerts"
              class="relative inline-flex h-6 w-11 shrink-0 items-center rounded-full transition-colors cursor-pointer"
              :class="prefs.email_staff_alerts ? 'bg-ink' : 'bg-black/20'"
              @click="prefs.email_staff_alerts = !prefs.email_staff_alerts"
            >
              <span
                class="inline-block h-4 w-4 transform rounded-full transition-transform"
                :class="prefs.email_staff_alerts ? 'translate-x-6 bg-lime' : 'translate-x-1 bg-white'"
              />
            </button>
          </div>
        </div>

        <button
          type="button"
          :disabled="savingPrefs"
          class="btn-overtake-dark inline-flex items-center gap-1.5 px-5 py-2.5 text-xs disabled:opacity-50"
          @click="savePreferences"
        >
          <LoadingSpinner v-if="savingPrefs" size="xs" />
          <span>{{ savingPrefs ? 'Saving Preferences...' : 'Save Preferences' }}</span>
        </button>
      </div>

      <!-- Active Institutional Policies Quick-Reference (Read-Only for Desk Use) -->
      <div class="card-editorial p-4 sm:p-6 flex flex-col justify-between gap-5">
        <div>
          <div class="flex flex-wrap items-start justify-between gap-3">
            <div class="min-w-0">
              <h3 class="font-display text-lg font-semibold text-ink">Active Institutional Policies</h3>
              <p class="text-xs text-ink-muted mt-0.5">
                Quick circulation desk reference for currently enforced library rules.
              </p>
            </div>
            <RouterLink
              v-if="authStore.isAdmin"
              to="/admin/settings"
              class="rounded-full bg-ink text-lime px-3.5 py-1.5 text-[11px] font-semibold whitespace-nowrap shrink-0 hover:opacity-90 transition-opacity"
            >
              Edit in System Settings &rarr;
            </RouterLink>
            <span
              v-else
              class="rounded-full bg-surface border border-black/8 px-3 py-1 text-[10px] font-bold uppercase tracking-wider text-ink-muted whitespace-nowrap shrink-0"
            >
              Managed by Admin
            </span>
          </div>

          <dl class="mt-5 grid grid-cols-2 sm:grid-cols-3 gap-3 text-xs">
            <div class="rounded-2xl bg-surface p-3.5 min-w-0">
              <dt class="text-[10px] font-bold uppercase tracking-wider text-ink-muted">Max Loans</dt>
              <dd class="font-display text-base sm:text-lg font-bold text-ink mt-1">
                {{ settingsStore.policies?.max_active_loans ?? 3 }} books
              </dd>
            </div>
            <div class="rounded-2xl bg-surface p-3.5 min-w-0">
              <dt class="text-[10px] font-bold uppercase tracking-wider text-ink-muted">Loan Period</dt>
              <dd class="font-display text-base sm:text-lg font-bold text-ink mt-1">
                {{ settingsStore.policies?.loan_duration_days ?? 7 }} days
              </dd>
            </div>
            <div class="rounded-2xl bg-surface p-3.5 min-w-0">
              <dt class="text-[10px] font-bold uppercase tracking-wider text-ink-muted">Renewals</dt>
              <dd class="font-display text-base sm:text-lg font-bold text-ink mt-1">
                {{ settingsStore.policies?.max_renewals ?? 1 }} &times; {{ settingsStore.policies?.renewal_duration_days ?? 7 }}d
              </dd>
            </div>
            <div class="rounded-2xl bg-surface p-3.5 min-w-0">
              <dt class="text-[10px] font-bold uppercase tracking-wider text-ink-muted">Daily Fine</dt>
              <dd class="font-display text-base sm:text-lg font-bold text-ink mt-1">
                {{ formatCurrency(settingsStore.policies?.daily_fine_rate ?? 10) }}
              </dd>
            </div>
            <div class="rounded-2xl bg-surface p-3.5 min-w-0">
              <dt class="text-[10px] font-bold uppercase tracking-wider text-ink-muted">Grace Period</dt>
              <dd class="font-display text-base sm:text-lg font-bold text-ink mt-1">
                {{ settingsStore.policies?.fine_grace_period_days ?? 0 }} days
              </dd>
            </div>
            <div class="rounded-2xl bg-surface p-3.5 min-w-0">
              <dt class="text-[10px] font-bold uppercase tracking-wider text-ink-muted">Hold Window</dt>
              <dd class="font-display text-base sm:text-lg font-bold text-ink mt-1">
                {{ settingsStore.policies?.reservation_hold_hours ?? 48 }} hrs
              </dd>
            </div>
          </dl>
        </div>

        <!-- Assigned Role Permissions Matrix -->
        <div class="pt-4 border-t border-black/8">
          <div class="flex flex-wrap items-center justify-between gap-2 mb-3">
            <h4 class="text-xs font-bold uppercase tracking-wider text-ink-muted">My Assigned Permissions</h4>
            <span
              v-if="authStore.isAdmin"
              class="rounded-full bg-lime/45 text-forest px-2.5 py-0.5 text-[10px] font-bold uppercase tracking-wider whitespace-nowrap shrink-0"
            >
              Full Administrator Access
            </span>
          </div>

          <div v-if="authStore.isAdmin" class="text-xs text-ink-muted leading-relaxed">
            Administrators hold unrestricted access across all governance, catalog, circulation, financial, reporting, and system settings modules.
          </div>

          <div v-else-if="groupedPermissions.length" class="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
            <div
              v-for="[moduleName, actions] in groupedPermissions"
              :key="moduleName"
              class="rounded-xl bg-surface/75 border border-black/6 px-3 py-2"
            >
              <div class="text-[10px] font-bold uppercase tracking-wider text-ink-muted">{{ moduleName }}</div>
              <div class="mt-1 flex flex-wrap gap-1">
                <span
                  v-for="act in actions"
                  :key="act"
                  class="rounded-full bg-white border border-black/8 px-2 py-0.5 text-[10px] font-semibold text-ink capitalize"
                >
                  {{ act }}
                </span>
              </div>
            </div>
          </div>

          <p v-else class="text-xs text-ink-muted">No granular module permissions assigned.</p>
        </div>
      </div>
    </div>

    <!-- Third Row: Active Sessions & Recent Security Activity -->
    <SessionsAndSecurityCard ref="securityCardRef" />
  </div>
</template>
