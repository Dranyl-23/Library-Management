<script setup lang="ts">
import { computed, ref } from 'vue';
import { useRoute, useRouter } from 'vue-router';
import { useAuthStore } from '@/stores/auth.store';
import { useToastStore } from '@/stores/toast.store';
import StatusBadge from '@/components/ui/StatusBadge.vue';
import AppIcon, { type IconName } from '@/components/ui/AppIcon.vue';
import NotificationBell from '@/components/ui/NotificationBell.vue';
import ConfirmDialog from '@/components/ui/ConfirmDialog.vue';
import WavyText from '@/components/ui/WavyText.vue';

const authStore = useAuthStore();
const toastStore = useToastStore();
const router = useRouter();
const route = useRoute();
const mobileMenuOpen = ref(false);
const logoutModalOpen = ref(false);
const loggingOut = ref(false);

interface NavItem {
  label: string;
  to: string;
  icon: IconName;
}

const navigationItems = computed<NavItem[]>(() => {
  if (authStore.isAdmin) {
    return [
      { label: 'Dashboard', to: '/admin/dashboard', icon: 'dashboard' },
      { label: 'User Management', to: '/admin/users', icon: 'users' },
      { label: 'Roles & Permissions', to: '/admin/roles', icon: 'shield' },
      { label: 'Book Management', to: '/admin/books', icon: 'book' },
      { label: 'Inventory (Copies)', to: '/admin/inventory', icon: 'inventory' },
      { label: 'Member Management', to: '/admin/members', icon: 'members' },
      { label: 'Borrowing & Returning', to: '/admin/circulation', icon: 'circulation' },
      { label: 'Reservations', to: '/admin/reservations', icon: 'reservations' },
      { label: 'Fines & Payments', to: '/admin/fines', icon: 'fines' },
      { label: 'Purchase Requests', to: '/admin/acquisitions', icon: 'acquisitions' },
      { label: 'Reports & Analytics', to: '/admin/reports', icon: 'reports' },
      { label: 'Audit Logs', to: '/admin/audit-logs', icon: 'audit' },
      { label: 'System Settings', to: '/admin/settings', icon: 'settings' },
      { label: 'Notifications', to: '/admin/notifications', icon: 'bell' },
      { label: 'Account & Security', to: '/admin/account', icon: 'key' },
    ];
  }

  if (authStore.isLibrarian) {
    return [
      { label: 'Dashboard', to: '/librarian/dashboard', icon: 'dashboard' },
      { label: 'Book Catalog', to: '/librarian/catalog', icon: 'book' },
      { label: 'Member Registration', to: '/librarian/members', icon: 'members' },
      { label: 'Borrowing & Returning', to: '/librarian/circulation', icon: 'circulation' },
      { label: 'Reservations Queue', to: '/librarian/reservations', icon: 'reservations' },
      { label: 'Fines & Payments', to: '/librarian/fines', icon: 'fines' },
      { label: 'Inventory Lookup', to: '/librarian/inventory', icon: 'inventory' },
      { label: 'Purchase Requests', to: '/librarian/acquisitions', icon: 'acquisitions' },
      { label: 'Operational Reports', to: '/librarian/reports', icon: 'reports' },
      { label: 'Notifications', to: '/librarian/notifications', icon: 'bell' },
      { label: 'Account & Security', to: '/librarian/account', icon: 'key' },
    ];
  }

  return [
    { label: 'Dashboard', to: '/member/dashboard', icon: 'dashboard' },
    { label: 'Browse & Search Books', to: '/member/books', icon: 'book' },
    { label: 'My Borrowings & History', to: '/member/borrowings', icon: 'circulation' },
    { label: 'My Reservations', to: '/member/reservations', icon: 'reservations' },
    { label: 'My Fines', to: '/member/fines', icon: 'fines' },
    { label: 'Purchase Requests', to: '/member/requests', icon: 'acquisitions' },
    { label: 'Notifications', to: '/member/notifications', icon: 'bell' },
    { label: 'Profile Management', to: '/member/profile', icon: 'profile' },
  ];
});

const portalLabel = computed(() => {
  if (authStore.isAdmin) return 'Administrator Portal';
  if (authStore.isLibrarian) return 'Librarian Portal';
  return 'Member Portal';
});

function requestLogout() {
  logoutModalOpen.value = true;
}

async function confirmLogout() {
  loggingOut.value = true;
  try {
    await authStore.logout();
    logoutModalOpen.value = false;
    toastStore.success('Signed out of LibraCore.');
    router.push('/login');
  } finally {
    loggingOut.value = false;
  }
}
</script>

<template>
  <div class="min-h-screen flex bg-[#f5f5f5] text-[#0b0b0c]">
    <a
      href="#main-content"
      class="sr-only focus:not-sr-only focus:fixed focus:top-3 focus:left-3 focus:z-50 focus:rounded-full focus:bg-[#0b0b0c] focus:px-4 focus:py-2 focus:text-xs focus:font-semibold focus:text-[#9efc65] focus:shadow-lg"
    >
      Skip to main content
    </a>

    <!-- Overtake Deep Forest-Charcoal Sticky Sidebar (#122020) -->
    <aside
      class="sticky top-0 h-screen w-68 shrink-0 bg-[#122020] text-[#f0f0f0] flex-col justify-between hidden lg:flex border-r border-white/8 overflow-hidden"
    >
      <div class="flex-1 flex flex-col min-h-0">
        <!-- Brand Header -->
        <div class="px-5 py-6 border-b border-white/10">
          <RouterLink to="/" class="flex items-center gap-3">
            <span class="w-10 h-10 rounded-2xl bg-white/10 border border-white/12 flex items-center justify-center shrink-0">
              <svg class="w-5 h-5" viewBox="0 0 84 72" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
                <path d="M42 18C32 13 18 13 8 17V57C18 53 32 53 42 58C52 53 66 53 76 57V17C66 13 52 13 42 18Z" stroke="white" stroke-width="6" stroke-linejoin="round" />
                <path d="M42 18V58" stroke="white" stroke-width="5" stroke-linecap="round" />
                <path d="M55 15V33L60 29L65 33V15" fill="#9efc65" />
              </svg>
            </span>
            <div>
              <div class="font-display text-xl font-bold tracking-tight leading-none text-white">
                LibraCore<span class="text-[#9efc65]">&reg;</span>
              </div>
              <div class="text-[10px] font-semibold uppercase tracking-[0.16em] text-[#b7bcbc] mt-1">
                {{ portalLabel }}
              </div>
            </div>
          </RouterLink>
        </div>

        <!-- Navigation Links with Signature Neon-Lime Active Pill -->
        <nav class="p-3 space-y-1 overflow-y-auto flex-1 sidebar-scrollbar">
          <RouterLink
            v-for="item in navigationItems"
            :key="item.to"
            :to="item.to"
            class="flex items-center gap-3 px-3.5 py-2.5 rounded-full text-[13px] font-medium transition-all"
            :class="
              route.path.startsWith(item.to)
                ? 'bg-[#9efc65] text-[#0b0b0c] font-semibold shadow-[0_4px_16px_rgba(158,252,101,0.28)]'
                : 'text-[#b7bcbc] hover:bg-white/8 hover:text-white'
            "
          >
            <AppIcon :name="item.icon" size-class="w-4 h-4" />
            <span class="truncate">{{ item.label }}</span>
          </RouterLink>
        </nav>
      </div>

      <!-- User Footer Card -->
      <div class="p-4 border-t border-white/10 bg-[#0b1515]/80">
        <div class="flex items-center gap-3">
          <div class="w-9 h-9 rounded-full bg-[#9efc65] text-[#0b0b0c] flex items-center justify-center font-display font-bold text-sm shrink-0">
            {{ authStore.user?.name?.charAt(0) || 'U' }}
          </div>
          <div class="min-w-0">
            <div class="text-sm font-semibold text-white truncate">
              {{ authStore.user?.name }}
            </div>
            <div class="text-[11px] text-[#b7bcbc] truncate">{{ authStore.user?.email }}</div>
          </div>
        </div>
        <button
          type="button"
          class="mt-3.5 w-full flex items-center justify-center gap-2 rounded-full bg-white/10 hover:bg-white/18 border border-white/12 px-3.5 py-2 text-xs font-semibold text-white transition-all cursor-pointer"
          @click="requestLogout"
        >
          <AppIcon name="logout" size-class="w-3.5 h-3.5" />
          <WavyText text="Sign Out" />
        </button>
      </div>
    </aside>

    <!-- Main Content Area -->
    <div class="flex-1 flex flex-col min-w-0">
      <!-- Crisp White Editorial Topbar -->
      <header class="sticky top-0 z-20 bg-white/95 backdrop-blur-md border-b border-black/[0.07] px-4 sm:px-6 py-3.5 flex items-center justify-between">
        <div class="flex items-center gap-3">
          <button
            type="button"
            class="lg:hidden inline-flex items-center gap-1.5 rounded-full border border-black/15 px-3 py-1.5 text-xs font-semibold text-[#0b0b0c]"
            :aria-expanded="mobileMenuOpen"
            aria-controls="mobile-portal-nav"
            @click="mobileMenuOpen = !mobileMenuOpen"
          >
            <AppIcon name="menu" size-class="w-4 h-4" />
            <span>Menu</span>
          </button>
          <div>
            <h1 class="font-display text-lg font-semibold text-[#0b0b0c] tracking-tight">
              {{ route.meta?.title || portalLabel }}
            </h1>
          </div>
        </div>
        <div class="flex items-center gap-2.5 sm:gap-3">
          <RouterLink
            to="/catalog"
            class="hidden md:inline-flex items-center gap-1.5 rounded-full border border-black/10 bg-[#f5f5f5] hover:bg-[#ebebeb] px-3.5 py-1.5 text-xs font-semibold text-[#0b0b0c] transition-colors"
          >
            <AppIcon name="globe" size-class="w-3.5 h-3.5" />
            <WavyText text="Public OPAC" />
          </RouterLink>
          <NotificationBell />
          <StatusBadge :status="authStore.roleSlug" />
          <span class="hidden sm:inline text-xs text-[#6a6e6e] font-semibold">
            {{ authStore.user?.name }}
          </span>
          <button
            type="button"
            class="lg:hidden inline-flex items-center gap-1 rounded-full bg-[#0b0b0c] text-white px-3 py-1.5 text-xs font-semibold cursor-pointer"
            @click="requestLogout"
          >
            <AppIcon name="logout" size-class="w-3.5 h-3.5" />
            <span>Sign Out</span>
          </button>
        </div>
      </header>

      <!-- Mobile Navigation Drawer -->
      <nav
        v-if="mobileMenuOpen"
        id="mobile-portal-nav"
        aria-label="Mobile Navigation"
        class="lg:hidden bg-[#122020] text-white px-4 py-3 space-y-1"
      >
        <RouterLink
          v-for="item in navigationItems"
          :key="item.to"
          :to="item.to"
          class="flex items-center gap-3 px-3.5 py-2 rounded-full text-sm font-medium"
          :class="route.path.startsWith(item.to) ? 'bg-[#9efc65] text-[#0b0b0c] font-semibold' : 'text-[#b7bcbc]'"
          @click="mobileMenuOpen = false"
        >
          <AppIcon :name="item.icon" size-class="w-4 h-4" />
          <span>{{ item.label }}</span>
        </RouterLink>
      </nav>

      <!-- Page View -->
      <main id="main-content" tabindex="-1" class="flex-1 p-4 sm:p-5 lg:p-6 w-full focus:outline-none">
        <RouterView />
      </main>

      <!-- Minimal Editorial Portal Footer -->
      <footer class="bg-white border-t border-black/[0.06] px-6 py-3.5 text-xs text-[#6a6e6e] flex items-center justify-between">
        <span>&copy; 2026 <strong class="font-display text-[#0b0b0c]">LibraCore&reg;</strong> Library Management System</span>
        <span class="hidden sm:inline">Manage. Borrow. <strong class="text-[#0b0b0c]">Learn.</strong></span>
      </footer>
    </div>

    <!-- Sign Out Confirmation Modal -->
    <ConfirmDialog
      :open="logoutModalOpen"
      title="Sign Out of LibraCore?"
      :message="`You are currently signed in as ${authStore.user?.name || 'this user'}. Are you sure you want to end your current session?`"
      confirm-label="Yes, Sign Out"
      cancel-label="Stay Signed In"
      variant="danger"
      :loading="loggingOut"
      @confirm="confirmLogout"
      @cancel="logoutModalOpen = false"
    />
  </div>
</template>
