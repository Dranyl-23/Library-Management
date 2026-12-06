<script setup lang="ts">
import { onMounted, ref } from 'vue';
import { libraryApi } from '@/services/api/library.api';
import { useToastStore } from '@/stores/toast.store';
import { useSettingsStore } from '@/stores/settings.store';
import EmptyState from '@/components/ui/EmptyState.vue';
import LoadingSpinner from '@/components/ui/LoadingSpinner.vue';

const toastStore = useToastStore();
const settingsStore = useSettingsStore();
const settings = ref<Array<{ setting_key: string; description?: string | null; value: string | number }>>([]);
const loading = ref(true);
const loadError = ref<string | null>(null);
const saving = ref(false);
const formErrors = ref<Record<string, string[]>>({});

async function loadSettings() {
  loading.value = true;
  loadError.value = null;
  try {
    const res = await libraryApi.getSettings();
    settings.value = (res.data || []).map((s) => ({
      setting_key: s.setting_key,
      description: s.description,
      value: s.setting_value?.value ?? '',
    }));
  } catch (err: any) {
    const message = err.message || 'Unable to load system settings.';
    loadError.value = message;
    toastStore.error(message);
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
  <div class="space-y-5 w-full">
    <div>
      <h2 class="font-display text-2xl font-semibold text-ink">Institutional System Settings &amp; Policies</h2>
      <p class="text-sm text-ink-muted mt-0.5">Configure borrowing limits, loan durations, renewal rules, overdue fine rates, and reservation hold durations.</p>
    </div>

    <div v-if="loading" class="card-editorial p-6 space-y-5">
      <div
        v-for="n in 6"
        :key="n"
        class="pb-4 border-b border-black/6 last:border-b-0 flex flex-col sm:flex-row sm:items-center justify-between gap-3"
      >
        <div class="space-y-2 flex-1">
          <div class="h-4 w-48 rounded-full skeleton-shimmer" />
          <div class="h-3 w-72 max-w-full rounded-full skeleton-shimmer" />
        </div>
        <div class="h-9 w-full sm:w-48 rounded-xl skeleton-shimmer" />
      </div>
    </div>

    <EmptyState
      v-else-if="loadError"
      variant="error"
      title="Unable to load system settings"
      :description="loadError"
      action-label="Retry"
      @action="loadSettings"
    />

    <form v-else class="card-editorial p-6 space-y-4" @submit.prevent="saveSettings">
      <div
        v-for="(item, index) in settings"
        :key="item.setting_key"
        class="pb-4 border-b border-black/6 last:border-b-0 space-y-1"
      >
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2">
          <div>
            <label :for="`setting-${item.setting_key}`" class="text-sm font-semibold text-ink font-mono">
              {{ item.setting_key }}
            </label>
            <p class="text-xs text-ink-muted">{{ item.description }}</p>
          </div>
          <input
            :id="`setting-${item.setting_key}`"
            v-model="item.value"
            type="text"
            class="w-full sm:w-48 rounded-xl border border-black/14 bg-surface/50 focus:bg-white focus:border-ink px-3.5 py-2 text-sm font-medium text-right focus:outline-none"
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
          class="btn-overtake-dark inline-flex items-center gap-1.5 px-6 py-2.5 text-xs disabled:opacity-50"
        >
          <LoadingSpinner v-if="saving" size="xs" />
          {{ saving ? 'Saving Policies...' : 'Save Policy Settings' }}
        </button>
      </div>
    </form>
  </div>
</template>
