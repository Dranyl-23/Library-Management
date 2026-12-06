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
  <div class="min-h-screen bg-[#F4F6FA] flex items-center justify-center p-6">
    <div class="w-full max-w-md rounded-2xl bg-white border border-slate-200 shadow-lg overflow-hidden">
      <div class="bg-[#111C33] text-white px-6 py-5 border-b-2 border-b-[#991B1B]">
        <div class="text-xs font-bold uppercase tracking-widest text-rose-300">LibraCore Verification</div>
        <h1 class="text-xl font-extrabold mt-1">Email Verification</h1>
      </div>

      <div class="p-6 space-y-5">
        <div v-if="state === 'verifying'" class="text-center py-6 text-sm text-slate-600">
          Verifying your email address...
        </div>

        <div v-else-if="state === 'verified'" class="space-y-4">
          <div class="rounded-xl bg-emerald-50 border border-emerald-200 p-4 text-xs text-emerald-900 leading-relaxed" role="status">
            <strong class="block text-sm mb-1">Email Verified!</strong>
            {{ statusMessage }}
          </div>
          <div class="flex items-center justify-between">
            <RouterLink to="/catalog" class="text-xs font-semibold text-slate-600 hover:underline">
              Browse Public Catalog
            </RouterLink>
            <RouterLink to="/login" class="rounded-lg bg-[#991B1B] hover:bg-[#7F1D1D] text-white px-4 py-2 text-xs font-semibold">
              Go to Sign In
            </RouterLink>
          </div>
        </div>

        <div v-else class="space-y-4">
          <div
            v-if="state === 'error'"
            class="rounded-xl bg-rose-50 border border-rose-200 p-4 text-xs font-semibold text-rose-800"
            role="alert"
          >
            {{ statusMessage }}
          </div>

          <form class="space-y-3" @submit.prevent="handleResend">
            <p class="text-xs text-slate-600">
              Need a new verification link? Enter the email address you registered with below.
            </p>
            <input
              v-model="resendEmail"
              type="email"
              required
              placeholder="your.email@example.com"
              aria-label="Email address"
              class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"
            />
            <button
              type="submit"
              :disabled="resending"
              class="w-full rounded-lg bg-[#111C33] hover:bg-slate-800 text-white py-2.5 text-xs font-semibold disabled:opacity-50 cursor-pointer"
            >
              {{ resending ? 'Sending Link...' : 'Resend Verification Email' }}
            </button>
          </form>

          <div class="flex items-center justify-between pt-2 text-xs">
            <RouterLink to="/login" class="font-semibold text-[#991B1B] hover:underline">&larr; Back to Sign In</RouterLink>
            <RouterLink to="/" class="text-slate-500 hover:underline">Public Catalog</RouterLink>
          </div>
        </div>
      </div>
    </div>
  </div>
</template>
