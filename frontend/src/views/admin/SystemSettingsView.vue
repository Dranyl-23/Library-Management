<script setup lang="ts">
import { onMounted, ref } from 'vue';
import { libraryApi } from '@/services/api/library.api';
import { useToastStore } from '@/stores/toast.store';
import { useSettingsStore } from '@/stores/settings.store';

const toastStore = useToastStore();
const settingsStore = useSettingsStore();
const settings = ref<Array<{ setting_key: string; description?: string | null; value: string | number }>>([]);
const loading = ref(true);
const saving = ref(false);
const formErrors = ref<Record<string, string[]>>({});

async function loadSettings() {
  loading.value = true;
  try {
    const res = await libraryApi.getSettings();
    settings.value = (res.data || []).map((s) => ({
      setting_key: s.setting_key,
      description: s.description,
      value: s.setting_value?.value ?? '',
    }));
  } catch (err: any) {
    toastStore.error(err.message);
  } finally {
    loading.value = false;
  }
}

async function saveSettings() {
  saving.value = true;
  formErrors.value = {};
  try {
    await libraryApi.updateSettings({
      settings: settings.value.map((s) => ({
        setting_key: s.setting_key,
        value: s.value,
      })),
    });
    await settingsStore.loadPublicPolicies(true);
    toastStore.success('Institutional circulation & fine policies updated.');
  } catch (err: any) {
    formErrors.value = err.validationErrors || {};
    toastStore.error(err.message);
  } finally {
    saving.value = false;
  }
}

onMounted(loadSettings);
</script>

<template>
  <div class="space-y-5 max-w-3xl">
    <div>
      <h2 class="text-xl font-bold text-slate-900">Institutional System Settings & Policies</h2>
      <p class="text-sm text-slate-500">Configure borrowing limits, loan durations, renewal rules, overdue fine rates, and reservation hold durations.</p>
    </div>

    <div v-if="loading" class="text-sm text-slate-400">Loading settings...</div>

    <form v-else class="bg-white rounded-xl border border-slate-200 p-6 space-y-4" @submit.prevent="saveSettings">
      <div
        v-for="(item, index) in settings"
        :key="item.setting_key"
        class="pb-4 border-b border-slate-100 last:border-b-0 space-y-1"
      >
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2">
          <div>
            <label :for="`setting-${item.setting_key}`" class="text-sm font-semibold text-slate-900 font-mono">
              {{ item.setting_key }}
            </label>
            <p class="text-xs text-slate-500">{{ item.description }}</p>
          </div>
          <input
            :id="`setting-${item.setting_key}`"
            v-model="item.value"
            type="text"
            class="w-full sm:w-44 rounded-lg border border-slate-300 px-3 py-1.5 text-sm font-medium text-right"
          />
        </div>
        <p v-if="formErrors[`settings.${index}.value`]" class="text-xs text-rose-600 text-right">
          {{ formErrors[`settings.${index}.value`][0] }}
        </p>
      </div>

      <div class="flex justify-end pt-2">
        <button
          type="submit"
          :disabled="saving"
          class="rounded-lg bg-gradient-to-r from-[#991B1B] to-[#7F1D1D] hover:from-[#7F1D1D] hover:to-[#631515] text-white px-5 py-2 text-xs font-semibold disabled:opacity-50"
        >
          {{ saving ? 'Saving Policies...' : 'Save Policy Settings' }}
        </button>
      </div>
    </form>
  </div>
</template>
