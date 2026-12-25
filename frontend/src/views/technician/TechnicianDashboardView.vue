<script setup>
import { computed, onMounted, ref } from 'vue';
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
import { STATUS_LABELS } from '../../utils/constants.js';
import { computeStatusTotals } from '../../utils/supportRequestMetrics.js';
import {
  ClipboardList,
  FileText,
  RefreshCw,
  TriangleAlert,
  CheckCircle2,
  Clock,
  AlertOctagon,
  Bell,
  Play,
  PauseCircle,
  Check,
  Building2,
} from 'lucide-vue-next';

const router = useRouter();
const auth = useAuthStore();
const store = useSupportRequestsStore();
const notifications = useNotificationsStore();

const loading = ref(false);
const error = ref('');
const notice = ref('');
const busyCode = ref('');

onMounted(load);

async function load() {
  loading.value = true;
  error.value = '';
  try {
    await Promise.all([
      store.fetchStats(),
      store.fetchList({ per_page: 20 }),
      notifications.fetchUnreadCount().catch(() => {}),
    ]);
  } catch {
    error.value = 'Could not load your support request queue.';
  } finally {
    loading.value = false;
  }
}

async function advanceStatus(request, nextStatus) {
  busyCode.value = request.ticket_code;
  notice.value = '';
  error.value = '';
  try {
    await store.updateStatus(request.ticket_code, nextStatus);
    notice.value = `${request.ticket_code} moved to ${STATUS_LABELS[nextStatus] ?? nextStatus}.`;
    await load();
  } catch (e) {
    error.value = e.response?.data?.errors?.status?.[0]
      ?? e.response?.data?.message
      ?? 'Status update failed.';
  } finally {
    busyCode.value = '';
  }
}

const stats = computed(() => computeStatusTotals(store.stats?.by_status));
const assignedCount = computed(() => {
  const s = store.stats?.by_status ?? {};
  return Number(s.assigned ?? 0) + Number(s.reopened ?? 0);
});
const overdueCount = computed(() => Number(store.stats?.overdue ?? 0));
</script>

<template>
  <AppShell>
    <div class="page-header">
      <div>
        <h1 class="page-title">Technician Dashboard</h1>
        <p class="text-sm text-muted flex items-center gap-2 mt-1">
          <Building2 :size="14" />
          {{ auth.user?.department_name ?? 'Assigned Support Queue' }}
        </p>
      </div>
      <div class="flex items-center gap-2 flex-wrap">
        <router-link to="/notifications" class="btn btn-secondary btn-sm">
          <Bell :size="14" /> Notifications
          <span v-if="notifications.unreadCount > 0" class="badge badge-red">{{ notifications.unreadCount }}</span>
        </router-link>
        <button type="button" class="btn btn-secondary btn-sm" :disabled="loading" @click="load">
          <RefreshCw :size="14" /> Refresh
        </button>
        <router-link to="/queue" class="btn btn-primary btn-sm">
          <ClipboardList :size="15" /> Open Full Queue
        </router-link>
      </div>
    </div>

    <div v-if="notice" class="alert alert-success mb-4">
      <CheckCircle2 :size="15" /> {{ notice }}
    </div>
    <div v-if="error" class="alert alert-error mb-4" style="justify-content:space-between">
      <span class="flex items-center gap-2"><TriangleAlert :size="15" /> {{ error }}</span>
      <button type="button" class="btn btn-secondary btn-sm" @click="load">Retry</button>
    </div>

    <div class="section-label">My queue overview</div>
    <div class="grid-4 mb-6">
      <SupportRequestStatCard
        label="Assigned / Reopened"
        :value="assignedCount"
        :meta="`Total in queue: ${stats.total}`"
        pill="Ready"
        pill-tone="neutral"
        variant="navy"
        :icon="ClipboardList"
        :loading="loading && !store.stats"
        to="/queue?status=assigned,reopened"
      />
      <SupportRequestStatCard
        label="In Progress"
        :value="stats.inProgress"
        :meta="store.stats?.avg_resolution_hours != null ? `${store.stats.avg_resolution_hours}h avg turnaround` : 'Active work'"
        pill="Working"
        pill-tone="warn"
        variant="amber"
        :icon="Clock"
        :loading="loading && !store.stats"
        to="/queue?status=in_progress,pending_user"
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
        to="/queue?status=resolved,closed"
      />
      <SupportRequestStatCard
        label="Overdue SLA"
        :value="overdueCount"
        meta="Past target resolution time"
        :pill="overdueCount ? 'Action' : 'Clear'"
        :pill-tone="overdueCount ? 'danger' : 'ok'"
        variant="red"
        :icon="AlertOctagon"
        :loading="loading && !store.stats"
        to="/queue?overdue=1"
      />
    </div>

    <div class="dashboard-columns">
      <div class="dashboard-main-col">
        <div class="card">
          <div class="card-title">
            <span>Assigned Support Requests</span>
            <router-link to="/queue" class="text-xs" style="font-weight:600">Full queue</router-link>
          </div>
          <div v-if="store.loading" class="skeleton" style="height:180px" />
          <div v-else-if="store.supportRequests.length" class="table-wrap">
            <table>
              <thead class="thead-blue">
                <tr>
                  <th>Reference</th>
                  <th>Title / Requester</th>
                  <th>Priority</th>
                  <th>Status</th>
                  <th>Quick Action</th>
                </tr>
              </thead>
              <tbody>
                <tr v-for="r in store.supportRequests.slice(0, 10)" :key="r.id">
                  <td style="cursor:pointer" @click="router.push({ name: 'SupportRequestDetail', params: { code: r.ticket_code } })">
                    <code>{{ r.ticket_code }}</code>
                  </td>
                  <td style="cursor:pointer;max-width:220px" @click="router.push({ name: 'SupportRequestDetail', params: { code: r.ticket_code } })">
                    <div style="font-weight:600" class="truncate">{{ r.title }}</div>
                    <div class="text-xs text-muted">{{ r.student?.full_name ?? '—' }} · {{ r.department?.name ?? '' }}</div>
                  </td>
                  <td><PriorityBadge :priority="r.priority" /></td>
                  <td><StatusBadge :status="r.status" /></td>
                  <td>
                    <div class="flex gap-2 flex-wrap">
                      <button
                        v-if="r.status === 'assigned'"
                        type="button"
                        class="btn btn-primary btn-sm"
                        :disabled="busyCode === r.ticket_code"
                        @click="advanceStatus(r, 'in_progress')"
                      >
                        <Play :size="12" /> Start
                      </button>
                      <template v-else-if="r.status === 'in_progress'">
                        <button
                          type="button"
                          class="btn btn-secondary btn-sm"
                          :disabled="busyCode === r.ticket_code"
                          @click="advanceStatus(r, 'pending_user')"
                        >
                          <PauseCircle :size="12" /> Wait User
                        </button>
                        <button
                          type="button"
                          class="btn btn-success btn-sm"
                          :disabled="busyCode === r.ticket_code"
                          @click="advanceStatus(r, 'resolved')"
                        >
                          <Check :size="12" /> Resolve
                        </button>
                      </template>
                      <button
                        v-else-if="r.status === 'pending_user'"
                        type="button"
                        class="btn btn-primary btn-sm"
                        :disabled="busyCode === r.ticket_code"
                        @click="advanceStatus(r, 'in_progress')"
                      >
                        <Play :size="12" /> Resume
                      </button>
                      <button
                        v-else
                        type="button"
                        class="btn btn-secondary btn-sm"
                        @click="router.push({ name: 'SupportRequestDetail', params: { code: r.ticket_code } })"
                      >
                        Open
                      </button>
                    </div>
                  </td>
                </tr>
              </tbody>
            </table>
          </div>
          <div v-else class="empty-state">
            <div class="empty-icon"><ClipboardList :size="26" /></div>
            <p>No support requests are assigned to you right now.</p>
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
                <div class="activity-sub">{{ r.category?.name ?? r.ticket_code }}</div>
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
