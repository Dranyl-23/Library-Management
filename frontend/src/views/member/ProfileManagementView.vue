<script setup lang="ts">
import { computed, onMounted, reactive, ref } from 'vue';
import { useRouter } from 'vue-router';
import { libraryApi } from '@/services/api/library.api';
import { useAuthStore } from '@/stores/auth.store';
import { useSettingsStore } from '@/stores/settings.store';
import { useToastStore } from '@/stores/toast.store';
import { useFormatters } from '@/composables/useFormatters';
import StatusBadge from '@/components/ui/StatusBadge.vue';
import LoadingSpinner from '@/components/ui/LoadingSpinner.vue';
import PasswordStrengthMeter from '@/components/ui/PasswordStrengthMeter.vue';
import SessionsAndSecurityCard from '@/components/shared/SessionsAndSecurityCard.vue';
import MemberDigitalIdModal from '@/components/shared/MemberDigitalIdModal.vue';

const router = useRouter();
const authStore = useAuthStore();
const settingsStore = useSettingsStore();
const toastStore = useToastStore();
const { formatCurrency, formatDate } = useFormatters();

const securityCardRef = ref<InstanceType<typeof SessionsAndSecurityCard> | null>(null);
const idCardOpen = ref(false);
const standing = ref<Record<string, any> | null>(null);

const savingProfile = ref(false);
const savingPassword = ref(false);
const savingPrefs = ref(false);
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

const notifPrefs = reactive({
  email_due_soon: true,
  email_reservations: true,
  email_purchase_requests: true,
});

const member = computed(() => authStore.user?.member ?? null);

const emailChanged = computed(
  () =>
    profileForm.email.trim().toLowerCase() !==
    (authStore.user?.email || '').trim().toLowerCase()
);

function syncFromAuth() {
  const m = authStore.user?.member;
  profileForm.first_name = m?.first_name || '';
  profileForm.last_name = m?.last_name || '';
  profileForm.email = authStore.user?.email || '';
  profileForm.contact_number = m?.contact_number || '';
  profileForm.address = m?.address || '';

  const p = authStore.user?.preferences;
  notifPrefs.email_due_soon = p?.email_due_soon ?? true;
  notifPrefs.email_reservations = p?.email_reservations ?? true;
  notifPrefs.email_purchase_requests = p?.email_purchase_requests ?? true;
}

onMounted(async () => {
  syncFromAuth();
  await Promise.all([
    settingsStore.loadPublicPolicies(),
    libraryApi
      .getDashboardSummary()
      .then((res) => {
        standing.value = res.data || null;
      })
      .catch(() => {}),
  ]);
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
    syncFromAuth();
    toastStore.success('Profile details updated.');
  } catch (err: any) {
    profileErrors.value = err.validationErrors || {};
    toastStore.error(err.message);
  } finally {
    savingProfile.value = false;
  }
}

async function saveNotificationPreferences() {
  savingPrefs.value = true;
  try {
    await libraryApi.updateAccountPreferences({
      email_due_soon: notifPrefs.email_due_soon,
      email_reservations: notifPrefs.email_reservations,
      email_purchase_requests: notifPrefs.email_purchase_requests,
    });
    await authStore.refreshProfile();
    toastStore.success('Email notification preferences saved.');
  } catch (err: any) {
    toastStore.error(err.message || 'Unable to save notification preferences.');
  } finally {
    savingPrefs.value = false;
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
    securityCardRef.value?.reload();
    toastStore.success('Password updated successfully. All other active sessions have been revoked.');
  } catch (err: any) {
    passwordErrors.value = err.validationErrors || {};
    toastStore.error(err.message);
  } finally {
    savingPassword.value = false;
  }
}
</script>

<template>
  <div class="space-y-6 w-full">
    <!-- Membership Identity, Standing & Digital Library ID Hero Card -->
    <section
      v-if="member"
      class="rounded-[26px] bg-forest text-white p-5 sm:p-7 border border-white/10 shadow-sm"
    >
      <div class="flex flex-col xl:flex-row xl:items-center justify-between gap-6">
        <div class="space-y-3 min-w-0">
          <div class="flex flex-wrap items-center gap-2">
            <span class="rounded-full bg-white/10 border border-white/15 px-3 py-0.5 font-mono text-xs font-bold text-lime whitespace-nowrap">
              {{ member.member_number }}
            </span>
            <StatusBadge :status="member.membership_status" />
            <span
              v-if="authStore.user?.email_verified_at || authStore.user?.email_verified"
              class="rounded-full bg-lime/20 text-lime px-2.5 py-0.5 text-[11px] font-semibold whitespace-nowrap"
            >
              Email Verified
            </span>
          </div>

          <div>
            <h2 class="font-display text-2xl sm:text-3xl font-semibold tracking-tight text-white">
              {{ member.full_name }}
            </h2>
            <p class="text-xs text-[#b7bcbc] mt-1 flex flex-wrap gap-x-3 gap-y-1">
              <span v-if="member.student_id">Student ID: <strong class="text-white font-mono">{{ member.student_id }}</strong></span>
              <span v-if="member.course">{{ member.course }}<template v-if="member.year_level"> ({{ member.year_level }})</template></span>
              <span v-if="member.registered_at">Member since {{ formatDate(member.registered_at) }}</span>
            </p>
          </div>

          <div class="pt-1">
            <button
              type="button"
              class="btn-overtake-lime px-4 sm:px-5 py-2 text-xs"
              @click="idCardOpen = true"
            >
              <span>View &amp; Print Digital Library Card &nearr;</span>
            </button>
          </div>
        </div>

        <!-- Live Borrowing Allowance & Standing Snapshot -->
        <dl class="grid grid-cols-1 sm:grid-cols-3 gap-3 xl:min-w-90">
          <div class="rounded-2xl bg-white/8 border border-white/10 p-3.5">
            <dt class="text-[10px] font-semibold uppercase tracking-wider text-[#b7bcbc]">Active Loans</dt>
            <dd class="font-display text-xl font-bold text-lime mt-1">
              {{ standing?.active_borrowings_count ?? 0 }}
              <span class="text-xs font-normal text-[#b7bcbc]">/ {{ settingsStore.policies?.max_active_loans ?? 3 }}</span>
            </dd>
          </div>
          <div class="rounded-2xl bg-white/8 border border-white/10 p-3.5">
            <dt class="text-[10px] font-semibold uppercase tracking-wider text-[#b7bcbc]">Holds</dt>
            <dd class="font-display text-xl font-bold text-white mt-1">
              {{ standing?.active_reservations_count ?? 0 }}
              <span class="text-xs font-normal text-[#b7bcbc]">/ {{ settingsStore.policies?.max_active_reservations ?? 3 }}</span>
            </dd>
          </div>
          <div class="rounded-2xl bg-white/8 border border-white/10 p-3.5">
            <dt class="text-[10px] font-semibold uppercase tracking-wider text-[#b7bcbc]">Unpaid Fines</dt>
            <dd
              class="font-display text-xl font-bold mt-1"
              :class="Number(standing?.unpaid_fines_total ?? 0) > 0 ? 'text-lilac' : 'text-lime'"
            >
              {{ formatCurrency(standing?.unpaid_fines_total ?? 0) }}
            </dd>
          </div>
        </dl>
      </div>
    </section>

    <!-- Main Row: Contact Profile + Notification Preferences & Password -->
    <div class="grid grid-cols-1 xl:grid-cols-2 gap-6 items-start">
      <!-- Profile Form -->
      <form class="card-editorial p-4 sm:p-6 space-y-4" @submit.prevent="updateProfile">
        <div>
          <h3 class="font-display text-lg font-semibold text-ink">My Member Profile</h3>
          <p class="text-xs text-ink-muted">Update your personal contact information and sign-in email.</p>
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
            <p v-if="profileErrors.first_name" class="text-xs text-rose-600 mt-1">{{ profileErrors.first_name[0] }}</p>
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
            <p v-if="profileErrors.last_name" class="text-xs text-rose-600 mt-1">{{ profileErrors.last_name[0] }}</p>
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
          <p v-if="profileErrors.current_password" class="text-xs text-rose-600 mt-1">{{ profileErrors.current_password[0] }}</p>
          <p class="text-[11px] text-ink-muted">
            Changing your email will send a fresh verification link and require you to sign in again after verifying.
          </p>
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

        <div v-if="member" class="rounded-2xl bg-surface/75 border border-black/6 p-3.5 text-xs text-ink-muted">
          <strong class="text-ink">Verified Academic Record:</strong>
          {{ member.course || 'General' }}
          <span v-if="member.year_level">({{ member.year_level }})</span>
          &middot; ID <span class="font-mono text-ink">{{ member.student_id || 'Unassigned' }}</span>.
          Contact the circulation desk to update institutional academic fields.
        </div>

        <button type="submit" :disabled="savingProfile" class="btn-overtake-dark px-5 py-2.5 text-xs">
          <LoadingSpinner v-if="savingProfile" size-class="w-3.5 h-3.5 text-lime" />
          <span>{{ savingProfile ? 'Saving...' : 'Update Profile' }}</span>
        </button>
      </form>

      <!-- Right Column: Email Preferences + Password -->
      <div class="space-y-6">
        <!-- Email Notification Preferences Card -->
        <div class="card-editorial p-4 sm:p-6 space-y-4">
          <div>
            <h3 class="font-display text-lg font-semibold text-ink">Email Notification Preferences</h3>
            <p class="text-xs text-ink-muted">
              Choose which optional library reminders are sent to your email. In-app portal notifications remain active.
            </p>
          </div>

          <div class="space-y-3">
            <div class="rounded-2xl bg-surface/65 border border-black/8 p-3.5 flex items-center justify-between gap-4">
              <div>
                <div class="text-sm font-semibold text-ink">Due-Soon Loan Reminders</div>
                <p class="text-xs text-ink-muted">Friendly reminders before borrowed books reach their due date.</p>
              </div>
              <button
                type="button"
                role="switch"
                :aria-checked="notifPrefs.email_due_soon"
                aria-label="Toggle due-soon loan reminder emails"
                class="relative inline-flex h-6 w-11 shrink-0 items-center rounded-full transition-colors cursor-pointer"
                :class="notifPrefs.email_due_soon ? 'bg-ink' : 'bg-black/20'"
                @click="notifPrefs.email_due_soon = !notifPrefs.email_due_soon"
              >
                <span
                  class="inline-block h-4 w-4 transform rounded-full transition-transform"
                  :class="notifPrefs.email_due_soon ? 'translate-x-6 bg-lime' : 'translate-x-1 bg-white'"
                />
              </button>
            </div>

            <div class="rounded-2xl bg-surface/65 border border-black/8 p-3.5 flex items-center justify-between gap-4">
              <div>
                <div class="text-sm font-semibold text-ink">Reservation Pickup &amp; Expiry Alerts</div>
                <p class="text-xs text-ink-muted">Email notices when reserved books are ready or about to expire.</p>
              </div>
              <button
                type="button"
                role="switch"
                :aria-checked="notifPrefs.email_reservations"
                aria-label="Toggle reservation email alerts"
                class="relative inline-flex h-6 w-11 shrink-0 items-center rounded-full transition-colors cursor-pointer"
                :class="notifPrefs.email_reservations ? 'bg-ink' : 'bg-black/20'"
                @click="notifPrefs.email_reservations = !notifPrefs.email_reservations"
              >
                <span
                  class="inline-block h-4 w-4 transform rounded-full transition-transform"
                  :class="notifPrefs.email_reservations ? 'translate-x-6 bg-lime' : 'translate-x-1 bg-white'"
                />
              </button>
            </div>

            <div class="rounded-2xl bg-surface/65 border border-black/8 p-3.5 flex items-center justify-between gap-4">
              <div>
                <div class="text-sm font-semibold text-ink">Purchase Request Status Updates</div>
                <p class="text-xs text-ink-muted">Email updates when librarians approve, order, or acquire requested titles.</p>
              </div>
              <button
                type="button"
                role="switch"
                :aria-checked="notifPrefs.email_purchase_requests"
                aria-label="Toggle purchase request status emails"
                class="relative inline-flex h-6 w-11 shrink-0 items-center rounded-full transition-colors cursor-pointer"
                :class="notifPrefs.email_purchase_requests ? 'bg-ink' : 'bg-black/20'"
                @click="notifPrefs.email_purchase_requests = !notifPrefs.email_purchase_requests"
              >
                <span
                  class="inline-block h-4 w-4 transform rounded-full transition-transform"
                  :class="notifPrefs.email_purchase_requests ? 'translate-x-6 bg-lime' : 'translate-x-1 bg-white'"
                />
              </button>
            </div>

            <div class="rounded-2xl bg-surface/40 border border-dashed border-black/10 p-3 flex items-center justify-between gap-3 text-xs">
              <span class="text-ink-muted">Account security, verification &amp; overdue notices</span>
              <span class="rounded-full bg-ink/8 text-ink px-2.5 py-0.5 text-[10px] font-bold uppercase tracking-wider whitespace-nowrap shrink-0">
                Always On
              </span>
            </div>
          </div>

          <button
            type="button"
            :disabled="savingPrefs"
            class="btn-overtake-dark inline-flex items-center gap-1.5 px-5 py-2.5 text-xs disabled:opacity-50"
            @click="saveNotificationPreferences"
          >
            <LoadingSpinner v-if="savingPrefs" size="xs" />
            <span>{{ savingPrefs ? 'Saving...' : 'Save Preferences' }}</span>
          </button>
        </div>

        <!-- Password Form -->
        <form class="card-editorial p-4 sm:p-6 space-y-4" @submit.prevent="changePassword">
          <div>
            <h3 class="font-display text-lg font-semibold text-ink">Change Account Password</h3>
            <p class="text-xs text-ink-muted">Use a strong password of at least 8 characters. Other sessions will be signed out.</p>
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
    </div>

    <!-- Bottom Row: Active Sessions & Security Activity -->
    <SessionsAndSecurityCard ref="securityCardRef" />

    <!-- Digital Library ID Card Modal -->
    <MemberDigitalIdModal
      :open="idCardOpen"
      :member="member"
      :email="authStore.user?.email"
      :library-name="settingsStore.libraryInfo?.library_name"
      @close="idCardOpen = false"
    />
  </div>
</template>
