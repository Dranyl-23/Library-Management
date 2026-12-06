<script setup lang="ts">
import { onMounted, ref } from 'vue';
import { useRoute } from 'vue-router';
import { libraryApi } from '@/services/api/library.api';
import { useToastStore } from '@/stores/toast.store';

const route = useRoute();
const toastStore = useToastStore();

const state = ref<'verifying' | 'verified' | 'error' | 'resend'>('resend');
const statusMessage = ref('');
const resendEmail = ref('');
const resending = ref(false);

async function verifyFromQuery() {
  const id = typeof route.query.id === 'string' ? route.query.id : '';
  const hash = typeof route.query.hash === 'string' ? route.query.hash : '';
  const expires = typeof route.query.expires === 'string' ? route.query.expires : '';
  const signature = typeof route.query.signature === 'string' ? route.query.signature : '';

  if (!id || !hash || !expires || !signature) {
    state.value = 'resend';
    return;
  }

  state.value = 'verifying';
  try {
    const res = await libraryApi.verifyEmail(id, hash, { expires, signature });
    state.value = 'verified';
    statusMessage.value =
      res.message || 'Your email address has been verified. A librarian will now review your membership application.';
  } catch (err: any) {
    state.value = 'error';
    statusMessage.value = err.message || 'This email verification link is invalid or has expired.';
  }
}

async function handleResend() {
  if (!resendEmail.value.trim()) return;
  resending.value = true;
  try {
    const res = await libraryApi.resendVerification({ email: resendEmail.value.trim() });
    toastStore.success(res.message || 'Verification email sent.');
    resendEmail.value = '';
  } catch (err: any) {
    toastStore.error(err.message || 'Unable to resend verification email.');
  } finally {
    resending.value = false;
  }
}

onMounted(verifyFromQuery);
</script>

<template>
  <div class="min-h-screen bg-white flex items-center justify-center p-6">
    <div class="w-full max-w-md rounded-[30px] bg-white border border-black/[0.08] shadow-sm overflow-hidden">
      <div class="bg-[#122020] bg-editorial-grid-dark text-white px-7 py-6 space-y-2">
        <div class="eyebrow-pill-dark">
          <span class="w-1.5 h-1.5 rounded-full bg-[#9efc65]" />
          <span>LibraCore Verification</span>
        </div>
        <h1 class="font-display text-2xl font-semibold tracking-tight">Email Verification</h1>
      </div>

      <div class="p-7 space-y-5">
        <div v-if="state === 'verifying'" class="text-center py-6 text-sm text-[#6a6e6e]">
          Verifying your email address...
        </div>

        <div v-else-if="state === 'verified'" class="space-y-4">
          <div class="rounded-2xl bg-[#9efc65]/25 border border-[#2fa179]/30 p-4 text-xs text-[#122020] leading-relaxed" role="status">
            <strong class="block font-display text-sm mb-1">Email Verified!</strong>
            {{ statusMessage }}
          </div>
          <div class="flex items-center justify-between">
            <RouterLink to="/catalog" class="text-xs font-semibold text-[#6a6e6e] hover:text-[#0b0b0c] hover:underline">
              Browse Public Catalog
            </RouterLink>
            <RouterLink to="/login" class="btn-overtake-dark px-5 py-2 text-xs">
              Go to Sign In
            </RouterLink>
          </div>
        </div>

        <div v-else class="space-y-4">
          <div
            v-if="state === 'error'"
            class="rounded-2xl bg-rose-50 border border-rose-200 p-4 text-xs font-semibold text-rose-800"
            role="alert"
          >
            {{ statusMessage }}
          </div>

          <form class="space-y-3" @submit.prevent="handleResend">
            <p class="text-xs text-[#6a6e6e] leading-relaxed">
              Need a new verification link? Enter the email address you registered with below.
            </p>
            <input
              v-model="resendEmail"
              type="email"
              required
              placeholder="your.email@example.com"
              aria-label="Email address"
              class="w-full rounded-xl border border-black/12 bg-[#f5f5f5]/60 px-3.5 py-2.5 text-sm text-[#0b0b0c] focus:bg-white focus:border-[#0b0b0c] focus:outline-none"
            />
            <button
              type="submit"
              :disabled="resending"
              class="btn-overtake-dark w-full py-2.5 text-xs"
            >
              {{ resending ? 'Sending Link...' : 'Resend Verification Email' }}
            </button>
          </form>

          <div class="flex items-center justify-between pt-3 border-t border-black/[0.06] text-xs">
            <RouterLink to="/login" class="font-semibold text-[#0b0b0c] hover:underline">&larr; Back to Sign In</RouterLink>
            <RouterLink to="/" class="text-[#6a6e6e] hover:text-[#0b0b0c] hover:underline">Public Catalog</RouterLink>
          </div>
        </div>
      </div>
    </div>
  </div>
</template>
