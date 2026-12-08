<script setup lang="ts">
import { computed, onMounted, reactive, ref } from 'vue';
import { libraryApi } from '@/services/api/library.api';
import { useToastStore } from '@/stores/toast.store';
import StatusBadge from '@/components/ui/StatusBadge.vue';
import BaseModal from '@/components/ui/BaseModal.vue';
import CustomCheckbox from '@/components/ui/CustomCheckbox.vue';
import WavyText from '@/components/ui/WavyText.vue';
import EmptyState from '@/components/ui/EmptyState.vue';
import LoadingSpinner from '@/components/ui/LoadingSpinner.vue';
import type { Permission, Role } from '@/types/library';

const toastStore = useToastStore();
const roles = ref<Role[]>([]);
const allPermissions = ref<Permission[]>([]);
const loading = ref(true);
const loadError = ref<string | null>(null);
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
  loadError.value = null;
  try {
    const [rolesRes, permsRes] = await Promise.all([
      libraryApi.getRoles(),
      libraryApi.getPermissions(),
    ]);
    roles.value = rolesRes.data || [];
    allPermissions.value = permsRes.data || [];
    syncRoleMap(roles.value);
  } catch (err: any) {
    const message = err.message || 'Unable to load roles and permissions.';
    loadError.value = message;
    toastStore.error(message);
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
        <h2 class="font-display text-2xl font-semibold text-ink">Roles &amp; Permissions Matrix</h2>
        <p class="text-sm text-ink-muted">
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

    <div v-if="loading" class="space-y-6">
      <div v-for="n in 3" :key="n" class="card-editorial p-4 sm:p-6 space-y-4">
        <div class="flex items-center justify-between border-b border-black/6 pb-4">
          <div class="space-y-2">
            <div class="h-5 w-44 rounded-full skeleton-shimmer" />
            <div class="h-3 w-64 rounded-full skeleton-shimmer" />
          </div>
          <div class="h-9 w-36 rounded-full skeleton-shimmer" />
        </div>
        <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-4">
          <div v-for="m in 6" :key="m" class="rounded-2xl border border-black/6 bg-surface/60 p-4 space-y-2.5">
            <div class="h-3 w-24 rounded-full skeleton-shimmer" />
            <div class="h-4 w-40 rounded-full skeleton-shimmer" />
            <div class="h-4 w-36 rounded-full skeleton-shimmer" />
          </div>
        </div>
      </div>
    </div>

    <EmptyState
      v-else-if="loadError"
      variant="error"
      title="Failed to load roles matrix"
      :description="loadError"
      action-label="Retry"
      @action="loadMatrix"
    />

    <div v-else class="space-y-6">
      <div
        v-for="role in roles"
        :key="role.id"
        class="card-editorial p-4 sm:p-6 space-y-4"
      >
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 border-b border-black/6 pb-4">
          <div class="min-w-0">
            <div class="flex flex-wrap items-center gap-2.5">
              <h3 class="font-display text-lg font-semibold text-ink">{{ role.name }}</h3>
              <StatusBadge :status="role.slug" />
              <span class="text-xs text-ink-muted font-medium whitespace-nowrap">
                ({{ (selectedPermIdsByRole[role.id] || []).length }} selected)
              </span>
            </div>
            <p class="text-xs text-ink-muted mt-1">{{ role.description || 'Custom RBAC role' }}</p>
          </div>
          <button
            type="button"
            :disabled="savingRoleId === role.id"
            class="btn-overtake-dark inline-flex items-center gap-1.5 px-5 py-2 text-xs self-start sm:self-auto shrink-0 disabled:opacity-50"
            @click="saveRolePermissions(role)"
          >
            <LoadingSpinner v-if="savingRoleId === role.id" size="xs" />
            {{ savingRoleId === role.id ? 'Saving...' : 'Save Permissions' }}
          </button>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-4">
          <div
            v-for="(perms, modName) in groupedPermissions"
            :key="`${role.id}-${modName}`"
            class="rounded-2xl border border-black/6 bg-surface/80 p-4 space-y-2.5 min-w-0"
          >
            <div class="text-[11px] font-bold uppercase tracking-wider text-ink-muted">{{ modName }}</div>
            <div
              v-for="perm in perms"
              :key="perm.id"
              class="flex items-start min-w-0"
            >
              <CustomCheckbox
                :model-value="(selectedPermIdsByRole[role.id] || []).includes(perm.id)"
                @update:model-value="togglePermission(role.id, perm.id)"
              >
                <span class="min-w-0">
                  <strong class="font-medium text-ink block leading-tight">{{ perm.name }}</strong>
                  <span class="font-mono text-[10px] text-ink-muted break-all">{{ perm.slug }}</span>
                </span>
              </CustomCheckbox>
            </div>
          </div>
        </div>
      </div>
    </div>

    <BaseModal :open="createModalOpen" title="Create Custom Role" max-width="max-w-lg" @close="createModalOpen = false">
      <form class="space-y-4" @submit.prevent="createCustomRole">
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
          <div>
            <label for="custom-role-name" class="block text-xs font-semibold text-ink mb-1">Role Name *</label>
            <input id="custom-role-name" v-model="roleForm.name" type="text" required placeholder="e.g. Catalog Assistant" class="w-full rounded-xl border border-black/14 bg-surface/50 focus:bg-white focus:border-ink px-3.5 py-2 text-sm focus:outline-none" />
          </div>
          <div>
            <label for="custom-role-slug" class="block text-xs font-semibold text-ink mb-1">Slug (optional)</label>
            <input id="custom-role-slug" v-model="roleForm.slug" type="text" placeholder="catalog_assistant" class="w-full rounded-xl border border-black/14 bg-surface/50 focus:bg-white focus:border-ink px-3.5 py-2 text-sm font-mono focus:outline-none" />
          </div>
        </div>
        <div>
          <label for="custom-role-desc" class="block text-xs font-semibold text-ink mb-1">Description</label>
          <textarea id="custom-role-desc" v-model="roleForm.description" rows="2" class="w-full rounded-xl border border-black/14 bg-surface/50 focus:bg-white focus:border-ink px-3.5 py-2 text-sm focus:outline-none" />
        </div>
        <div class="flex flex-wrap justify-end gap-2 pt-2">
          <button type="button" class="btn-overtake-outline px-4 py-2 text-xs" @click="createModalOpen = false">
            Cancel
          </button>
          <button type="submit" :disabled="creatingRole" class="btn-overtake-dark inline-flex items-center gap-1.5 px-5 py-2 text-xs disabled:opacity-50">
            <LoadingSpinner v-if="creatingRole" size="xs" />
            {{ creatingRole ? 'Creating...' : 'Create Role' }}
          </button>
        </div>
      </form>
    </BaseModal>
  </div>
</template>
