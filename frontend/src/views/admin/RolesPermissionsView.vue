<script setup lang="ts">
import { onMounted, ref } from 'vue';
import { libraryApi } from '@/services/api/library.api';
import StatusBadge from '@/components/ui/StatusBadge.vue';

const roles = ref<any[]>([]);
const loading = ref(true);

onMounted(async () => {
  try {
    const res = await libraryApi.getRoles();
    roles.value = res.data || [];
  } finally {
    loading.value = false;
  }
});
</script>

<template>
  <div class="space-y-5">
    <div>
      <h2 class="text-xl font-bold text-slate-900">Roles & Permissions Matrix</h2>
      <p class="text-sm text-slate-500">Server-enforced RBAC roles and their granted module permissions.</p>
    </div>

    <div v-if="loading" class="text-sm text-slate-400">Loading roles...</div>

    <div v-else class="grid grid-cols-1 lg:grid-cols-3 gap-5">
      <div
        v-for="role in roles"
        :key="role.id"
        class="bg-white rounded-xl border border-slate-200 p-6 flex flex-col justify-between"
      >
        <div>
          <div class="flex items-center justify-between">
            <h3 class="text-base font-bold text-slate-900">{{ role.name }}</h3>
            <StatusBadge :status="role.slug" />
          </div>
          <p class="text-xs text-slate-500 mt-2">{{ role.description }}</p>

          <div class="mt-4 pt-4 border-t border-slate-100">
            <div class="text-xs font-semibold uppercase text-slate-400 mb-2">
              Granted Permissions ({{ role.permissions?.length || 0 }})
            </div>
            <div class="flex flex-wrap gap-1.5">
              <span
                v-for="perm in role.permissions"
                :key="perm.id"
                class="inline-flex items-center rounded-md bg-slate-100 px-2 py-0.5 text-xs font-medium text-slate-700"
              >
                {{ perm.slug }}
              </span>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>
</template>
