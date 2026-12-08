<script setup lang="ts">
import { reactive, ref } from 'vue';
import { useRoute, useRouter } from 'vue-router';
import { libraryApi } from '@/services/api/library.api';
import { useToastStore } from '@/stores/toast.store';
import BrandMark from '@/components/ui/BrandMark.vue';
import WavyText from '@/components/ui/WavyText.vue';
import LoadingSpinner from '@/components/ui/LoadingSpinner.vue';
import PasswordStrengthMeter from '@/components/ui/PasswordStrengthMeter.vue';

const route = useRoute();
const router = useRouter();
const toastStore = useToastStore();

const form = reactive({
  token: typeof route.query.token === 'string' ? route.query.token : '',
  email: typeof route.query.email === 'string' ? route.query.email : '',
  password: '',
  password_confirmation: '',
});

const submitting = ref(false);
const showPassword = ref(false);
const showConfirmPassword = ref(false);
const errorMessage = ref('');
const fieldErrors = ref<Record<string, string[]>>({});

async function handleSubmit() {
  submitting.value = true;
  errorMessage.value = '';
  fieldErrors.value = {};

  try {
    const res = await libraryApi.resetPassword(form);
    toastStore.success(res.message);
    router.push({ path: '/login', query: { reset: '1' } });
  } catch (err: any) {
    errorMessage.value = err.message || 'Unable to reset password.';
    fieldErrors.value = err.validationErrors || {};
  } finally {
    submitting.value = false;
  }
}
</script>

<template>
  <div class="min-h-screen flex items-center justify-center bg-white px-4 py-10">
    <div class="w-full max-w-md rounded-[30px] bg-surface bg-editorial-grid-light border border-black/8 p-6 sm:p-9 space-y-5">
      <div class="text-center space-y-2">
        <RouterLink to="/" class="inline-flex items-center gap-2">
          <BrandMark size-class="w-8 h-8" />
          <span class="font-display text-lg font-bold tracking-tight text-ink">Folio®</span>
        </RouterLink>
        <h1 class="font-display text-2xl font-semibold text-ink pt-1">Set New Password</h1>
        <p class="text-xs text-ink-muted leading-relaxed">
          Choose a strong password of at least 8 characters. All previous sessions will be signed out.
        </p>
      </div>

      <div
        v-if="errorMessage"
        class="rounded-2xl bg-rose-50 border border-rose-200 px-4 py-3 text-xs font-semibold text-rose-700"
        role="alert"
      >
        {{ errorMessage }}
      </div>

      <form class="space-y-4" @submit.prevent="handleSubmit">
        <div>
          <label for="reset-account-email" class="block text-xs font-semibold text-ink mb-1.5">
            Email Address
          </label>
          <input
            id="reset-account-email"
            v-model="form.email"
            type="email"
            required
            class="w-full rounded-2xl border border-black/12 bg-white px-4 py-2.5 text-sm text-ink focus:border-ink focus:outline-none"
          />
          <p v-if="fieldErrors.email" class="text-xs text-rose-600 mt-1">{{ fieldErrors.email[0] }}</p>
        </div>

        <div>
          <label for="reset-token" class="block text-xs font-semibold text-ink mb-1.5">
            Reset Token
          </label>
          <input
            id="reset-token"
            v-model="form.token"
            type="text"
            required
            class="w-full rounded-2xl border border-black/12 bg-white px-4 py-2.5 text-sm font-mono text-ink focus:border-ink focus:outline-none"
          />
          <p v-if="fieldErrors.token" class="text-xs text-rose-600 mt-1">{{ fieldErrors.token[0] }}</p>
        </div>

        <div>
          <label for="new-password" class="block text-xs font-semibold text-ink mb-1.5">
            New Password
          </label>
          <div class="relative">
            <input
              id="new-password"
              v-model="form.password"
              :type="showPassword ? 'text' : 'password'"
              required
              minlength="8"
              autocomplete="new-password"
              class="w-full rounded-2xl border border-black/12 bg-white pl-4 pr-10 py-2.5 text-sm text-ink focus:border-ink focus:outline-none"
            />
            <button
              type="button"
              :aria-label="showPassword ? 'Hide new password' : 'Show new password'"
              class="absolute inset-y-0 right-0 flex items-center pr-3.5 text-ink-muted hover:text-ink transition-colors cursor-pointer"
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
          <PasswordStrengthMeter
            :password="form.password"
            :confirm-password="form.password_confirmation"
          />
        </div>

        <div>
          <label for="confirm-password" class="block text-xs font-semibold text-ink mb-1.5">
            Confirm New Password
          </label>
          <div class="relative">
            <input
              id="confirm-password"
              v-model="form.password_confirmation"
              :type="showConfirmPassword ? 'text' : 'password'"
              required
              minlength="8"
              autocomplete="new-password"
              class="w-full rounded-2xl border border-black/12 bg-white pl-4 pr-10 py-2.5 text-sm text-ink focus:border-ink focus:outline-none"
            />
            <button
              type="button"
              :aria-label="showConfirmPassword ? 'Hide confirm new password' : 'Show confirm new password'"
              class="absolute inset-y-0 right-0 flex items-center pr-3.5 text-ink-muted hover:text-ink transition-colors cursor-pointer"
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
          :disabled="submitting"
          class="btn-overtake-dark w-full px-4 py-3 text-xs sm:text-sm disabled:opacity-50"
        >
          <LoadingSpinner v-if="submitting" size="sm" />
          <WavyText :text="submitting ? 'Resetting Password...' : 'Reset Password'" />
        </button>
      </form>

      <div class="text-center pt-3 border-t border-black/8">
        <RouterLink to="/login" class="text-xs font-semibold text-ink hover:underline">
          ← Back to Sign In
        </RouterLink>
      </div>
    </div>
  </div>
</template>
