<script setup lang="ts">
import { computed } from 'vue';

const props = withDefaults(
  defineProps<{
    status?: string | null;
  }>(),
  {
    status: '',
  }
);

const badgeConfig = computed(() => {
  const key = String(props.status || '').toLowerCase();
  const map: Record<string, { label: string; classes: string }> = {
    active: { label: 'Active', classes: 'bg-[#9efc65]/35 text-[#0b0b0c] ring-[#2fa179]/30' },
    available: { label: 'Available', classes: 'bg-[#9efc65]/35 text-[#0b0b0c] ring-[#2fa179]/30' },
    paid: { label: 'Paid', classes: 'bg-[#9efc65]/35 text-[#0b0b0c] ring-[#2fa179]/30' },
    completed: { label: 'Completed', classes: 'bg-[#9efc65]/35 text-[#0b0b0c] ring-[#2fa179]/30' },
    fulfilled: { label: 'Fulfilled', classes: 'bg-[#9efc65]/35 text-[#0b0b0c] ring-[#2fa179]/30' },
    received: { label: 'Received', classes: 'bg-[#9efc65]/35 text-[#0b0b0c] ring-[#2fa179]/30' },
    returned: { label: 'Returned', classes: 'bg-[#efefef] text-[#0b0b0c] ring-black/10' },
    new: { label: 'New', classes: 'bg-sky-50 text-sky-900 ring-sky-600/20' },
    good: { label: 'Good', classes: 'bg-emerald-50 text-emerald-900 ring-emerald-600/20' },
    fair: { label: 'Fair', classes: 'bg-amber-50 text-amber-900 ring-amber-600/20' },
    borrowed: { label: 'Borrowed', classes: 'bg-[#122020] text-[#9efc65] ring-[#122020]' },
    ready_for_pickup: { label: 'Ready for Pickup', classes: 'bg-[#122020] text-[#9efc65] ring-[#122020]' },
    reserved_hold: { label: 'Reserved Hold', classes: 'bg-[#ffbcfc]/45 text-[#0b0b0c] ring-fuchsia-500/25' },
    pending: { label: 'Pending', classes: 'bg-amber-100/80 text-amber-950 ring-amber-500/25' },
    approved: { label: 'Approved', classes: 'bg-sky-100/80 text-sky-950 ring-sky-500/25' },
    ordered: { label: 'Ordered', classes: 'bg-indigo-100/80 text-indigo-950 ring-indigo-500/25' },
    rejected: { label: 'Rejected', classes: 'bg-rose-100 text-rose-900 ring-rose-500/25' },
    voided: { label: 'Voided', classes: 'bg-rose-100 text-rose-900 ring-rose-500/25' },
    failed: { label: 'Failed', classes: 'bg-rose-100 text-rose-900 ring-rose-500/25' },
    partially_paid: { label: 'Partially Paid', classes: 'bg-amber-100/80 text-amber-950 ring-amber-500/25' },
    maintenance: { label: 'Maintenance', classes: 'bg-orange-100 text-orange-950 ring-orange-500/25' },
    overdue: { label: 'Overdue', classes: 'bg-rose-100 text-rose-900 ring-rose-500/25' },
    unpaid: { label: 'Unpaid', classes: 'bg-rose-100 text-rose-900 ring-rose-500/25' },
    damaged: { label: 'Damaged', classes: 'bg-rose-100 text-rose-900 ring-rose-500/25' },
    lost: { label: 'Lost', classes: 'bg-rose-200 text-rose-950 ring-rose-600/30' },
    suspended: { label: 'Suspended', classes: 'bg-rose-100 text-rose-900 ring-rose-500/25' },
    inactive: { label: 'Inactive', classes: 'bg-[#efefef] text-[#6a6e6e] ring-black/10' },
    expired: { label: 'Expired', classes: 'bg-[#efefef] text-[#6a6e6e] ring-black/10' },
    cancelled: { label: 'Cancelled', classes: 'bg-[#efefef] text-[#6a6e6e] ring-black/10' },
    waived: { label: 'Waived', classes: 'bg-[#ffbcfc]/45 text-[#0b0b0c] ring-fuchsia-500/25' },
    archived: { label: 'Archived', classes: 'bg-neutral-200 text-neutral-700 ring-neutral-500/20' },
    admin: { label: 'Admin', classes: 'bg-[#0b0b0c] text-[#9efc65] ring-[#0b0b0c]' },
    librarian: { label: 'Librarian', classes: 'bg-[#122020] text-white ring-[#122020]' },
    member: { label: 'Member', classes: 'bg-[#f0f0f0] text-[#0b0b0c] ring-black/10' },
  };

  return (
    map[key] || {
      label: props.status ? String(props.status).replace(/_/g, ' ') : 'Unknown',
      classes: 'bg-[#f0f0f0] text-[#0b0b0c] ring-black/10 capitalize',
    }
  );
});
</script>

<template>
  <span
    class="inline-flex items-center rounded-full px-2.5 py-0.5 text-[11px] font-semibold ring-1 ring-inset whitespace-nowrap"
    :class="badgeConfig.classes"
  >
    {{ badgeConfig.label }}
  </span>
</template>
