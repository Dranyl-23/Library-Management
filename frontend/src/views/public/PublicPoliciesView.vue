<script setup lang="ts">
import { onMounted } from 'vue';
import { useSettingsStore } from '@/stores/settings.store';
import { useFormatters } from '@/composables/useFormatters';

const settingsStore = useSettingsStore();
const { formatCurrency } = useFormatters();

onMounted(() => {
  settingsStore.loadPublicPolicies(true);
});
</script>

<template>
  <div class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8 py-10 space-y-8">
    <div>
      <h1 class="text-2xl sm:text-3xl font-extrabold text-[#0F172A]">Library Policies &amp; Hours</h1>
      <p class="text-sm text-slate-600 mt-1">
        Current institutional circulation rules, reservation windows, overdue fine schedules, and reading room hours.
      </p>
    </div>

    <!-- Circulation & Financial Policies Grid -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
      <div class="rounded-xl bg-white border border-slate-200 p-5 shadow-2xs">
        <div class="text-xs font-bold uppercase tracking-wider text-slate-400">Standard Loan Period</div>
        <div class="text-2xl font-extrabold text-[#111C33] mt-1">
          {{ settingsStore.policies?.loan_duration_days ?? 7 }} Days
        </div>
        <p class="text-xs text-slate-500 mt-1">Default borrowing duration per physical copy checked out.</p>
      </div>

      <div class="rounded-xl bg-white border border-slate-200 p-5 shadow-2xs">
        <div class="text-xs font-bold uppercase tracking-wider text-slate-400">Maximum Active Loans</div>
        <div class="text-2xl font-extrabold text-[#111C33] mt-1">
          {{ settingsStore.policies?.max_active_loans ?? 3 }} Books
        </div>
        <p class="text-xs text-slate-500 mt-1">Maximum concurrent checked-out titles per active member.</p>
      </div>

      <div class="rounded-xl bg-white border border-slate-200 p-5 shadow-2xs">
        <div class="text-xs font-bold uppercase tracking-wider text-slate-400">Renewals Allowed</div>
        <div class="text-2xl font-extrabold text-[#111C33] mt-1">
          {{ settingsStore.policies?.max_renewals ?? 1 }} &times; {{ settingsStore.policies?.renewal_duration_days ?? 7 }} Days
        </div>
        <p class="text-xs text-slate-500 mt-1">Eligible on non-overdue loans with no waiting reservation queue.</p>
      </div>

      <div class="rounded-xl bg-white border border-slate-200 p-5 shadow-2xs">
        <div class="text-xs font-bold uppercase tracking-wider text-slate-400">Overdue Fine Rate</div>
        <div class="text-2xl font-extrabold text-[#991B1B] mt-1">
          {{ formatCurrency(settingsStore.policies?.daily_fine_rate ?? 10) }} / Day
        </div>
        <p class="text-xs text-slate-500 mt-1">
          Grace period: {{ settingsStore.policies?.fine_grace_period_days ?? 0 }} day(s) after due date.
        </p>
      </div>

      <div class="rounded-xl bg-white border border-slate-200 p-5 shadow-2xs">
        <div class="text-xs font-bold uppercase tracking-wider text-slate-400">Reservation Hold Window</div>
        <div class="text-2xl font-extrabold text-[#111C33] mt-1">
          {{ settingsStore.policies?.reservation_hold_hours ?? 48 }} Hours
        </div>
        <p class="text-xs text-slate-500 mt-1">
          Up to {{ settingsStore.policies?.max_active_reservations ?? 3 }} concurrent active reservations per member.
        </p>
      </div>

      <div class="rounded-xl bg-white border border-slate-200 p-5 shadow-2xs">
        <div class="text-xs font-bold uppercase tracking-wider text-slate-400">Unpaid Fine Threshold</div>
        <div class="text-2xl font-extrabold text-[#111C33] mt-1">
          {{ formatCurrency(settingsStore.policies?.max_unpaid_fine_threshold ?? 0) }}
        </div>
        <p class="text-xs text-slate-500 mt-1">Members exceeding this unpaid balance must settle fines before borrowing.</p>
      </div>
    </div>

    <!-- Hours & Contact Information -->
    <div class="rounded-2xl bg-white border border-slate-200 p-6 sm:p-8 shadow-2xs grid grid-cols-1 md:grid-cols-2 gap-6">
      <div class="space-y-2">
        <h2 class="text-base font-extrabold text-[#0F172A]">Reading Room &amp; Circulation Desk Hours</h2>
        <p class="text-sm text-slate-600 leading-relaxed">
          {{ settingsStore.libraryInfo?.opening_hours || 'Monday - Friday: 8:00 AM - 7:00 PM | Saturday: 9:00 AM - 4:00 PM' }}
        </p>
        <p class="text-xs text-slate-500 pt-1">
          Location: {{ settingsStore.libraryInfo?.address || 'Main Academic Library Building, Ground Floor' }}
        </p>
      </div>

      <div class="space-y-2">
        <h2 class="text-base font-extrabold text-[#0F172A]">Contact &amp; Membership Inquiries</h2>
        <p class="text-sm text-slate-600">
          Email: <strong class="text-slate-900">{{ settingsStore.libraryInfo?.contact_email || 'circulation@library.local' }}</strong>
        </p>
        <p class="text-sm text-slate-600">
          Phone: <strong class="text-slate-900">{{ settingsStore.libraryInfo?.contact_phone || '+63 (02) 8123-4567' }}</strong>
        </p>
        <div class="pt-2">
          <RouterLink
            to="/register"
            class="inline-flex items-center rounded-xl bg-[#991B1B] hover:bg-[#7F1D1D] text-white px-4 py-2 text-xs font-semibold"
          >
            Apply for Membership Online &rarr;
          </RouterLink>
        </div>
      </div>
    </div>
  </div>
</template>
