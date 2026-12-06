<script setup lang="ts">
import { computed, ref } from 'vue';
import { useRoute, useRouter } from 'vue-router';
import { useAuthStore } from '@/stores/auth.store';
import { useToastStore } from '@/stores/toast.store';
import StatusBadge from '@/components/ui/StatusBadge.vue';
import AppIcon, { type IconName } from '@/components/ui/AppIcon.vue';
import NotificationBell from '@/components/ui/NotificationBell.vue';

const authStore = useAuthStore();
const toastStore = useToastStore();
const router = useRouter();
const route = useRoute();
const mobileMenuOpen = ref(false);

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

async function handleLogout() {
  await authStore.logout();
  toastStore.success('Signed out of LibraCore.');
  router.push('/login');
}
</script>

<template>
  <div class="min-h-screen flex bg-[#F4F6FA]">
    <a
      href="#main-content"
      class="sr-only focus:not-sr-only focus:fixed focus:top-3 focus:left-3 focus:z-50 focus:rounded-lg focus:bg-[#991B1B] focus:px-4 focus:py-2 focus:text-xs focus:font-semibold focus:text-white focus:shadow-lg"
    >
      Skip to main content
    </a>

    <!-- LibraCore Deep Academic Navy Sidebar -->
    <aside
      class="w-64 shrink-0 bg-[#111C33] text-slate-100 flex-col justify-between hidden lg:flex border-r border-slate-800/80 shadow-xl"
    >
      <div>
        <!-- Brand Header -->
        <div class="px-6 py-5 border-b border-white/10">
          <div class="flex items-center gap-3">
            <svg class="w-10 h-10 text-white shrink-0" viewBox="0 0 84 72" fill="none" xmlns="http://www.w3.org/2000/svg">
              <path d="M42 18C32 13 18 13 8 17V57C18 53 32 53 42 58C52 53 66 53 76 57V17C66 13 52 13 42 18Z" stroke="white" stroke-width="5" stroke-linejoin="round" />
              <path d="M42 18V58" stroke="white" stroke-width="4.5" stroke-linecap="round" />
              <path d="M4 23V62C16 58 30 58 42 64C54 58 68 58 80 62V23" stroke="white" stroke-width="3.5" stroke-linecap="round" />
              <path d="M55 15V31L59.5 27.5L64 31V15" fill="#DC2626" />
              <path d="M66 5L79 10L66 15L53 10L66 5Z" fill="white" />
              <path d="M76 11.5V18" stroke="#DC2626" stroke-width="2.5" stroke-linecap="round" />
            </svg>
            <div>
              <div class="text-xl font-extrabold tracking-tight leading-none">
                <span class="text-white">Libra</span><span class="text-[#DC2626]">Core</span>
              </div>
              <div class="text-[10px] font-semibold uppercase tracking-[0.18em] text-slate-300 mt-1">
                {{ portalLabel }}
              </div>
            </div>
          </div>
          <div class="w-12 h-0.5 bg-gradient-to-r from-[#DC2626] to-transparent mt-3" />
        </div>

        <!-- Navigation Links with Icons -->
        <nav class="p-3 space-y-1">
          <RouterLink
            v-for="item in navigationItems"
            :key="item.to"
            :to="item.to"
            class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl text-sm font-medium transition-all"
            :class="
              route.path.startsWith(item.to)
                ? 'bg-gradient-to-r from-[#991B1B] to-[#7F1D1D] text-white shadow-sm'
                : 'text-slate-300 hover:bg-white/10 hover:text-white'
            "
          >
            <AppIcon :name="item.icon" size-class="w-5 h-5" />
            <span>{{ item.label }}</span>
          </RouterLink>
        </nav>
      </div>

      <!-- User Footer Card -->
      <div class="p-4 border-t border-white/10 bg-[#0B1325]/60">
        <div class="flex items-center gap-2.5">
          <div class="w-8 h-8 rounded-lg bg-[#991B1B]/30 border border-[#DC2626]/40 flex items-center justify-center text-white font-bold text-xs shrink-0">
            {{ authStore.user?.name?.charAt(0) || 'U' }}
          </div>
          <div class="min-w-0">
            <div class="text-sm font-semibold text-white truncate">
              {{ authStore.user?.name }}
            </div>
            <div class="text-xs text-slate-400 truncate">{{ authStore.user?.email }}</div>
          </div>
        </div>
        <button
          type="button"
          class="mt-3 w-full flex items-center justify-center gap-2 rounded-xl bg-gradient-to-r from-[#991B1B] to-[#7F1D1D] hover:from-[#7F1D1D] hover:to-[#631515] px-3 py-2 text-xs font-semibold text-white shadow-xs transition-all cursor-pointer"
          @click="handleLogout"
        >
          <AppIcon name="logout" size-class="w-4 h-4" />
          <span>Sign Out</span>
        </button>
      </div>
    </aside>

    <!-- Main Content Area -->
    <div class="flex-1 flex flex-col min-w-0">
      <!-- Topbar with Subtle Crimson Top Accent Border -->
      <header class="bg-white border-t-2 border-t-[#991B1B] border-b border-slate-200 px-6 py-3.5 flex items-center justify-between shadow-2xs">
        <div class="flex items-center gap-3">
          <button
            type="button"
            class="lg:hidden inline-flex items-center gap-1.5 rounded-lg border border-slate-300 px-2.5 py-1.5 text-xs font-semibold text-slate-700"
            :aria-expanded="mobileMenuOpen"
            aria-controls="mobile-portal-nav"
            @click="mobileMenuOpen = !mobileMenuOpen"
          >
            <AppIcon name="menu" size-class="w-4 h-4" />
            <span>Menu</span>
          </button>
          <div>
            <h1 class="text-base font-bold text-[#0F172A]">
              {{ route.meta?.title || portalLabel }}
            </h1>
          </div>
        </div>
        <div class="flex items-center gap-3">
          <RouterLink
            to="/catalog"
            class="hidden md:inline-flex items-center gap-1.5 rounded-lg border border-slate-200 bg-white hover:bg-slate-50 px-2.5 py-1.5 text-xs font-semibold text-slate-600 transition-colors"
          >
            <AppIcon name="globe" size-class="w-3.5 h-3.5" />
            <span>Public OPAC</span>
          </RouterLink>
          <NotificationBell />
          <StatusBadge :status="authStore.roleSlug" />
          <span class="hidden sm:inline text-xs text-slate-600 font-semibold">
            {{ authStore.user?.name }}
          </span>
          <button
            type="button"
            class="lg:hidden inline-flex items-center gap-1 rounded-lg bg-[#991B1B] text-white px-2.5 py-1 text-xs font-medium"
            @click="handleLogout"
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
        class="lg:hidden bg-[#111C33] text-white px-4 py-3 space-y-1"
      >
        <RouterLink
          v-for="item in navigationItems"
          :key="item.to"
          :to="item.to"
          class="flex items-center gap-3 px-3 py-2 rounded-lg text-sm font-medium"
          :class="route.path.startsWith(item.to) ? 'bg-[#991B1B] text-white' : 'text-slate-300'"
          @click="mobileMenuOpen = false"
        >
          <AppIcon :name="item.icon" size-class="w-4 h-4" />
          <span>{{ item.label }}</span>
        </RouterLink>
      </nav>

      <!-- Page View -->
      <main id="main-content" tabindex="-1" class="flex-1 p-6 max-w-7xl w-full mx-auto focus:outline-none">
        <RouterView />
      </main>

      <!-- Portal Footer -->
      <footer class="bg-white border-t border-slate-200 px-6 py-3 text-xs text-slate-500 flex items-center justify-between">
        <span>© 2026 <strong class="text-[#0F172A]">Libra</strong><strong class="text-[#991B1B]">Core</strong> Library Management System</span>
        <span>Manage. Borrow. <strong class="text-[#991B1B]">Learn.</strong></span>
      </footer>
    </div>
  </div>
</template>
