<script setup lang="ts">
import { computed, onMounted, reactive, ref } from 'vue';
import { libraryApi } from '@/services/api/library.api';
import { useAuthStore } from '@/stores/auth.store';
import { useToastStore } from '@/stores/toast.store';
import { useSettingsStore } from '@/stores/settings.store';
import { useFormatters } from '@/composables/useFormatters';
import ConfirmDialog from '@/components/ui/ConfirmDialog.vue';
import EmptyState from '@/components/ui/EmptyState.vue';
import LoadingSpinner from '@/components/ui/LoadingSpinner.vue';
import type { SettingHistoryItem, SystemSettingItem } from '@/types/library';

interface SettingFieldDef {
  key: string;
  label: string;
  helper: string;
  type: 'number' | 'decimal' | 'text' | 'email' | 'boolean';
  unit?: string;
  min?: number;
  max?: number;
  step?: string;
  placeholder?: string;
  spanFull?: boolean;
}

const INSTITUTIONAL_FIELDS: SettingFieldDef[] = [
  {
    key: 'library_name',
    label: 'Library Name',
    helper: 'Shown on the Public OPAC hero, Policies page, PDF receipts, and outgoing branded emails.',
    type: 'text',
    placeholder: 'Folio Library',
  },
  {
    key: 'contact_email',
    label: 'Circulation Contact Email',
    helper: 'Displayed on the public policies page and payment receipts.',
    type: 'email',
    placeholder: 'circulation@library.local',
  },
  {
    key: 'contact_phone',
    label: 'Contact Phone Number',
    helper: 'Desk telephone number for member inquiries.',
    type: 'text',
    placeholder: '+63 (02) 8123-4567',
  },
  {
    key: 'address',
    label: 'Library Address / Building',
    helper: 'Physical campus or building location displayed publicly and in email footers.',
    type: 'text',
    placeholder: 'Main Academic Library Building, Ground Floor',
  },
  {
    key: 'opening_hours',
    label: 'Opening Hours',
    helper: 'Public operating schedule displayed on the Policies & Hours page.',
    type: 'text',
    placeholder: 'Monday - Friday: 8:00 AM - 7:00 PM',
    spanFull: true,
  },
  {
    key: 'tagline',
    label: 'Catalog Tagline',
    helper: 'Short institutional description for the public library catalog.',
    type: 'text',
    placeholder: 'Discover academic, technical, and reference titles across our physical collection.',
    spanFull: true,
  },
];

const CIRCULATION_FIELDS: SettingFieldDef[] = [
  {
    key: 'max_active_loans',
    label: 'Max Active Loans',
    helper: 'Maximum concurrent books a member may borrow at once (1–50).',
    type: 'number',
    unit: 'books',
    min: 1,
    max: 50,
  },
  {
    key: 'loan_duration_days',
    label: 'Standard Loan Period',
    helper: 'Default checkout duration before an item becomes overdue (1–365).',
    type: 'number',
    unit: 'days',
    min: 1,
    max: 365,
  },
  {
    key: 'max_renewals',
    label: 'Max Renewals per Loan',
    helper: 'How many times an eligible loan may be renewed (0–10).',
    type: 'number',
    unit: 'renewals',
    min: 0,
    max: 10,
  },
  {
    key: 'renewal_duration_days',
    label: 'Renewal Extension',
    helper: 'Days added per approved loan renewal (1–180).',
    type: 'number',
    unit: 'days',
    min: 1,
    max: 180,
  },
  {
    key: 'daily_fine_rate',
    label: 'Daily Overdue Fine Rate',
    helper: 'Amount assessed per overdue day after the grace period (0–10,000).',
    type: 'decimal',
    step: '0.50',
    min: 0,
    max: 10000,
  },
  {
    key: 'fine_grace_period_days',
    label: 'Fine Grace Period',
    helper: 'Late days forgiven before daily fines begin accruing (0–30).',
    type: 'number',
    unit: 'days',
    min: 0,
    max: 30,
  },
  {
    key: 'max_unpaid_fine_threshold',
    label: 'Unpaid Fine Block Threshold',
    helper: 'Members owing more than this amount are blocked from borrowing (0 blocks any balance).',
    type: 'decimal',
    step: '1.00',
    min: 0,
    max: 100000,
  },
  {
    key: 'currency_code',
    label: 'Currency Code (ISO-3)',
    helper: '3-letter uppercase currency code used on reports and receipts (e.g. PHP, USD).',
    type: 'text',
    placeholder: 'PHP',
  },
  {
    key: 'currency_symbol',
    label: 'Currency Symbol',
    helper: 'Symbol displayed next to monetary amounts (up to 5 chars, e.g. ₱, $).',
    type: 'text',
    placeholder: '₱',
  },
];

const RESERVATION_AND_REMINDER_FIELDS: SettingFieldDef[] = [
  {
    key: 'reservation_hold_hours',
    label: 'Pickup Hold Window',
    helper: 'Hours a ready reserved copy is held before expiring (1–720).',
    type: 'number',
    unit: 'hours',
    min: 1,
    max: 720,
  },
  {
    key: 'max_active_reservations',
    label: 'Max Active Reservations',
    helper: 'Maximum concurrent holds a member can keep in queue (1–20).',
    type: 'number',
    unit: 'holds',
    min: 1,
    max: 20,
  },
  {
    key: 'due_soon_reminder_hours',
    label: 'Due-Soon Reminder Lead Time',
    helper: 'Hours before due date to send proactive return reminders (1–168).',
    type: 'number',
    unit: 'hours',
    min: 1,
    max: 168,
  },
  {
    key: 'hold_expiring_reminder_hours',
    label: 'Hold-Expiring Reminder Lead Time',
    helper: 'Hours before pickup expiry to remind members to collect holds (1–168).',
    type: 'number',
    unit: 'hours',
    min: 1,
    max: 168,
  },
];

const ALL_FIELD_KEYS = [
  ...INSTITUTIONAL_FIELDS.map((f) => f.key),
  ...CIRCULATION_FIELDS.map((f) => f.key),
  ...RESERVATION_AND_REMINDER_FIELDS.map((f) => f.key),
  'allow_public_registration',
];

const authStore = useAuthStore();
const toastStore = useToastStore();
const settingsStore = useSettingsStore();
const { formatDateTime } = useFormatters();

const values = reactive<Record<string, string | number | boolean>>({});
const savedSnapshot = ref<Record<string, string | number | boolean>>({});
const keyOrder = ref<string[]>([]);
const mailMeta = ref<{ mail_mailer?: string; mail_from_address?: string; mail_from_name?: string }>({});
const history = ref<SettingHistoryItem[]>([]);
const loading = ref(true);
const loadError = ref<string | null>(null);
const saving = ref(false);
const resetting = ref(false);
const resetDialogOpen = ref(false);
const sendingTestEmail = ref(false);
const testEmailRecipient = ref('');
const sampleLateDays = ref(5);
const keyErrors = ref<Record<string, string>>({});

const hasUnsavedChanges = computed(() =>
  keyOrder.value.some((k) => String(values[k] ?? '') !== String(savedSnapshot.value[k] ?? ''))
);

const previewCurrency = computed(() => String(values.currency_symbol || '₱'));
const simulatedFine = computed(() => {
  const days = Math.max(0, Number(sampleLateDays.value) || 0);
  const grace = Math.max(0, Number(values.fine_grace_period_days) || 0);
  const rate = Math.max(0, Number(values.daily_fine_rate) || 0);
  const chargeable = Math.max(0, days - grace);
  return {
    chargeable,
    total: (chargeable * rate).toFixed(2),
  };
});

function hydrateSettings(items: SystemSettingItem[]) {
  const nextSnapshot: Record<string, string | number | boolean> = {};
  const keys: string[] = [];

  for (const item of items) {
    const raw = item.setting_value?.value;
    const val = item.setting_key === 'allow_public_registration'
      ? raw === true || raw === 'true' || raw === 1 || raw === '1'
      : raw ?? '';
    values[item.setting_key] = val;
    nextSnapshot[item.setting_key] = val;
    keys.push(item.setting_key);
  }

  keyOrder.value = keys;
  savedSnapshot.value = nextSnapshot;
}

async function loadSettings() {
  loading.value = true;
  loadError.value = null;
  try {
    const [settingsRes, historyRes] = await Promise.all([
      libraryApi.getSettings(),
      libraryApi.getSettingsHistory().catch(() => ({ data: [] as SettingHistoryItem[] })),
    ]);
    hydrateSettings(settingsRes.data || []);
    mailMeta.value = settingsRes.meta || {};
    history.value = historyRes.data || [];
    if (!testEmailRecipient.value && authStore.user?.email) {
      testEmailRecipient.value = authStore.user.email;
    }
  } catch (err: any) {
    const message = err.message || 'Unable to load system settings.';
    loadError.value = message;
    toastStore.error(message);
  } finally {
    loading.value = false;
  }
}

function discardChanges() {
  for (const key of keyOrder.value) {
    values[key] = savedSnapshot.value[key];
  }
  keyErrors.value = {};
  toastStore.add('Reverted unsaved changes.');
}

async function saveSettings() {
  saving.value = true;
  keyErrors.value = {};

  const payloadSettings = ALL_FIELD_KEYS
    .filter((key) => key in values)
    .map((key) => ({
      setting_key: key,
      value: values[key],
    }));

  try {
    await libraryApi.updateSettings({ settings: payloadSettings });
    await Promise.all([
      settingsStore.loadPublicPolicies(true),
      loadSettings(),
    ]);
    toastStore.success('System settings and institutional policies saved.');
  } catch (err: any) {
    const rawErrors: Record<string, string[]> = err.validationErrors || {};
    const mapped: Record<string, string> = {};
    for (const [field, messages] of Object.entries(rawErrors)) {
      const match = field.match(/^settings\.(\d+)\.value$/);
      if (match && payloadSettings[Number(match[1])]) {
        mapped[payloadSettings[Number(match[1])].setting_key] = messages[0];
      }
    }
    keyErrors.value = mapped;
    toastStore.error(err.message || 'Unable to save system settings.');
  } finally {
    saving.value = false;
  }
}

async function confirmResetDefaults() {
  resetting.value = true;
  try {
    const res = await libraryApi.resetSettingsDefaults();
    hydrateSettings(res.data || []);
    resetDialogOpen.value = false;
    await Promise.all([
      settingsStore.loadPublicPolicies(true),
      libraryApi.getSettingsHistory().then((h) => { history.value = h.data || []; }).catch(() => {}),
    ]);
    toastStore.success('All system settings restored to institutional defaults.');
  } catch (err: any) {
    toastStore.error(err.message || 'Unable to reset defaults.');
  } finally {
    resetting.value = false;
  }
}

async function handleSendTestEmail() {
  sendingTestEmail.value = true;
  try {
    const res = await libraryApi.sendTestEmail({
      recipient_email: testEmailRecipient.value.trim() || undefined,
    });
    toastStore.success(res.message || 'Test email sent!');
    const h = await libraryApi.getSettingsHistory().catch(() => null);
    if (h) history.value = h.data || [];
  } catch (err: any) {
    toastStore.error(err.message || 'Failed to send test email.');
  } finally {
    sendingTestEmail.value = false;
  }
}

function summarizeHistoryChanges(item: SettingHistoryItem): string {
  if (item.action === 'system_settings.reset_defaults') {
    return 'Restored all settings to baseline defaults';
  }
  if (item.action === 'system_settings.test_email_sent') {
    const email = item.after_data?.recipient_email || 'admin';
    return `Sent diagnostic test email to ${email}`;
  }
  const before = item.before_data || {};
  const after = item.after_data || {};
  const changed = Object.keys(after).filter((k) => String(before[k] ?? '') !== String(after[k] ?? ''));
  if (!changed.length) return 'Saved policy configuration';
  const preview = changed
    .slice(0, 3)
    .map((k) => `${k}: ${String(before[k] ?? '—')} → ${String(after[k] ?? '—')}`)
    .join(', ');
  return changed.length > 3 ? `${preview} (+${changed.length - 3} more)` : preview;
}

onMounted(loadSettings);
</script>

<template>
  <div class="space-y-6 w-full">
    <!-- Top Header & Sticky Action Controls -->
    <div class="flex flex-col md:flex-row md:items-center justify-between gap-4">
      <div>
        <div class="flex flex-wrap items-center gap-2.5">
          <h2 class="font-display text-2xl font-semibold text-ink">Institutional System Settings</h2>
          <span
            v-if="hasUnsavedChanges"
            class="rounded-full bg-amber-100 text-amber-900 border border-amber-200 px-3 py-0.5 text-[11px] font-bold"
          >
            Unsaved Changes
          </span>
        </div>
        <p class="text-sm text-ink-muted mt-0.5">
          Configure public library branding, borrowing rules, fine calculations, reminders, and mail diagnostics.
        </p>
      </div>

      <div v-if="!loading && !loadError" class="flex flex-wrap items-center gap-2.5">
        <button
          v-if="hasUnsavedChanges"
          type="button"
          class="btn-overtake-outline px-4 py-2 text-xs"
          @click="discardChanges"
        >
          Discard
        </button>
        <button
          type="button"
          class="rounded-full border border-black/14 bg-white hover:bg-surface px-4 py-2 text-xs font-semibold text-ink transition-colors cursor-pointer"
          @click="resetDialogOpen = true"
        >
          Reset to Defaults
        </button>
        <button
          type="button"
          :disabled="saving"
          class="btn-overtake-dark inline-flex items-center gap-1.5 px-5 py-2.5 text-xs disabled:opacity-50"
          @click="saveSettings"
        >
          <LoadingSpinner v-if="saving" size="xs" />
          <span>{{ saving ? 'Saving Settings...' : 'Save All Settings' }}</span>
        </button>
      </div>
    </div>

    <!-- Loading Skeleton -->
    <div v-if="loading" class="space-y-6">
      <div v-for="card in 3" :key="card" class="card-editorial p-6 space-y-4">
        <div class="h-5 w-56 rounded-full skeleton-shimmer" />
        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
          <div v-for="n in 4" :key="n" class="h-16 rounded-2xl skeleton-shimmer" />
        </div>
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

    <form v-else class="space-y-6" @submit.prevent="saveSettings">
      <!-- 1. Institutional Profile -->
      <section class="card-editorial p-6 space-y-5">
        <div class="border-b border-black/6 pb-4">
          <h3 class="font-display text-lg font-semibold text-ink">Institutional Profile &amp; Public Branding</h3>
          <p class="text-xs text-ink-muted mt-0.5">
            Changes update the Public OPAC catalog, Policies &amp; Hours page, PDF payment receipts, and branded email footers immediately.
          </p>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
          <div
            v-for="field in INSTITUTIONAL_FIELDS"
            :key="field.key"
            :class="field.spanFull ? 'md:col-span-2' : ''"
          >
            <label :for="`setting-${field.key}`" class="block text-xs font-semibold text-ink mb-1">
              {{ field.label }}
            </label>
            <input
              :id="`setting-${field.key}`"
              v-model="values[field.key]"
              :type="field.type"
              :placeholder="field.placeholder"
              class="w-full rounded-xl border border-black/14 bg-surface/50 focus:bg-white focus:border-ink px-3.5 py-2 text-sm text-ink focus:outline-none"
            />
            <p class="text-[11px] text-ink-muted mt-1">{{ field.helper }}</p>
            <p v-if="keyErrors[field.key]" class="text-xs text-rose-600 mt-1">{{ keyErrors[field.key] }}</p>
          </div>
        </div>
      </section>

      <!-- 2. Circulation & Fine Policies + Live Fine Calculator -->
      <section class="card-editorial p-6 space-y-5">
        <div class="border-b border-black/6 pb-4">
          <h3 class="font-display text-lg font-semibold text-ink">Circulation, Renewal &amp; Fine Policies</h3>
          <p class="text-xs text-ink-muted mt-0.5">
            Enforced atomically across desk checkouts, returns, renewals, and member borrowing eligibility checks.
          </p>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
          <div v-for="field in CIRCULATION_FIELDS" :key="field.key">
            <label :for="`setting-${field.key}`" class="block text-xs font-semibold text-ink mb-1">
              {{ field.label }}
              <span v-if="field.unit" class="text-ink-muted font-normal">({{ field.unit }})</span>
            </label>
            <input
              :id="`setting-${field.key}`"
              v-model="values[field.key]"
              :type="field.type === 'number' || field.type === 'decimal' ? 'number' : 'text'"
              :min="field.min"
              :max="field.max"
              :step="field.step || (field.type === 'number' ? '1' : undefined)"
              :placeholder="field.placeholder"
              class="w-full rounded-xl border border-black/14 bg-surface/50 focus:bg-white focus:border-ink px-3.5 py-2 text-sm font-medium text-ink focus:outline-none"
            />
            <p class="text-[11px] text-ink-muted mt-1">{{ field.helper }}</p>
            <p v-if="keyErrors[field.key]" class="text-xs text-rose-600 mt-1">{{ keyErrors[field.key] }}</p>
          </div>
        </div>

        <!-- Live Overdue Fine Calculator Preview -->
        <div class="rounded-2xl bg-forest text-white p-4 sm:p-5 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
          <div class="space-y-1">
            <div class="text-[10px] font-bold uppercase tracking-widest text-lime">Live Policy Simulator</div>
            <div class="text-sm font-medium text-white/95">
              A book returned
              <input
                v-model.number="sampleLateDays"
                type="number"
                min="0"
                max="120"
                aria-label="Simulated days late"
                class="w-16 mx-1 rounded-lg bg-white/15 border border-white/20 px-2 py-0.5 text-center font-bold text-lime focus:outline-none focus:border-lime"
              />
              day(s) late has <strong>{{ simulatedFine.chargeable }} chargeable day(s)</strong> after grace period.
            </div>
          </div>
          <div class="shrink-0 text-left sm:text-right">
            <div class="text-[10px] font-semibold uppercase tracking-wider text-[#b7bcbc]">Assessed Fine</div>
            <div class="font-display text-2xl font-bold text-lime">
              {{ previewCurrency }}{{ simulatedFine.total }}
            </div>
          </div>
        </div>
      </section>

      <!-- 3. Reservations, Reminders & Public Self-Registration -->
      <section class="card-editorial p-6 space-y-5">
        <div class="border-b border-black/6 pb-4">
          <h3 class="font-display text-lg font-semibold text-ink">Reservations, Reminders &amp; Enrollment</h3>
          <p class="text-xs text-ink-muted mt-0.5">
            Control hold expiry durations, automated email reminder lead times, and public membership intake.
          </p>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
          <div v-for="field in RESERVATION_AND_REMINDER_FIELDS" :key="field.key">
            <label :for="`setting-${field.key}`" class="block text-xs font-semibold text-ink mb-1">
              {{ field.label }}
              <span v-if="field.unit" class="text-ink-muted font-normal">({{ field.unit }})</span>
            </label>
            <input
              :id="`setting-${field.key}`"
              v-model="values[field.key]"
              type="number"
              :min="field.min"
              :max="field.max"
              step="1"
              class="w-full rounded-xl border border-black/14 bg-surface/50 focus:bg-white focus:border-ink px-3.5 py-2 text-sm font-medium text-ink focus:outline-none"
            />
            <p class="text-[11px] text-ink-muted mt-1">{{ field.helper }}</p>
            <p v-if="keyErrors[field.key]" class="text-xs text-rose-600 mt-1">{{ keyErrors[field.key] }}</p>
          </div>
        </div>

        <!-- Allow Public Self-Registration Toggle -->
        <div class="rounded-2xl border border-black/8 bg-surface/65 p-4 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
          <div>
            <div class="flex items-center gap-2">
              <span class="text-sm font-semibold text-ink">Allow Public Self-Registration</span>
              <span
                class="rounded-full px-2.5 py-0.5 text-[10px] font-bold uppercase tracking-wider"
                :class="values.allow_public_registration ? 'bg-lime/45 text-forest' : 'bg-amber-100 text-amber-900'"
              >
                {{ values.allow_public_registration ? 'Open' : 'Staff Only' }}
              </span>
            </div>
            <p class="text-xs text-ink-muted mt-0.5">
              When disabled, the public `/register` page pauses online applications and directs visitors to the circulation desk.
            </p>
          </div>
          <button
            type="button"
            role="switch"
            :aria-checked="Boolean(values.allow_public_registration)"
            aria-label="Toggle public self-registration"
            class="relative inline-flex h-7 w-12 shrink-0 items-center rounded-full transition-colors cursor-pointer"
            :class="values.allow_public_registration ? 'bg-ink' : 'bg-black/20'"
            @click="values.allow_public_registration = !values.allow_public_registration"
          >
            <span
              class="inline-block h-5 w-5 transform rounded-full transition-transform"
              :class="values.allow_public_registration ? 'translate-x-6 bg-lime' : 'translate-x-1 bg-white'"
            />
          </button>
        </div>
      </section>

      <!-- Bottom Save Button -->
      <div class="flex justify-end">
        <button
          type="submit"
          :disabled="saving"
          class="btn-overtake-dark inline-flex items-center gap-1.5 px-6 py-2.5 text-xs disabled:opacity-50"
        >
          <LoadingSpinner v-if="saving" size="xs" />
          <span>{{ saving ? 'Saving Settings...' : 'Save All Settings' }}</span>
        </button>
      </div>
    </form>

    <!-- 4. Email Delivery Diagnostics & Recent Policy Change History -->
    <div v-if="!loading && !loadError" class="grid grid-cols-1 xl:grid-cols-12 gap-6">
      <!-- Mail Diagnostics Card -->
      <section class="xl:col-span-5 card-editorial p-6 space-y-4">
        <div>
          <h3 class="font-display text-lg font-semibold text-ink">Email Transport Diagnostics</h3>
          <p class="text-xs text-ink-muted mt-0.5">
            Send a live branded test email to verify your Resend / SMTP delivery configuration.
          </p>
        </div>

        <dl class="grid grid-cols-2 gap-3 text-xs">
          <div class="rounded-2xl bg-surface p-3.5">
            <dt class="text-[10px] font-bold uppercase tracking-wider text-ink-muted">Active Driver</dt>
            <dd class="font-mono font-bold text-ink mt-1 uppercase">{{ mailMeta.mail_mailer || 'log' }}</dd>
          </div>
          <div class="rounded-2xl bg-surface p-3.5">
            <dt class="text-[10px] font-bold uppercase tracking-wider text-ink-muted">Sender Identity</dt>
            <dd class="font-semibold text-ink mt-1 truncate" :title="mailMeta.mail_from_address">
              {{ mailMeta.mail_from_address || 'Not configured' }}
            </dd>
          </div>
        </dl>

        <div class="space-y-2 pt-1">
          <label for="diagnostic-email-input" class="block text-xs font-semibold text-ink">Recipient Email</label>
          <div class="flex flex-col sm:flex-row gap-2">
            <input
              id="diagnostic-email-input"
              v-model="testEmailRecipient"
              type="email"
              placeholder="admin@example.com"
              class="flex-1 rounded-xl border border-black/14 bg-surface/50 focus:bg-white focus:border-ink px-3.5 py-2 text-sm text-ink focus:outline-none"
            />
            <button
              type="button"
              :disabled="sendingTestEmail"
              class="btn-overtake-dark inline-flex items-center justify-center gap-1.5 px-4 py-2 text-xs shrink-0 disabled:opacity-50"
              @click="handleSendTestEmail"
            >
              <LoadingSpinner v-if="sendingTestEmail" size="xs" />
              <span>{{ sendingTestEmail ? 'Sending...' : 'Send Test Email' }}</span>
            </button>
          </div>
        </div>
      </section>

      <!-- Recent Settings Change History -->
      <section class="xl:col-span-7 card-editorial p-6">
        <div class="mb-4">
          <h3 class="font-display text-lg font-semibold text-ink">Recent Policy Change History</h3>
          <p class="text-xs text-ink-muted mt-0.5">
            Audited record of the latest policy updates, resets, and diagnostic emails.
          </p>
        </div>

        <EmptyState
          v-if="!history.length"
          compact
          title="No policy changes recorded yet"
          description="Every setting update and default reset is automatically logged here."
        />

        <ul v-else class="divide-y divide-black/6">
          <li
            v-for="item in history"
            :key="item.id"
            class="py-3 first:pt-0 last:pb-0 flex flex-col sm:flex-row sm:items-start justify-between gap-2"
          >
            <div class="min-w-0">
              <div class="text-xs font-semibold text-ink">
                {{ item.actor?.name || 'System' }}
                <span class="text-ink-muted font-normal">({{ item.actor?.email || 'system' }})</span>
              </div>
              <p class="text-xs text-ink-muted mt-0.5 wrap-break-word">
                {{ summarizeHistoryChanges(item) }}
              </p>
            </div>
            <span class="shrink-0 text-[11px] font-medium text-ink-muted whitespace-nowrap">
              {{ formatDateTime(item.created_at) }}
            </span>
          </li>
        </ul>
      </section>
    </div>

    <ConfirmDialog
      :open="resetDialogOpen"
      title="Reset All Settings to Defaults?"
      message="This will restore all circulation limits, fine rates, reminder windows, and institutional profile fields back to their baseline defaults. This action is recorded in the audit log."
      confirm-label="Yes, Reset Defaults"
      cancel-label="Cancel"
      variant="danger"
      :loading="resetting"
      @confirm="confirmResetDefaults"
      @cancel="resetDialogOpen = false"
    />
  </div>
</template>
