<script setup lang="ts">
import { computed, onMounted, reactive, ref } from 'vue';
import { libraryApi } from '@/services/api/library.api';
import { useToastStore } from '@/stores/toast.store';
import StatusBadge from '@/components/ui/StatusBadge.vue';
import BaseModal from '@/components/ui/BaseModal.vue';
import type { Permission, Role } from '@/types/library';

const toastStore = useToastStore();
const roles = ref<Role[]>([]);
const allPermissions = ref<Permission[]>([]);
const loading = ref(true);
const savingRoleId = ref<number | null>(null);
const selectedPermIdsByRole = reactive<Record<number, number[]>>({});

const createModalOpen = ref(false);
const creatingRole = ref(false);
const roleForm = reactive({
  name: '',
  slug: '',
  description: '',
  permission_ids: [] as number[],
});

const groupedPermissions = computed(() => {
  const groups: Record<string, Permission[]> = {};
  for (const perm of allPermissions.value) {
    const mod = perm.module || 'general';
    if (!groups[mod]) groups[mod] = [];
    groups[mod].push(perm);
  }
  return groups;
});

function syncRoleMap(roleList: Role[]) {
  for (const role of roleList) {
    selectedPermIdsByRole[role.id] = (role.permissions || [])
      .map((p) => (typeof p === 'string' ? null : p.id))
      .filter((id): id is number => id !== null);
  }
}

async function loadMatrix() {
  loading.value = true;
  try {
    const [rolesRes, permsRes] = await Promise.all([
      libraryApi.getRoles(),
      libraryApi.getPermissions(),
    ]);
    roles.value = rolesRes.data || [];
    allPermissions.value = permsRes.data || [];
    syncRoleMap(roles.value);
  } catch (err: any) {
    toastStore.error(err.message || 'Unable to load roles and permissions.');
  } finally {
    loading.value = false;
  }
}

function togglePermission(roleId: number, permId: number) {
  const current = selectedPermIdsByRole[roleId] || [];
  if (current.includes(permId)) {
    selectedPermIdsByRole[roleId] = current.filter((id) => id !== permId);
  } else {
    selectedPermIdsByRole[roleId] = [...current, permId];
  }
}

async function saveRolePermissions(role: Role) {
  savingRoleId.value = role.id;
  try {
    await libraryApi.updateRolePermissions(role.id, selectedPermIdsByRole[role.id] || []);
    toastStore.success(`Updated permissions for ${role.name}.`);
    await loadMatrix();
  } catch (err: any) {
    toastStore.error(err.message || 'Unable to update role permissions.');
  } finally {
    savingRoleId.value = null;
  }
}

async function createCustomRole() {
  creatingRole.value = true;
  try {
    await libraryApi.createRole({
      name: roleForm.name,
      slug: roleForm.slug || undefined,
      description: roleForm.description || undefined,
      permission_ids: roleForm.permission_ids,
    });
    toastStore.success(`Created custom role "${roleForm.name}".`);
    createModalOpen.value = false;
    roleForm.name = '';
    roleForm.slug = '';
    roleForm.description = '';
    roleForm.permission_ids = [];
    await loadMatrix();
  } catch (err: any) {
    toastStore.error(err.message || 'Unable to create custom role.');
  } finally {
    creatingRole.value = false;
  }
}

onMounted(loadMatrix);
</script>

<template>
  <div class="space-y-5">
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
      <div>
        <h2 class="text-xl font-bold text-slate-900">Roles &amp; Permissions Matrix</h2>
        <p class="text-sm text-slate-500">
          Edit server-enforced RBAC module permissions per role or create custom library roles. All updates are audit-logged.
        </p>
      </div>
      <button
        type="button"
        class="rounded-lg bg-gradient-to-r from-[#991B1B] to-[#7F1D1D] hover:from-[#7F1D1D] hover:to-[#631515] text-white px-4 py-2 text-xs font-semibold cursor-pointer"
        @click="createModalOpen = true"
      >
        + Create Custom Role
      </button>
    </div>

    <div v-if="loading" class="text-sm text-slate-400">Loading roles and permissions matrix...</div>

    <div v-else class="space-y-6">
      <div
        v-for="role in roles"
        :key="role.id"
        class="bg-white rounded-xl border border-slate-200 p-6 shadow-2xs space-y-4"
      >
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 border-b border-slate-100 pb-4">
          <div>
            <div class="flex items-center gap-2.5">
              <h3 class="text-base font-bold text-slate-900">{{ role.name }}</h3>
              <StatusBadge :status="role.slug" />
              <span class="text-xs text-slate-500 font-medium">
                ({{ (selectedPermIdsByRole[role.id] || []).length }} selected)
              </span>
            </div>
            <p class="text-xs text-slate-500 mt-1">{{ role.description || 'Custom RBAC role' }}</p>
          </div>
          <button
            type="button"
            :disabled="savingRoleId === role.id"
            class="rounded-lg bg-[#111C33] hover:bg-slate-800 text-white px-4 py-2 text-xs font-semibold disabled:opacity-50 cursor-pointer shrink-0"
            @click="saveRolePermissions(role)"
          >
            {{ savingRoleId === role.id ? 'Saving...' : 'Save Permissions' }}
          </button>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
          <div
            v-for="(perms, modName) in groupedPermissions"
            :key="`${role.id}-${modName}`"
            class="rounded-lg border border-slate-200 bg-slate-50/70 p-3.5 space-y-2"
          >
            <div class="text-[11px] font-bold uppercase tracking-wider text-slate-500">{{ modName }}</div>
            <label
              v-for="perm in perms"
              :key="perm.id"
              class="flex items-start gap-2 text-xs text-slate-700 cursor-pointer"
            >
              <input
                type="checkbox"
                class="mt-0.5 rounded border-slate-300 text-[#991B1B]"
                :checked="(selectedPermIdsByRole[role.id] || []).includes(perm.id)"
                @change="togglePermission(role.id, perm.id)"
              />
              <span>
                <strong class="font-medium text-slate-900 block leading-tight">{{ perm.name }}</strong>
                <span class="font-mono text-[10px] text-slate-500">{{ perm.slug }}</span>
              </span>
            </label>
          </div>
        </div>
      </div>
    </div>

    <BaseModal :open="createModalOpen" title="Create Custom Role" max-width="max-w-lg" @close="createModalOpen = false">
      <form class="space-y-4" @submit.prevent="createCustomRole">
        <div class="grid grid-cols-2 gap-3">
          <div>
            <label class="block text-xs font-semibold text-slate-700 mb-1">Role Name *</label>
            <input v-model="roleForm.name" type="text" required placeholder="e.g. Catalog Assistant" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm" />
          </div>
          <div>
            <label class="block text-xs font-semibold text-slate-700 mb-1">Slug (optional)</label>
            <input v-model="roleForm.slug" type="text" placeholder="catalog_assistant" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm font-mono" />
          </div>
        </div>
        <div>
          <label class="block text-xs font-semibold text-slate-700 mb-1">Description</label>
          <textarea v-model="roleForm.description" rows="2" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm" />
        </div>
        <div class="flex justify-end gap-2 pt-2">
          <button type="button" class="rounded-lg border border-slate-300 px-4 py-2 text-xs font-semibold" @click="createModalOpen = false">
            Cancel
          </button>
          <button type="submit" :disabled="creatingRole" class="rounded-lg bg-[#991B1B] text-white px-4 py-2 text-xs font-semibold cursor-pointer">
            {{ creatingRole ? 'Creating...' : 'Create Role' }}
          </button>
        </div>
      </form>
    </BaseModal>
  </div>
</template>
