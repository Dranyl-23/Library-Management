<script setup lang="ts">
import { onBeforeUnmount, onErrorCaptured, onMounted, ref } from 'vue';
import { isRouteNavigating } from '@/router';
import ToastContainer from '@/components/ui/ToastContainer.vue';

const isOffline = ref(typeof navigator !== 'undefined' ? !navigator.onLine : false);
const fatalError = ref<string | null>(null);

function handleOffline() {
  isOffline.value = true;
}

function handleOnline() {
  isOffline.value = false;
}

onErrorCaptured((err) => {
  console.error('[Folio ErrorBoundary]', err);
  fatalError.value = err instanceof Error ? err.message : 'An unexpected rendering error occurred.';
  return false;
});

function reloadApp() {
  window.location.reload();
}

function resetError() {
  fatalError.value = null;
}

onMounted(() => {
  window.addEventListener('offline', handleOffline);
  window.addEventListener('online', handleOnline);
});

onBeforeUnmount(() => {
  window.removeEventListener('offline', handleOffline);
  window.removeEventListener('online', handleOnline);
});
</script>

<template>
  <div class="min-h-screen flex flex-col bg-white text-ink">
    <!-- Top Route Navigation Progress Bar -->
    <Transition
      enter-active-class="transition-opacity duration-150"
      enter-from-class="opacity-0"
      enter-to-class="opacity-100"
      leave-active-class="transition-opacity duration-200"
      leave-from-class="opacity-100"
      leave-to-class="opacity-0"
    >
      <div
        v-if="isRouteNavigating"
        role="progressbar"
        aria-label="Loading page"
        class="fixed top-0 inset-x-0 z-100 h-0.5 bg-forest/15 overflow-hidden pointer-events-none"
      >
        <div class="h-full w-1/3 bg-linear-to-r from-forest via-teal to-lime route-progress-bar" />
      </div>
    </Transition>

    <!-- Network Offline Banner -->
    <Transition
      enter-active-class="transition duration-200 ease-out"
      enter-from-class="-translate-y-full opacity-0"
      enter-to-class="translate-y-0 opacity-100"
      leave-active-class="transition duration-150 ease-in"
      leave-from-class="translate-y-0 opacity-100"
      leave-to-class="-translate-y-full opacity-0"
    >
      <div
        v-if="isOffline"
        role="status"
        aria-live="assertive"
        class="sticky top-0 z-90 bg-amber-50 border-b border-amber-200 px-4 py-2 text-center text-xs font-semibold text-amber-900"
      >
        You are currently offline. Live catalog updates and circulation actions will resume automatically once your connection returns.
      </div>
    </Transition>

    <!-- Global Error Boundary Fallback -->
    <div
      v-if="fatalError"
      role="alert"
      class="flex-1 flex items-center justify-center p-6 bg-surface"
    >
      <div class="w-full max-w-md rounded-3xl bg-white border border-black/10 p-6 sm:p-8 text-center shadow-sm space-y-4">
        <div class="w-12 h-12 rounded-2xl bg-rose-50 text-rose-700 border border-rose-200 mx-auto flex items-center justify-center">
          <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
            <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m9-.75a9 9 0 1 1-18 0 9 9 0 0 1 18 0Zm-9 3.75h.008v.008H12v-.008Z" />
          </svg>
        </div>
        <h1 class="font-display text-xl font-semibold text-ink">Something went wrong</h1>
        <p class="text-xs text-ink-muted leading-relaxed">
          {{ fatalError }}
        </p>
        <div class="flex flex-wrap items-center justify-center gap-2.5 pt-2">
          <button type="button" class="btn-overtake-outline px-4 py-2 text-xs" @click="resetError">
            Try Again
          </button>
          <button type="button" class="btn-overtake-dark px-5 py-2 text-xs" @click="reloadApp">
            Reload Application
          </button>
        </div>
      </div>
    </div>

    <RouterView v-else />
    <ToastContainer />
  </div>
</template>
