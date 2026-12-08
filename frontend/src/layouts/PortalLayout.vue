<script setup lang="ts">
import { computed, onBeforeUnmount, onMounted, ref, watch } from 'vue';
import { useRoute, useRouter } from 'vue-router';
import { useAuthStore } from '@/stores/auth.store';
import { useNotificationsStore } from '@/stores/notifications.store';
import { useStaffBadgesStore } from '@/stores/staffBadges.store';
import { useToastStore } from '@/stores/toast.store';
import StatusBadge from '@/components/ui/StatusBadge.vue';
import AppIcon, { type IconName } from '@/components/ui/AppIcon.vue';
import BrandMark from '@/components/ui/BrandMark.vue';
import NotificationBell from '@/components/ui/NotificationBell.vue';
import ConfirmDialog from '@/components/ui/ConfirmDialog.vue';
import WavyText from '@/components/ui/WavyText.vue';

const authStore = useAuthStore();
const notificationsStore = useNotificationsStore();
const staffBadgesStore = useStaffBadgesStore();
const toastStore = useToastStore();
const router = useRouter();
const route = useRoute();
const mobileMenuOpen = ref(false);
const logoutModalOpen = ref(false);
const loggingOut = ref(false);
let badgePollTimer: number | null = null;

interface NavItem {
  label: string;
  to: string;
  icon: IconName;
  badge?: number;
  badgeTitle?: string;
  permissions?: string[];
}

const memberBadgeTitle = computed(() => {
  const total = staffBadgesStore.pendingMembers;
  if (total <= 0) return undefined;
  const verified = staffBadgesStore.pendingVerifiedMembers;
  const base = `${total} pending membership ${total === 1 ? 'approval' : 'approvals'}`;
  return verified > 0 ? `${base} (${verified} email verified)` : base;
});

const acquisitionsBadgeTitle = computed(() => {
  const total = staffBadgesStore.pendingPurchaseRequests;
  if (total <= 0) return undefined;
  return `${total} pending purchase ${total === 1 ? 'request' : 'requests'}`;
});

const notificationsBadgeTitle = computed(() => {
  const total = notificationsStore.unreadCount;
  if (total <= 0) return undefined;
  return `${total} unread ${total === 1 ? 'notification' : 'notifications'}`;
});

function formatBadgeCount(count: number): string {
  return count > 99 ? '99+' : String(count);
}

const navigationItems = computed<NavItem[]>(() => {
  if (authStore.isAdmin) {
    return [
      { label: 'Dashboard', to: '/admin/dashboard', icon: 'dashboard' },
      { label: 'User Management', to: '/admin/users', icon: 'users' },
      { label: 'Roles & Permissions', to: '/admin/roles', icon: 'shield' },
      { label: 'Book Management', to: '/admin/books', icon: 'book' },
      { label: 'Inventory (Copies)', to: '/admin/inventory', icon: 'inventory' },
      {
        label: 'Member Management',
        to: '/admin/members',
        icon: 'members',
        badge: staffBadgesStore.pendingMembers,
        badgeTitle: memberBadgeTitle.value,
      },
      { label: 'Borrowing & Returning', to: '/admin/circulation', icon: 'circulation' },
      { label: 'Reservations', to: '/admin/reservations', icon: 'reservations' },
      { label: 'Fines & Payments', to: '/admin/fines', icon: 'fines' },
      {
        label: 'Purchase Requests',
        to: '/admin/acquisitions',
        icon: 'acquisitions',
        badge: staffBadgesStore.pendingPurchaseRequests,
        badgeTitle: acquisitionsBadgeTitle.value,
      },
      { label: 'Reports & Analytics', to: '/admin/reports', icon: 'reports' },
      { label: 'Audit Logs', to: '/admin/audit-logs', icon: 'audit' },
      { label: 'System Settings', to: '/admin/settings', icon: 'settings' },
      {
        label: 'Notifications',
        to: '/admin/notifications',
        icon: 'bell',
        badge: notificationsStore.unreadCount,
        badgeTitle: notificationsBadgeTitle.value,
      },
      { label: 'Account & Security', to: '/admin/account', icon: 'key' },
    ];
  }

  if (authStore.isStaff) {
    const items: NavItem[] = [
      { label: 'Dashboard', to: '/librarian/dashboard', icon: 'dashboard' },
      { label: 'Book Catalog', to: '/librarian/catalog', icon: 'book', permissions: ['catalog.view'] },
      {
        label: 'Member Registration',
        to: '/librarian/members',
        icon: 'members',
        badge: staffBadgesStore.pendingMembers,
        badgeTitle: memberBadgeTitle.value,
        permissions: ['members.view'],
      },
      { label: 'Borrowing & Returning', to: '/librarian/circulation', icon: 'circulation', permissions: ['circulation.view_all'] },
      { label: 'Reservations Queue', to: '/librarian/reservations', icon: 'reservations', permissions: ['reservations.view_all'] },
      { label: 'Fines & Payments', to: '/librarian/fines', icon: 'fines', permissions: ['fines.view_all'] },
      { label: 'Inventory Lookup', to: '/librarian/inventory', icon: 'inventory', permissions: ['inventory.view'] },
      {
        label: 'Purchase Requests',
        to: '/librarian/acquisitions',
        icon: 'acquisitions',
        badge: staffBadgesStore.pendingPurchaseRequests,
        badgeTitle: acquisitionsBadgeTitle.value,
        permissions: ['acquisitions.view', 'acquisitions.manage'],
      },
      { label: 'Operational Reports', to: '/librarian/reports', icon: 'reports', permissions: ['reports.view'] },
      { label: 'User Management', to: '/admin/users', icon: 'users', permissions: ['users.view'] },
      { label: 'Roles & Permissions', to: '/admin/roles', icon: 'shield', permissions: ['roles.manage'] },
      { label: 'Audit Logs', to: '/admin/audit-logs', icon: 'audit', permissions: ['audit_logs.view'] },
      { label: 'System Settings', to: '/admin/settings', icon: 'settings', permissions: ['settings.manage'] },
      {
        label: 'Notifications',
        to: '/librarian/notifications',
        icon: 'bell',
        badge: notificationsStore.unreadCount,
        badgeTitle: notificationsBadgeTitle.value,
      },
      { label: 'Account & Security', to: '/librarian/account', icon: 'key' },
    ];

    return items.filter(
      (item) => !item.permissions || authStore.hasAnyPermission(item.permissions)
    );
  }

  return [
    { label: 'Dashboard', to: '/member/dashboard', icon: 'dashboard' },
    { label: 'Browse & Search Books', to: '/member/books', icon: 'book' },
    { label: 'My Borrowings & History', to: '/member/borrowings', icon: 'circulation' },
    { label: 'My Reservations', to: '/member/reservations', icon: 'reservations' },
    { label: 'My Fines', to: '/member/fines', icon: 'fines' },
    { label: 'Purchase Requests', to: '/member/requests', icon: 'acquisitions' },
    {
      label: 'Notifications',
      to: '/member/notifications',
      icon: 'bell',
      badge: notificationsStore.unreadCount,
      badgeTitle: notificationsBadgeTitle.value,
    },
    { label: 'Profile Management', to: '/member/profile', icon: 'profile' },
  ];
});

watch(
  () => authStore.isStaff,
  (isStaff) => {
    if (isStaff && authStore.isAuthenticated) {
      staffBadgesStore.fetchCounts();
    } else {
      staffBadgesStore.reset();
    }
  }
);

onMounted(() => {
  if (authStore.isAuthenticated && authStore.isStaff) {
    staffBadgesStore.fetchCounts();
  }
  badgePollTimer = window.setInterval(() => {
    if (!document.hidden && authStore.isAuthenticated && authStore.isStaff) {
      staffBadgesStore.fetchCounts();
    }
  }, 60_000);
});

onBeforeUnmount(() => {
  if (badgePollTimer !== null) {
    window.clearInterval(badgePollTimer);
    badgePollTimer = null;
  }
});

const portalLabel = computed(() => {
  if (authStore.isAdmin) return 'Administrator Portal';
  if (authStore.isLibrarian) return 'Librarian Portal';
  if (authStore.isStaff) return `${authStore.user?.role?.name || 'Staff'} Portal`;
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
    toastStore.success('Signed out of Folio.');
    router.push('/login');
  } finally {
    loggingOut.value = false;
  }
}
</script>

<template>
  <div
    class="min-h-screen flex bg-surface text-ink"
    :class="{ 'density-compact': authStore.user?.preferences?.desk_table_density === 'compact' }"
  >
    <a
      href="#main-content"
      class="sr-only focus:not-sr-only focus:fixed focus:top-3 focus:left-3 focus:z-50 focus:rounded-full focus:bg-ink focus:px-4 focus:py-2 focus:text-xs focus:font-semibold focus:text-lime focus:shadow-lg"
    >
      Skip to main content
    </a>

    <!-- Overtake Deep Forest-Charcoal Sticky Sidebar (#122020) -->
    <aside
      class="sticky top-0 h-screen w-68 shrink-0 bg-forest text-[#f0f0f0] flex-col justify-between hidden lg:flex border-r border-white/8 overflow-hidden"
    >
      <div class="flex-1 flex flex-col min-h-0">
        <!-- Brand Header -->
        <div class="px-5 py-6 border-b border-white/10">
          <RouterLink to="/" class="flex items-center gap-3 group">
            <span class="rounded-2xl ring-1 ring-white/15 overflow-hidden shrink-0 transition-transform group-hover:scale-105">
              <BrandMark size-class="w-10 h-10" />
            </span>
            <div>
              <div class="font-display text-xl font-bold tracking-tight leading-none text-white">
                Folio<span class="text-lime">&reg;</span>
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
                ? 'bg-lime text-ink font-semibold shadow-[0_4px_16px_rgba(158,252,101,0.28)]'
                : 'text-[#b7bcbc] hover:bg-white/8 hover:text-white'
            "
          >
            <AppIcon :name="item.icon" size-class="w-4 h-4" />
            <span class="truncate">{{ item.label }}</span>
            <span
              v-if="item.badge && item.badge > 0"
              :title="item.badgeTitle"
              :aria-label="item.badgeTitle"
              class="ml-auto shrink-0 min-w-5 h-5 px-1.5 rounded-full text-[11px] font-bold inline-flex items-center justify-center tabular-nums transition-colors"
              :class="route.path.startsWith(item.to) ? 'bg-ink text-lime' : 'bg-lime text-ink'"
            >
              {{ formatBadgeCount(item.badge) }}
            </span>
          </RouterLink>
        </nav>
      </div>

      <!-- User Footer Card -->
      <div class="p-4 border-t border-white/10 bg-[#0b1515]/80">
        <div class="flex items-center gap-3">
          <div class="w-9 h-9 rounded-full bg-lime text-ink flex items-center justify-center font-display font-bold text-sm shrink-0">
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
      <header class="sticky top-0 z-20 bg-white/95 backdrop-blur-md border-b border-black/[0.07] px-3 sm:px-6 py-3 sm:py-3.5 flex items-center justify-between gap-2 sm:gap-4">
        <div class="flex items-center gap-2.5 sm:gap-3 min-w-0 flex-1">
          <button
            type="button"
            class="lg:hidden shrink-0 whitespace-nowrap inline-flex items-center gap-1.5 rounded-full border border-black/15 px-3 py-1.5 text-xs font-semibold text-ink cursor-pointer"
            :aria-expanded="mobileMenuOpen"
            aria-controls="mobile-portal-nav"
            @click="mobileMenuOpen = !mobileMenuOpen"
          >
            <AppIcon name="menu" size-class="w-4 h-4" />
            <span>Menu</span>
          </button>
          <div class="min-w-0 flex-1">
            <h1 class="font-display text-base sm:text-lg font-semibold text-ink tracking-tight truncate">
              {{ route.meta?.title || portalLabel }}
            </h1>
          </div>
        </div>
        <div class="flex items-center gap-2 sm:gap-3 shrink-0">
          <RouterLink
            to="/catalog"
            class="hidden md:inline-flex items-center gap-1.5 rounded-full border border-black/10 bg-surface hover:bg-[#ebebeb] px-3.5 py-1.5 text-xs font-semibold text-ink whitespace-nowrap shrink-0 transition-colors"
          >
            <AppIcon name="globe" size-class="w-3.5 h-3.5" />
            <WavyText text="Public OPAC" />
          </RouterLink>
          <NotificationBell />
          <span class="hidden sm:inline-flex shrink-0">
            <StatusBadge :status="authStore.roleSlug" />
          </span>
          <span class="hidden md:inline text-xs text-ink-muted font-semibold truncate max-w-36">
            {{ authStore.user?.name }}
          </span>
          <button
            type="button"
            aria-label="Sign Out"
            class="lg:hidden inline-flex items-center justify-center gap-1.5 rounded-full bg-ink text-white px-2.5 sm:px-3.5 py-1.5 text-xs font-semibold whitespace-nowrap shrink-0 cursor-pointer"
            @click="requestLogout"
          >
            <AppIcon name="logout" size-class="w-3.5 h-3.5" />
            <span class="hidden sm:inline">Sign Out</span>
          </button>
        </div>
      </header>

      <!-- Mobile Navigation Drawer -->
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
          id="mobile-portal-nav"
          aria-label="Mobile Navigation"
          class="lg:hidden bg-forest text-white px-4 py-3 space-y-1 border-b border-white/10 max-h-[calc(100dvh-4rem)] overflow-y-auto sidebar-scrollbar"
          @keydown.esc="mobileMenuOpen = false"
        >
          <div class="flex items-center justify-between gap-2 pb-2.5 mb-1.5 border-b border-white/10 sm:hidden">
            <div class="min-w-0">
              <div class="text-xs font-semibold text-white truncate">{{ authStore.user?.name }}</div>
              <div class="text-[11px] text-[#b7bcbc] truncate">{{ authStore.user?.email }}</div>
            </div>
            <StatusBadge :status="authStore.roleSlug" />
          </div>
          <RouterLink
            v-for="item in navigationItems"
            :key="item.to"
            :to="item.to"
            class="flex items-center gap-3 px-3.5 py-2 rounded-full text-sm font-medium transition-colors"
            :class="route.path.startsWith(item.to) ? 'bg-lime text-ink font-semibold' : 'text-[#b7bcbc] hover:text-white'"
            @click="mobileMenuOpen = false"
          >
            <AppIcon :name="item.icon" size-class="w-4 h-4" />
            <span class="truncate">{{ item.label }}</span>
            <span
              v-if="item.badge && item.badge > 0"
              :title="item.badgeTitle"
              :aria-label="item.badgeTitle"
              class="ml-auto shrink-0 min-w-5 h-5 px-1.5 rounded-full text-[11px] font-bold inline-flex items-center justify-center tabular-nums"
              :class="route.path.startsWith(item.to) ? 'bg-ink text-lime' : 'bg-lime text-ink'"
            >
              {{ formatBadgeCount(item.badge) }}
            </span>
          </RouterLink>
          <RouterLink
            to="/catalog"
            class="flex items-center gap-3 px-3.5 py-2 rounded-full text-sm font-medium text-lime/90 hover:text-lime border-t border-white/10 mt-2 pt-3"
            @click="mobileMenuOpen = false"
          >
            <AppIcon name="globe" size-class="w-4 h-4" />
            <span>Public OPAC</span>
          </RouterLink>
        </nav>
      </Transition>

      <!-- Page View -->
      <main id="main-content" tabindex="-1" class="flex-1 p-4 sm:p-5 lg:p-6 w-full focus:outline-none">
        <RouterView v-slot="{ Component, route: currentRoute }">
          <Transition name="page-fade" mode="out-in">
            <component :is="Component" :key="currentRoute.path" />
          </Transition>
        </RouterView>
      </main>

      <!-- Minimal Editorial Portal Footer -->
      <footer class="bg-white border-t border-black/6 px-4 sm:px-6 py-3.5 text-xs text-ink-muted flex items-center justify-between gap-2">
        <span>&copy; 2026 <strong class="font-display text-ink">Folio&reg;</strong> Library Management System</span>
        <span class="hidden sm:inline">Manage. Borrow. <strong class="text-ink">Learn.</strong></span>
      </footer>
    </div>

    <!-- Sign Out Confirmation Modal -->
    <ConfirmDialog
      :open="logoutModalOpen"
      title="Sign Out of Folio?"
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
