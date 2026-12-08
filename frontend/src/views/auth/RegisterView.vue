<script setup lang="ts">
import { computed, onMounted, reactive, ref } from 'vue';
import { libraryApi } from '@/services/api/library.api';
import { useToastStore } from '@/stores/toast.store';
import { useSettingsStore } from '@/stores/settings.store';
import WavyText from '@/components/ui/WavyText.vue';
import LoadingSpinner from '@/components/ui/LoadingSpinner.vue';
import PasswordStrengthMeter from '@/components/ui/PasswordStrengthMeter.vue';

const toastStore = useToastStore();
const settingsStore = useSettingsStore();

const registrationClosed = computed(
  () => settingsStore.policies?.allow_public_registration === false
);

onMounted(() => {
  settingsStore.loadPublicPolicies(true);
});

const form = reactive({
  first_name: '',
  last_name: '',
  email: '',
  password: '',
  password_confirmation: '',
  student_id: '',
  contact_number: '',
  address: '',
  course: '',
  year_level: '',
});

const submitting = ref(false);
const submitted = ref(false);
const resending = ref(false);
const showPassword = ref(false);
const showConfirmPassword = ref(false);
const errorMessage = ref('');
const fieldErrors = ref<Record<string, string[]>>({});
const registeredMemberNumber = ref('');

async function handleSubmit() {
  errorMessage.value = '';
  fieldErrors.value = {};
  submitting.value = true;

  try {
    const res = await libraryApi.publicRegister({
      ...form,
      student_id: form.student_id || null,
      course: form.course || null,
      year_level: form.year_level || null,
    });
    registeredMemberNumber.value = res.data?.member_number || '';
    submitted.value = true;
    toastStore.success('Membership application submitted! Please check your email to verify your address.');
  } catch (err: any) {
    errorMessage.value = err.message || 'Unable to submit registration.';
    fieldErrors.value = err.validationErrors || {};
  } finally {
    submitting.value = false;
  }
}

async function handleResend() {
  if (!form.email) return;
  resending.value = true;
  try {
    const res = await libraryApi.resendVerification({ email: form.email });
    toastStore.success(res.message || 'Verification email resent.');
  } catch (err: any) {
    toastStore.error(err.message || 'Unable to resend verification email.');
  } finally {
    resending.value = false;
  }
}
</script>

<template>
  <div class="min-h-screen bg-white py-8 px-4 sm:px-6 flex items-center justify-center">
    <div class="w-full max-w-2xl rounded-[30px] bg-surface border border-black/8 overflow-hidden shadow-sm">
      <!-- Dark Editorial Header -->
      <div class="bg-forest bg-editorial-grid-dark text-white px-5 sm:px-9 py-6 sm:py-7">
        <div class="flex flex-col-reverse sm:flex-row sm:items-start justify-between gap-3">
          <div class="space-y-2">
            <div class="eyebrow-pill-dark">
              <span class="w-1.5 h-1.5 rounded-full bg-lime" />
              <span>Folio Membership</span>
            </div>
            <h1 class="font-display text-2xl sm:text-3xl font-semibold tracking-tight">
              Apply for Library Membership
            </h1>
          </div>
          <RouterLink
            to="/"
            class="shrink-0 self-start whitespace-nowrap rounded-full bg-white/10 hover:bg-white/15 border border-white/15 px-3.5 py-1.5 text-xs font-semibold text-white transition-colors"
          >
            &larr; Public Catalog
          </RouterLink>
        </div>
        <p class="text-xs text-[#b7bcbc] mt-3 leading-relaxed max-w-xl">
          After submitting this form, verify your email address. A librarian will then review and activate your account.
        </p>
      </div>

      <div class="p-5 sm:p-9 bg-white">
        <!-- Loading policy state to avoid flashing closed registration form -->
        <div v-if="!settingsStore.loaded && settingsStore.loading && !submitted" class="py-10 flex items-center justify-center gap-2.5 text-xs text-ink-muted">
          <LoadingSpinner size="sm" />
          <span>Checking registration availability...</span>
        </div>

        <!-- Registration Closed Notice -->
        <div v-else-if="registrationClosed && !submitted" class="space-y-4">
          <div class="rounded-[22px] bg-amber-50 border border-amber-200 p-5 text-amber-950 space-y-2" role="status">
            <h2 class="font-display text-lg font-semibold">Online Self-Registration Is Currently Paused</h2>
            <p class="text-xs leading-relaxed">
              The library administrator has temporarily disabled online membership applications. Please visit the library circulation desk in person to register a new account.
            </p>
            <p v-if="settingsStore.libraryInfo?.opening_hours" class="text-xs font-medium pt-1">
              Hours: {{ settingsStore.libraryInfo.opening_hours }}
            </p>
          </div>
          <div class="flex flex-wrap items-center justify-between gap-2 pt-2">
            <RouterLink to="/policies" class="btn-overtake-outline px-4 py-2 text-xs">
              View Policies &amp; Contact
            </RouterLink>
            <RouterLink to="/login" class="btn-overtake-dark px-5 py-2 text-xs">
              Sign In
            </RouterLink>
          </div>
        </div>

        <!-- Post-Submission Confirmation -->
        <div v-else-if="submitted" class="space-y-5">
          <div class="rounded-[22px] bg-lime/25 border border-teal/30 p-5 text-forest space-y-2" role="status">
            <h2 class="font-display text-lg font-semibold">Application Submitted Successfully!</h2>
            <p class="text-xs leading-relaxed">
              Your provisional member number is
              <strong class="font-mono bg-white/70 px-1.5 py-0.5 rounded">{{ registeredMemberNumber || 'assigned upon approval' }}</strong>.
              We sent a verification link to <strong>{{ form.email }}</strong>.
            </p>
            <ol class="list-decimal list-inside text-xs space-y-1 text-forest/90 pt-1">
              <li>Click the verification link sent to your email address.</li>
              <li>Wait for a librarian or administrator to approve your membership.</li>
              <li>Sign in with your email and password once approved.</li>
            </ol>
          </div>

          <div class="flex flex-wrap items-center justify-between gap-3 pt-2">
            <button
              type="button"
              :disabled="resending"
              class="btn-overtake-outline inline-flex items-center gap-1.5 px-4 py-2 text-xs disabled:opacity-50"
              @click="handleResend"
            >
              <LoadingSpinner v-if="resending" size="xs" />
              {{ resending ? 'Resending...' : 'Resend Verification Email' }}
            </button>
            <div class="flex flex-wrap items-center gap-3">
              <RouterLink to="/catalog" class="text-xs font-semibold text-ink-muted hover:text-ink hover:underline">
                Browse Public Catalog
              </RouterLink>
              <RouterLink
                to="/login"
                class="btn-overtake-dark px-5 py-2 text-xs"
              >
                Go to Sign In
              </RouterLink>
            </div>
          </div>
        </div>

        <!-- Application Form -->
        <form v-else class="space-y-4" @submit.prevent="handleSubmit">
          <div
            v-if="errorMessage"
            class="rounded-2xl bg-rose-50 border border-rose-200 px-4 py-3 text-xs font-semibold text-rose-700"
            role="alert"
          >
            {{ errorMessage }}
          </div>

          <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div>
              <label for="reg-first-name" class="block text-xs font-semibold text-ink mb-1.5">First Name *</label>
              <input
                id="reg-first-name"
                v-model="form.first_name"
                type="text"
                required
                class="w-full rounded-xl border border-black/12 bg-surface/60 px-3.5 py-2.5 text-sm text-ink focus:bg-white focus:border-ink focus:outline-none"
              />
              <p v-if="fieldErrors.first_name" class="text-xs text-rose-600 mt-1">{{ fieldErrors.first_name[0] }}</p>
            </div>
            <div>
              <label for="reg-last-name" class="block text-xs font-semibold text-ink mb-1.5">Last Name *</label>
              <input
                id="reg-last-name"
                v-model="form.last_name"
                type="text"
                required
                class="w-full rounded-xl border border-black/12 bg-surface/60 px-3.5 py-2.5 text-sm text-ink focus:bg-white focus:border-ink focus:outline-none"
              />
              <p v-if="fieldErrors.last_name" class="text-xs text-rose-600 mt-1">{{ fieldErrors.last_name[0] }}</p>
            </div>
          </div>

          <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div>
              <label for="reg-email" class="block text-xs font-semibold text-ink mb-1.5">Email Address *</label>
              <input
                id="reg-email"
                v-model="form.email"
                type="email"
                required
                autocomplete="email"
                class="w-full rounded-xl border border-black/12 bg-surface/60 px-3.5 py-2.5 text-sm text-ink focus:bg-white focus:border-ink focus:outline-none"
              />
              <p v-if="fieldErrors.email" class="text-xs text-rose-600 mt-1">{{ fieldErrors.email[0] }}</p>
            </div>
            <div>
              <label for="reg-contact" class="block text-xs font-semibold text-ink mb-1.5">Contact Number *</label>
              <input
                id="reg-contact"
                v-model="form.contact_number"
                type="text"
                required
                placeholder="+63 9XX XXX XXXX"
                class="w-full rounded-xl border border-black/12 bg-surface/60 px-3.5 py-2.5 text-sm text-ink focus:bg-white focus:border-ink focus:outline-none"
              />
              <p v-if="fieldErrors.contact_number" class="text-xs text-rose-600 mt-1">{{ fieldErrors.contact_number[0] }}</p>
            </div>
          </div>

          <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div>
              <label for="reg-password" class="block text-xs font-semibold text-ink mb-1.5">Password (min 8 chars) *</label>
              <div class="relative">
                <input
                  id="reg-password"
                  v-model="form.password"
                  :type="showPassword ? 'text' : 'password'"
                  required
                  minlength="8"
                  autocomplete="new-password"
                  class="w-full rounded-xl border border-black/12 bg-surface/60 pl-3.5 pr-10 py-2.5 text-sm text-ink focus:bg-white focus:border-ink focus:outline-none"
                />
                <button
                  type="button"
                  :aria-label="showPassword ? 'Hide password' : 'Show password'"
                  class="absolute inset-y-0 right-0 flex items-center pr-3 text-ink-muted hover:text-ink transition-colors cursor-pointer"
                  @click="showPassword = !showPassword"
                >
                  <svg
                    v-if="!showPassword"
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
            </div>
            <div>
              <label for="reg-password-confirm" class="block text-xs font-semibold text-ink mb-1.5">Confirm Password *</label>
              <div class="relative">
                <input
                  id="reg-password-confirm"
                  v-model="form.password_confirmation"
                  :type="showConfirmPassword ? 'text' : 'password'"
                  required
                  minlength="8"
                  autocomplete="new-password"
                  class="w-full rounded-xl border border-black/12 bg-surface/60 pl-3.5 pr-10 py-2.5 text-sm text-ink focus:bg-white focus:border-ink focus:outline-none"
                />
                <button
                  type="button"
                  :aria-label="showConfirmPassword ? 'Hide confirm password' : 'Show confirm password'"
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
              <PasswordStrengthMeter
                :password="form.password"
                :confirm-password="form.password_confirmation"
              />
            </div>
          </div>

          <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
            <div>
              <label for="reg-student-id" class="block text-xs font-semibold text-ink mb-1.5">Student / Faculty ID</label>
              <input
                id="reg-student-id"
                v-model="form.student_id"
                type="text"
                placeholder="Optional"
                class="w-full rounded-xl border border-black/12 bg-surface/60 px-3.5 py-2.5 text-sm text-ink focus:bg-white focus:border-ink focus:outline-none"
              />
              <p v-if="fieldErrors.student_id" class="text-xs text-rose-600 mt-1">{{ fieldErrors.student_id[0] }}</p>
            </div>
            <div>
              <label for="reg-course" class="block text-xs font-semibold text-ink mb-1.5">Program / Course</label>
              <input
                id="reg-course"
                v-model="form.course"
                type="text"
                placeholder="e.g. BS Computer Science"
                class="w-full rounded-xl border border-black/12 bg-surface/60 px-3.5 py-2.5 text-sm text-ink focus:bg-white focus:border-ink focus:outline-none"
              />
            </div>
            <div>
              <label for="reg-year" class="block text-xs font-semibold text-ink mb-1.5">Year Level</label>
              <input
                id="reg-year"
                v-model="form.year_level"
                type="text"
                placeholder="e.g. 2nd Year"
                class="w-full rounded-xl border border-black/12 bg-surface/60 px-3.5 py-2.5 text-sm text-ink focus:bg-white focus:border-ink focus:outline-none"
              />
            </div>
          </div>

          <div>
            <label for="reg-address" class="block text-xs font-semibold text-ink mb-1.5">Residential Address *</label>
            <textarea
              id="reg-address"
              v-model="form.address"
              rows="2"
              required
              class="w-full rounded-xl border border-black/12 bg-surface/60 px-3.5 py-2.5 text-sm text-ink focus:bg-white focus:border-ink focus:outline-none"
            />
            <p v-if="fieldErrors.address" class="text-xs text-rose-600 mt-1">{{ fieldErrors.address[0] }}</p>
          </div>

          <div class="pt-3 flex flex-col sm:flex-row sm:items-center justify-between gap-3 border-t border-black/6">
            <div class="text-xs text-ink-muted">
              Already have an account?
              <RouterLink to="/login" class="font-semibold text-ink hover:underline">Sign In</RouterLink>
            </div>
            <button
              type="submit"
              :disabled="submitting"
              class="btn-overtake-dark w-full sm:w-auto px-4 sm:px-6 py-2.5 text-xs sm:text-sm disabled:opacity-50"
            >
              <LoadingSpinner v-if="submitting" size="sm" />
              <WavyText :text="submitting ? 'Submitting Application...' : 'Submit Membership Application'" />
              <span v-if="!submitting" class="wavy-arrow w-6 h-6 rounded-full bg-lime text-ink flex items-center justify-center" aria-hidden="true">
                <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                  <path stroke-linecap="round" stroke-linejoin="round" d="M4.5 19.5l15-15m0 0H8.25m11.25 0v11.25" />
                </svg>
              </span>
            </button>
          </div>
        </form>
      </div>
    </div>
  </div>
</template>
