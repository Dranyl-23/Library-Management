<script setup lang="ts">
import { onMounted, ref } from 'vue';
import { useRoute } from 'vue-router';
import { libraryApi } from '@/services/api/library.api';
import { useToastStore } from '@/stores/toast.store';
import LoadingSpinner from '@/components/ui/LoadingSpinner.vue';

const route = useRoute();
const toastStore = useToastStore();

const state = ref<'verifying' | 'verified' | 'error' | 'resend'>('resend');
const statusMessage = ref('');
const requiresApproval = ref(false);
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
    requiresApproval.value = Boolean(res.data?.requires_approval);
    statusMessage.value =
      res.message ||
      (requiresApproval.value
        ? 'Your email address has been verified. A librarian will now review your membership application.'
        : 'Your email address has been verified! You can now sign in to your Folio account.');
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
  <div class="min-h-screen bg-white flex items-center justify-center p-4 sm:p-6">
    <div class="w-full max-w-md rounded-[30px] bg-white border border-black/8 shadow-sm overflow-hidden">
      <div class="bg-forest bg-editorial-grid-dark text-white px-5 sm:px-7 py-5 sm:py-6 space-y-2">
        <div class="eyebrow-pill-dark">
          <span class="w-1.5 h-1.5 rounded-full bg-lime" />
          <span>Folio Verification</span>
        </div>
        <h1 class="font-display text-2xl font-semibold tracking-tight">Email Verification</h1>
      </div>

      <div class="p-5 sm:p-7 space-y-5">
        <div v-if="state === 'verifying'" class="flex flex-col items-center justify-center gap-3 py-8 text-center">
          <LoadingSpinner size-class="w-6 h-6 text-forest" />
          <p class="text-sm font-medium text-ink-muted">Verifying your email address...</p>
        </div>

        <div v-else-if="state === 'verified'" class="space-y-4">
          <div class="rounded-2xl bg-lime/25 border border-teal/30 p-4 text-xs text-forest leading-relaxed" role="status">
            <strong class="block font-display text-sm mb-1">
              {{ requiresApproval ? 'Email Verified — Awaiting Approval' : 'Email Verified — Ready to Sign In!' }}
            </strong>
            {{ statusMessage }}
          </div>
          <div class="flex flex-wrap items-center justify-between gap-2">
            <RouterLink to="/catalog" class="text-xs font-semibold text-ink-muted hover:text-ink hover:underline">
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
            <p class="text-xs text-ink-muted leading-relaxed">
              Need a new verification link? Enter the email address you registered with below.
            </p>
            <input
              v-model="resendEmail"
              type="email"
              required
              placeholder="your.email@example.com"
              aria-label="Email address"
              class="w-full rounded-xl border border-black/12 bg-surface/60 px-3.5 py-2.5 text-sm text-ink focus:bg-white focus:border-ink focus:outline-none"
            />
            <button
              type="submit"
              :disabled="resending"
              class="btn-overtake-dark inline-flex items-center justify-center gap-1.5 w-full py-2.5 text-xs disabled:opacity-50"
            >
              <LoadingSpinner v-if="resending" size="xs" />
              {{ resending ? 'Sending Link...' : 'Resend Verification Email' }}
            </button>
          </form>

          <div class="flex flex-wrap items-center justify-between gap-2 pt-3 border-t border-black/6 text-xs">
            <RouterLink to="/login" class="font-semibold text-ink hover:underline">&larr; Back to Sign In</RouterLink>
            <RouterLink to="/" class="text-ink-muted hover:text-ink hover:underline">Public Catalog</RouterLink>
          </div>
        </div>
      </div>
    </div>
  </div>
</template>
