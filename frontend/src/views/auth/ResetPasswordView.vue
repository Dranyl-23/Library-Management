<script setup lang="ts">
import { reactive, ref } from 'vue';
import { useRoute, useRouter } from 'vue-router';
import { libraryApi } from '@/services/api/library.api';
import { useToastStore } from '@/stores/toast.store';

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
  <div class="min-h-screen flex items-center justify-center bg-[#0B1325] px-4 py-10">
    <div class="w-full max-w-md rounded-2xl bg-[#F4F6FA] border border-white/80 shadow-2xl p-8 space-y-5">
      <div class="text-center">
        <div class="text-2xl font-extrabold tracking-tight">
          <span class="text-[#0F172A]">Libra</span><span class="text-[#991B1B]">Core</span>
        </div>
        <h1 class="text-xl font-bold text-[#0F172A] mt-3">Set New Password</h1>
        <p class="text-xs text-slate-600 mt-1">
          Choose a strong password of at least 8 characters. All previous sessions will be signed out.
        </p>
      </div>

      <div
        v-if="errorMessage"
        class="rounded-xl bg-rose-50 border border-rose-200 px-4 py-3 text-xs font-semibold text-rose-700"
        role="alert"
      >
        {{ errorMessage }}
      </div>

      <form class="space-y-4" @submit.prevent="handleSubmit">
        <div>
          <label for="reset-account-email" class="block text-xs font-semibold text-slate-700 mb-1">
            Email Address
          </label>
          <input
            id="reset-account-email"
            v-model="form.email"
            type="email"
            required
            class="w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm text-slate-800"
          />
          <p v-if="fieldErrors.email" class="text-xs text-rose-600 mt-1">{{ fieldErrors.email[0] }}</p>
        </div>

        <div>
          <label for="reset-token" class="block text-xs font-semibold text-slate-700 mb-1">
            Reset Token
          </label>
          <input
            id="reset-token"
            v-model="form.token"
            type="text"
            required
            class="w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm font-mono text-slate-800"
          />
          <p v-if="fieldErrors.token" class="text-xs text-rose-600 mt-1">{{ fieldErrors.token[0] }}</p>
        </div>

        <div>
          <label for="new-password" class="block text-xs font-semibold text-slate-700 mb-1">
            New Password
          </label>
          <input
            id="new-password"
            v-model="form.password"
            type="password"
            required
            minlength="8"
            autocomplete="new-password"
            class="w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm text-slate-800"
          />
          <p v-if="fieldErrors.password" class="text-xs text-rose-600 mt-1">{{ fieldErrors.password[0] }}</p>
        </div>

        <div>
          <label for="confirm-password" class="block text-xs font-semibold text-slate-700 mb-1">
            Confirm New Password
          </label>
          <input
            id="confirm-password"
            v-model="form.password_confirmation"
            type="password"
            required
            minlength="8"
            autocomplete="new-password"
            class="w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm text-slate-800"
          />
        </div>

        <button
          type="submit"
          :disabled="submitting"
          class="w-full rounded-xl bg-gradient-to-r from-[#991B1B] to-[#7F1D1D] hover:from-[#7F1D1D] hover:to-[#631515] text-white font-semibold py-2.5 text-sm shadow-sm disabled:opacity-50"
        >
          {{ submitting ? 'Resetting Password...' : 'Reset Password' }}
        </button>
      </form>

      <div class="text-center pt-2 border-t border-slate-200">
        <RouterLink to="/login" class="text-xs font-semibold text-[#991B1B] hover:underline">
          ← Back to Sign In
        </RouterLink>
      </div>
    </div>
  </div>
</template>
