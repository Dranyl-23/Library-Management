<script setup lang="ts">
import { onMounted, ref } from 'vue';
import { useRoute } from 'vue-router';
import { useAuthStore } from '@/stores/auth.store';
import { useSettingsStore } from '@/stores/settings.store';
import AppIcon from '@/components/ui/AppIcon.vue';
import BrandMark from '@/components/ui/BrandMark.vue';
import WavyText from '@/components/ui/WavyText.vue';

const authStore = useAuthStore();
const settingsStore = useSettingsStore();
const route = useRoute();
const mobileMenuOpen = ref(false);

const navLinks = [
  { label: 'Home', to: '/' },
  { label: 'Catalog', to: '/catalog' },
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
  <div class="min-h-screen flex flex-col bg-white text-ink">
    <a
      href="#public-main"
      class="sr-only focus:not-sr-only focus:fixed focus:top-3 focus:left-3 focus:z-50 focus:rounded-full focus:bg-ink focus:px-4 focus:py-2 focus:text-xs focus:font-semibold focus:text-lime focus:shadow-lg"
    >
      Skip to main content
    </a>

    <!-- Overtake-Style Clean White Top Navbar -->
    <header class="sticky top-0 z-30 bg-white/92 backdrop-blur-md border-b border-black/[0.07]">
      <div class="w-full px-3 sm:px-5 lg:px-6 h-20 flex items-center justify-between gap-4">
        <!-- Brand Mark Left -->
        <RouterLink to="/" class="flex items-center gap-2.5 shrink-0 group">
          <BrandMark size-class="w-9 h-9 shadow-xs transition-transform group-hover:scale-105" />
          <div class="leading-none">
            <span class="font-display text-xl font-bold tracking-tight text-ink">Folio</span><sup class="text-[10px] font-bold text-teal-dark ml-0.5">&reg;</sup>
          </div>
        </RouterLink>

        <!-- Centered Pill Navigation -->
        <nav class="hidden md:flex items-center gap-1" aria-label="Public navigation">
          <RouterLink
            v-for="link in navLinks"
            :key="link.to"
            :to="link.to"
            class="px-4 py-2 rounded-full text-sm font-medium transition-colors"
            :class="
              isActive(link.to)
                ? 'bg-[#f0f0f0] text-ink font-semibold'
                : 'text-ink-muted hover:text-ink hover:bg-surface'
            "
          >
            {{ link.label }}
          </RouterLink>
        </nav>

        <!-- Right Pill CTAs -->
        <div class="hidden md:flex items-center gap-2.5 shrink-0">
          <template v-if="authStore.isAuthenticated">
            <RouterLink
              :to="authStore.portalHomeRoute"
              class="btn-overtake-dark pl-5 pr-2 py-2 text-xs"
            >
              <WavyText text="Go to My Portal" />
              <span class="wavy-arrow w-7 h-7 rounded-full bg-white text-ink inline-flex items-center justify-center text-xs font-bold" aria-hidden="true">&#8599;</span>
            </RouterLink>
          </template>
          <template v-else>
            <RouterLink
              v-if="settingsStore.allowPublicRegistration"
              to="/register"
              class="btn-overtake-outline px-4 py-2.5 text-xs"
            >
              <WavyText text="Apply for Membership" />
            </RouterLink>
            <RouterLink
              to="/login"
              class="btn-overtake-dark pl-5 pr-2 py-2 text-xs"
            >
              <WavyText text="Sign In" />
              <span class="wavy-arrow w-7 h-7 rounded-full bg-white text-ink inline-flex items-center justify-center text-xs font-bold" aria-hidden="true">&#8599;</span>
            </RouterLink>
          </template>
        </div>

        <!-- Mobile Menu Toggle -->
        <button
          type="button"
          class="md:hidden shrink-0 whitespace-nowrap inline-flex items-center gap-1.5 rounded-full border border-black/15 px-3.5 py-2 text-xs font-semibold text-ink cursor-pointer"
          :aria-expanded="mobileMenuOpen"
          aria-controls="public-mobile-nav"
          @click="mobileMenuOpen = !mobileMenuOpen"
        >
          <AppIcon name="menu" size-class="w-4 h-4" />
          <span>Menu</span>
        </button>
      </div>

      <!-- Mobile Dropdown -->
      <Transition
        enter-active-class="transition duration-200 ease-out"
        enter-from-class="opacity-0 -translate-y-2"
        enter-to-class="opacity-100 translate-y-0"
        leave-active-class="transition duration-150 ease-in"
        leave-from-class="opacity-100 translate-y-0"
        leave-to-class="opacity-0 -translate-y-2"
      >
        <nav
          v-if="mobileMenuOpen"
          id="public-mobile-nav"
          aria-label="Mobile Navigation"
          class="md:hidden border-t border-black/8 bg-white px-4 py-4 space-y-1.5 shadow-lg"
          @keydown.esc="mobileMenuOpen = false"
        >
          <RouterLink
            v-for="link in navLinks"
            :key="link.to"
            :to="link.to"
            class="block px-4 py-2.5 rounded-full text-sm font-medium"
            :class="isActive(link.to) ? 'bg-ink text-white' : 'text-ink-muted'"
            @click="mobileMenuOpen = false"
          >
            {{ link.label }}
          </RouterLink>
          <div class="pt-3 border-t border-black/8 flex flex-col gap-2">
            <RouterLink
              v-if="authStore.isAuthenticated"
              :to="authStore.portalHomeRoute"
              class="btn-overtake-dark py-2.5 text-xs text-center"
              @click="mobileMenuOpen = false"
            >
              Go to My Portal
            </RouterLink>
            <template v-else>
              <RouterLink
                v-if="settingsStore.allowPublicRegistration"
                to="/register"
                class="btn-overtake-outline py-2.5 text-xs text-center"
                @click="mobileMenuOpen = false"
              >
                Apply for Membership
              </RouterLink>
              <RouterLink
                to="/login"
                class="btn-overtake-dark py-2.5 text-xs text-center"
                @click="mobileMenuOpen = false"
              >
                Sign In
              </RouterLink>
            </template>
          </div>
        </nav>
      </Transition>
    </header>

    <!-- Main View -->
    <main id="public-main" tabindex="-1" class="flex-1 focus:outline-none">
      <RouterView v-slot="{ Component, route: currentRoute }">
        <Transition name="page-fade" mode="out-in">
          <component :is="Component" :key="currentRoute.path" />
        </Transition>
      </RouterView>
    </main>

    <!-- Overtake-Style Deep Forest-Teal Inset Footer (#122020, 30px radius) -->
    <div class="px-3 sm:px-4 lg:px-5 pb-5 pt-6 bg-white">
      <footer class="w-full rounded-[30px] bg-forest bg-editorial-grid-dark text-white overflow-hidden">
        <!-- Pre-Footer Editorial CTA -->
        <div class="px-6 sm:px-12 pt-14 pb-12 text-center border-b border-white/10">
          <div class="eyebrow-pill-dark mx-auto mb-5">
            <span class="w-1.5 h-1.5 rounded-full bg-lime" />
            <span>Open Public Access Catalog</span>
            <span class="w-1.5 h-1.5 rounded-full bg-lime" />
          </div>
          <h2 class="font-display text-3xl sm:text-5xl font-semibold tracking-tight text-white max-w-2xl mx-auto leading-[1.1]">
            Ready to explore the library collection?
          </h2>
          <div class="mt-8 flex flex-wrap items-center justify-center gap-4">
            <RouterLink
              to="/catalog"
              class="btn-overtake-lime pl-6 pr-2.5 py-2.5 text-sm -rotate-2 hover:rotate-0"
            >
              <WavyText text="Browse Full Catalog" />
              <span class="wavy-arrow w-8 h-8 rounded-full bg-ink text-lime inline-flex items-center justify-center text-xs font-bold" aria-hidden="true">&#8599;</span>
            </RouterLink>
            <RouterLink
              v-if="!authStore.isAuthenticated && settingsStore.allowPublicRegistration"
              to="/register"
              class="rounded-full border border-white/20 hover:bg-white/10 px-6 py-3 text-sm font-semibold text-white whitespace-nowrap shrink-0 transition-colors"
            >
              <WavyText text="Apply for Membership" />
            </RouterLink>
          </div>
        </div>

        <!-- 4-Column Navigation & Desk Info -->
        <div class="px-6 sm:px-12 py-12 grid grid-cols-1 md:grid-cols-12 gap-8 text-xs">
          <div class="md:col-span-5 space-y-3">
            <div class="text-sm font-semibold text-white">
              {{ settingsStore.libraryInfo?.library_name || 'Folio Library' }}
            </div>
            <p class="text-[#b7bcbc] leading-relaxed max-w-sm">
              {{ settingsStore.libraryInfo?.tagline || 'Discover academic, technical, and reference titles across our physical collection with real-time shelf tracking.' }}
            </p>
            <div class="pt-2 flex flex-wrap gap-2">
              <span class="inline-flex items-center rounded-full bg-white/8 border border-white/10 px-3 py-1 text-[11px] font-medium text-lime">
                OPAC v1 Live
              </span>
              <span class="inline-flex items-center rounded-full bg-white/8 border border-white/10 px-3 py-1 text-[11px] font-medium text-lilac">
                WCAG 2.2 AA
              </span>
            </div>
          </div>

          <div class="md:col-span-2 space-y-2.5">
            <div class="text-[11px] font-semibold uppercase tracking-wider text-[#b7bcbc]">Explore</div>
            <ul class="space-y-2">
              <li>
                <RouterLink to="/" :class="isActive('/') ? 'text-lime font-semibold' : 'text-white/80 hover:text-lime'">
                  Home
                </RouterLink>
              </li>
              <li>
                <RouterLink to="/catalog" :class="isActive('/catalog') ? 'text-lime font-semibold' : 'text-white/80 hover:text-lime'">
                  Public Catalog
                </RouterLink>
              </li>
              <li>
                <RouterLink to="/policies" :class="isActive('/policies') ? 'text-lime font-semibold' : 'text-white/80 hover:text-lime'">
                  Policies &amp; Hours
                </RouterLink>
              </li>
            </ul>
          </div>

          <div class="md:col-span-2 space-y-2.5">
            <div class="text-[11px] font-semibold uppercase tracking-wider text-[#b7bcbc]">Portals</div>
            <ul class="space-y-2">
              <li v-if="authStore.isAuthenticated">
                <RouterLink :to="authStore.portalHomeRoute" class="text-white/80 hover:text-lime">Go to My Portal</RouterLink>
              </li>
              <template v-else>
                <li>
                  <RouterLink to="/login" class="text-white/80 hover:text-lime">Sign In</RouterLink>
                </li>
                <li v-if="settingsStore.allowPublicRegistration">
                  <RouterLink to="/register" class="text-white/80 hover:text-lime">Apply Online</RouterLink>
                </li>
                <li>
                  <RouterLink to="/forgot-password" class="text-white/80 hover:text-lime">Reset Password</RouterLink>
                </li>
              </template>
            </ul>
          </div>

          <div class="md:col-span-3 space-y-2">
            <div class="text-[11px] font-semibold uppercase tracking-wider text-[#b7bcbc]">Circulation Desk</div>
            <p class="text-white/85 leading-relaxed">{{ settingsStore.libraryInfo?.opening_hours || 'Mon–Fri: 8:00 AM – 7:00 PM' }}</p>
            <p class="text-[#b7bcbc]">{{ settingsStore.libraryInfo?.address || 'Main Academic Library Building' }}</p>
            <p v-if="settingsStore.libraryInfo?.contact_phone" class="text-[#b7bcbc]">{{ settingsStore.libraryInfo.contact_phone }}</p>
            <p class="text-lime font-medium pt-1 break-all">{{ settingsStore.libraryInfo?.contact_email || 'circulation@library.local' }}</p>
          </div>
        </div>

        <!-- Oversized Editorial Footer Wordmark -->
        <div class="px-6 sm:px-12 pb-8 pt-2 border-t border-white/10">
          <div class="font-display font-bold tracking-[-0.04em] text-white/95 text-[clamp(2.75rem,9vw,7.5rem)] leading-none select-none">
            Folio<span class="text-lime">&reg;</span>
          </div>
          <div class="mt-4 flex flex-col sm:flex-row sm:items-center justify-between gap-2 text-[11px] text-[#b7bcbc]">
            <span>&copy; 2026 Folio. All rights reserved.</span>
            <span>Manage. Borrow. Learn.</span>
          </div>
        </div>
      </footer>
    </div>
  </div>
</template>
