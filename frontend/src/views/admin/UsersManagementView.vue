<script setup lang="ts">
import { computed, onBeforeUnmount, onMounted, reactive, ref, watch } from 'vue';
import { useRouter } from 'vue-router';
import { libraryApi } from '@/services/api/library.api';
import { useAuthStore } from '@/stores/auth.store';
import { useToastStore } from '@/stores/toast.store';
import StatusBadge from '@/components/ui/StatusBadge.vue';
import BaseModal from '@/components/ui/BaseModal.vue';
import CustomSelect from '@/components/ui/CustomSelect.vue';
import WavyText from '@/components/ui/WavyText.vue';
import PaginationBar from '@/components/shared/PaginationBar.vue';
import TableSkeletonRows from '@/components/ui/TableSkeletonRows.vue';
import EmptyState from '@/components/ui/EmptyState.vue';
import LoadingSpinner from '@/components/ui/LoadingSpinner.vue';

const router = useRouter();
const authStore = useAuthStore();
const toastStore = useToastStore();
const users = ref<any[]>([]);
const roles = ref<any[]>([]);
const meta = ref<any>(null);
const loading = ref(true);
const loadError = ref<string | null>(null);
const resendingId = ref<number | null>(null);

const roleFilterOptions = computed(() => [
  { value: '', label: 'All Roles' },
  ...roles.value.map((r) => ({ value: r.slug, label: r.name })),
]);
const roleFormOptions = computed(() =>
  roles.value.map((r) => ({ value: r.id, label: r.name }))
);
const statusFilterOptions = [
  { value: '', label: 'All Statuses' },
  { value: 'active', label: 'Active' },
  { value: 'pending', label: 'Pending' },
  { value: 'inactive', label: 'Inactive' },
  { value: 'suspended', label: 'Suspended' },
];
const statusFormOptions = [
  { value: 'active', label: 'Active' },
  { value: 'pending', label: 'Pending' },
  { value: 'inactive', label: 'Inactive' },
  { value: 'suspended', label: 'Suspended' },
];

const filters = reactive({
  search: '',
  role: '',
  status: '',
  page: 1,
});

const hasActiveFilters = computed(() => Boolean(filters.search.trim() || filters.role || filters.status));

let searchTimer: ReturnType<typeof setTimeout> | null = null;
watch(
  () => filters.search,
  () => {
    if (searchTimer) clearTimeout(searchTimer);
    searchTimer = setTimeout(() => {
      loadData(1);
    }, 300);
  }
);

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
  loadError.value = null;
  try {
    const [usersRes, rolesRes] = await Promise.all([
      libraryApi.getUsers(filters),
      roles.value.length ? Promise.resolve({ data: roles.value }) : libraryApi.getRoles(),
    ]);
    users.value = usersRes.data || [];
    meta.value = usersRes.meta || null;
    roles.value = rolesRes.data || [];
  } catch (err: any) {
    const message = err.message || 'Unable to load user accounts.';
    loadError.value = message;
    toastStore.error(message);
  } finally {
    loading.value = false;
  }
}

function resetFilters() {
  if (searchTimer) clearTimeout(searchTimer);
  filters.search = '';
  filters.role = '';
  filters.status = '';
  loadData(1);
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

    const emailChanged =
      Boolean(editingUser.value) &&
      form.email.trim().toLowerCase() !== (editingUser.value?.email || '').trim().toLowerCase();
    const editingSelf = Boolean(editingUser.value) && editingUser.value.id === authStore.user?.id;

    const passwordChanged = Boolean(payload.password);

    if (editingUser.value) {
      await libraryApi.updateUser(editingUser.value.id, payload);
      modalOpen.value = false;
      if (editingSelf && emailChanged) {
        authStore.clearSession();
        toastStore.success('Email updated. Please verify your new email address before signing back in.');
        router.push({ path: '/login', query: { email_changed: '1' } });
        return;
      }
      if (editingSelf && passwordChanged) {
        authStore.clearSession();
        toastStore.success('Password updated. Please sign in again with your new password.');
        router.push({ path: '/login', query: { reset: '1' } });
        return;
      }
      if (editingSelf) {
        await authStore.refreshProfile();
      }
      toastStore.success(
        emailChanged
          ? 'User account updated. A verification email has been sent to the new address.'
          : 'User account updated.'
      );
    } else {
      await libraryApi.createUser(payload);
      modalOpen.value = false;
      toastStore.success('User account created. A verification email has been sent to their inbox.');
    }
    await loadData(filters.page);
  } catch (err: any) {
    formErrors.value = err.validationErrors || {};
    toastStore.error(err.message);
  } finally {
    saving.value = false;
  }
}

async function handleResendVerification(user: any) {
  resendingId.value = user.id;
  try {
    const res = await libraryApi.resendUserVerification(user.id);
    toastStore.success(res.message || 'Verification email sent.');
  } catch (err: any) {
    toastStore.error(err.message || 'Unable to resend verification email.');
  } finally {
    resendingId.value = null;
  }
}

onMounted(() => loadData(1));
onBeforeUnmount(() => {
  if (searchTimer) clearTimeout(searchTimer);
});
</script>

<template>
  <div class="space-y-5">
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
      <div>
        <h2 class="font-display text-2xl font-semibold text-ink">User Account Management</h2>
        <p class="text-sm text-ink-muted">Manage administrator, librarian, and member user credentials and account statuses.</p>
      </div>
      <button
        type="button"
        class="btn-overtake-dark px-5 py-2.5 text-xs self-start sm:self-auto"
        @click="openCreate"
      >
        <WavyText text="+ New User Account" />
      </button>
    </div>

    <!-- Filters -->
    <div class="card-editorial p-4 flex flex-wrap gap-3">
      <input
        v-model="filters.search"
        type="search"
        aria-label="Search users by name or email"
        placeholder="Search name or email..."
        class="w-full sm:w-auto sm:flex-1 sm:min-w-50 rounded-xl border border-black/14 bg-surface/50 focus:bg-white focus:border-ink px-3.5 py-2 text-sm focus:outline-none"
        @keyup.enter="loadData(1)"
      />
      <CustomSelect
        v-model="filters.role"
        :options="roleFilterOptions"
        aria-label="Filter by role"
        min-width="sm:min-w-37.5"
        @change="loadData(1)"
      />
      <CustomSelect
        v-model="filters.status"
        :options="statusFilterOptions"
        aria-label="Filter by status"
        min-width="sm:min-w-37.5"
        @change="loadData(1)"
      />
      <button
        v-if="hasActiveFilters"
        type="button"
        class="btn-overtake-outline px-4 py-2 text-xs"
        @click="resetFilters"
      >
        Reset
      </button>
      <button
        type="button"
        class="btn-overtake-dark px-5 py-2 text-xs"
        @click="loadData(1)"
      >
        Filter
      </button>
    </div>

    <!-- Table -->
    <div class="card-editorial overflow-hidden">
      <div class="overflow-x-auto">
        <table class="w-full min-w-180 text-left border-collapse text-sm">
          <thead>
            <tr class="border-b border-black/[0.07] bg-[#fafafa] text-[11px] font-semibold uppercase tracking-wider text-ink-muted">
              <th class="px-4 py-3.5 whitespace-nowrap">Name</th>
              <th class="px-4 py-3.5 whitespace-nowrap">Email</th>
              <th class="px-4 py-3.5 whitespace-nowrap">Role</th>
              <th class="px-4 py-3.5 whitespace-nowrap">Status</th>
              <th class="px-4 py-3.5 text-right whitespace-nowrap">Actions</th>
            </tr>
          </thead>
          <tbody class="divide-y divide-black/6">
            <TableSkeletonRows v-if="loading" :columns="5" :rows="6" />
            <tr v-else-if="loadError">
              <td colspan="5" class="p-4">
                <EmptyState
                  variant="error"
                  compact
                  title="Failed to load user accounts"
                  :description="loadError"
                  action-label="Retry"
                  @action="loadData(filters.page)"
                />
              </td>
            </tr>
            <tr v-else-if="!users.length">
              <td colspan="5" class="p-4">
                <EmptyState
                  compact
                  title="No user accounts found"
                  :description="hasActiveFilters ? 'Try clearing your active filters.' : 'Create a new account to grant portal access.'"
                  :action-label="hasActiveFilters ? 'Clear Filters' : undefined"
                  @action="resetFilters"
                />
              </td>
            </tr>
            <template v-else>
              <tr v-for="u in users" :key="u.id" class="hover:bg-surface/60 transition-colors">
                <td class="px-4 py-3 font-medium text-ink">{{ u.name }}</td>
                <td class="px-4 py-3 text-ink-muted">
                  <div>{{ u.email }}</div>
                  <div class="text-[11px] mt-0.5 whitespace-nowrap">
                    <span v-if="u.email_verified_at || u.email_verified" class="text-teal-dark font-semibold">Email verified</span>
                    <span v-else class="text-amber-700 font-semibold">Email unverified</span>
                  </div>
                </td>
                <td class="px-4 py-3">
                  <StatusBadge :status="u.role?.slug" />
                </td>
                <td class="px-4 py-3">
                  <StatusBadge :status="u.status" />
                </td>
                <td class="px-4 py-3 text-right space-x-1.5 whitespace-nowrap">
                  <button
                    v-if="!u.email_verified_at && !u.email_verified"
                    type="button"
                    :disabled="resendingId === u.id"
                    class="rounded-full border border-amber-300 bg-amber-50 hover:bg-amber-100 text-amber-900 inline-flex items-center gap-1 px-3 py-1 text-xs font-semibold whitespace-nowrap disabled:opacity-50 cursor-pointer"
                    @click="handleResendVerification(u)"
                  >
                    <LoadingSpinner v-if="resendingId === u.id" size="xs" />
                    {{ resendingId === u.id ? 'Sending...' : 'Resend Verify' }}
                  </button>
                  <button
                    type="button"
                    class="rounded-full bg-surface hover:bg-ink hover:text-white px-3 py-1 text-xs font-semibold text-ink whitespace-nowrap transition-colors cursor-pointer"
                    @click="openEdit(u)"
                  >
                    Edit
                  </button>
                </td>
              </tr>
            </template>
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
          <label for="user-full-name" class="block text-xs font-semibold text-ink mb-1">Full Name</label>
          <input
            id="user-full-name"
            v-model="form.name"
            type="text"
            required
            class="w-full rounded-xl border border-black/14 bg-surface/50 focus:bg-white focus:border-ink px-3.5 py-2 text-sm focus:outline-none"
          />
          <p v-if="formErrors.name" class="text-xs text-rose-600 mt-1">{{ formErrors.name[0] }}</p>
        </div>
        <div>
          <label for="user-email" class="block text-xs font-semibold text-ink mb-1">Email Address</label>
          <input
            id="user-email"
            v-model="form.email"
            type="email"
            required
            class="w-full rounded-xl border border-black/14 bg-surface/50 focus:bg-white focus:border-ink px-3.5 py-2 text-sm focus:outline-none"
          />
          <p v-if="formErrors.email" class="text-xs text-rose-600 mt-1">{{ formErrors.email[0] }}</p>
          <p class="text-[11px] text-ink-muted mt-1">
            {{ editingUser ? 'Changing the email resets verification and sends a fresh confirmation link.' : 'A verification link will be sent immediately before the user can sign in.' }}
          </p>
        </div>
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
          <div>
            <span class="block text-xs font-semibold text-ink mb-1">Role</span>
            <CustomSelect
              v-model="form.role_id"
              :options="roleFormOptions"
              min-width="w-full"
              aria-label="User role"
            />
            <p v-if="formErrors.role_id" class="text-xs text-rose-600 mt-1">{{ formErrors.role_id[0] }}</p>
          </div>
          <div>
            <span class="block text-xs font-semibold text-ink mb-1">Status</span>
            <CustomSelect
              v-model="form.status"
              :options="statusFormOptions"
              min-width="w-full"
              aria-label="User status"
            />
            <p v-if="formErrors.status" class="text-xs text-rose-600 mt-1">{{ formErrors.status[0] }}</p>
          </div>
        </div>
        <div>
          <label for="user-password" class="block text-xs font-semibold text-ink mb-1">
            {{ editingUser ? 'New Password (leave blank to keep current)' : 'Password (min 8 chars)' }}
          </label>
          <div class="relative">
            <input
              id="user-password"
              v-model="form.password"
              :type="showPassword ? 'text' : 'password'"
              :required="!editingUser"
              minlength="8"
              class="w-full rounded-xl border border-black/14 bg-surface/50 focus:bg-white focus:border-ink pl-3.5 pr-10 py-2 text-sm focus:outline-none"
            />
            <button
              type="button"
              :aria-label="showPassword ? 'Hide password' : 'Show password'"
              class="absolute inset-y-0 right-0 flex items-center pr-3 text-ink-muted hover:text-ink cursor-pointer"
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
        <div class="flex flex-wrap justify-end gap-2 pt-2">
          <button
            type="button"
            class="btn-overtake-outline px-4 py-2 text-xs"
            @click="modalOpen = false"
          >
            Cancel
          </button>
          <button
            type="submit"
            :disabled="saving"
            class="btn-overtake-dark inline-flex items-center gap-1.5 px-5 py-2 text-xs disabled:opacity-50"
          >
            <LoadingSpinner v-if="saving" size="xs" />
            {{ saving ? 'Saving...' : 'Save Account' }}
          </button>
        </div>
      </form>
    </BaseModal>
  </div>
</template>
