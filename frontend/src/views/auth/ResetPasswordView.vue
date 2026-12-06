<script setup lang="ts">
import { reactive, ref } from 'vue';
import { useRoute, useRouter } from 'vue-router';
import { libraryApi } from '@/services/api/library.api';
import { useToastStore } from '@/stores/toast.store';
import WavyText from '@/components/ui/WavyText.vue';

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
    <div class="w-full max-w-md rounded-[30px] bg-[#f5f5f5] bg-editorial-grid-light border border-black/[0.08] p-8 sm:p-9 space-y-5">
      <div class="text-center space-y-2">
        <RouterLink to="/" class="inline-flex items-center gap-2">
          <span class="w-8 h-8 rounded-full bg-[#122020] text-[#9efc65] flex items-center justify-center">
            <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2">
              <path stroke-linecap="round" stroke-linejoin="round" d="M12 6.042A8.967 8.967 0 0 0 6 3.75c-1.052 0-2.062.18-3 .512v14.25A8.987 8.987 0 0 1 6 18c2.305 0 4.408.867 6 2.292m0-14.25a8.966 8.966 0 0 1 6-2.292c1.052 0 2.062.18 3 .512v14.25A8.987 8.987 0 0 0 18 18a8.967 8.967 0 0 0-6 2.292m0-14.25v14.25" />
            </svg>
          </span>
          <span class="font-display text-lg font-bold tracking-tight text-[#0b0b0c]">LibraCore®</span>
        </RouterLink>
        <h1 class="font-display text-2xl font-semibold text-[#0b0b0c] pt-1">Set New Password</h1>
        <p class="text-xs text-[#6a6e6e] leading-relaxed">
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
          <label for="reset-account-email" class="block text-xs font-semibold text-[#0b0b0c] mb-1.5">
            Email Address
          </label>
          <input
            id="reset-account-email"
            v-model="form.email"
            type="email"
            required
            class="w-full rounded-2xl border border-black/12 bg-white px-4 py-2.5 text-sm text-[#0b0b0c] focus:border-[#0b0b0c] focus:outline-none"
          />
          <p v-if="fieldErrors.email" class="text-xs text-rose-600 mt-1">{{ fieldErrors.email[0] }}</p>
        </div>

        <div>
          <label for="reset-token" class="block text-xs font-semibold text-[#0b0b0c] mb-1.5">
            Reset Token
          </label>
          <input
            id="reset-token"
            v-model="form.token"
            type="text"
            required
            class="w-full rounded-2xl border border-black/12 bg-white px-4 py-2.5 text-sm font-mono text-[#0b0b0c] focus:border-[#0b0b0c] focus:outline-none"
          />
          <p v-if="fieldErrors.token" class="text-xs text-rose-600 mt-1">{{ fieldErrors.token[0] }}</p>
        </div>

        <div>
          <label for="new-password" class="block text-xs font-semibold text-[#0b0b0c] mb-1.5">
            New Password
          </label>
          <input
            id="new-password"
            v-model="form.password"
            type="password"
            required
            minlength="8"
            autocomplete="new-password"
            class="w-full rounded-2xl border border-black/12 bg-white px-4 py-2.5 text-sm text-[#0b0b0c] focus:border-[#0b0b0c] focus:outline-none"
          />
          <p v-if="fieldErrors.password" class="text-xs text-rose-600 mt-1">{{ fieldErrors.password[0] }}</p>
        </div>

        <div>
          <label for="confirm-password" class="block text-xs font-semibold text-[#0b0b0c] mb-1.5">
            Confirm New Password
          </label>
          <input
            id="confirm-password"
            v-model="form.password_confirmation"
            type="password"
            required
            minlength="8"
            autocomplete="new-password"
            class="w-full rounded-2xl border border-black/12 bg-white px-4 py-2.5 text-sm text-[#0b0b0c] focus:border-[#0b0b0c] focus:outline-none"
          />
        </div>

        <button
          type="submit"
          :disabled="submitting"
          class="btn-overtake-dark w-full py-3 text-sm"
        >
          <WavyText :text="submitting ? 'Resetting Password...' : 'Reset Password'" />
        </button>
      </form>

      <div class="text-center pt-3 border-t border-black/[0.08]">
        <RouterLink to="/login" class="text-xs font-semibold text-[#0b0b0c] hover:underline">
          ← Back to Sign In
        </RouterLink>
      </div>
    </div>
  </div>
</template>
