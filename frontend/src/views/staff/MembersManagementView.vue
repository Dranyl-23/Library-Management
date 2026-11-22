<script setup lang="ts">
import { onMounted, reactive, ref } from 'vue';
import { libraryApi } from '@/services/api/library.api';
import { useToastStore } from '@/stores/toast.store';
import StatusBadge from '@/components/ui/StatusBadge.vue';
import BaseModal from '@/components/ui/BaseModal.vue';
import PaginationBar from '@/components/shared/PaginationBar.vue';

const toastStore = useToastStore();
const members = ref<any[]>([]);
const meta = ref<any>(null);
const loading = ref(true);

const filters = reactive({
  search: '',
  membership_status: '',
  page: 1,
});

const modalOpen = ref(false);
const editingMember = ref<any>(null);
const saving = ref(false);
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

onMounted(() => loadMembers(1));
</script>

<template>
  <div class="space-y-5">
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
      <div>
        <h2 class="text-xl font-bold text-slate-900">Member Registration & Management</h2>
        <p class="text-sm text-slate-500">Register library members, update student details, and manage active or suspended membership status.</p>
      </div>
      <button
        type="button"
        class="rounded-lg bg-gradient-to-r from-[#991B1B] to-[#7F1D1D] hover:from-[#7F1D1D] hover:to-[#631515] text-white px-4 py-2 text-xs font-semibold"
        @click="openCreate"
      >
        + Register New Member
      </button>
    </div>

    <div class="bg-white rounded-xl border border-slate-200 p-4 flex flex-wrap gap-3">
      <input
        v-model="filters.search"
        type="search"
        placeholder="Search member #, student ID, name, or email..."
        class="flex-1 min-w-[220px] rounded-lg border border-slate-300 px-3 py-1.5 text-sm"
        @keyup.enter="loadMembers(1)"
      />
      <select v-model="filters.membership_status" class="rounded-lg border border-slate-300 px-3 py-1.5 text-sm" @change="loadMembers(1)">
        <option value="">All Statuses</option>
        <option value="active">Active</option>
        <option value="inactive">Inactive</option>
        <option value="suspended">Suspended</option>
        <option value="expired">Expired</option>
      </select>
      <button type="button" class="rounded-lg bg-slate-900 text-white px-4 py-1.5 text-xs font-semibold" @click="loadMembers(1)">
        Search
      </button>
    </div>

    <div class="bg-white rounded-xl border border-slate-200 overflow-hidden">
      <div class="overflow-x-auto">
        <table class="w-full text-left border-collapse text-sm">
          <thead>
            <tr class="border-b border-slate-200 bg-slate-50 text-xs font-semibold uppercase text-slate-500">
              <th class="px-4 py-3">Member # / Student ID</th>
              <th class="px-4 py-3">Name & Email</th>
              <th class="px-4 py-3">Course & Year</th>
              <th class="px-4 py-3">Active Loans</th>
              <th class="px-4 py-3">Status</th>
              <th class="px-4 py-3 text-right">Actions</th>
            </tr>
          </thead>
          <tbody class="divide-y divide-slate-200">
            <tr v-if="loading">
              <td colspan="6" class="px-4 py-8 text-center text-slate-400">Loading members...</td>
            </tr>
            <tr v-else-if="!members.length">
              <td colspan="6" class="px-4 py-8 text-center text-slate-500">No members found.</td>
            </tr>
            <tr v-for="m in members" :key="m.id" class="hover:bg-slate-50">
              <td class="px-4 py-3">
                <div class="font-mono font-semibold text-slate-900">{{ m.member_number }}</div>
                <div class="text-xs font-mono text-slate-500">{{ m.student_id || '—' }}</div>
              </td>
              <td class="px-4 py-3">
                <div class="font-semibold text-slate-900">{{ m.full_name }}</div>
                <div class="text-xs text-slate-500">{{ m.user?.email }} • {{ m.contact_number }}</div>
              </td>
              <td class="px-4 py-3 text-xs text-slate-600">{{ m.course || '—' }} ({{ m.year_level || '—' }})</td>
              <td class="px-4 py-3 font-semibold text-slate-800">{{ m.active_borrowings_count ?? 0 }}</td>
              <td class="px-4 py-3"><StatusBadge :status="m.membership_status" /></td>
              <td class="px-4 py-3 text-right">
                <button type="button" class="text-xs font-semibold text-[#991B1B] hover:text-[#7F1D1D]" @click="openEdit(m)">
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
            <input
              v-model="form.password"
              type="password"
              minlength="8"
              placeholder="Leave blank to auto-generate a secure password"
              class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"
            />
            <p v-if="formErrors.password" class="text-xs text-rose-600 mt-1">{{ formErrors.password[0] }}</p>
          </div>
          <div>
            <label class="block text-xs font-semibold text-slate-700 mb-1">Contact Number</label>
            <input v-model="form.contact_number" type="text" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm" />
          </div>
          <div>
            <label class="block text-xs font-semibold text-slate-700 mb-1">Membership Status</label>
            <select v-model="form.membership_status" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
              <option value="active">Active</option>
              <option value="inactive">Inactive</option>
              <option value="suspended">Suspended</option>
              <option value="expired">Expired</option>
            </select>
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
          <button type="button" class="rounded-lg border border-slate-300 px-4 py-2 text-xs font-semibold" @click="modalOpen = false">
            Cancel
          </button>
          <button type="submit" :disabled="saving" class="rounded-lg bg-[#991B1B] text-white px-4 py-2 text-xs font-semibold">
            {{ saving ? 'Saving...' : 'Save Member' }}
          </button>
        </div>
      </form>
    </BaseModal>
  </div>
</template>
