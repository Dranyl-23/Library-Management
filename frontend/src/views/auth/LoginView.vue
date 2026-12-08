<script setup lang="ts">
import { computed, reactive, ref } from 'vue';
import { useRoute, useRouter } from 'vue-router';
import { useAuthStore } from '@/stores/auth.store';
import { useSettingsStore } from '@/stores/settings.store';
import { useToastStore } from '@/stores/toast.store';
import { libraryApi } from '@/services/api/library.api';
import libraryBg from '@/assets/library-sunlit-reading-space.webp';
import BrandMark from '@/components/ui/BrandMark.vue';
import WavyText from '@/components/ui/WavyText.vue';
import LoadingSpinner from '@/components/ui/LoadingSpinner.vue';

const authStore = useAuthStore();
const settingsStore = useSettingsStore();
const toastStore = useToastStore();
const router = useRouter();
const route = useRoute();

const sessionExpired = computed(() => route.query.expired === '1');
const passwordResetDone = computed(() => route.query.reset === '1');
const emailChangedNotice = computed(() => route.query.email_changed === '1');

const form = reactive({
  email: '',
  password: '',
});
const showPassword = ref(false);
const errorMessage = ref('');
const errorCode = ref('');
const resendingVerification = ref(false);
const fieldErrors = ref<Record<string, string[]>>({});

async function handleSubmit() {
  errorMessage.value = '';
  errorCode.value = '';
  fieldErrors.value = {};

  try {
    await authStore.login({
      email: form.email,
      password: form.password,
      device_name: 'folio-vue-spa',
    });
    toastStore.success(`Welcome back to Folio, ${authStore.user?.name || 'User'}!`);
    const redirect = typeof route.query.redirect === 'string' ? route.query.redirect : '';
    const isSafePath =
      redirect.startsWith('/') &&
      !redirect.startsWith('//') &&
      !redirect.startsWith('/\\') &&
      !redirect.startsWith('/login') &&
      !redirect.startsWith('/register');
    const safeRedirect = isSafePath ? redirect : authStore.portalHomeRoute;
    router.push(safeRedirect);
  } catch (err: any) {
    errorMessage.value = err.message || 'Invalid login credentials.';
    errorCode.value = err.errorCode || '';
    fieldErrors.value = err.validationErrors || {};
  }
}

async function resendVerificationEmail() {
  if (!form.email) return;
  resendingVerification.value = true;
  try {
    const res = await libraryApi.resendVerification({ email: form.email });
    toastStore.success(res.message || 'Verification email sent.');
  } catch (err: any) {
    toastStore.error(err.message || 'Unable to resend verification link.');
  } finally {
    resendingVerification.value = false;
  }
}
</script>

<template>
  <div class="min-h-screen flex flex-col justify-between bg-white text-ink px-3 sm:px-4 lg:px-5 py-4 sm:py-5">
    <!-- Top Compact Editorial Bar -->
    <header class="w-full flex items-center justify-between gap-4 pb-4 px-1">
      <RouterLink to="/" class="inline-flex items-center gap-2.5 group">
        <BrandMark size-class="w-9 h-9 shadow-xs transition-transform group-hover:scale-105" />
        <span class="font-display text-lg font-bold tracking-tight text-ink">
          Folio<sup class="text-[10px] font-semibold ml-0.5 text-ink-muted">®</sup>
        </span>
      </RouterLink>

      <div class="flex items-center gap-2">
        <RouterLink to="/catalog" class="btn-overtake-outline px-4 py-2 text-xs">
          <WavyText text="Public Catalog" />
        </RouterLink>
        <RouterLink
          v-if="settingsStore.allowPublicRegistration"
          to="/register"
          class="btn-overtake-lime px-4 py-2 text-xs hidden sm:inline-flex"
        >
          <WavyText text="Join Library" />
        </RouterLink>
      </div>
    </header>

    <!-- Main Split Editorial Bento -->
    <main class="flex-1 flex items-stretch py-1">
      <div class="w-full grid grid-cols-1 lg:grid-cols-12 gap-4 items-stretch">
        <!-- Left Panel: Deep Forest-Teal Editorial Visual Card -->
        <div class="lg:col-span-7 relative rounded-[30px] overflow-hidden bg-forest text-white p-6 sm:p-10 lg:p-9 xl:p-12 flex flex-col justify-between min-h-0 lg:min-h-150">
          <img
            :src="libraryBg"
            alt="Modern Library with Sunlit Reading Space"
            class="absolute inset-0 w-full h-full object-cover object-center opacity-30 mix-blend-luminosity"
          />
          <div class="absolute inset-0 bg-linear-to-br from-forest/95 via-forest/85 to-ink/80" />
          <div class="absolute inset-0 bg-editorial-grid-dark pointer-events-none" />

          <div class="relative z-10 space-y-6">
            <div class="eyebrow-pill-dark">
              <span class="w-1.5 h-1.5 rounded-full bg-lime" />
              <span>Library Operating System</span>
              <span class="w-1.5 h-1.5 rounded-full bg-lime" />
            </div>

            <h1 class="font-display text-4xl sm:text-5xl xl:text-[3.5rem] font-semibold leading-[1.06] tracking-tight max-w-xl">
              Manage. Borrow.
              <span class="inline-flex items-center rounded-full bg-lime text-ink px-4 py-0.5 mt-1">
                Learn.
              </span>
            </h1>

            <p class="text-sm sm:text-base text-[#b7bcbc] max-w-lg leading-relaxed">
              A unified digital workspace for circulation desks, inventory curation, member access, and real-time library analytics.
            </p>
          </div>

          <!-- Three Editorial Feature Pillars -->
          <div class="relative z-10 pt-8 grid grid-cols-1 sm:grid-cols-3 gap-3">
            <div class="rounded-[20px] bg-white/6 border border-white/10 backdrop-blur-sm p-4 space-y-2">
              <span class="w-8 h-8 rounded-full bg-lime/15 text-lime flex items-center justify-center">
                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                  <path stroke-linecap="round" stroke-linejoin="round" d="M12 6.042A8.967 8.967 0 0 0 6 3.75c-1.052 0-2.062.18-3 .512v14.25A8.987 8.987 0 0 1 6 18c2.305 0 4.408.867 6 2.292m0-14.25a8.966 8.966 0 0 1 6-2.292c1.052 0 2.062.18 3 .512v14.25A8.987 8.987 0 0 0 18 18a8.967 8.967 0 0 0-6 2.292m0-14.25v14.25" />
                </svg>
              </span>
              <div class="font-display text-sm font-semibold text-white">Smart Catalog</div>
              <p class="text-[11px] text-[#b7bcbc] leading-snug">Copy-level inventory &amp; barcode labels.</p>
            </div>

            <div class="rounded-[20px] bg-white/6 border border-white/10 backdrop-blur-sm p-4 space-y-2">
              <span class="w-8 h-8 rounded-full bg-lilac/20 text-lilac flex items-center justify-center">
                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                  <path stroke-linecap="round" stroke-linejoin="round" d="M18 18.72a9.094 9.094 0 0 0 3.741-.479 3 3 0 0 0-4.682-2.72m.94 3.198.001.031c0 .225-.012.447-.037.666A11.944 11.944 0 0 1 12 21c-2.17 0-4.207-.576-5.963-1.584A6.062 6.062 0 0 1 6 18.719m12 0a5.971 5.971 0 0 0-.941-3.197m0 0A5.995 5.995 0 0 0 12 12.75a5.995 5.995 0 0 0-5.058 2.772m0 0a3 3 0 0 0-4.681 2.72 8.986 8.986 0 0 0 3.74.477m.94-3.197a5.971 5.971 0 0 0-.94 3.197M15 6.75a3 3 0 1 1-6 0 3 3 0 0 1 6 0Z" />
                </svg>
              </span>
              <div class="font-display text-sm font-semibold text-white">Member Portal</div>
              <p class="text-[11px] text-[#b7bcbc] leading-snug">Holds, borrowings &amp; fine receipts.</p>
            </div>

            <div class="rounded-[20px] bg-white/6 border border-white/10 backdrop-blur-sm p-4 space-y-2">
              <span class="w-8 h-8 rounded-full bg-teal/25 text-lime flex items-center justify-center">
                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                  <path stroke-linecap="round" stroke-linejoin="round" d="M3 13.125C3 12.504 3.504 12 4.125 12h2.25c.621 0 1.125.504 1.125 1.125v6.75C7.5 20.496 6.996 21 6.375 21h-2.25A1.125 1.125 0 0 1 3 19.875v-6.75ZM9.75 8.625c0-.621.504-1.125 1.125-1.125h2.25c.621 0 1.125.504 1.125 1.125v11.25c0 .621-.504 1.125-1.125 1.125h-2.25a1.125 1.125 0 0 1-1.125-1.125V8.625ZM16.5 4.125c0-.621.504-1.125 1.125-1.125h2.25C20.496 3 21 3.504 21 4.125v15.75c0 .621-.504 1.125-1.125 1.125h-2.25a1.125 1.125 0 0 1-1.125-1.125V4.125Z" />
                </svg>
              </span>
              <div class="font-display text-sm font-semibold text-white">Live Analytics</div>
              <p class="text-[11px] text-[#b7bcbc] leading-snug">Audit trails, exports &amp; circulation KPIs.</p>
            </div>
          </div>
        </div>

        <!-- Right Panel: Clean Architectural Sign-In Surface -->
        <div class="lg:col-span-5 rounded-[30px] bg-surface bg-editorial-grid-light border border-black/[0.07] p-5 sm:p-10 flex flex-col justify-center">
          <div class="w-full max-w-md mx-auto">
            <div class="mb-7">
              <div class="eyebrow-pill mb-4">
                <span class="w-1.5 h-1.5 rounded-full bg-teal" />
                <span>Portal Access</span>
              </div>
              <h2 class="font-display text-3xl sm:text-4xl font-semibold text-ink tracking-tight">
                Welcome back
              </h2>
              <p class="text-sm text-ink-muted mt-1.5">
                Sign in with your Folio account credentials.
              </p>
            </div>

            <!-- Email Changed Re-verification Notice -->
            <div
              v-if="emailChangedNotice && !errorMessage"
              class="mb-4 rounded-2xl bg-amber-50 border border-amber-200 px-4 py-3 text-xs font-semibold text-amber-900"
              role="status"
            >
              Your email address was updated. Please check your new inbox and click the verification link before signing in.
            </div>

            <!-- Password Reset Success Notice -->
            <div
              v-if="passwordResetDone && !errorMessage"
              class="mb-4 rounded-2xl bg-lime/30 border border-teal/30 px-4 py-3 text-xs font-semibold text-forest"
              role="status"
            >
              Your password has been reset. Please sign in with your new credentials.
            </div>

            <!-- Session Expired Notice -->
            <div
              v-if="sessionExpired && !errorMessage"
              class="mb-4 rounded-2xl bg-amber-50 border border-amber-200 px-4 py-3 text-xs font-semibold text-amber-900"
              role="status"
            >
              Your session has expired. Please sign in again to continue.
            </div>

            <!-- Error Alert -->
            <div
              v-if="errorMessage"
              class="mb-4 rounded-2xl bg-rose-50 border border-rose-200 px-4 py-3 text-xs font-semibold text-rose-700 space-y-2"
              role="alert"
            >
              <div>{{ errorMessage }}</div>
              <button
                v-if="errorCode === 'EMAIL_UNVERIFIED'"
                type="button"
                :disabled="resendingVerification"
                class="btn-overtake-dark inline-flex items-center gap-1.5 px-3.5 py-1.5 text-[11px] disabled:opacity-50"
                @click="resendVerificationEmail"
              >
                <LoadingSpinner v-if="resendingVerification" size="xs" />
                {{ resendingVerification ? 'Sending link...' : 'Resend Verification Email' }}
              </button>
            </div>

            <!-- Login Form -->
            <form class="space-y-4" @submit.prevent="handleSubmit">
              <div>
                <label for="email" class="block text-xs font-semibold text-ink mb-1.5">
                  Email Address
                </label>
                <div class="relative">
                  <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-4 text-ink-muted">
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.9">
                      <path stroke-linecap="round" stroke-linejoin="round" d="M21.75 6.75v10.5a2.25 2.25 0 0 1-2.25 2.25h-15a2.25 2.25 0 0 1-2.25-2.25V6.75m19.5 0A2.25 2.25 0 0 0 19.5 4.5h-15a2.25 2.25 0 0 0-2.25 2.25m19.5 0v.243a2.25 2.25 0 0 1-1.07 1.916l-7.5 4.615a2.25 2.25 0 0 1-2.36 0L3.32 8.91a2.25 2.25 0 0 1-1.07-1.916V6.75" />
                    </svg>
                  </span>
                  <input
                    id="email"
                    v-model="form.email"
                    type="email"
                    required
                    autocomplete="email"
                    aria-label="Email Address"
                    placeholder="name@library.edu"
                    class="w-full rounded-2xl border border-black/10 bg-white pl-11 pr-4 py-3 text-sm text-ink placeholder:text-ink-muted/70 focus:border-ink focus:ring-2 focus:ring-lime/70 focus:outline-none transition-colors"
                  />
                </div>
                <p v-if="fieldErrors.email" class="text-xs text-rose-600 mt-1">
                  {{ fieldErrors.email[0] }}
                </p>
              </div>

              <div>
                <label for="password" class="block text-xs font-semibold text-ink mb-1.5">
                  Password
                </label>
                <div class="relative">
                  <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-4 text-ink-muted">
                    <svg class="w-4 h-4" viewBox="0 0 24 24" fill="currentColor">
                      <path fill-rule="evenodd" d="M12 1.5a5.25 5.25 0 0 0-5.25 5.25v3a3 3 0 0 0-3 3v6.75a3 3 0 0 0 3 3h10.5a3 3 0 0 0 3-3v-6.75a3 3 0 0 0-3-3v-3c0-2.9-2.35-5.25-5.25-5.25Zm3.75 8.25v-3a3.75 3.75 0 1 0-7.5 0v3h7.5Z" clip-rule="evenodd" />
                    </svg>
                  </span>
                  <input
                    id="password"
                    v-model="form.password"
                    :type="showPassword ? 'text' : 'password'"
                    required
                    autocomplete="current-password"
                    aria-label="Password"
                    placeholder="Enter your password"
                    class="w-full rounded-2xl border border-black/10 bg-white pl-11 pr-11 py-3 text-sm text-ink placeholder:text-ink-muted/70 focus:border-ink focus:ring-2 focus:ring-lime/70 focus:outline-none transition-colors"
                  />
                  <button
                    type="button"
                    :aria-label="showPassword ? 'Hide password' : 'Show password'"
                    class="absolute inset-y-0 right-0 flex items-center pr-3.5 text-ink-muted hover:text-ink cursor-pointer"
                    @click="showPassword = !showPassword"
                  >
                    <svg
                      v-if="!showPassword"
                      xmlns="http://www.w3.org/2000/svg"
                      fill="none"
                      viewBox="0 0 24 24"
                      stroke-width="1.9"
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
                      stroke-width="1.9"
                      stroke="currentColor"
                      class="w-4 h-4"
                    >
                      <path stroke-linecap="round" stroke-linejoin="round" d="M3.98 8.223A10.477 10.477 0 0 0 1.934 12C3.226 16.338 7.244 19.5 12 19.5c.993 0 1.953-.138 2.863-.395M6.228 6.228A10.451 10.451 0 0 1 12 4.5c4.756 0 8.773 3.162 10.065 7.498a10.522 10.522 0 0 1-4.293 5.774M6.228 6.228 3 3m3.228 3.228 3.65 3.65m7.894 7.894L21 21m-3.228-3.228-3.65-3.65m0 0a3 3 0 1 0-4.243-4.243m4.242 4.242L9.88 9.88" />
                    </svg>
                  </button>
                </div>
                <p v-if="fieldErrors.password" class="text-xs text-rose-600 mt-1">
                  {{ fieldErrors.password[0] }}
                </p>
              </div>

              <div class="flex flex-wrap items-center justify-between gap-2 pt-0.5 text-xs">
                <RouterLink
                  v-if="settingsStore.allowPublicRegistration"
                  to="/register"
                  class="font-semibold text-ink-muted hover:text-ink hover:underline"
                >
                  Apply for membership
                </RouterLink>
                <span v-else />
                <RouterLink
                  to="/forgot-password"
                  class="font-semibold text-ink hover:underline"
                >
                  Forgot password?
                </RouterLink>
              </div>

              <button
                type="submit"
                :disabled="authStore.loading"
                class="btn-overtake-dark w-full py-3 pl-6 pr-2.5 text-sm justify-between"
              >
                <span class="mx-auto pl-6 inline-flex items-center gap-2">
                  <LoadingSpinner v-if="authStore.loading" size-class="w-4 h-4 text-lime" />
                  <WavyText :text="authStore.loading ? 'Signing in...' : 'Sign In'" />
                </span>
                <span class="wavy-arrow w-8 h-8 rounded-full bg-lime text-ink flex items-center justify-center shrink-0" aria-hidden="true">
                  <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.4">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M4.5 19.5l15-15m0 0H8.25m11.25 0v11.25" />
                  </svg>
                </span>
              </button>
            </form>
          </div>
        </div>
      </div>
    </main>

    <!-- Bottom Minimal Editorial Footer -->
    <footer class="w-full pt-4 px-1 flex flex-col sm:flex-row items-center justify-between gap-2 text-xs text-ink-muted">
      <div>© 2026 Folio®. All rights reserved.</div>
      <div class="flex flex-wrap items-center justify-center gap-x-4 gap-y-1.5">
        <RouterLink to="/" class="hover:text-ink transition-colors">Public Catalog (OPAC)</RouterLink>
        <RouterLink to="/policies" class="hover:text-ink transition-colors">Policies &amp; Hours</RouterLink>
        <RouterLink v-if="settingsStore.allowPublicRegistration" to="/register" class="hover:text-ink transition-colors">Apply for Membership</RouterLink>
      </div>
    </footer>
  </div>
</template>
