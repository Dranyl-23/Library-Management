<script setup lang="ts">
import { computed, onMounted, ref } from 'vue';
import { libraryApi } from '@/services/api/library.api';
import { useToastStore } from '@/stores/toast.store';
import { useFormatters } from '@/composables/useFormatters';
import ConfirmDialog from '@/components/ui/ConfirmDialog.vue';
import LoadingSpinner from '@/components/ui/LoadingSpinner.vue';
import EmptyState from '@/components/ui/EmptyState.vue';
import type { ActiveSession, SecurityActivityItem } from '@/types/library';

const toastStore = useToastStore();
const { formatDateTime } = useFormatters();

const sessions = ref<ActiveSession[]>([]);
const activity = ref<SecurityActivityItem[]>([]);
const loading = ref(true);
const loadError = ref<string | null>(null);
const revokingId = ref<number | null>(null);
const revokingOthers = ref(false);
const revokeAllOpen = ref(false);

const otherSessionsCount = computed(() => sessions.value.filter((s) => !s.is_current).length);

const ACTION_LABELS: Record<string, { label: string; tone: 'positive' | 'warning' | 'neutral' }> = {
  'auth.login': { label: 'Signed in', tone: 'positive' },
  'auth.login_failed': { label: 'Failed sign-in attempt', tone: 'warning' },
  'auth.logout': { label: 'Signed out', tone: 'neutral' },
  'auth.password_updated': { label: 'Password changed', tone: 'positive' },
  'auth.email_verified': { label: 'Email verified', tone: 'positive' },
  'auth.profile_updated': { label: 'Account profile updated', tone: 'neutral' },
  'auth.session_revoked': { label: 'Revoked a device session', tone: 'neutral' },
  'auth.sessions_revoked': { label: 'Signed out of all other devices', tone: 'neutral' },
};

function describeAction(action: string) {
  return ACTION_LABELS[action] || { label: action.replace(/^auth\./, '').replace(/_/g, ' '), tone: 'neutral' as const };
}

function summarizeUserAgent(ua?: string | null): string {
  if (!ua) return 'Browser session';
  const browser =
    ua.includes('Edg/') ? 'Microsoft Edge' :
    ua.includes('Chrome/') ? 'Chrome' :
    ua.includes('Firefox/') ? 'Firefox' :
    ua.includes('Safari/') ? 'Safari' : 'Web Client';
  const os =
    ua.includes('Windows') ? 'Windows' :
    ua.includes('Mac OS') ? 'macOS' :
    ua.includes('Android') ? 'Android' :
    ua.includes('iPhone') || ua.includes('iPad') ? 'iOS' :
    ua.includes('Linux') ? 'Linux' : '';
  return os ? `${browser} on ${os}` : browser;
}

async function loadSecurityData() {
  loading.value = true;
  loadError.value = null;
  try {
    const [sessionsRes, activityRes] = await Promise.all([
      libraryApi.getActiveSessions(),
      libraryApi.getSecurityActivity(),
    ]);
    sessions.value = sessionsRes.data || [];
    activity.value = activityRes.data || [];
  } catch (err: any) {
    loadError.value = err.message || 'Unable to load session and security history.';
  } finally {
    loading.value = false;
  }
}

async function handleRevokeSession(session: ActiveSession) {
  revokingId.value = session.id;
  try {
    await libraryApi.revokeSession(session.id);
    toastStore.success('Session revoked.');
    await loadSecurityData();
  } catch (err: any) {
    toastStore.error(err.message || 'Unable to revoke session.');
  } finally {
    revokingId.value = null;
  }
}

async function confirmRevokeOthers() {
  revokingOthers.value = true;
  try {
    const res = await libraryApi.revokeOtherSessions();
    revokeAllOpen.value = false;
    toastStore.success(res.message || 'Signed out of all other active sessions.');
    await loadSecurityData();
  } catch (err: any) {
    toastStore.error(err.message || 'Unable to revoke other sessions.');
  } finally {
    revokingOthers.value = false;
  }
}

onMounted(loadSecurityData);
defineExpose({ reload: loadSecurityData });
</script>

<template>
  <div class="grid grid-cols-1 xl:grid-cols-2 gap-6">
    <!-- Active Sessions Card -->
    <div class="card-editorial p-4 sm:p-6 flex flex-col justify-between gap-4">
      <div>
        <div class="flex flex-wrap items-start justify-between gap-3">
          <div class="min-w-0">
            <h3 class="font-display text-lg font-semibold text-ink">Active Sessions &amp; Devices</h3>
            <p class="text-xs text-ink-muted mt-0.5">
              Review devices currently signed in to your Folio account and revoke any unrecognized session.
            </p>
          </div>
          <button
            v-if="otherSessionsCount > 0"
            type="button"
            class="rounded-full border border-rose-200 bg-rose-50 hover:bg-rose-100 text-rose-700 px-3.5 py-1.5 text-xs font-semibold whitespace-nowrap transition-colors cursor-pointer shrink-0"
            @click="revokeAllOpen = true"
          >
            Sign Out Other Devices ({{ otherSessionsCount }})
          </button>
        </div>

        <div v-if="loading" class="mt-5 space-y-3">
          <div v-for="n in 3" :key="n" class="h-16 rounded-2xl skeleton-shimmer" />
        </div>

        <EmptyState
          v-else-if="loadError"
          variant="error"
          compact
          title="Unable to load active sessions"
          :description="loadError"
          action-label="Retry"
          class="mt-4"
          @action="loadSecurityData"
        />

        <EmptyState
          v-else-if="!sessions.length"
          compact
          title="No active token sessions"
          description="Your active API sessions will appear here once issued."
          class="mt-4"
        />

        <ul v-else class="mt-5 space-y-2.5">
          <li
            v-for="session in sessions"
            :key="session.id"
            class="rounded-2xl border border-black/8 bg-surface/65 px-4 py-3 flex flex-col sm:flex-row sm:items-center justify-between gap-2.5 sm:gap-3"
          >
            <div class="min-w-0">
              <div class="flex flex-wrap items-center gap-2">
                <span class="text-sm font-semibold text-ink truncate">
                  {{ session.name || 'Web Session' }}
                </span>
                <span
                  v-if="session.is_current"
                  class="rounded-full bg-lime/50 text-forest px-2.5 py-0.5 text-[10px] font-bold uppercase tracking-wider whitespace-nowrap shrink-0"
                >
                  Current Session
                </span>
              </div>
              <div class="text-[11px] text-ink-muted mt-1 flex flex-wrap gap-x-3 gap-y-0.5">
                <span>Started: {{ formatDateTime(session.created_at) }}</span>
                <span v-if="session.last_used_at">Last active: {{ formatDateTime(session.last_used_at) }}</span>
                <span v-if="session.expires_at">Expires: {{ formatDateTime(session.expires_at) }}</span>
              </div>
            </div>

            <button
              v-if="!session.is_current"
              type="button"
              :disabled="revokingId === session.id"
              class="self-start sm:self-auto shrink-0 whitespace-nowrap inline-flex items-center gap-1.5 rounded-full border border-rose-200 bg-white hover:bg-rose-50 text-rose-700 px-3 py-1.5 text-xs font-semibold transition-colors cursor-pointer disabled:opacity-50"
              @click="handleRevokeSession(session)"
            >
              <LoadingSpinner v-if="revokingId === session.id" size="xs" />
              <span>Revoke</span>
            </button>
          </li>
        </ul>
      </div>
    </div>

    <!-- Recent Security Activity Card -->
    <div class="card-editorial p-4 sm:p-6">
      <div class="flex items-start justify-between gap-3">
        <div class="min-w-0">
          <h3 class="font-display text-lg font-semibold text-ink">Recent Security Activity</h3>
          <p class="text-xs text-ink-muted mt-0.5">
            Latest sign-ins, password updates, and session changes recorded for your account.
          </p>
        </div>
        <button
          type="button"
          class="shrink-0 whitespace-nowrap rounded-full border border-black/10 bg-surface hover:bg-surface-strong px-3 py-1 text-[11px] font-semibold text-ink transition-colors cursor-pointer"
          @click="loadSecurityData"
        >
          Refresh
        </button>
      </div>

      <div v-if="loading" class="mt-5 space-y-2.5">
        <div v-for="n in 4" :key="n" class="h-12 rounded-2xl skeleton-shimmer" />
      </div>

      <EmptyState
        v-else-if="!activity.length"
        compact
        title="No security events recorded yet"
        description="Sign-ins, password updates, and session revocations will appear here."
        class="mt-4"
      />

      <ul v-else class="mt-5 divide-y divide-black/6">
        <li
          v-for="item in activity"
          :key="item.id"
          class="py-3 first:pt-0 last:pb-0 flex flex-col sm:flex-row sm:items-start justify-between gap-1.5 sm:gap-3"
        >
          <div class="flex items-start gap-2.5 min-w-0">
            <span
              class="mt-1.5 w-2 h-2 rounded-full shrink-0"
              :class="
                describeAction(item.action).tone === 'warning'
                  ? 'bg-rose-500'
                  : describeAction(item.action).tone === 'positive'
                    ? 'bg-teal'
                    : 'bg-ink/40'
              "
            />
            <div class="min-w-0">
              <div class="text-sm font-semibold text-ink">
                {{ describeAction(item.action).label }}
              </div>
              <div class="text-[11px] text-ink-muted truncate">
                {{ summarizeUserAgent(item.user_agent) }}
                <span v-if="item.ip_address"> &middot; IP {{ item.ip_address }}</span>
              </div>
            </div>
          </div>
          <span class="shrink-0 text-[11px] font-medium text-ink-muted whitespace-nowrap">
            {{ formatDateTime(item.created_at) }}
          </span>
        </li>
      </ul>
    </div>

    <ConfirmDialog
      :open="revokeAllOpen"
      title="Sign Out All Other Devices?"
      :message="`This will immediately revoke ${otherSessionsCount} other active ${otherSessionsCount === 1 ? 'session' : 'sessions'} while keeping your current session signed in.`"
      confirm-label="Sign Out Others"
      cancel-label="Cancel"
      variant="danger"
      :loading="revokingOthers"
      @confirm="confirmRevokeOthers"
      @cancel="revokeAllOpen = false"
    />
  </div>
</template>
