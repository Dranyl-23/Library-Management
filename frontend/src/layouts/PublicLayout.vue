<script setup lang="ts">
import { onMounted, ref } from 'vue';
import { useRoute } from 'vue-router';
import { useAuthStore } from '@/stores/auth.store';
import { useSettingsStore } from '@/stores/settings.store';
import AppIcon from '@/components/ui/AppIcon.vue';

const authStore = useAuthStore();
const settingsStore = useSettingsStore();
const route = useRoute();
const mobileMenuOpen = ref(false);

const navLinks = [
  { label: 'Home', to: '/' },
  { label: 'Browse Catalog', to: '/catalog' },
  { label: 'Policies & Hours', to: '/policies' },
];

function isActive(path: string): boolean {
  if (path === '/') return route.path === '/';
  return route.path.startsWith(path);
}

onMounted(() => {
  settingsStore.loadPublicPolicies();
});
</script>

<template>
  <div class="min-h-screen flex flex-col bg-[#F4F6FA] text-slate-900">
    <a
      href="#public-main"
      class="sr-only focus:not-sr-only focus:fixed focus:top-3 focus:left-3 focus:z-50 focus:rounded-lg focus:bg-[#991B1B] focus:px-4 focus:py-2 focus:text-xs focus:font-semibold focus:text-white focus:shadow-lg"
    >
      Skip to main content
    </a>

    <!-- Deep Academic Navy Public Header -->
    <header class="bg-[#111C33] text-white border-b-2 border-b-[#991B1B] sticky top-0 z-30 shadow-md">
      <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 h-16 flex items-center justify-between gap-4">
        <!-- Brand Logo -->
        <RouterLink to="/" class="flex items-center gap-3 shrink-0">
          <svg class="w-9 h-9 text-white shrink-0" viewBox="0 0 84 72" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
            <path d="M42 18C32 13 18 13 8 17V57C18 53 32 53 42 58C52 53 66 53 76 57V17C66 13 52 13 42 18Z" stroke="white" stroke-width="5" stroke-linejoin="round" />
            <path d="M42 18V58" stroke="white" stroke-width="4.5" stroke-linecap="round" />
            <path d="M4 23V62C16 58 30 58 42 64C54 58 68 58 80 62V23" stroke="white" stroke-width="3.5" stroke-linecap="round" />
            <path d="M55 15V31L59.5 27.5L64 31V15" fill="#DC2626" />
            <path d="M66 5L79 10L66 15L53 10L66 5Z" fill="white" />
            <path d="M76 11.5V18" stroke="#DC2626" stroke-width="2.5" stroke-linecap="round" />
          </svg>
          <div>
            <div class="text-lg font-extrabold tracking-tight leading-none">
              <span class="text-white">Libra</span><span class="text-[#DC2626]">Core</span>
            </div>
            <div class="text-[10px] font-semibold uppercase tracking-[0.18em] text-slate-300 mt-0.5">
              Public Catalog (OPAC)
            </div>
          </div>
        </RouterLink>

        <!-- Desktop Navigation -->
        <nav class="hidden md:flex items-center gap-1" aria-label="Public navigation">
          <RouterLink
            v-for="link in navLinks"
            :key="link.to"
            :to="link.to"
            class="px-3.5 py-2 rounded-lg text-sm font-medium transition-colors"
            :class="isActive(link.to) ? 'bg-white/15 text-white font-semibold' : 'text-slate-300 hover:bg-white/10 hover:text-white'"
          >
            {{ link.label }}
          </RouterLink>
        </nav>

        <!-- Auth / Portal Actions -->
        <div class="hidden md:flex items-center gap-2.5">
          <template v-if="authStore.isAuthenticated">
            <RouterLink
              :to="authStore.portalHomeRoute"
              class="inline-flex items-center gap-2 rounded-xl bg-gradient-to-r from-[#991B1B] to-[#7F1D1D] hover:from-[#7F1D1D] hover:to-[#631515] px-4 py-2 text-xs font-semibold text-white shadow-sm transition-all"
            >
              <span>Go to My Portal</span>
              <span aria-hidden="true">&rarr;</span>
            </RouterLink>
          </template>
          <template v-else>
            <RouterLink
              to="/register"
              class="rounded-xl border border-white/25 hover:bg-white/10 px-3.5 py-2 text-xs font-semibold text-white transition-colors"
            >
              Apply for Membership
            </RouterLink>
            <RouterLink
              to="/login"
              class="rounded-xl bg-gradient-to-r from-[#991B1B] to-[#7F1D1D] hover:from-[#7F1D1D] hover:to-[#631515] px-4 py-2 text-xs font-semibold text-white shadow-sm transition-all"
            >
              Sign In
            </RouterLink>
          </template>
        </div>

        <!-- Mobile Menu Toggle -->
        <button
          type="button"
          class="md:hidden inline-flex items-center gap-1.5 rounded-lg border border-white/20 px-2.5 py-1.5 text-xs font-semibold text-white"
          :aria-expanded="mobileMenuOpen"
          @click="mobileMenuOpen = !mobileMenuOpen"
        >
          <AppIcon name="menu" size-class="w-4 h-4" />
          <span>Menu</span>
        </button>
      </div>

      <!-- Mobile Dropdown -->
      <nav v-if="mobileMenuOpen" class="md:hidden border-t border-white/10 bg-[#0B1325] px-4 py-3 space-y-1.5">
        <RouterLink
          v-for="link in navLinks"
          :key="link.to"
          :to="link.to"
          class="block px-3 py-2 rounded-lg text-sm font-medium"
          :class="isActive(link.to) ? 'bg-[#991B1B] text-white' : 'text-slate-300'"
          @click="mobileMenuOpen = false"
        >
          {{ link.label }}
        </RouterLink>
        <div class="pt-2 border-t border-white/10 flex flex-col gap-2">
          <RouterLink
            v-if="authStore.isAuthenticated"
            :to="authStore.portalHomeRoute"
            class="block text-center rounded-lg bg-[#991B1B] text-white px-3 py-2 text-xs font-semibold"
            @click="mobileMenuOpen = false"
          >
            Go to My Portal
          </RouterLink>
          <template v-else>
            <RouterLink
              to="/register"
              class="block text-center rounded-lg border border-white/25 text-white px-3 py-2 text-xs font-semibold"
              @click="mobileMenuOpen = false"
            >
              Apply for Membership
            </RouterLink>
            <RouterLink
              to="/login"
              class="block text-center rounded-lg bg-[#991B1B] text-white px-3 py-2 text-xs font-semibold"
              @click="mobileMenuOpen = false"
            >
              Sign In
            </RouterLink>
          </template>
        </div>
      </nav>
    </header>

    <!-- Main View -->
    <main id="public-main" tabindex="-1" class="flex-1 focus:outline-none">
      <RouterView />
    </main>

    <!-- Public Footer -->
    <footer class="bg-[#0F172A] text-slate-300 border-t border-slate-800">
      <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8 grid grid-cols-1 md:grid-cols-3 gap-6 text-xs">
        <div>
          <div class="text-base font-extrabold text-white">
            Libra<span class="text-[#DC2626]">Core</span>
          </div>
          <p class="text-slate-400 mt-1.5 leading-relaxed">
            {{ settingsStore.libraryInfo?.tagline || 'Institutional Library Management & Online Public Access Catalog.' }}
          </p>
        </div>
        <div>
          <div class="font-bold text-white uppercase tracking-wider text-[11px] mb-2">Library Hours &amp; Location</div>
          <p class="text-slate-400">{{ settingsStore.libraryInfo?.opening_hours || 'Monday - Friday: 8:00 AM - 7:00 PM' }}</p>
          <p class="text-slate-400 mt-1">{{ settingsStore.libraryInfo?.address || 'Main Academic Library Building' }}</p>
        </div>
        <div>
          <div class="font-bold text-white uppercase tracking-wider text-[11px] mb-2">Quick Links</div>
          <div class="flex flex-wrap gap-x-4 gap-y-1.5">
            <RouterLink to="/catalog" class="hover:text-white">Browse Catalog</RouterLink>
            <RouterLink to="/policies" class="hover:text-white">Borrowing Policies</RouterLink>
            <RouterLink to="/register" class="hover:text-white">Apply for Membership</RouterLink>
            <RouterLink to="/login" class="hover:text-white">Member Sign In</RouterLink>
          </div>
          <p class="text-slate-500 mt-3">&copy; 2026 LibraCore Institutional Library.</p>
        </div>
      </div>
    </footer>
  </div>
</template>
