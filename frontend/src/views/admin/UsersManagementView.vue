<script setup lang="ts">
import { onMounted, reactive, ref } from 'vue';
import { libraryApi } from '@/services/api/library.api';
import { useToastStore } from '@/stores/toast.store';
import StatusBadge from '@/components/ui/StatusBadge.vue';
import BaseModal from '@/components/ui/BaseModal.vue';
import PaginationBar from '@/components/shared/PaginationBar.vue';

const toastStore = useToastStore();
const users = ref<any[]>([]);
const roles = ref<any[]>([]);
const meta = ref<any>(null);
const loading = ref(true);

const filters = reactive({
  search: '',
  role: '',
  status: '',
  page: 1,
});

const modalOpen = ref(false);
const editingUser = ref<any>(null);
const saving = ref(false);
const showPassword = ref(false);
const formErrors = ref<Record<string, any>>({});
const form = reactive({
  name: '',
  email: '',
  role_id: '',
  status: 'active',
  password: '',
});

async function loadData(page = 1) {
  filters.page = page;
  loading.value = true;
  try {
    const [usersRes, rolesRes] = await Promise.all([
      libraryApi.getUsers(filters),
      roles.value.length ? Promise.resolve({ data: roles.value }) : libraryApi.getRoles(),
    ]);
    users.value = usersRes.data || [];
    meta.value = usersRes.meta || null;
    roles.value = rolesRes.data || [];
  } catch (err: any) {
    toastStore.error(err.message);
  } finally {
    loading.value = false;
  }
}

function openCreate() {
  editingUser.value = null;
  formErrors.value = {};
  form.name = '';
  form.email = '';
  form.role_id = roles.value[0]?.id || '';
  form.status = 'active';
  form.password = '';
  modalOpen.value = true;
}

function openEdit(user: any) {
  editingUser.value = user;
  formErrors.value = {};
  form.name = user.name;
  form.email = user.email;
  form.role_id = user.role?.id || '';
  form.status = user.status;
  form.password = '';
  modalOpen.value = true;
}

async function saveUser() {
  saving.value = true;
  formErrors.value = {};
  try {
    const payload: Record<string, any> = { ...form };
    if (!payload.password) delete payload.password;

    if (editingUser.value) {
      await libraryApi.updateUser(editingUser.value.id, payload);
      toastStore.success('User account updated.');
    } else {
      await libraryApi.createUser(payload);
      toastStore.success('User account created.');
    }
    modalOpen.value = false;
    await loadData(filters.page);
  } catch (err: any) {
    formErrors.value = err.validationErrors || {};
    toastStore.error(err.message);
  } finally {
    saving.value = false;
  }
}

onMounted(() => loadData(1));
</script>

<template>
  <div class="space-y-5">
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
      <div>
        <h2 class="text-xl font-bold text-slate-900">User Account Management</h2>
        <p class="text-sm text-slate-500">Manage administrator, librarian, and member user credentials and account statuses.</p>
      </div>
      <button
        type="button"
        class="rounded-lg bg-gradient-to-r from-[#991B1B] to-[#7F1D1D] hover:from-[#7F1D1D] hover:to-[#631515] text-white px-4 py-2 text-xs font-semibold"
        @click="openCreate"
      >
        + New User Account
      </button>
    </div>

    <!-- Filters -->
    <div class="bg-white rounded-xl border border-slate-200 p-4 flex flex-wrap gap-3">
      <input
        v-model="filters.search"
        type="search"
        placeholder="Search name or email..."
        class="flex-1 min-w-[200px] rounded-lg border border-slate-300 px-3 py-1.5 text-sm"
        @keyup.enter="loadData(1)"
      />
      <select
        v-model="filters.role"
        class="rounded-lg border border-slate-300 px-3 py-1.5 text-sm"
        @change="loadData(1)"
      >
        <option value="">All Roles</option>
        <option v-for="r in roles" :key="r.id" :value="r.slug">{{ r.name }}</option>
      </select>
      <select
        v-model="filters.status"
        class="rounded-lg border border-slate-300 px-3 py-1.5 text-sm"
        @change="loadData(1)"
      >
        <option value="">All Statuses</option>
        <option value="active">Active</option>
        <option value="inactive">Inactive</option>
        <option value="suspended">Suspended</option>
      </select>
      <button
        type="button"
        class="rounded-lg bg-slate-900 text-white px-4 py-1.5 text-xs font-semibold"
        @click="loadData(1)"
      >
        Filter
      </button>
    </div>

    <!-- Table -->
    <div class="bg-white rounded-xl border border-slate-200 overflow-hidden">
      <div class="overflow-x-auto">
        <table class="w-full text-left border-collapse text-sm">
          <thead>
            <tr class="border-b border-slate-200 bg-slate-50 text-xs font-semibold uppercase text-slate-500">
              <th class="px-4 py-3">Name</th>
              <th class="px-4 py-3">Email</th>
              <th class="px-4 py-3">Role</th>
              <th class="px-4 py-3">Status</th>
              <th class="px-4 py-3 text-right">Actions</th>
            </tr>
          </thead>
          <tbody class="divide-y divide-slate-200">
            <tr v-if="loading">
              <td colspan="5" class="px-4 py-8 text-center text-slate-400">Loading users...</td>
            </tr>
            <tr v-else-if="!users.length">
              <td colspan="5" class="px-4 py-8 text-center text-slate-500">No user accounts found.</td>
            </tr>
            <tr v-for="u in users" :key="u.id" class="hover:bg-slate-50">
              <td class="px-4 py-3 font-medium text-slate-900">{{ u.name }}</td>
              <td class="px-4 py-3 text-slate-600">{{ u.email }}</td>
              <td class="px-4 py-3">
                <StatusBadge :status="u.role?.slug" />
              </td>
              <td class="px-4 py-3">
                <StatusBadge :status="u.status" />
              </td>
              <td class="px-4 py-3 text-right">
                <button
                  type="button"
                  class="text-xs font-semibold text-[#991B1B] hover:text-[#7F1D1D]"
                  @click="openEdit(u)"
                >
                  Edit
                </button>
              </td>
            </tr>
          </tbody>
        </table>
      </div>
      <PaginationBar :meta="meta" @change="loadData" />
    </div>

    <BaseModal
      :open="modalOpen"
      :title="editingUser ? 'Edit User Account' : 'Create User Account'"
      @close="modalOpen = false"
    >
      <form class="space-y-4" @submit.prevent="saveUser">
        <div>
          <label class="block text-xs font-semibold text-slate-700 mb-1">Full Name</label>
          <input
            v-model="form.name"
            type="text"
            required
            class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"
          />
          <p v-if="formErrors.name" class="text-xs text-rose-600 mt-1">{{ formErrors.name[0] }}</p>
        </div>
        <div>
          <label class="block text-xs font-semibold text-slate-700 mb-1">Email Address</label>
          <input
            v-model="form.email"
            type="email"
            required
            class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"
          />
          <p v-if="formErrors.email" class="text-xs text-rose-600 mt-1">{{ formErrors.email[0] }}</p>
        </div>
        <div class="grid grid-cols-2 gap-3">
          <div>
            <label class="block text-xs font-semibold text-slate-700 mb-1">Role</label>
            <select
              v-model="form.role_id"
              required
              class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"
            >
              <option v-for="r in roles" :key="r.id" :value="r.id">{{ r.name }}</option>
            </select>
            <p v-if="formErrors.role_id" class="text-xs text-rose-600 mt-1">{{ formErrors.role_id[0] }}</p>
          </div>
          <div>
            <label class="block text-xs font-semibold text-slate-700 mb-1">Status</label>
            <select
              v-model="form.status"
              required
              class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"
            >
              <option value="active">Active</option>
              <option value="inactive">Inactive</option>
              <option value="suspended">Suspended</option>
            </select>
            <p v-if="formErrors.status" class="text-xs text-rose-600 mt-1">{{ formErrors.status[0] }}</p>
          </div>
        </div>
        <div>
          <label class="block text-xs font-semibold text-slate-700 mb-1">
            {{ editingUser ? 'New Password (leave blank to keep current)' : 'Password (min 8 chars)' }}
          </label>
          <div class="relative">
            <input
              v-model="form.password"
              :type="showPassword ? 'text' : 'password'"
              :required="!editingUser"
              minlength="8"
              class="w-full rounded-lg border border-slate-300 pl-3 pr-10 py-2 text-sm"
            />
            <button
              type="button"
              :aria-label="showPassword ? 'Hide password' : 'Show password'"
              class="absolute inset-y-0 right-0 flex items-center pr-3 text-slate-400 hover:text-slate-600"
              @click="showPassword = !showPassword"
            >
              <svg v-if="!showPassword" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" class="w-4 h-4">
                <path stroke-linecap="round" stroke-linejoin="round" d="M2.036 12.322a1.012 1.012 0 0 1 0-.639C3.423 7.51 7.36 4.5 12 4.5c4.638 0 8.573 3.007 9.963 7.178.07.207.07.431 0 .639C20.577 16.49 16.64 19.5 12 19.5c-4.638 0-8.573-3.007-9.963-7.178Z" />
                <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 1 1-6 0 3 3 0 0 1 6 0Z" />
              </svg>
              <svg v-else xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" class="w-4 h-4">
                <path stroke-linecap="round" stroke-linejoin="round" d="M3.98 8.223A10.477 10.477 0 0 0 1.934 12C3.226 16.338 7.244 19.5 12 19.5c.993 0 1.953-.138 2.863-.395M6.228 6.228A10.451 10.451 0 0 1 12 4.5c4.756 0 8.773 3.162 10.065 7.498a10.522 10.522 0 0 1-4.293 5.774M6.228 6.228 3 3m3.228 3.228 3.65 3.65m7.894 7.894L21 21m-3.228-3.228-3.65-3.65m0 0a3 3 0 1 0-4.243-4.243m4.242 4.242L9.88 9.88" />
              </svg>
            </button>
          </div>
          <p v-if="formErrors.password" class="text-xs text-rose-600 mt-1">{{ formErrors.password[0] }}</p>
        </div>
        <div class="flex justify-end gap-2 pt-2">
          <button
            type="button"
            class="rounded-lg border border-slate-300 px-4 py-2 text-xs font-semibold text-slate-700"
            @click="modalOpen = false"
          >
            Cancel
          </button>
          <button
            type="submit"
            :disabled="saving"
            class="rounded-lg bg-[#991B1B] text-white px-4 py-2 text-xs font-semibold disabled:opacity-50"
          >
            {{ saving ? 'Saving...' : 'Save Account' }}
          </button>
        </div>
      </form>
    </BaseModal>
  </div>
</template>
