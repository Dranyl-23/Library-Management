<script setup lang="ts">
import { ref } from 'vue';
import { libraryApi } from '@/services/api/library.api';

const email = ref('');
const submitting = ref(false);
const submittedMessage = ref('');
const errorMessage = ref('');
const fieldErrors = ref<Record<string, string[]>>({});

async function handleSubmit() {
  submitting.value = true;
  errorMessage.value = '';
  submittedMessage.value = '';
  fieldErrors.value = {};

  try {
    const res = await libraryApi.forgotPassword({ email: email.value });
    submittedMessage.value = res.message;
  } catch (err: any) {
    errorMessage.value = err.message || 'Unable to process password reset request.';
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
        <h1 class="text-xl font-bold text-[#0F172A] mt-3">Forgot Password</h1>
        <p class="text-xs text-slate-600 mt-1">
          Enter your account email and we will send you a secure password reset link.
        </p>
      </div>

      <div
        v-if="submittedMessage"
        class="rounded-xl bg-emerald-50 border border-emerald-200 px-4 py-3 text-xs font-semibold text-emerald-800"
        role="status"
      >
        {{ submittedMessage }}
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
          <label for="reset-email" class="block text-xs font-semibold text-slate-700 mb-1">
            Email Address
          </label>
          <input
            id="reset-email"
            v-model="email"
            type="email"
            required
            autocomplete="email"
            placeholder="you@library.local"
            class="w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm text-slate-800"
          />
          <p v-if="fieldErrors.email" class="text-xs text-rose-600 mt-1">{{ fieldErrors.email[0] }}</p>
        </div>

        <button
          type="submit"
          :disabled="submitting"
          class="w-full rounded-xl bg-gradient-to-r from-[#991B1B] to-[#7F1D1D] hover:from-[#7F1D1D] hover:to-[#631515] text-white font-semibold py-2.5 text-sm shadow-sm disabled:opacity-50"
        >
          {{ submitting ? 'Sending Reset Link...' : 'Send Password Reset Link' }}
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
