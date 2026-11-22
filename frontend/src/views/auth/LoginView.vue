<script setup lang="ts">
import { computed, reactive, ref } from 'vue';
import { useRoute, useRouter } from 'vue-router';
import { useAuthStore } from '@/stores/auth.store';
import { useToastStore } from '@/stores/toast.store';
import libraryBg from '@/assets/Modern Library with Sunlit Reading Space.png';

const authStore = useAuthStore();
const toastStore = useToastStore();
const router = useRouter();
const route = useRoute();

const isDev = import.meta.env.DEV;
const sessionExpired = computed(() => route.query.expired === '1');
const passwordResetDone = computed(() => route.query.reset === '1');

const form = reactive({
  email: '',
  password: '',
});
const showPassword = ref(false);
const errorMessage = ref('');
const fieldErrors = ref<Record<string, string[]>>({});

function fillDemo(email: string) {
  form.email = email;
  form.password = 'password';
  errorMessage.value = '';
}

async function handleSubmit() {
  errorMessage.value = '';
  fieldErrors.value = {};

  try {
    await authStore.login({
      email: form.email,
      password: form.password,
      device_name: 'libracore-vue-spa',
    });
    toastStore.success(`Welcome back to LibraCore, ${authStore.user?.name || 'User'}!`);
    const redirect = typeof route.query.redirect === 'string' ? route.query.redirect : '';
    const safeRedirect = redirect.startsWith('/') && !redirect.startsWith('//') ? redirect : authStore.portalHomeRoute;
    router.push(safeRedirect);
  } catch (err: any) {
    errorMessage.value = err.message || 'Invalid login credentials.';
    fieldErrors.value = err.validationErrors || {};
  }
}
</script>

<template>
  <div class="relative min-h-screen flex flex-col justify-between overflow-hidden bg-[#0B1325] select-none">
    <!-- Architectural Library Bookshelf & Sunlight Window Background -->
    <div class="absolute inset-0 z-0">
      <img
        :src="libraryBg"
        alt="Modern Library with Sunlit Reading Space"
        class="w-full h-full object-cover object-center"
      />
      <!-- Deep Academic Navy Left-to-Right Gradient Overlay for Text Readability -->
      <div
        class="absolute inset-0 bg-gradient-to-r from-[#0B1325]/90 via-[#0F172A]/65 to-[#0F172A]/20"
      />
    </div>

    <!-- Top-Left Crimson Diagonal Corner Ribbon -->
    <div
      class="pointer-events-none absolute -top-20 -left-20 w-44 h-44 bg-gradient-to-br from-[#B91C1C] to-[#7F1D1D] rotate-45 shadow-lg z-10"
    />

    <!-- Bottom-Right Crimson Diagonal Corner Ribbon -->
    <div
      class="pointer-events-none absolute bottom-6 -right-20 w-48 h-48 bg-gradient-to-tl from-[#B91C1C] to-[#7F1D1D] rotate-45 shadow-lg z-10"
    />

    <!-- Main Split Content Container -->
    <div class="relative z-20 flex-1 flex items-center justify-center px-6 sm:px-12 lg:px-20 py-10">
      <div class="w-full max-w-6xl grid grid-cols-1 lg:grid-cols-12 gap-10 lg:gap-12 items-center">
        <!-- Left Column: LibraCore Brand Hero -->
        <div class="lg:col-span-7 text-white space-y-6">
          <!-- Brand Logo Row -->
          <div class="flex items-center gap-5">
            <!-- Open Book with Bookmark & Mortarboard Cap SVG Icon -->
            <div class="relative shrink-0">
              <svg
                class="w-20 h-20 text-white drop-shadow-md"
                viewBox="0 0 84 72"
                fill="none"
                xmlns="http://www.w3.org/2000/svg"
              >
                <!-- Open Book Pages -->
                <path
                  d="M42 18C32 13 18 13 8 17V57C18 53 32 53 42 58C52 53 66 53 76 57V17C66 13 52 13 42 18Z"
                  stroke="white"
                  stroke-width="4.5"
                  stroke-linejoin="round"
                />
                <path
                  d="M42 18V58"
                  stroke="white"
                  stroke-width="4"
                  stroke-linecap="round"
                />
                <!-- Outer Book Cover Frame -->
                <path
                  d="M4 23V62C16 58 30 58 42 64C54 58 68 58 80 62V23"
                  stroke="white"
                  stroke-width="3.5"
                  stroke-linecap="round"
                />
                <!-- Crimson Bookmark Ribbon on Right Page -->
                <path
                  d="M55 15V31L59.5 27.5L64 31V15"
                  fill="#DC2626"
                />
                <!-- Academic Mortarboard Cap Accent on Top-Right Corner -->
                <path
                  d="M66 5L79 10L66 15L53 10L66 5Z"
                  fill="white"
                />
                <path
                  d="M76 11.5V18"
                  stroke="#DC2626"
                  stroke-width="2.5"
                  stroke-linecap="round"
                />
              </svg>
            </div>

            <div class="border-l border-white/20 pl-5">
              <div class="text-4xl sm:text-5xl font-extrabold tracking-tight leading-none">
                <span class="text-white">Libra</span><span class="text-[#DC2626]">Core</span>
              </div>
              <div class="text-xs sm:text-sm font-medium tracking-[0.26em] text-slate-200 uppercase mt-2">
                LIBRARY MANAGEMENT SYSTEM
              </div>
            </div>
          </div>

          <!-- Crimson Short Accent Line -->
          <div class="w-24 h-0.5 bg-gradient-to-r from-[#DC2626] via-[#DC2626] to-transparent" />

          <!-- Headline -->
          <h1 class="text-3xl sm:text-5xl font-extrabold tracking-tight leading-tight">
            <span class="text-white">Manage. Borrow. </span>
            <span class="text-[#DC2626]">Learn.</span>
          </h1>

          <!-- Subtitle Paragraph -->
          <p class="text-base sm:text-lg text-slate-200/90 max-w-xl leading-relaxed font-normal">
            A modern and efficient library management system for a smarter learning community.
          </p>

          <!-- Three Feature Pillars with Vertical Dividers -->
          <div class="pt-4 grid grid-cols-3 max-w-lg items-center text-center">
            <!-- Pillar 1: Smart Catalog -->
            <div class="flex flex-col items-center gap-2 px-3">
              <svg class="w-7 h-7 text-slate-200" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.7">
                <path stroke-linecap="round" stroke-linejoin="round" d="M12 6.042A8.967 8.967 0 0 0 6 3.75c-1.052 0-2.062.18-3 .512v14.25A8.987 8.987 0 0 1 6 18c2.305 0 4.408.867 6 2.292m0-14.25a8.966 8.966 0 0 1 6-2.292c1.052 0 2.062.18 3 .512v14.25A8.987 8.987 0 0 0 18 18a8.967 8.967 0 0 0-6 2.292m0-14.25v14.25" />
              </svg>
              <div class="text-xs sm:text-sm font-medium text-slate-100 leading-snug">
                Smart<br />Catalog
              </div>
            </div>

            <!-- Pillar 2: Member Management -->
            <div class="flex flex-col items-center gap-2 px-3 border-x border-white/25">
              <svg class="w-7 h-7 text-slate-200" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.7">
                <path stroke-linecap="round" stroke-linejoin="round" d="M18 18.72a9.094 9.094 0 0 0 3.741-.479 3 3 0 0 0-4.682-2.72m.94 3.198.001.031c0 .225-.012.447-.037.666A11.944 11.944 0 0 1 12 21c-2.17 0-4.207-.576-5.963-1.584A6.062 6.062 0 0 1 6 18.719m12 0a5.971 5.971 0 0 0-.941-3.197m0 0A5.995 5.995 0 0 0 12 12.75a5.995 5.995 0 0 0-5.058 2.772m0 0a3 3 0 0 0-4.681 2.72 8.986 8.986 0 0 0 3.74.477m.94-3.197a5.971 5.971 0 0 0-.94 3.197M15 6.75a3 3 0 1 1-6 0 3 3 0 0 1 6 0Zm6 3a2.25 2.25 0 1 1-4.5 0 2.25 2.25 0 0 1 4.5 0Zm-13.5 0a2.25 2.25 0 1 1-4.5 0 2.25 2.25 0 0 1 4.5 0Z" />
              </svg>
              <div class="text-xs sm:text-sm font-medium text-slate-100 leading-snug">
                Member<br />Management
              </div>
            </div>

            <!-- Pillar 3: Reports & Analytics -->
            <div class="flex flex-col items-center gap-2 px-3">
              <svg class="w-7 h-7 text-slate-200" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.7">
                <path stroke-linecap="round" stroke-linejoin="round" d="M3 13.125C3 12.504 3.504 12 4.125 12h2.25c.621 0 1.125.504 1.125 1.125v6.75C7.5 20.496 6.996 21 6.375 21h-2.25A1.125 1.125 0 0 1 3 19.875v-6.75ZM9.75 8.625c0-.621.504-1.125 1.125-1.125h2.25c.621 0 1.125.504 1.125 1.125v11.25c0 .621-.504 1.125-1.125 1.125h-2.25a1.125 1.125 0 0 1-1.125-1.125V8.625ZM16.5 4.125c0-.621.504-1.125 1.125-1.125h2.25C20.496 3 21 3.504 21 4.125v15.75c0 .621-.504 1.125-1.125 1.125h-2.25a1.125 1.125 0 0 1-1.125-1.125V4.125Z" />
              </svg>
              <div class="text-xs sm:text-sm font-medium text-slate-100 leading-snug">
                Reports &amp;<br />Analytics
              </div>
            </div>
          </div>
        </div>

        <!-- Right Column: Frosted Sign-In Card -->
        <div class="lg:col-span-5 flex justify-center lg:justify-end">
          <div
            class="w-full max-w-md rounded-2xl bg-[#F4F6FA]/95 backdrop-blur-md shadow-[0_25px_60px_-15px_rgba(11,19,37,0.65)] border border-white/80 p-8 sm:p-9"
          >
            <!-- Card Header -->
            <div class="text-center mb-6">
              <h2 class="text-2xl sm:text-3xl font-extrabold text-[#0F172A] tracking-tight">
                Welcome Back!
              </h2>
              <p class="text-sm text-slate-600 mt-1.5">
                Sign in to continue to LibraCore
              </p>
              <div class="w-14 h-0.5 bg-gradient-to-r from-[#C81E1E] to-rose-300 mx-auto mt-3 rounded-full" />
            </div>

            <!-- Password Reset Success Notice -->
            <div
              v-if="passwordResetDone && !errorMessage"
              class="mb-4 rounded-xl bg-emerald-50 border border-emerald-200 px-4 py-3 text-xs font-semibold text-emerald-800"
              role="status"
            >
              Your password has been reset. Please sign in with your new credentials.
            </div>

            <!-- Session Expired Notice -->
            <div
              v-if="sessionExpired && !errorMessage"
              class="mb-4 rounded-xl bg-amber-50 border border-amber-200 px-4 py-3 text-xs font-semibold text-amber-800"
              role="status"
            >
              Your session has expired. Please sign in again to continue.
            </div>

            <!-- Error Alert -->
            <div
              v-if="errorMessage"
              class="mb-4 rounded-xl bg-rose-50 border border-rose-200 px-4 py-3 text-xs font-semibold text-rose-700"
              role="alert"
            >
              {{ errorMessage }}
            </div>

            <!-- Login Form -->
            <form class="space-y-4" @submit.prevent="handleSubmit">
              <!-- Email Input with Envelope Icon -->
              <div>
                <div class="relative">
                  <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-4 text-slate-500">
                    <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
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
                    placeholder="Email Address"
                    class="w-full rounded-xl border border-slate-200 bg-white pl-12 pr-4 py-3 text-sm text-slate-800 placeholder:text-slate-400 shadow-2xs focus:border-[#991B1B] focus:ring-2 focus:ring-[#991B1B]/15 focus:outline-none"
                  />
                </div>
                <p v-if="fieldErrors.email" class="text-xs text-rose-600 mt-1">
                  {{ fieldErrors.email[0] }}
                </p>
              </div>

              <!-- Password Input with Lock Icon & Eye Toggle -->
              <div>
                <div class="relative">
                  <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-4 text-[#1E293B]">
                    <svg class="w-5 h-5" viewBox="0 0 24 24" fill="currentColor">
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
                    placeholder="Password"
                    class="w-full rounded-xl border border-slate-200 bg-white pl-12 pr-11 py-3 text-sm text-slate-800 placeholder:text-slate-400 shadow-2xs focus:border-[#991B1B] focus:ring-2 focus:ring-[#991B1B]/15 focus:outline-none"
                  />
                  <button
                    type="button"
                    :aria-label="showPassword ? 'Hide password' : 'Show password'"
                    class="absolute inset-y-0 right-0 flex items-center pr-3.5 text-[#1E293B] hover:text-[#991B1B] focus:outline-none"
                    @click="showPassword = !showPassword"
                  >
                    <!-- Eye Icon when password is visible -->
                    <svg
                      v-if="showPassword"
                      xmlns="http://www.w3.org/2000/svg"
                      fill="none"
                      viewBox="0 0 24 24"
                      stroke-width="1.9"
                      stroke="currentColor"
                      class="w-5 h-5"
                    >
                      <path stroke-linecap="round" stroke-linejoin="round" d="M2.036 12.322a1.012 1.012 0 0 1 0-.639C3.423 7.51 7.36 4.5 12 4.5c4.638 0 8.573 3.007 9.963 7.178.07.207.07.431 0 .639C20.577 16.49 16.64 19.5 12 19.5c-4.638 0-8.573-3.007-9.963-7.178Z" />
                      <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 1 1-6 0 3 3 0 0 1 6 0Z" />
                    </svg>
                    <!-- Eye-Slash Icon when password is hidden (matches reference image) -->
                    <svg
                      v-else
                      xmlns="http://www.w3.org/2000/svg"
                      fill="none"
                      viewBox="0 0 24 24"
                      stroke-width="1.9"
                      stroke="currentColor"
                      class="w-5 h-5"
                    >
                      <path stroke-linecap="round" stroke-linejoin="round" d="M3.98 8.223A10.477 10.477 0 0 0 1.934 12C3.226 16.338 7.244 19.5 12 19.5c.993 0 1.953-.138 2.863-.395M6.228 6.228A10.451 10.451 0 0 1 12 4.5c4.756 0 8.773 3.162 10.065 7.498a10.522 10.522 0 0 1-4.293 5.774M6.228 6.228 3 3m3.228 3.228 3.65 3.65m7.894 7.894L21 21m-3.228-3.228-3.65-3.65m0 0a3 3 0 1 0-4.243-4.243m4.242 4.242L9.88 9.88" />
                    </svg>
                  </button>
                </div>
                <p v-if="fieldErrors.password" class="text-xs text-rose-600 mt-1">
                  {{ fieldErrors.password[0] }}
                </p>
              </div>

              <!-- Forgot Password Row -->
              <div class="flex items-center justify-end pt-0.5">
                <RouterLink
                  to="/forgot-password"
                  class="text-xs font-semibold text-[#991B1B] hover:text-[#7F1D1D] hover:underline"
                >
                  Forgot password?
                </RouterLink>
              </div>

              <!-- Crimson Burgundy Sign In CTA Button -->
              <button
                type="submit"
                :disabled="authStore.loading"
                class="w-full rounded-xl bg-gradient-to-r from-[#991B1B] to-[#7F1D1D] hover:from-[#7F1D1D] hover:to-[#631515] text-white font-semibold py-3 text-sm shadow-md transition-all flex items-center justify-center gap-2 disabled:opacity-50 cursor-pointer"
              >
                <span>{{ authStore.loading ? 'Signing in...' : 'Sign In' }}</span>
                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2">
                  <path stroke-linecap="round" stroke-linejoin="round" d="M13.5 4.5 21 12m0 0-7.5 7.5M21 12H3" />
                </svg>
              </button>
            </form>

            <!-- "or" Divider & Quick Access Role Buttons (Development Only) -->
            <div v-if="isDev" class="mt-6">
              <div class="relative flex items-center justify-center">
                <div class="border-t border-slate-200 w-full" />
                <span class="bg-[#F4F6FA] px-3 text-xs text-slate-400">or</span>
                <div class="border-t border-slate-200 w-full" />
              </div>

              <div class="text-center text-xs font-bold text-slate-700 mt-3 mb-3">
                Quick Access
              </div>

              <div class="grid grid-cols-3 gap-2.5">
                <!-- Admin Quick Access -->
                <button
                  type="button"
                  class="flex items-center justify-center gap-1.5 rounded-xl border border-slate-200/90 bg-white/80 hover:bg-white hover:border-[#991B1B]/50 px-3 py-2.5 text-xs font-semibold text-[#0F172A] shadow-2xs transition-all cursor-pointer"
                  @click="fillDemo('admin@library.local')"
                >
                  <svg class="w-4 h-4 text-[#0F172A] shrink-0" viewBox="0 0 24 24" fill="currentColor">
                    <path fill-rule="evenodd" d="M12.516 2.17a.75.75 0 0 0-1.032 0 11.209 11.209 0 0 1-7.877 3.08.75.75 0 0 0-.722.515A12.74 12.74 0 0 0 2.25 9.75c0 5.942 4.064 10.933 9.563 12.348a.749.749 0 0 0 .374 0c5.499-1.415 9.563-6.406 9.563-12.348 0-1.39-.223-2.73-.635-3.985a.75.75 0 0 0-.722-.516l-.143.001c-2.996 0-5.717-1.17-7.734-3.08Zm3.094 8.016a.75.75 0 1 0-1.22-.872l-3.236 4.53L9.53 12.22a.75.75 0 0 0-1.06 1.06l2.25 2.25a.75.75 0 0 0 1.14-.094l3.75-5.25Z" clip-rule="evenodd" />
                  </svg>
                  <span>Admin</span>
                </button>

                <!-- Librarian Quick Access -->
                <button
                  type="button"
                  class="flex items-center justify-center gap-1.5 rounded-xl border border-slate-200/90 bg-white/80 hover:bg-white hover:border-[#991B1B]/50 px-3 py-2.5 text-xs font-semibold text-[#0F172A] shadow-2xs transition-all cursor-pointer"
                  @click="fillDemo('librarian@library.local')"
                >
                  <svg class="w-4 h-4 text-[#0F172A] shrink-0" viewBox="0 0 24 24" fill="currentColor">
                    <path d="M4.5 6.375a4.125 4.125 0 1 1 8.25 0 4.125 4.125 0 0 1-8.25 0ZM14.25 8.625a3.375 3.375 0 1 1 6.75 0 3.375 3.375 0 0 1-6.75 0ZM1.5 19.125a7.125 7.125 0 0 1 14.25 0v.003l-.001.119a.75.75 0 0 1-.363.63 13.067 13.067 0 0 1-6.761 1.873c-2.472 0-4.786-.684-6.76-1.873a.75.75 0 0 1-.364-.63l-.001-.122ZM17.25 19.128l-.001.144a2.25 2.25 0 0 1-.233.96 10.088 10.088 0 0 0 5.06-1.01.75.75 0 0 0 .42-.643 4.875 4.875 0 0 0-6.957-4.611 8.586 8.586 0 0 1 1.71 5.157v.003Z" />
                  </svg>
                  <span>Librarian</span>
                </button>

                <!-- Member Quick Access -->
                <button
                  type="button"
                  class="flex items-center justify-center gap-1.5 rounded-xl border border-slate-200/90 bg-white/80 hover:bg-white hover:border-[#991B1B]/50 px-3 py-2.5 text-xs font-semibold text-[#0F172A] shadow-2xs transition-all cursor-pointer"
                  @click="fillDemo('member@library.local')"
                >
                  <svg class="w-4 h-4 text-[#0F172A] shrink-0" viewBox="0 0 24 24" fill="currentColor">
                    <path fill-rule="evenodd" d="M7.5 6a4.5 4.5 0 1 1 9 0 4.5 4.5 0 0 1-9 0ZM3.751 20.105a8.25 8.25 0 0 1 16.498 0 .75.75 0 0 1-.437.695A18.683 18.683 0 0 1 12 22.5c-2.786 0-5.433-.608-7.812-1.7a.75.75 0 0 1-.437-.695Z" clip-rule="evenodd" />
                  </svg>
                  <span>Member</span>
                </button>
              </div>
            </div>
          </div>
        </div>
      </div>
    </div>

    <!-- Bottom Deep Navy Footer Bar -->
    <footer
      class="relative z-20 bg-[#0F172A]/90 border-t border-white/10 px-6 sm:px-12 py-3.5 flex flex-col sm:flex-row items-center justify-between gap-2 text-xs text-slate-300"
    >
      <div>© 2026 LibraCore. All rights reserved.</div>
      <div class="flex items-center gap-3">
        <a href="#about" class="hover:text-white transition-colors" @click.prevent>About</a>
        <span class="text-slate-600">|</span>
        <a href="#help" class="hover:text-white transition-colors" @click.prevent>Help</a>
        <span class="text-slate-600">|</span>
        <a href="#contact" class="hover:text-white transition-colors" @click.prevent>Contact</a>
      </div>
    </footer>
  </div>
</template>
