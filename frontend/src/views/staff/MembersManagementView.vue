<script setup lang="ts">
import { computed, onBeforeUnmount, onMounted, reactive, ref, watch } from 'vue';
import { libraryApi } from '@/services/api/library.api';
import { useAuthStore } from '@/stores/auth.store';
import { useToastStore } from '@/stores/toast.store';
import { useStaffBadgesStore } from '@/stores/staffBadges.store';
import { useFormatters } from '@/composables/useFormatters';
import StatusBadge from '@/components/ui/StatusBadge.vue';
import BaseModal from '@/components/ui/BaseModal.vue';
import CustomSelect from '@/components/ui/CustomSelect.vue';
import WavyText from '@/components/ui/WavyText.vue';
import PaginationBar from '@/components/shared/PaginationBar.vue';
import TableSkeletonRows from '@/components/ui/TableSkeletonRows.vue';
import EmptyState from '@/components/ui/EmptyState.vue';
import LoadingSpinner from '@/components/ui/LoadingSpinner.vue';
import type { MemberSummary } from '@/types/library';

const authStore = useAuthStore();
const toastStore = useToastStore();
const staffBadgesStore = useStaffBadgesStore();
const { formatCurrency, formatDateTime } = useFormatters();
const autoFocusScanner = computed(
  () => authStore.user?.preferences?.desk_auto_focus_scanner !== false
);
const searchInputRef = ref<HTMLInputElement | null>(null);
const members = ref<any[]>([]);
const meta = ref<any>(null);
const loading = ref(true);
const loadError = ref<string | null>(null);
const approvingId = ref<number | null>(null);
const resendingId = ref<number | null>(null);

const membershipFilterOptions = [
  { value: '', label: 'All Statuses' },
  { value: 'pending', label: 'Pending Approval' },
  { value: 'active', label: 'Active' },
  { value: 'inactive', label: 'Inactive' },
  { value: 'suspended', label: 'Suspended' },
  { value: 'expired', label: 'Expired' },
  { value: 'rejected', label: 'Rejected' },
];
const membershipFormOptions = [
  { value: 'active', label: 'Active' },
  { value: 'inactive', label: 'Inactive' },
  { value: 'suspended', label: 'Suspended' },
  { value: 'expired', label: 'Expired' },
];

const filters = reactive({
  search: '',
  membership_status: '',
  page: 1,
});

const hasActiveFilters = computed(() => Boolean(filters.search.trim() || filters.membership_status));

let searchTimer: ReturnType<typeof setTimeout> | null = null;
watch(
  () => filters.search,
  () => {
    if (searchTimer) clearTimeout(searchTimer);
    searchTimer = setTimeout(() => {
      loadMembers(1);
    }, 300);
  }
);

const modalOpen = ref(false);
const editingMember = ref<any>(null);
const saving = ref(false);
const showPassword = ref(false);
const detailOpen = ref(false);
const detailLoading = ref(false);
const memberDetail = ref<MemberSummary | null>(null);
const rejectOpen = ref(false);
const rejectingMember = ref<any>(null);
const rejectReason = ref('');
const formErrors = ref<Record<string, string[]>>({});
const form = reactive({
  email: '',
  password: '',
  student_id: '',
  first_name: '',
  last_name: '',
  contact_number: '',
  address: '',
  course: '',
  year_level: '',
  membership_status: 'active',
});

async function loadMembers(page = 1) {
  filters.page = page;
  loading.value = true;
  loadError.value = null;
  try {
    const res = await libraryApi.getMembers(filters);
    members.value = res.data || [];
    meta.value = res.meta || null;
  } catch (err: any) {
    const message = err.message || 'Unable to load members.';
    loadError.value = message;
    toastStore.error(message);
  } finally {
    loading.value = false;
  }
}

function resetFilters() {
  if (searchTimer) clearTimeout(searchTimer);
  filters.search = '';
  filters.membership_status = '';
  loadMembers(1);
}

function togglePendingFilter() {
  filters.membership_status = filters.membership_status === 'pending' ? '' : 'pending';
  loadMembers(1);
}

function openCreate() {
  editingMember.value = null;
  formErrors.value = {};
  showPassword.value = false;
  form.email = '';
  form.password = '';
  form.student_id = `STU-2026-${Math.floor(10000 + Math.random() * 90000)}`;
  form.first_name = '';
  form.last_name = '';
  form.contact_number = '';
  form.address = '';
  form.course = 'BS Information Technology';
  form.year_level = '3rd Year';
  form.membership_status = 'active';
  modalOpen.value = true;
}

function openEdit(member: any) {
  editingMember.value = member;
  formErrors.value = {};
  showPassword.value = false;
  form.email = member.user?.email || '';
  form.password = '';
  form.student_id = member.student_id || '';
  form.first_name = member.first_name;
  form.last_name = member.last_name;
  form.contact_number = member.contact_number;
  form.address = member.address;
  form.course = member.course || '';
  form.year_level = member.year_level || '';
  form.membership_status = member.membership_status;
  modalOpen.value = true;
}

async function saveMember() {
  saving.value = true;
  formErrors.value = {};
  try {
    const payload: Record<string, unknown> = { ...form };
    if (!payload.password) delete payload.password;
    if (editingMember.value?.membership_status === 'pending') {
      delete payload.membership_status;
    }

    const emailChanged =
      Boolean(editingMember.value) &&
      form.email.trim().toLowerCase() !== (editingMember.value?.user?.email || '').trim().toLowerCase();

    if (editingMember.value) {
      await libraryApi.updateMember(editingMember.value.id, payload);
      toastStore.success(
        emailChanged
          ? 'Member profile updated. A verification email has been sent to the new address.'
          : 'Member profile updated.'
      );
    } else {
      await libraryApi.createMember(payload);
      toastStore.success('Member registered. A verification email has been sent to their inbox.');
    }
    modalOpen.value = false;
    await Promise.all([loadMembers(filters.page), staffBadgesStore.fetchCounts()]);
  } catch (err: any) {
    formErrors.value = err.validationErrors || {};
    toastStore.error(err.message);
  } finally {
    saving.value = false;
  }
}

async function openMemberDetails(member: any) {
  detailOpen.value = true;
  detailLoading.value = true;
  memberDetail.value = null;
  try {
    const res = await libraryApi.getMemberSummary(member.id);
    memberDetail.value = res.data;
  } catch (err: any) {
    toastStore.error(err.message || 'Unable to load member summary.');
    detailOpen.value = false;
  } finally {
    detailLoading.value = false;
  }
}

async function handleApprove(member: any) {
  approvingId.value = member.id;
  try {
    await libraryApi.approveMember(member.id);
    toastStore.success(`Approved membership for ${member.full_name}.`);
    await Promise.all([loadMembers(filters.page), staffBadgesStore.fetchCounts()]);
  } catch (err: any) {
    toastStore.error(err.message || 'Unable to approve member.');
  } finally {
    approvingId.value = null;
  }
}

async function handleResendVerification(member: any) {
  resendingId.value = member.id;
  try {
    const res = await libraryApi.resendMemberVerification(member.id);
    toastStore.success(res.message || 'Verification email sent.');
  } catch (err: any) {
    toastStore.error(err.message || 'Unable to resend verification email.');
  } finally {
    resendingId.value = null;
  }
}

function openRejectModal(member: any) {
  rejectingMember.value = member;
  rejectReason.value = '';
  rejectOpen.value = true;
}

async function submitReject() {
  if (!rejectingMember.value) return;
  saving.value = true;
  try {
    await libraryApi.rejectMember(rejectingMember.value.id, { reason: rejectReason.value || undefined });
    toastStore.success(`Declined membership application for ${rejectingMember.value.full_name}.`);
    rejectOpen.value = false;
    await Promise.all([loadMembers(filters.page), staffBadgesStore.fetchCounts()]);
  } catch (err: any) {
    toastStore.error(err.message || 'Unable to reject application.');
  } finally {
    saving.value = false;
  }
}

onMounted(() => {
  loadMembers(1);
  staffBadgesStore.fetchCounts();
  if (autoFocusScanner.value) {
    searchInputRef.value?.focus({ preventScroll: true });
  }
});
onBeforeUnmount(() => {
  if (searchTimer) clearTimeout(searchTimer);
});
</script>

<template>
  <div class="space-y-5">
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
      <div>
        <h2 class="font-display text-2xl font-semibold text-ink">Member Registration &amp; Management</h2>
        <p class="text-sm text-ink-muted">Register library members, update student details, and manage active or suspended membership status.</p>
      </div>
      <button
        type="button"
        class="btn-overtake-dark px-5 py-2.5 text-xs self-start sm:self-auto"
        @click="openCreate"
      >
        <WavyText text="+ Register New Member" />
      </button>
    </div>

    <div class="card-editorial p-4 flex flex-wrap gap-3">
      <input
        ref="searchInputRef"
        v-model="filters.search"
        type="search"
        aria-label="Search members by number, student ID, name, or email"
        placeholder="Search member #, student ID, name, or email..."
        class="w-full sm:w-auto sm:flex-1 sm:min-w-55 rounded-xl border border-black/14 bg-surface/50 focus:bg-white focus:border-ink px-3.5 py-2 text-sm focus:outline-none"
        @keyup.enter="loadMembers(1)"
      />
      <CustomSelect
        v-model="filters.membership_status"
        :options="membershipFilterOptions"
        aria-label="Filter by membership status"
        min-width="sm:min-w-43.75"
        @change="loadMembers(1)"
      />
      <button
        v-if="staffBadgesStore.pendingMembers > 0"
        type="button"
        class="inline-flex items-center gap-2 rounded-full border px-3.5 py-2 text-xs font-semibold whitespace-nowrap shrink-0 transition-colors cursor-pointer"
        :class="
          filters.membership_status === 'pending'
            ? 'bg-ink text-lime border-ink'
            : 'bg-amber-50 text-amber-900 border-amber-200 hover:bg-amber-100'
        "
        @click="togglePendingFilter"
      >
        <span
          class="w-2 h-2 rounded-full shrink-0"
          :class="filters.membership_status === 'pending' ? 'bg-lime' : 'bg-amber-500'"
        />
        <span>{{ staffBadgesStore.pendingMembers }} Pending {{ staffBadgesStore.pendingMembers === 1 ? 'Approval' : 'Approvals' }}</span>
      </button>
      <button
        v-if="hasActiveFilters"
        type="button"
        class="btn-overtake-outline px-4 py-2 text-xs"
        @click="resetFilters"
      >
        Reset
      </button>
      <button type="button" class="btn-overtake-dark px-5 py-2 text-xs" @click="loadMembers(1)">
        Search
      </button>
    </div>

    <div class="card-editorial overflow-hidden">
      <div class="overflow-x-auto">
        <table class="w-full min-w-230 text-left border-collapse text-sm">
          <thead>
            <tr class="border-b border-black/[0.07] bg-[#fafafa] text-[11px] font-semibold uppercase tracking-wider text-ink-muted">
              <th class="px-4 py-3.5 whitespace-nowrap">Member # / Student ID</th>
              <th class="px-4 py-3.5 whitespace-nowrap">Name &amp; Email</th>
              <th class="px-4 py-3.5 whitespace-nowrap">Course &amp; Year</th>
              <th class="px-4 py-3.5 whitespace-nowrap">Active Loans</th>
              <th class="px-4 py-3.5 whitespace-nowrap">Status</th>
              <th class="px-4 py-3.5 text-right whitespace-nowrap">Actions</th>
            </tr>
          </thead>
          <tbody class="divide-y divide-black/6">
            <TableSkeletonRows v-if="loading" :columns="6" :rows="6" />
            <tr v-else-if="loadError">
              <td colspan="6" class="p-4">
                <EmptyState
                  variant="error"
                  compact
                  title="Failed to load members"
                  :description="loadError"
                  action-label="Retry"
                  @action="loadMembers(filters.page)"
                />
              </td>
            </tr>
            <tr v-else-if="!members.length">
              <td colspan="6" class="p-4">
                <EmptyState
                  compact
                  title="No members found"
                  :description="hasActiveFilters ? 'Try clearing your search or status filters.' : 'Register a new library member to begin circulation.'"
                  :action-label="hasActiveFilters ? 'Clear Filters' : undefined"
                  @action="resetFilters"
                />
              </td>
            </tr>
            <template v-else>
              <tr v-for="m in members" :key="m.id" class="hover:bg-surface/60 transition-colors">
                <td class="px-4 py-3 whitespace-nowrap">
                  <div class="font-mono font-semibold text-ink">{{ m.member_number }}</div>
                  <div class="text-xs font-mono text-ink-muted">{{ m.student_id || '—' }}</div>
                </td>
                <td class="px-4 py-3">
                  <div class="font-semibold text-ink">{{ m.full_name }}</div>
                  <div class="text-xs text-ink-muted">{{ m.user?.email }} &middot; {{ m.contact_number }}</div>
                </td>
                <td class="px-4 py-3 text-xs text-ink-muted">{{ m.course || '—' }} ({{ m.year_level || '—' }})</td>
                <td class="px-4 py-3 font-semibold text-ink">{{ m.active_borrowings_count ?? 0 }}</td>
                <td class="px-4 py-3">
                  <StatusBadge :status="m.membership_status" />
                  <div v-if="m.user" class="text-[11px] mt-1 whitespace-nowrap">
                    <span v-if="m.user.email_verified_at" class="text-teal-dark font-semibold">Email verified</span>
                    <span v-else class="text-amber-700 font-semibold">Email unverified</span>
                  </div>
                </td>
                <td class="px-4 py-3 text-right space-x-1.5 whitespace-nowrap">
                  <button
                    v-if="authStore.hasPermission('members.manage') && m.user && !m.user.email_verified_at"
                    type="button"
                    :disabled="resendingId === m.id"
                    class="rounded-full border border-amber-300 bg-amber-50 hover:bg-amber-100 text-amber-900 inline-flex items-center gap-1 px-3 py-1 text-xs font-semibold whitespace-nowrap disabled:opacity-50 cursor-pointer"
                    @click="handleResendVerification(m)"
                  >
                    <LoadingSpinner v-if="resendingId === m.id" size="xs" />
                    {{ resendingId === m.id ? 'Sending...' : 'Resend Verify' }}
                  </button>
                  <button
                    v-if="authStore.hasPermission('members.manage') && m.membership_status === 'pending'"
                    type="button"
                    :disabled="approvingId === m.id"
                    class="btn-overtake-lime inline-flex items-center gap-1 px-3 py-1 text-xs disabled:opacity-50"
                    @click="handleApprove(m)"
                  >
                    <LoadingSpinner v-if="approvingId === m.id" size="xs" />
                    {{ approvingId === m.id ? 'Approving...' : 'Approve' }}
                  </button>
                  <button
                    v-if="authStore.hasPermission('members.manage') && m.membership_status === 'pending'"
                    type="button"
                    class="rounded-full border border-rose-300 text-rose-700 hover:bg-rose-50 px-3 py-1 text-xs font-semibold whitespace-nowrap cursor-pointer"
                    @click="openRejectModal(m)"
                  >
                    Reject
                  </button>
                  <button type="button" class="btn-overtake-outline px-3 py-1 text-xs" @click="openMemberDetails(m)">
                    Details
                  </button>
                  <button
                    v-if="authStore.hasPermission('members.manage')"
                    type="button"
                    class="rounded-full bg-surface hover:bg-ink hover:text-white px-3 py-1 text-xs font-semibold text-ink whitespace-nowrap transition-colors cursor-pointer"
                    @click="openEdit(m)"
                  >
                    Edit
                  </button>
                </td>
              </tr>
            </template>
          </tbody>
        </table>
      </div>
      <PaginationBar :meta="meta" @change="loadMembers" />
    </div>

    <BaseModal
      :open="modalOpen"
      :title="editingMember ? `Edit Member ${editingMember.member_number}` : 'Register Library Member'"
      max-width="max-w-xl"
      @close="modalOpen = false"
    >
      <form class="space-y-4" @submit.prevent="saveMember">
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
          <div>
            <label for="member-first-name" class="block text-xs font-semibold text-ink mb-1">First Name</label>
            <input id="member-first-name" v-model="form.first_name" type="text" required class="w-full rounded-xl border border-black/14 bg-surface/50 focus:bg-white focus:border-ink px-3.5 py-2 text-sm focus:outline-none" />
            <p v-if="formErrors.first_name" class="text-xs text-rose-600 mt-1">{{ formErrors.first_name[0] }}</p>
          </div>
          <div>
            <label for="member-last-name" class="block text-xs font-semibold text-ink mb-1">Last Name</label>
            <input id="member-last-name" v-model="form.last_name" type="text" required class="w-full rounded-xl border border-black/14 bg-surface/50 focus:bg-white focus:border-ink px-3.5 py-2 text-sm focus:outline-none" />
            <p v-if="formErrors.last_name" class="text-xs text-rose-600 mt-1">{{ formErrors.last_name[0] }}</p>
          </div>
          <div>
            <label for="member-email" class="block text-xs font-semibold text-ink mb-1">Email Address</label>
            <input id="member-email" v-model="form.email" type="email" required class="w-full rounded-xl border border-black/14 bg-surface/50 focus:bg-white focus:border-ink px-3.5 py-2 text-sm focus:outline-none" />
            <p v-if="formErrors.email" class="text-xs text-rose-600 mt-1">{{ formErrors.email[0] }}</p>
          </div>
          <div>
            <label for="member-student-id" class="block text-xs font-semibold text-ink mb-1">Student / Faculty ID</label>
            <input id="member-student-id" v-model="form.student_id" type="text" class="w-full rounded-xl border border-black/14 bg-surface/50 focus:bg-white focus:border-ink px-3.5 py-2 text-sm focus:outline-none" />
            <p v-if="formErrors.student_id" class="text-xs text-rose-600 mt-1">{{ formErrors.student_id[0] }}</p>
          </div>
          <div v-if="!editingMember" class="sm:col-span-2">
            <label for="member-password" class="block text-xs font-semibold text-ink mb-1">Initial Account Password (optional)</label>
            <div class="relative">
              <input
                id="member-password"
                v-model="form.password"
                :type="showPassword ? 'text' : 'password'"
                minlength="8"
                placeholder="Leave blank to auto-generate a secure password"
                class="w-full rounded-xl border border-black/14 bg-surface/50 focus:bg-white focus:border-ink pl-3.5 pr-10 py-2 text-sm focus:outline-none"
              />
              <button
                type="button"
                :aria-label="showPassword ? 'Hide password' : 'Show password'"
                class="absolute inset-y-0 right-0 flex items-center pr-3 text-ink-muted hover:text-ink transition-colors cursor-pointer"
                @click="showPassword = !showPassword"
              >
                <svg
                  v-if="!showPassword"
                  xmlns="http://www.w3.org/2000/svg"
                  fill="none"
                  viewBox="0 0 24 24"
                  stroke-width="1.8"
                  stroke="currentColor"
                  class="w-4 h-4"
                >
                  <path stroke-linecap="round" stroke-linejoin="round" d="M2.036 12.322a1.012 1.012 0 0 1 0-.639C3.423 7.51 7.36 4.5 12 4.5c4.638 0 8.573 3.007 9.963 7.178.07.207.07.431 0 .639C20.577 16.49 16.64 19.5 12 19.5c-4.638 0-8.573-3.007-9.963-7.178Z" />
                  <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 1 1-6 0 3 3 0 0 1 6 0Z" />
                </svg>
                <svg
                  v-else
                  xmlns="http://www.w3.org/2000/svg"
                  fill="none"
                  viewBox="0 0 24 24"
                  stroke-width="1.8"
                  stroke="currentColor"
                  class="w-4 h-4"
                >
                  <path stroke-linecap="round" stroke-linejoin="round" d="M3.98 8.223A10.477 10.477 0 0 0 1.934 12C3.226 16.338 7.244 19.5 12 19.5c.993 0 1.953-.138 2.863-.395M6.228 6.228A10.451 10.451 0 0 1 12 4.5c4.756 0 8.773 3.162 10.065 7.498a10.522 10.522 0 0 1-4.293 5.774M6.228 6.228 3 3m3.228 3.228 3.65 3.65m7.894 7.894L21 21m-3.228-3.228-3.65-3.65m0 0a3 3 0 1 0-4.243-4.243m4.242 4.242L9.88 9.88" />
                </svg>
              </button>
            </div>
            <p v-if="formErrors.password" class="text-xs text-rose-600 mt-1">{{ formErrors.password[0] }}</p>
          </div>
          <div>
            <label for="member-contact" class="block text-xs font-semibold text-ink mb-1">Contact Number</label>
            <input id="member-contact" v-model="form.contact_number" type="text" required class="w-full rounded-xl border border-black/14 bg-surface/50 focus:bg-white focus:border-ink px-3.5 py-2 text-sm focus:outline-none" />
            <p v-if="formErrors.contact_number" class="text-xs text-rose-600 mt-1">{{ formErrors.contact_number[0] }}</p>
          </div>
          <div>
            <span class="block text-xs font-semibold text-ink mb-1">Membership Status</span>
            <div
              v-if="editingMember?.membership_status === 'pending'"
              class="rounded-xl border border-amber-200 bg-amber-50 px-3.5 py-2 text-xs font-medium text-amber-900"
            >
              Pending — use Approve or Reject from the table after email verification.
            </div>
            <CustomSelect
              v-else
              v-model="form.membership_status"
              :options="membershipFormOptions"
              min-width="w-full"
              aria-label="Membership status"
            />
            <p v-if="formErrors.membership_status" class="text-xs text-rose-600 mt-1">{{ formErrors.membership_status[0] }}</p>
          </div>
          <div>
            <label for="member-course" class="block text-xs font-semibold text-ink mb-1">Course / Department</label>
            <input id="member-course" v-model="form.course" type="text" class="w-full rounded-xl border border-black/14 bg-surface/50 focus:bg-white focus:border-ink px-3.5 py-2 text-sm focus:outline-none" />
            <p v-if="formErrors.course" class="text-xs text-rose-600 mt-1">{{ formErrors.course[0] }}</p>
          </div>
          <div>
            <label for="member-year" class="block text-xs font-semibold text-ink mb-1">Year Level</label>
            <input id="member-year" v-model="form.year_level" type="text" class="w-full rounded-xl border border-black/14 bg-surface/50 focus:bg-white focus:border-ink px-3.5 py-2 text-sm focus:outline-none" />
            <p v-if="formErrors.year_level" class="text-xs text-rose-600 mt-1">{{ formErrors.year_level[0] }}</p>
          </div>
          <div class="sm:col-span-2">
            <label for="member-address" class="block text-xs font-semibold text-ink mb-1">Address</label>
            <input id="member-address" v-model="form.address" type="text" required class="w-full rounded-xl border border-black/14 bg-surface/50 focus:bg-white focus:border-ink px-3.5 py-2 text-sm focus:outline-none" />
            <p v-if="formErrors.address" class="text-xs text-rose-600 mt-1">{{ formErrors.address[0] }}</p>
          </div>
        </div>
        <div class="flex flex-wrap justify-end gap-2">
          <button type="button" class="btn-overtake-outline px-4 py-2 text-xs" @click="modalOpen = false">
            Cancel
          </button>
          <button type="submit" :disabled="saving" class="btn-overtake-dark inline-flex items-center gap-1.5 px-5 py-2 text-xs disabled:opacity-50">
            <LoadingSpinner v-if="saving" size="xs" />
            {{ saving ? 'Saving...' : 'Save Member' }}
          </button>
        </div>
      </form>
    </BaseModal>

    <!-- Reject Pending Application Modal -->
    <BaseModal :open="rejectOpen" title="Decline Membership Application" @close="rejectOpen = false">
      <form class="space-y-4" @submit.prevent="submitReject">
        <p v-if="rejectingMember" class="text-xs text-ink-muted">
          Declining <strong class="text-ink">{{ rejectingMember.full_name }}</strong> ({{ rejectingMember.user?.email }}). An update email will be sent to the applicant.
        </p>
        <div>
          <label for="member-reject-reason" class="block text-xs font-semibold text-ink mb-1">Optional Reason / Notes</label>
          <textarea id="member-reject-reason" v-model="rejectReason" rows="3" placeholder="e.g. Unverifiable student ID or incomplete address." class="w-full rounded-xl border border-black/14 bg-surface/50 focus:bg-white focus:border-ink px-3.5 py-2 text-sm focus:outline-none" />
        </div>
        <div class="flex flex-wrap justify-end gap-2">
          <button type="button" class="btn-overtake-outline px-4 py-2 text-xs" @click="rejectOpen = false">
            Cancel
          </button>
          <button type="submit" :disabled="saving" class="inline-flex items-center gap-1.5 rounded-full bg-rose-600 hover:bg-rose-700 text-white px-5 py-2 text-xs font-semibold whitespace-nowrap disabled:opacity-50 cursor-pointer">
            <LoadingSpinner v-if="saving" size="xs" />
            {{ saving ? 'Declining...' : 'Confirm Decline' }}
          </button>
        </div>
      </form>
    </BaseModal>

    <!-- Member Detail Drawer / Modal -->
    <BaseModal
      :open="detailOpen"
      :title="memberDetail ? `Member Profile — ${memberDetail.member.full_name}` : 'Member Profile Summary'"
      max-width="max-w-3xl"
      @close="detailOpen = false"
    >
      <div v-if="detailLoading" class="space-y-5">
        <div class="grid grid-cols-2 sm:grid-cols-4 gap-3">
          <div v-for="n in 4" :key="n" class="rounded-2xl bg-surface border border-black/8 p-3.5 space-y-2">
            <div class="h-2.5 w-16 rounded-full skeleton-shimmer" />
            <div class="h-5 w-24 rounded-full skeleton-shimmer" />
          </div>
        </div>
        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
          <div v-for="n in 2" :key="n" class="rounded-2xl border border-black/8 p-4 space-y-3">
            <div class="h-3 w-28 rounded-full skeleton-shimmer" />
            <div class="h-10 w-full rounded-xl skeleton-shimmer" />
            <div class="h-10 w-full rounded-xl skeleton-shimmer" />
          </div>
        </div>
      </div>
      <div v-else-if="memberDetail" class="space-y-5 text-xs">
        <div class="grid grid-cols-2 sm:grid-cols-4 gap-3">
          <div class="rounded-2xl bg-surface border border-black/8 p-3.5 min-w-0">
            <div class="text-ink-muted uppercase text-[10px] font-bold">Member #</div>
            <div class="font-mono font-bold text-ink mt-0.5 break-all">{{ memberDetail.member.member_number }}</div>
          </div>
          <div class="rounded-2xl bg-surface border border-black/8 p-3.5">
            <div class="text-ink-muted uppercase text-[10px] font-bold">Status</div>
            <div class="mt-0.5"><StatusBadge :status="memberDetail.member.membership_status" /></div>
          </div>
          <div class="rounded-2xl bg-surface border border-black/8 p-3.5">
            <div class="text-ink-muted uppercase text-[10px] font-bold">Active Loans</div>
            <div class="text-base font-extrabold text-ink mt-0.5">{{ memberDetail.active_borrowings.length }}</div>
          </div>
          <div class="rounded-2xl bg-rose-50 border border-rose-200 p-3.5">
            <div class="text-rose-700 uppercase text-[10px] font-bold">Unpaid Fines</div>
            <div class="text-base font-extrabold text-rose-700 mt-0.5">{{ formatCurrency(memberDetail.unpaid_fines_total) }}</div>
          </div>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
          <div class="rounded-2xl border border-black/8 p-4 space-y-2">
            <h4 class="font-bold uppercase tracking-wider text-ink-muted text-[11px]">Active Loans</h4>
            <div v-if="!memberDetail.active_borrowings.length" class="text-ink-muted">No open borrowings.</div>
            <div v-for="loan in memberDetail.active_borrowings" :key="loan.id" class="border-t border-black/6 pt-2 first:border-t-0 first:pt-0">
              <div class="font-semibold text-ink">{{ loan.copy?.book?.title }}</div>
              <div class="text-ink-muted flex flex-wrap items-center justify-between gap-2 mt-0.5">
                <span>Due: {{ formatDateTime(loan.due_date) }}</span>
                <StatusBadge :status="loan.status" />
              </div>
            </div>
          </div>

          <div class="rounded-2xl border border-black/8 p-4 space-y-2">
            <h4 class="font-bold uppercase tracking-wider text-ink-muted text-[11px]">Reservations</h4>
            <div v-if="!memberDetail.reservations.length" class="text-ink-muted">No reservation records.</div>
            <div v-for="res in memberDetail.reservations" :key="res.id" class="border-t border-black/6 pt-2 first:border-t-0 first:pt-0">
              <div class="font-semibold text-ink">{{ res.book?.title }}</div>
              <div class="text-ink-muted flex flex-wrap items-center justify-between gap-2 mt-0.5">
                <span>Queue #{{ res.queue_position }}</span>
                <StatusBadge :status="res.status" />
              </div>
            </div>
          </div>
        </div>

        <div class="rounded-2xl border border-black/8 p-4 space-y-2">
          <h4 class="font-bold uppercase tracking-wider text-ink-muted text-[11px]">Fines Ledger ({{ memberDetail.fines.length }})</h4>
          <div v-if="!memberDetail.fines.length" class="text-ink-muted">No fines on record.</div>
          <div v-for="fine in memberDetail.fines" :key="fine.id" class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 border-t border-black/6 pt-2 first:border-t-0 first:pt-0">
            <div class="min-w-0">
              <span class="font-semibold capitalize text-ink">{{ fine.reason }} Fine</span>
              <span class="text-ink-muted"> &middot; {{ fine.borrowing?.copy?.book?.title || 'Loan #' + fine.borrowing_id }}</span>
            </div>
            <div class="flex items-center gap-3 shrink-0">
              <span class="font-bold text-ink whitespace-nowrap">Due: {{ formatCurrency(fine.remaining_balance) }}</span>
              <StatusBadge :status="fine.status" />
            </div>
          </div>
        </div>
      </div>
    </BaseModal>
  </div>
</template>
