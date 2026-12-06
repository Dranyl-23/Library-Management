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
    active: { label: 'Active', classes: 'bg-emerald-50 text-emerald-700 ring-emerald-600/20' },
    available: { label: 'Available', classes: 'bg-emerald-50 text-emerald-700 ring-emerald-600/20' },
    paid: { label: 'Paid', classes: 'bg-emerald-50 text-emerald-700 ring-emerald-600/20' },
    completed: { label: 'Completed', classes: 'bg-emerald-50 text-emerald-700 ring-emerald-600/20' },
    fulfilled: { label: 'Fulfilled', classes: 'bg-emerald-50 text-emerald-700 ring-emerald-600/20' },
    returned: { label: 'Returned', classes: 'bg-slate-100 text-slate-700 ring-slate-500/20' },
    new: { label: 'New', classes: 'bg-sky-50 text-sky-700 ring-sky-600/20' },
    good: { label: 'Good', classes: 'bg-teal-50 text-teal-700 ring-teal-600/20' },
    fair: { label: 'Fair', classes: 'bg-amber-50 text-amber-700 ring-amber-600/20' },
    borrowed: { label: 'Borrowed', classes: 'bg-indigo-50 text-indigo-700 ring-indigo-600/20' },
    ready_for_pickup: { label: 'Ready for Pickup', classes: 'bg-indigo-50 text-indigo-700 ring-indigo-600/20' },
    reserved_hold: { label: 'Reserved Hold', classes: 'bg-purple-50 text-purple-700 ring-purple-600/20' },
    pending: { label: 'Pending', classes: 'bg-amber-50 text-amber-700 ring-amber-600/20' },
    approved: { label: 'Approved', classes: 'bg-sky-50 text-sky-700 ring-sky-600/20' },
    ordered: { label: 'Ordered', classes: 'bg-indigo-50 text-indigo-700 ring-indigo-600/20' },
    received: { label: 'Received', classes: 'bg-emerald-50 text-emerald-700 ring-emerald-600/20' },
    rejected: { label: 'Rejected', classes: 'bg-rose-50 text-rose-700 ring-rose-600/20' },
    voided: { label: 'Voided', classes: 'bg-rose-50 text-rose-700 ring-rose-600/20' },
    failed: { label: 'Failed', classes: 'bg-rose-50 text-rose-700 ring-rose-600/20' },
    partially_paid: { label: 'Partially Paid', classes: 'bg-amber-50 text-amber-700 ring-amber-600/20' },
    maintenance: { label: 'Maintenance', classes: 'bg-orange-50 text-orange-700 ring-orange-600/20' },
    overdue: { label: 'Overdue', classes: 'bg-rose-50 text-rose-700 ring-rose-600/20' },
    unpaid: { label: 'Unpaid', classes: 'bg-rose-50 text-rose-700 ring-rose-600/20' },
    damaged: { label: 'Damaged', classes: 'bg-rose-50 text-rose-700 ring-rose-600/20' },
    lost: { label: 'Lost', classes: 'bg-rose-100 text-rose-800 ring-rose-700/20' },
    suspended: { label: 'Suspended', classes: 'bg-rose-50 text-rose-700 ring-rose-600/20' },
    inactive: { label: 'Inactive', classes: 'bg-slate-100 text-slate-600 ring-slate-500/20' },
    expired: { label: 'Expired', classes: 'bg-slate-100 text-slate-600 ring-slate-500/20' },
    cancelled: { label: 'Cancelled', classes: 'bg-slate-100 text-slate-600 ring-slate-500/20' },
    waived: { label: 'Waived', classes: 'bg-purple-50 text-purple-700 ring-purple-600/20' },
    archived: { label: 'Archived', classes: 'bg-slate-200 text-slate-700 ring-slate-600/20' },
  };

  return (
    map[key] || {
      label: props.status ? String(props.status).replace(/_/g, ' ') : 'Unknown',
      classes: 'bg-slate-100 text-slate-700 ring-slate-500/20 capitalize',
    }
  );
});
</script>

<template>
  <span
    class="inline-flex items-center rounded-md px-2.5 py-0.5 text-xs font-medium ring-1 ring-inset"
    :class="badgeConfig.classes"
  >
    {{ badgeConfig.label }}
  </span>
</template>
