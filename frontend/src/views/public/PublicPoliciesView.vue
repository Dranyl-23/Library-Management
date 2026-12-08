<script setup lang="ts">
import { onMounted } from 'vue';
import { useAuthStore } from '@/stores/auth.store';
import { useSettingsStore } from '@/stores/settings.store';
import { useFormatters } from '@/composables/useFormatters';
import WavyText from '@/components/ui/WavyText.vue';

const authStore = useAuthStore();
const settingsStore = useSettingsStore();
const { formatCurrency } = useFormatters();

onMounted(() => {
  settingsStore.loadPublicPolicies(true);
});
</script>

<template>
  <div class="w-full px-3 sm:px-5 lg:px-6 py-10 space-y-8">
    <div class="max-w-2xl">
      <div class="eyebrow-pill mb-3">
        <span class="w-1.5 h-1.5 rounded-full bg-ink" />
        <span>Institutional Standards</span>
        <span class="w-1.5 h-1.5 rounded-full bg-ink" />
      </div>
      <h1 class="font-display text-3xl sm:text-5xl font-semibold text-ink leading-tight">
        Library Policies &amp; Hours
      </h1>
      <p class="text-sm text-ink-muted mt-2 leading-relaxed">
        Live circulation rules, reservation windows, overdue fine schedules, and reading room schedule.
      </p>
    </div>

    <!-- Circulation & Financial Policies Bento Grid -->
    <div v-if="settingsStore.loading && !settingsStore.loaded" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4" aria-hidden="true">
      <div
        v-for="i in 6"
        :key="`pol-sk-${i}`"
        class="rounded-3xl bg-surface border border-black/6 p-6 space-y-3"
      >
        <div class="h-3 w-32 rounded-full skeleton-shimmer" />
        <div class="h-9 w-28 rounded-xl skeleton-shimmer" />
        <div class="h-3 w-5/6 rounded-full skeleton-shimmer" />
      </div>
    </div>

    <div v-else class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
      <div class="rounded-3xl bg-forest text-white p-5 sm:p-6 border border-white/10">
        <div class="text-[11px] font-semibold uppercase tracking-wider text-[#b7bcbc]">Standard Loan Period</div>
        <div class="font-display text-3xl sm:text-4xl font-semibold text-lime mt-2">
          {{ settingsStore.policies?.loan_duration_days ?? 7 }} Days
        </div>
        <p class="text-xs text-[#b7bcbc] mt-2">Default borrowing duration per physical copy checked out.</p>
      </div>

      <div class="rounded-3xl bg-surface border border-black/6 p-5 sm:p-6">
        <div class="text-[11px] font-semibold uppercase tracking-wider text-ink-muted">Maximum Active Loans</div>
        <div class="font-display text-3xl sm:text-4xl font-semibold text-ink mt-2">
          {{ settingsStore.policies?.max_active_loans ?? 3 }} Books
        </div>
        <p class="text-xs text-ink-muted mt-2">Maximum concurrent checked-out titles per active member.</p>
      </div>

      <div class="rounded-3xl bg-surface border border-black/6 p-5 sm:p-6">
        <div class="text-[11px] font-semibold uppercase tracking-wider text-ink-muted">Renewals Allowed</div>
        <div class="font-display text-3xl sm:text-4xl font-semibold text-ink mt-2">
          {{ settingsStore.policies?.max_renewals ?? 1 }} &times; {{ settingsStore.policies?.renewal_duration_days ?? 7 }}d
        </div>
        <p class="text-xs text-ink-muted mt-2">Eligible on non-overdue loans with no waiting reservation queue.</p>
      </div>

      <div class="rounded-3xl bg-lilac/35 border border-black/6 p-5 sm:p-6">
        <div class="text-[11px] font-semibold uppercase tracking-wider text-ink/70">Overdue Fine Rate</div>
        <div class="font-display text-3xl sm:text-4xl font-semibold text-ink mt-2">
          {{ formatCurrency(settingsStore.policies?.daily_fine_rate ?? 10) }} / Day
        </div>
        <p class="text-xs text-ink/75 mt-2">
          Grace period: {{ settingsStore.policies?.fine_grace_period_days ?? 0 }} day(s) after due date.
        </p>
      </div>

      <div class="rounded-3xl bg-surface border border-black/6 p-5 sm:p-6">
        <div class="text-[11px] font-semibold uppercase tracking-wider text-ink-muted">Reservation Hold Window</div>
        <div class="font-display text-3xl sm:text-4xl font-semibold text-ink mt-2">
          {{ settingsStore.policies?.reservation_hold_hours ?? 48 }} Hours
        </div>
        <p class="text-xs text-ink-muted mt-2">
          Up to {{ settingsStore.policies?.max_active_reservations ?? 3 }} concurrent active reservations per member.
        </p>
      </div>

      <div class="rounded-3xl bg-surface border border-black/6 p-5 sm:p-6">
        <div class="text-[11px] font-semibold uppercase tracking-wider text-ink-muted">Unpaid Fine Threshold</div>
        <div class="font-display text-3xl sm:text-4xl font-semibold text-ink mt-2">
          {{ formatCurrency(settingsStore.policies?.max_unpaid_fine_threshold ?? 0) }}
        </div>
        <p class="text-xs text-ink-muted mt-2">Members exceeding this unpaid balance must settle fines before borrowing.</p>
      </div>
    </div>

    <!-- Hours & Contact Dark Editorial Card -->
    <div class="rounded-[30px] bg-ink bg-editorial-grid-dark text-white p-6 sm:p-10 grid grid-cols-1 md:grid-cols-2 gap-8">
      <div class="space-y-2.5">
        <div class="text-[11px] font-bold uppercase tracking-wider text-lime">Schedule &amp; Location</div>
        <h2 class="font-display text-2xl font-semibold">Reading Room &amp; Circulation Desk Hours</h2>
        <p class="text-sm text-[#b7bcbc] leading-relaxed">
          {{ settingsStore.libraryInfo?.opening_hours || 'Monday - Friday: 8:00 AM - 7:00 PM | Saturday: 9:00 AM - 4:00 PM' }}
        </p>
        <p class="text-xs text-[#b7bcbc] pt-1">
          {{ settingsStore.libraryInfo?.address || 'Main Academic Library Building, Ground Floor' }}
        </p>
      </div>

      <div class="space-y-2.5">
        <div class="text-[11px] font-bold uppercase tracking-wider text-lilac">Help Desk</div>
        <h2 class="font-display text-2xl font-semibold">Contact &amp; Membership Inquiries</h2>
        <p class="text-sm text-[#b7bcbc]">
          Email: <strong class="text-white break-all">{{ settingsStore.libraryInfo?.contact_email || 'circulation@library.local' }}</strong>
        </p>
        <p class="text-sm text-[#b7bcbc]">
          Phone: <strong class="text-white">{{ settingsStore.libraryInfo?.contact_phone || '+63 (02) 8123-4567' }}</strong>
        </p>
        <div v-if="!authStore.isAuthenticated && settingsStore.allowPublicRegistration" class="pt-3">
          <RouterLink to="/register" class="btn-overtake-lime px-5 py-2.5 text-xs">
            <WavyText text="Apply for Membership Online →" />
          </RouterLink>
        </div>
        <div v-else-if="authStore.isAuthenticated" class="pt-3">
          <RouterLink :to="authStore.portalHomeRoute" class="btn-overtake-lime px-5 py-2.5 text-xs">
            <WavyText text="Open My Portal →" />
          </RouterLink>
        </div>
      </div>
    </div>
  </div>
</template>
