<script setup lang="ts">
import { useAuthStore } from '@/stores/auth.store';

const authStore = useAuthStore();
</script>

<template>
  <div class="min-h-screen flex items-center justify-center bg-[#F4F6FA] px-4">
    <div class="max-w-md w-full bg-white rounded-2xl border border-slate-200 shadow-sm p-8 text-center space-y-4">
      <div class="text-5xl font-extrabold text-[#991B1B]">404</div>
      <h1 class="text-xl font-bold text-slate-900">Page Not Found</h1>
      <p class="text-sm text-slate-600">
        The page you requested does not exist or may have been moved.
      </p>
      <div class="pt-2">
        <RouterLink
          :to="authStore.isAuthenticated ? authStore.portalHomeRoute : '/login'"
          class="inline-flex items-center justify-center rounded-xl bg-gradient-to-r from-[#991B1B] to-[#7F1D1D] hover:from-[#7F1D1D] hover:to-[#631515] text-white px-5 py-2.5 text-xs font-semibold shadow-xs"
        >
          {{ authStore.isAuthenticated ? 'Return to My Portal' : 'Go to Sign In' }}
        </RouterLink>
      </div>
    </div>
  </div>
</template>
