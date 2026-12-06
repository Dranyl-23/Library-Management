<script setup lang="ts">
import { onMounted, reactive, ref } from 'vue';
import { libraryApi } from '@/services/api/library.api';
import { useToastStore } from '@/stores/toast.store';
import { useFormatters } from '@/composables/useFormatters';
import StatusBadge from '@/components/ui/StatusBadge.vue';
import BaseModal from '@/components/ui/BaseModal.vue';
import CustomSelect from '@/components/ui/CustomSelect.vue';
import WavyText from '@/components/ui/WavyText.vue';
import PaginationBar from '@/components/shared/PaginationBar.vue';
import type { MemberSummary } from '@/types/library';

const toastStore = useToastStore();
const { formatCurrency, formatDateTime } = useFormatters();
const members = ref<any[]>([]);
const meta = ref<any>(null);
const loading = ref(true);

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
  try {
    const res = await libraryApi.getMembers(filters);
    members.value = res.data || [];
    meta.value = res.meta || null;
  } catch (err: any) {
    toastStore.error(err.message);
  } finally {
    loading.value = false;
  }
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

    if (editingMember.value) {
      await libraryApi.updateMember(editingMember.value.id, payload);
      toastStore.success('Member profile updated.');
    } else {
      await libraryApi.createMember(payload);
      toastStore.success('Member registered successfully.');
    }
    modalOpen.value = false;
    await loadMembers(filters.page);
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
  try {
    await libraryApi.approveMember(member.id);
    toastStore.success(`Approved membership for ${member.full_name}.`);
    await loadMembers(filters.page);
  } catch (err: any) {
    toastStore.error(err.message || 'Unable to approve member.');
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
    await loadMembers(filters.page);
  } catch (err: any) {
    toastStore.error(err.message || 'Unable to reject application.');
  } finally {
    saving.value = false;
  }
}

onMounted(() => loadMembers(1));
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
        v-model="filters.search"
        type="search"
        placeholder="Search member #, student ID, name, or email..."
        class="flex-1 min-w-55 rounded-xl border border-black/14 bg-surface/50 focus:bg-white focus:border-ink px-3.5 py-2 text-sm focus:outline-none"
        @keyup.enter="loadMembers(1)"
      />
      <CustomSelect
        v-model="filters.membership_status"
        :options="membershipFilterOptions"
        aria-label="Filter by membership status"
        min-width="min-w-43.75"
        @change="loadMembers(1)"
      />
      <button type="button" class="btn-overtake-dark px-5 py-2 text-xs" @click="loadMembers(1)">
        Search
      </button>
    </div>

    <div class="card-editorial overflow-hidden">
      <div class="overflow-x-auto">
        <table class="w-full text-left border-collapse text-sm">
          <thead>
            <tr class="border-b border-black/[0.07] bg-[#fafafa] text-[11px] font-semibold uppercase tracking-wider text-ink-muted">
              <th class="px-4 py-3.5">Member # / Student ID</th>
              <th class="px-4 py-3.5">Name &amp; Email</th>
              <th class="px-4 py-3.5">Course &amp; Year</th>
              <th class="px-4 py-3.5">Active Loans</th>
              <th class="px-4 py-3.5">Status</th>
              <th class="px-4 py-3.5 text-right">Actions</th>
            </tr>
          </thead>
          <tbody class="divide-y divide-black/6">
            <tr v-if="loading">
              <td colspan="6" class="px-4 py-8 text-center text-ink-muted">Loading members...</td>
            </tr>
            <tr v-else-if="!members.length">
              <td colspan="6" class="px-4 py-8 text-center text-ink-muted">No members found.</td>
            </tr>
            <tr v-for="m in members" :key="m.id" class="hover:bg-surface/60 transition-colors">
              <td class="px-4 py-3">
                <div class="font-mono font-semibold text-ink">{{ m.member_number }}</div>
                <div class="text-xs font-mono text-ink-muted">{{ m.student_id || '—' }}</div>
              </td>
              <td class="px-4 py-3">
                <div class="font-semibold text-ink">{{ m.full_name }}</div>
                <div class="text-xs text-ink-muted">{{ m.user?.email }} • {{ m.contact_number }}</div>
              </td>
              <td class="px-4 py-3 text-xs text-ink-muted">{{ m.course || '—' }} ({{ m.year_level || '—' }})</td>
              <td class="px-4 py-3 font-semibold text-ink">{{ m.active_borrowings_count ?? 0 }}</td>
              <td class="px-4 py-3">
                <StatusBadge :status="m.membership_status" />
                <div v-if="m.membership_status === 'pending'" class="text-[11px] mt-1">
                  <span v-if="m.user?.email_verified_at" class="text-teal font-semibold">Email verified</span>
                  <span v-else class="text-amber-700 font-semibold">Email unverified</span>
                </div>
              </td>
              <td class="px-4 py-3 text-right space-x-1.5 whitespace-nowrap">
                <button
                  v-if="m.membership_status === 'pending'"
                  type="button"
                  class="btn-overtake-lime px-3 py-1 text-xs"
                  @click="handleApprove(m)"
                >
                  Approve
                </button>
                <button
                  v-if="m.membership_status === 'pending'"
                  type="button"
                  class="rounded-full border border-rose-300 text-rose-700 hover:bg-rose-50 px-3 py-1 text-xs font-semibold cursor-pointer"
                  @click="openRejectModal(m)"
                >
                  Reject
                </button>
                <button type="button" class="btn-overtake-outline px-3 py-1 text-xs" @click="openMemberDetails(m)">
                  Details
                </button>
                <button type="button" class="rounded-full bg-surface hover:bg-ink hover:text-white px-3 py-1 text-xs font-semibold text-ink transition-colors cursor-pointer" @click="openEdit(m)">
                  Edit
                </button>
              </td>
            </tr>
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
            <label class="block text-xs font-semibold text-slate-700 mb-1">First Name</label>
            <input v-model="form.first_name" type="text" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm" />
          </div>
          <div>
            <label class="block text-xs font-semibold text-slate-700 mb-1">Last Name</label>
            <input v-model="form.last_name" type="text" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm" />
          </div>
          <div>
            <label class="block text-xs font-semibold text-slate-700 mb-1">Email Address</label>
            <input v-model="form.email" type="email" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm" />
            <p v-if="formErrors.email" class="text-xs text-rose-600 mt-1">{{ formErrors.email[0] }}</p>
          </div>
          <div>
            <label class="block text-xs font-semibold text-slate-700 mb-1">Student / Faculty ID</label>
            <input v-model="form.student_id" type="text" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm" />
            <p v-if="formErrors.student_id" class="text-xs text-rose-600 mt-1">{{ formErrors.student_id[0] }}</p>
          </div>
          <div v-if="!editingMember" class="sm:col-span-2">
            <label class="block text-xs font-semibold text-slate-700 mb-1">Initial Account Password (optional)</label>
            <div class="relative">
              <input
                v-model="form.password"
                :type="showPassword ? 'text' : 'password'"
                minlength="8"
                placeholder="Leave blank to auto-generate a secure password"
                class="w-full rounded-lg border border-slate-300 pl-3 pr-10 py-2 text-sm"
              />
              <button
                type="button"
                :aria-label="showPassword ? 'Hide password' : 'Show password'"
                class="absolute inset-y-0 right-0 flex items-center pr-3 text-slate-400 hover:text-slate-600 transition-colors cursor-pointer"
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
            <label class="block text-xs font-semibold text-slate-700 mb-1">Contact Number</label>
            <input v-model="form.contact_number" type="text" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm" />
          </div>
          <div>
            <label class="block text-xs font-semibold text-ink mb-1">Membership Status</label>
            <CustomSelect
              v-model="form.membership_status"
              :options="membershipFormOptions"
              min-width="w-full"
              aria-label="Membership status"
            />
          </div>
          <div>
            <label class="block text-xs font-semibold text-slate-700 mb-1">Course / Department</label>
            <input v-model="form.course" type="text" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm" />
          </div>
          <div>
            <label class="block text-xs font-semibold text-slate-700 mb-1">Year Level</label>
            <input v-model="form.year_level" type="text" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm" />
          </div>
          <div class="sm:col-span-2">
            <label class="block text-xs font-semibold text-slate-700 mb-1">Address</label>
            <input v-model="form.address" type="text" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm" />
          </div>
        </div>
        <div class="flex justify-end gap-2">
          <button type="button" class="btn-overtake-outline px-4 py-2 text-xs" @click="modalOpen = false">
            Cancel
          </button>
          <button type="submit" :disabled="saving" class="btn-overtake-dark px-5 py-2 text-xs">
            {{ saving ? 'Saving...' : 'Save Member' }}
          </button>
        </div>
      </form>
    </BaseModal>

    <!-- Reject Pending Application Modal -->
    <BaseModal :open="rejectOpen" title="Decline Membership Application" @close="rejectOpen = false">
      <form class="space-y-4" @submit.prevent="submitReject">
        <p v-if="rejectingMember" class="text-xs text-slate-600">
          Declining <strong>{{ rejectingMember.full_name }}</strong> ({{ rejectingMember.user?.email }}). An update email will be sent to the applicant.
        </p>
        <div>
          <label class="block text-xs font-semibold text-slate-700 mb-1">Optional Reason / Notes</label>
          <textarea v-model="rejectReason" rows="3" placeholder="e.g. Unverifiable student ID or incomplete address." class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm" />
        </div>
        <div class="flex justify-end gap-2">
          <button type="button" class="btn-overtake-outline px-4 py-2 text-xs" @click="rejectOpen = false">
            Cancel
          </button>
          <button type="submit" :disabled="saving" class="rounded-full bg-rose-600 hover:bg-rose-700 text-white px-5 py-2 text-xs font-semibold cursor-pointer">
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
      <div v-if="detailLoading" class="py-10 text-center text-sm text-slate-400">Loading member summary...</div>
      <div v-else-if="memberDetail" class="space-y-5 text-xs">
        <div class="grid grid-cols-2 sm:grid-cols-4 gap-3">
          <div class="rounded-lg bg-slate-50 border border-slate-200 p-3">
            <div class="text-slate-400 uppercase text-[10px] font-bold">Member #</div>
            <div class="font-mono font-bold text-slate-900 mt-0.5">{{ memberDetail.member.member_number }}</div>
          </div>
          <div class="rounded-lg bg-slate-50 border border-slate-200 p-3">
            <div class="text-slate-400 uppercase text-[10px] font-bold">Status</div>
            <div class="mt-0.5"><StatusBadge :status="memberDetail.member.membership_status" /></div>
          </div>
          <div class="rounded-lg bg-slate-50 border border-slate-200 p-3">
            <div class="text-slate-400 uppercase text-[10px] font-bold">Active Loans</div>
            <div class="text-base font-extrabold text-slate-900 mt-0.5">{{ memberDetail.active_borrowings.length }}</div>
          </div>
          <div class="rounded-lg bg-rose-50 border border-rose-200 p-3">
            <div class="text-rose-500 uppercase text-[10px] font-bold">Unpaid Fines</div>
            <div class="text-base font-extrabold text-rose-700 mt-0.5">{{ formatCurrency(memberDetail.unpaid_fines_total) }}</div>
          </div>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
          <div class="rounded-lg border border-slate-200 p-3.5 space-y-2">
            <h4 class="font-bold uppercase tracking-wider text-slate-500 text-[11px]">Active Loans</h4>
            <div v-if="!memberDetail.active_borrowings.length" class="text-slate-400">No open borrowings.</div>
            <div v-for="loan in memberDetail.active_borrowings" :key="loan.id" class="border-t border-slate-100 pt-2 first:border-t-0 first:pt-0">
              <div class="font-semibold text-slate-900">{{ loan.copy?.book?.title }}</div>
              <div class="text-slate-500 flex items-center justify-between mt-0.5">
                <span>Due: {{ formatDateTime(loan.due_date) }}</span>
                <StatusBadge :status="loan.status" />
              </div>
            </div>
          </div>

          <div class="rounded-lg border border-slate-200 p-3.5 space-y-2">
            <h4 class="font-bold uppercase tracking-wider text-slate-500 text-[11px]">Reservations</h4>
            <div v-if="!memberDetail.reservations.length" class="text-slate-400">No reservation records.</div>
            <div v-for="res in memberDetail.reservations" :key="res.id" class="border-t border-slate-100 pt-2 first:border-t-0 first:pt-0">
              <div class="font-semibold text-slate-900">{{ res.book?.title }}</div>
              <div class="text-slate-500 flex items-center justify-between mt-0.5">
                <span>Queue #{{ res.queue_position }}</span>
                <StatusBadge :status="res.status" />
              </div>
            </div>
          </div>
        </div>

        <div class="rounded-lg border border-slate-200 p-3.5 space-y-2">
          <h4 class="font-bold uppercase tracking-wider text-slate-500 text-[11px]">Fines Ledger ({{ memberDetail.fines.length }})</h4>
          <div v-if="!memberDetail.fines.length" class="text-slate-400">No fines on record.</div>
          <div v-for="fine in memberDetail.fines" :key="fine.id" class="flex items-center justify-between border-t border-slate-100 pt-2 first:border-t-0 first:pt-0">
            <div>
              <span class="font-semibold capitalize text-slate-900">{{ fine.reason }} Fine</span>
              <span class="text-slate-500"> &middot; {{ fine.borrowing?.copy?.book?.title || 'Loan #' + fine.borrowing_id }}</span>
            </div>
            <div class="flex items-center gap-3">
              <span class="font-bold text-slate-900">Due: {{ formatCurrency(fine.remaining_balance) }}</span>
              <StatusBadge :status="fine.status" />
            </div>
          </div>
        </div>
      </div>
    </BaseModal>
  </div>
</template>
