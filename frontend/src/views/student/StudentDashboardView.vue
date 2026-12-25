<script setup>
import { onMounted, ref, computed } from 'vue';
import { useRouter } from 'vue-router';
import { useSupportRequestsStore } from '../../stores/supportRequests.js';
import { useNotificationsStore } from '../../stores/notifications.js';
import { useAuthStore } from '../../stores/auth.js';
import AppShell from '../../layouts/AppShell.vue';
import SupportRequestStatCard from '../../components/SupportRequestStatCard.vue';
import PriorityBadge from '../../components/PriorityBadge.vue';
import StatusBadge from '../../components/StatusBadge.vue';
import PriorityBreakdownCard from '../../components/PriorityBreakdownCard.vue';
import { formatDate } from '../../utils/formatDate.js';
import { getInitials, computeStatusTotals } from '../../utils/supportRequestMetrics.js';
import {
  FileText,
  FilePlus2,
  RefreshCw,
  TriangleAlert,
  Bell,
  Clock,
  CheckCircle2,
  AlertOctagon,
  Inbox,
  Star,
} from 'lucide-vue-next';

const router = useRouter();
const store = useSupportRequestsStore();
const notifications = useNotificationsStore();
const auth = useAuthStore();
const loading = ref(false);
const error = ref('');

onMounted(load);

async function load() {
  loading.value = true;
  error.value = '';
  try {
    await Promise.all([
      store.fetchStats(),
      store.fetchList({ per_page: 8 }),
      notifications.fetchUnreadCount().catch(() => {}),
    ]);
  } catch {
    error.value = 'Could not load your support requests.';
  } finally {
    loading.value = false;
  }
}

const stats = computed(() => computeStatusTotals(store.stats?.by_status));
const escalatedCount = computed(() => Number(store.stats?.overdue ?? 0) + stats.value.reopened);
const resolvedNeedingAction = computed(() =>
  store.supportRequests.filter((r) => r.status === 'resolved'),
);
</script>

<template>
  <AppShell>
    <div class="page-header">
      <div>
        <h1 class="page-title">Welcome, {{ auth.user?.full_name?.split(' ')[0] ?? 'Student' }}</h1>
        <p class="text-sm text-muted mt-1">Submit, track, and confirm resolution of your campus support requests.</p>
      </div>
      <div class="flex items-center gap-2 flex-wrap">
        <router-link to="/notifications" class="btn btn-secondary btn-sm">
          <Bell :size="14" /> Notifications
          <span v-if="notifications.unreadCount > 0" class="badge badge-red">{{ notifications.unreadCount }}</span>
        </router-link>
        <button type="button" class="btn btn-secondary btn-sm" :disabled="loading" @click="load">
          <RefreshCw :size="14" /> Refresh
        </button>
        <router-link to="/support-requests/new" class="btn btn-primary">
          <FilePlus2 :size="16" /> New Support Request
        </router-link>
      </div>
    </div>

    <div v-if="error" class="alert alert-error mb-4" style="justify-content:space-between">
      <span class="flex items-center gap-2"><TriangleAlert :size="15" /> {{ error }}</span>
      <button type="button" class="btn btn-secondary btn-sm" @click="load">Retry</button>
    </div>

    <div
      v-if="resolvedNeedingAction.length"
      class="alert alert-success mb-4"
      style="justify-content:space-between;flex-wrap:wrap"
    >
      <span class="flex items-center gap-2">
        <Star :size="15" />
        <strong>{{ resolvedNeedingAction.length }} resolved request(s)</strong> ready for your feedback or reopen if the issue persists.
      </span>
      <router-link
        :to="{ name: 'SupportRequestDetail', params: { code: resolvedNeedingAction[0].ticket_code } }"
        class="btn btn-secondary btn-sm"
      >
        Review {{ resolvedNeedingAction[0].ticket_code }}
      </router-link>
    </div>

    <div class="section-label">Support request overview</div>
    <div class="grid-4 mb-6">
      <SupportRequestStatCard
        label="Open / Assigned"
        :value="stats.open"
        :meta="`Total submitted: ${stats.total}`"
        pill="Active"
        pill-tone="neutral"
        variant="navy"
        :icon="Inbox"
        :loading="loading && !store.stats"
        to="/my-support-requests?status=open,assigned"
      />
      <SupportRequestStatCard
        label="In Progress"
        :value="stats.inProgress"
        meta="Being worked on by staff"
        pill="In queue"
        pill-tone="warn"
        variant="amber"
        :icon="Clock"
        :loading="loading && !store.stats"
        to="/my-support-requests?status=in_progress,pending_user"
      />
      <SupportRequestStatCard
        label="Resolved / Closed"
        :value="stats.resolved"
        meta="Completed requests"
        :pill="`${stats.resolutionRate}%`"
        pill-tone="ok"
        variant="teal"
        :icon="CheckCircle2"
        :loading="loading && !store.stats"
        to="/my-support-requests?status=resolved,closed"
      />
      <SupportRequestStatCard
        label="Needs Attention"
        :value="escalatedCount"
        meta="Overdue SLA or reopened"
        :pill="escalatedCount ? 'Review' : 'Clear'"
        :pill-tone="escalatedCount ? 'danger' : 'ok'"
        variant="red"
        :icon="AlertOctagon"
        :loading="loading && !store.stats"
        :to="store.stats?.overdue ? '/my-support-requests?overdue=1' : '/my-support-requests?status=reopened'"
      />
    </div>

    <div class="dashboard-columns">
      <div class="dashboard-main-col">
        <div class="card">
          <div class="card-title">
            <span>My Support Requests</span>
            <router-link to="/my-support-requests" class="text-xs" style="font-weight:600">View all</router-link>
          </div>
          <div v-if="store.loading" class="skeleton" style="height:180px" />
          <div v-else-if="store.supportRequests.length" class="table-wrap">
            <table>
              <thead class="thead-blue">
                <tr>
                  <th>Reference</th>
                  <th>Title / Department</th>
                  <th>Priority</th>
                  <th>Assigned To</th>
                  <th>Status</th>
                </tr>
              </thead>
              <tbody>
                <tr
                  v-for="r in store.supportRequests.slice(0, 8)"
                  :key="r.id"
                  style="cursor:pointer"
                  @click="router.push({ name: 'SupportRequestDetail', params: { code: r.ticket_code } })"
                >
                  <td><code>{{ r.ticket_code }}</code></td>
                  <td style="max-width:240px">
                    <div style="font-weight:600" class="truncate">{{ r.title }}</div>
                    <div class="text-xs text-muted">{{ r.department?.name ?? '—' }} · {{ r.category?.name ?? '' }}</div>
                  </td>
                  <td><PriorityBadge :priority="r.priority" /></td>
                  <td>
                    <span v-if="r.assignee" class="table-user">
                      <span class="avatar avatar--sm avatar--soft">{{ getInitials(r.assignee.full_name) }}</span>
                      {{ r.assignee.full_name }}
                    </span>
                    <span v-else class="text-muted text-xs">Awaiting assignment</span>
                  </td>
                  <td><StatusBadge :status="r.status" /></td>
                </tr>
              </tbody>
            </table>
          </div>
          <div v-else class="empty-state">
            <div class="empty-icon"><FileText :size="26" /></div>
            <p>You have no support requests yet.</p>
            <router-link to="/support-requests/new" class="btn btn-primary mt-4">Submit your first support request</router-link>
          </div>
        </div>
      </div>

      <div class="dashboard-side-col">
        <div class="card">
          <div class="card-title"><span>Recent activity</span></div>
          <div v-if="store.supportRequests.length" class="activity-list">
            <div
              v-for="r in store.supportRequests.slice(0, 5)"
              :key="r.id"
              class="activity-item"
              style="cursor:pointer"
              @click="router.push({ name: 'SupportRequestDetail', params: { code: r.ticket_code } })"
            >
              <div class="activity-icon"><FileText :size="16" /></div>
              <div class="activity-body">
                <div class="activity-title">{{ r.title }}</div>
                <div class="activity-sub">{{ r.department?.name ?? r.ticket_code }}</div>
              </div>
              <span class="activity-time">{{ formatDate(r.created_at) }}</span>
            </div>
          </div>
          <div v-else class="text-sm text-muted">No recent activity.</div>
        </div>

        <PriorityBreakdownCard
          :resolution-rate="stats.resolutionRate"
          :by-priority="store.stats?.by_priority"
        />
      </div>
    </div>
  </AppShell>
</template>
