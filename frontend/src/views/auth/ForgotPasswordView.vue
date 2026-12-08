<script setup lang="ts">
import { ref } from 'vue';
import { libraryApi } from '@/services/api/library.api';
import BrandMark from '@/components/ui/BrandMark.vue';
import WavyText from '@/components/ui/WavyText.vue';
import LoadingSpinner from '@/components/ui/LoadingSpinner.vue';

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
  <div class="min-h-screen flex items-center justify-center bg-white px-4 py-10">
    <div class="w-full max-w-md rounded-[30px] bg-surface bg-editorial-grid-light border border-black/8 p-6 sm:p-9 space-y-5">
      <div class="text-center space-y-2">
        <RouterLink to="/" class="inline-flex items-center gap-2">
          <BrandMark size-class="w-8 h-8" />
          <span class="font-display text-lg font-bold tracking-tight text-ink">Folio®</span>
        </RouterLink>
        <h1 class="font-display text-2xl font-semibold text-ink pt-1">Forgot Password</h1>
        <p class="text-xs text-ink-muted leading-relaxed">
          Enter your account email and we will send you a secure password reset link.
        </p>
      </div>

      <div
        v-if="submittedMessage"
        class="rounded-2xl bg-lime/30 border border-teal/30 px-4 py-3 text-xs font-semibold text-forest"
        role="status"
      >
        {{ submittedMessage }}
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
          <label for="reset-email" class="block text-xs font-semibold text-ink mb-1.5">
            Email Address
          </label>
          <input
            id="reset-email"
            v-model="email"
            type="email"
            required
            autocomplete="email"
            placeholder="you@library.local"
            class="w-full rounded-2xl border border-black/12 bg-white px-4 py-3 text-sm text-ink focus:border-ink focus:ring-2 focus:ring-lime/70 focus:outline-none"
          />
          <p v-if="fieldErrors.email" class="text-xs text-rose-600 mt-1">{{ fieldErrors.email[0] }}</p>
        </div>

        <button
          type="submit"
          :disabled="submitting"
          class="btn-overtake-dark w-full px-4 py-3 text-xs sm:text-sm disabled:opacity-50"
        >
          <LoadingSpinner v-if="submitting" size="sm" />
          <WavyText :text="submitting ? 'Sending Reset Link...' : 'Send Password Reset Link'" />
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
