<script setup lang="ts">
import { computed, onMounted, reactive, ref } from 'vue';
import { libraryApi } from '@/services/api/library.api';
import { useToastStore } from '@/stores/toast.store';
import StatusBadge from '@/components/ui/StatusBadge.vue';
import BaseModal from '@/components/ui/BaseModal.vue';
import CustomCheckbox from '@/components/ui/CustomCheckbox.vue';
import WavyText from '@/components/ui/WavyText.vue';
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
        <h2 class="font-display text-2xl font-semibold text-[#0b0b0c]">Roles &amp; Permissions Matrix</h2>
        <p class="text-sm text-[#6a6e6e]">
          Edit server-enforced RBAC module permissions per role or create custom library roles. All updates are audit-logged.
        </p>
      </div>
      <button
        type="button"
        class="btn-overtake-dark px-5 py-2.5 text-xs self-start sm:self-auto"
        @click="createModalOpen = true"
      >
        <WavyText text="+ Create Custom Role" />
      </button>
    </div>

    <div v-if="loading" class="text-sm text-[#6a6e6e]">Loading roles and permissions matrix...</div>

    <div v-else class="space-y-6">
      <div
        v-for="role in roles"
        :key="role.id"
        class="card-editorial p-6 space-y-4"
      >
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 border-b border-black/[0.06] pb-4">
          <div>
            <div class="flex items-center gap-2.5">
              <h3 class="font-display text-lg font-semibold text-[#0b0b0c]">{{ role.name }}</h3>
              <StatusBadge :status="role.slug" />
              <span class="text-xs text-[#6a6e6e] font-medium">
                ({{ (selectedPermIdsByRole[role.id] || []).length }} selected)
              </span>
            </div>
            <p class="text-xs text-[#6a6e6e] mt-1">{{ role.description || 'Custom RBAC role' }}</p>
          </div>
          <button
            type="button"
            :disabled="savingRoleId === role.id"
            class="btn-overtake-dark px-5 py-2 text-xs shrink-0"
            @click="saveRolePermissions(role)"
          >
            {{ savingRoleId === role.id ? 'Saving...' : 'Save Permissions' }}
          </button>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
          <div
            v-for="(perms, modName) in groupedPermissions"
            :key="`${role.id}-${modName}`"
            class="rounded-2xl border border-black/[0.06] bg-[#f5f5f5]/80 p-4 space-y-2.5"
          >
            <div class="text-[11px] font-bold uppercase tracking-wider text-[#6a6e6e]">{{ modName }}</div>
            <div
              v-for="perm in perms"
              :key="perm.id"
              class="flex items-start"
            >
              <CustomCheckbox
                :model-value="(selectedPermIdsByRole[role.id] || []).includes(perm.id)"
                @update:model-value="togglePermission(role.id, perm.id)"
              >
                <span>
                  <strong class="font-medium text-[#0b0b0c] block leading-tight">{{ perm.name }}</strong>
                  <span class="font-mono text-[10px] text-[#6a6e6e]">{{ perm.slug }}</span>
                </span>
              </CustomCheckbox>
            </div>
          </div>
        </div>
      </div>
    </div>

    <BaseModal :open="createModalOpen" title="Create Custom Role" max-width="max-w-lg" @close="createModalOpen = false">
      <form class="space-y-4" @submit.prevent="createCustomRole">
        <div class="grid grid-cols-2 gap-3">
          <div>
            <label class="block text-xs font-semibold text-[#0b0b0c] mb-1">Role Name *</label>
            <input v-model="roleForm.name" type="text" required placeholder="e.g. Catalog Assistant" class="w-full rounded-xl border border-black/14 px-3.5 py-2 text-sm" />
          </div>
          <div>
            <label class="block text-xs font-semibold text-[#0b0b0c] mb-1">Slug (optional)</label>
            <input v-model="roleForm.slug" type="text" placeholder="catalog_assistant" class="w-full rounded-xl border border-black/14 px-3.5 py-2 text-sm font-mono" />
          </div>
        </div>
        <div>
          <label class="block text-xs font-semibold text-[#0b0b0c] mb-1">Description</label>
          <textarea v-model="roleForm.description" rows="2" class="w-full rounded-xl border border-black/14 px-3.5 py-2 text-sm" />
        </div>
        <div class="flex justify-end gap-2 pt-2">
          <button type="button" class="btn-overtake-outline px-4 py-2 text-xs" @click="createModalOpen = false">
            Cancel
          </button>
          <button type="submit" :disabled="creatingRole" class="btn-overtake-dark px-5 py-2 text-xs">
            {{ creatingRole ? 'Creating...' : 'Create Role' }}
          </button>
        </div>
      </form>
    </BaseModal>
  </div>
</template>
