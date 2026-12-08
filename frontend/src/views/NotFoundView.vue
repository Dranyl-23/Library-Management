<script setup lang="ts">
import { useAuthStore } from '@/stores/auth.store';
import WavyText from '@/components/ui/WavyText.vue';

const authStore = useAuthStore();
</script>

<template>
  <div class="min-h-screen flex items-center justify-center bg-white px-4 py-12">
    <div class="max-w-lg w-full rounded-[30px] bg-forest bg-editorial-grid-dark text-white p-6 sm:p-10 text-center space-y-5 shadow-lg">
      <div class="eyebrow-pill-dark mx-auto">
        <span class="w-1.5 h-1.5 rounded-full bg-lime" />
        <span>Error 404</span>
      </div>
      <div class="font-display text-6xl sm:text-7xl font-bold tracking-tight text-lime leading-none">
        404
      </div>
      <h1 class="font-display text-2xl font-semibold text-white">Page Not Found</h1>
      <p class="text-sm text-[#b7bcbc] max-w-sm mx-auto leading-relaxed">
        The page you requested does not exist or may have been moved.
      </p>
      <div class="pt-3 flex flex-wrap items-center justify-center gap-3">
        <RouterLink
          to="/"
          class="rounded-full border border-white/20 hover:bg-white/10 text-white px-5 py-2.5 text-xs font-semibold whitespace-nowrap shrink-0 transition-colors"
        >
          <WavyText text="Public Catalog" />
        </RouterLink>
        <RouterLink
          :to="authStore.isAuthenticated ? authStore.portalHomeRoute : '/login'"
          class="btn-overtake-lime px-6 py-2.5 text-xs"
        >
          <WavyText :text="authStore.isAuthenticated ? 'Return to My Portal' : 'Go to Sign In'" />
        </RouterLink>
      </div>
    </div>
  </div>
</template>
