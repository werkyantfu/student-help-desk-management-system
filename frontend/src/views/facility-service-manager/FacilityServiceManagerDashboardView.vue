<script setup>
import { computed, onMounted, ref } from 'vue';
import { useRouter } from 'vue-router';
import { adminApi } from '../../services/admin.service.js';
import { catalogApi } from '../../services/catalog.service.js';
import { supportRequestsApi } from '../../services/supportRequests.service.js';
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
  Inbox,
  FileText,
  BarChart3,
  RefreshCw,
  TriangleAlert,
  Bell,
  Building2,
  CheckCircle2,
  Clock,
  AlertOctagon,
} from 'lucide-vue-next';

const router = useRouter();
const auth = useAuthStore();
const store = useSupportRequestsStore();
const notifications = useNotificationsStore();

const summary = ref(null);
const technicians = ref([]);
const selectedTechByCode = ref({});
const busyCode = ref('');
const notice = ref('');
const loading = ref(false);
const error = ref('');

onMounted(load);

async function load() {
  loading.value = true;
  error.value = '';
  try {
    const techParams = auth.user?.department_id
      ? { department_id: auth.user.department_id }
      : {};
    const [, s, t] = await Promise.all([
      store.fetchList({ per_page: 20 }),
      adminApi.reportSummary(),
      catalogApi.technicians(techParams),
      notifications.fetchUnreadCount().catch(() => {}),
    ]);
    summary.value = s.data;
    technicians.value = Array.isArray(t.data) ? t.data : (t.data?.data ?? []);
  } catch (e) {
    error.value = e.response?.data?.message ?? 'Could not load department summary.';
  } finally {
    loading.value = false;
  }
}

async function assignInline(request) {
  const techId = selectedTechByCode.value[request.ticket_code];
  if (!techId) return;
  busyCode.value = request.ticket_code;
  notice.value = '';
  error.value = '';
  try {
    await supportRequestsApi.assign(request.ticket_code, Number(techId));
    selectedTechByCode.value[request.ticket_code] = '';
    notice.value = `Assigned ${request.ticket_code} successfully.`;
    await load();
  } catch (e) {
    error.value = e.response?.data?.errors?.technician_id?.[0]
      ?? e.response?.data?.message
      ?? 'Could not assign technician.';
  } finally {
    busyCode.value = '';
  }
}

async function closeInline(request) {
  busyCode.value = request.ticket_code;
  notice.value = '';
  error.value = '';
  try {
    await store.updateStatus(request.ticket_code, 'closed');
    notice.value = `Closed ${request.ticket_code}.`;
    await load();
  } catch (e) {
    error.value = e.response?.data?.message ?? 'Could not close support request.';
  } finally {
    busyCode.value = '';
  }
}

const departmentName = computed(() =>
  summary.value?.department?.name ?? auth.user?.department_name ?? 'Assigned Department',
);
const stats = computed(() => computeStatusTotals(summary.value?.by_status));
const unassignedCount = computed(() => Number(summary.value?.unassigned ?? 0));
const overdueCount = computed(() => Number(summary.value?.overdue ?? 0));
const agentRows = computed(() => (summary.value?.by_agent ?? []).slice(0, 6));
const recentRequests = computed(() => store.supportRequests);
</script>

<template>
  <AppShell>
    <div class="page-header">
      <div>
        <h1 class="page-title">Facility Service Manager Dashboard</h1>
        <p class="text-sm text-muted flex items-center gap-2 mt-1">
          <Building2 :size="14" /> Department: <strong>{{ departmentName }}</strong>
          <span v-if="unassignedCount > 0" class="badge badge-amber">{{ unassignedCount }} unassigned</span>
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
        <router-link to="/facility-service-manager/reports" class="btn btn-primary btn-sm">
          <BarChart3 :size="15" /> View Reports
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

    <div class="section-label">Support request overview · {{ departmentName }}</div>
    <div class="grid-4 mb-6">
      <SupportRequestStatCard
        label="Open / Assigned"
        :value="stats.open"
        :meta="`Unassigned: ${unassignedCount}`"
        :pill="unassignedCount ? 'Assign' : 'Live'"
        :pill-tone="unassignedCount ? 'warn' : 'neutral'"
        variant="navy"
        :icon="Inbox"
        :loading="loading && !summary"
        to="/facility-service-manager/reports"
      />
      <SupportRequestStatCard
        label="In Progress"
        :value="stats.inProgress"
        :meta="summary?.avg_resolution_hours != null ? `${summary.avg_resolution_hours}h avg resolution` : 'Avg N/A'"
        pill="Active"
        pill-tone="warn"
        variant="amber"
        :icon="Clock"
        :loading="loading && !summary"
        to="/facility-service-manager/reports"
      />
      <SupportRequestStatCard
        label="Resolved / Closed"
        :value="stats.resolved"
        :meta="`Total requests: ${stats.total}`"
        :pill="`${stats.resolutionRate}%`"
        pill-tone="ok"
        variant="teal"
        :icon="CheckCircle2"
        :loading="loading && !summary"
        to="/facility-service-manager/reports"
      />
      <SupportRequestStatCard
        label="Overdue SLA"
        :value="overdueCount"
        meta="Needs escalation"
        :pill="overdueCount ? 'Action' : 'Clear'"
        :pill-tone="overdueCount ? 'danger' : 'ok'"
        variant="red"
        :icon="AlertOctagon"
        :loading="loading && !summary"
        to="/facility-service-manager/reports"
      />
    </div>

    <div class="dashboard-columns">
      <div class="dashboard-main-col">
        <div class="card">
          <div class="card-title">
            <span>Department Support Requests</span>
            <span class="badge badge-gray">{{ recentRequests.length }}</span>
          </div>
          <div v-if="store.loading" class="skeleton" style="height:180px" />
          <div v-else-if="recentRequests.length" class="table-wrap">
            <table>
              <thead class="thead-blue">
                <tr>
                  <th>Reference</th>
                  <th>Title / Requester</th>
                  <th>Priority</th>
                  <th>Assigned To / Action</th>
                  <th>Status</th>
                </tr>
              </thead>
              <tbody>
                <tr v-for="r in recentRequests" :key="r.id">
                  <td style="cursor:pointer" @click="router.push({ name: 'SupportRequestDetail', params: { code: r.ticket_code } })">
                    <code>{{ r.ticket_code }}</code>
                  </td>
                  <td style="cursor:pointer;max-width:240px" @click="router.push({ name: 'SupportRequestDetail', params: { code: r.ticket_code } })">
                    <div style="font-weight:600" class="truncate">{{ r.title }}</div>
                    <div class="text-xs text-muted">{{ r.student?.full_name ?? '—' }} · {{ r.category?.name ?? '' }}</div>
                  </td>
                  <td><PriorityBadge :priority="r.priority" /></td>
                  <td>
                    <div v-if="r.status === 'resolved'" class="flex items-center gap-2">
                      <span v-if="r.assignee" class="text-xs text-muted">{{ r.assignee.full_name }}</span>
                      <button
                        type="button"
                        class="btn btn-secondary btn-sm"
                        :disabled="busyCode === r.ticket_code"
                        @click="closeInline(r)"
                      >
                        Close
                      </button>
                    </div>
                    <span v-else-if="r.assignee" class="table-user">
                      <span class="avatar avatar--sm avatar--soft">{{ getInitials(r.assignee.full_name) }}</span>
                      {{ r.assignee.full_name }}
                    </span>
                    <div v-else-if="['open', 'reopened'].includes(r.status) && technicians.length" class="flex items-center gap-2">
                      <select
                        v-model="selectedTechByCode[r.ticket_code]"
                        class="input"
                        style="min-width:140px;padding:0.32rem 1.8rem 0.32rem 0.55rem;font-size:0.78rem"
                      >
                        <option value="">Assign tech…</option>
                        <option v-for="t in technicians" :key="t.id" :value="t.id">{{ t.full_name }}</option>
                      </select>
                      <button
                        type="button"
                        class="btn btn-primary btn-sm"
                        :disabled="!selectedTechByCode[r.ticket_code] || busyCode === r.ticket_code"
                        @click="assignInline(r)"
                      >
                        {{ busyCode === r.ticket_code ? '…' : 'Assign' }}
                      </button>
                    </div>
                    <span v-else class="text-muted text-xs">Unassigned</span>
                  </td>
                  <td><StatusBadge :status="r.status" /></td>
                </tr>
              </tbody>
            </table>
          </div>
          <div v-else class="empty-state" style="padding:2.2rem 1rem">
            <div class="empty-icon"><Inbox :size="24" /></div>
            <p style="font-weight:600;color:var(--gray-700)">No support requests in {{ departmentName }} yet.</p>
            <p class="text-xs text-muted mt-1">
              Student requests submitted to other departments are routed to that department's Facility Service Manager or System Administrator.
            </p>
          </div>
        </div>

        <div class="card">
          <div class="card-title"><span>Agent Performance</span></div>
          <div v-if="agentRows.length" class="table-wrap">
            <table>
              <thead>
                <tr>
                  <th>Agent</th>
                  <th>Assigned</th>
                  <th>Resolution Rate</th>
                  <th>Pending Requests</th>
                </tr>
              </thead>
              <tbody>
                <tr v-for="a in agentRows" :key="a.id || a.name">
                  <td>
                    <span class="table-user">
                      <span class="avatar avatar--sm">{{ getInitials(a.name) }}</span>
                      {{ a.name }}
                    </span>
                  </td>
                  <td>{{ a.total }}</td>
                  <td>{{ a.rate }} %</td>
                  <td>{{ a.pending }}</td>
                </tr>
              </tbody>
            </table>
          </div>
          <div v-else class="text-sm text-muted" style="padding:0.75rem 0">
            No support technicians assigned to requests in {{ departmentName }} yet.
          </div>
        </div>
      </div>

      <div class="dashboard-side-col">
        <div class="card">
          <div class="card-title"><span>Recent activity</span></div>
          <div v-if="recentRequests.length" class="activity-list">
            <div
              v-for="r in recentRequests.slice(0, 5)"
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
          :by-priority="summary?.by_priority"
        />
      </div>
    </div>
  </AppShell>
</template>
<style scoped>
.grid-4 {
  display: grid;
  grid-template-columns: repeat(4, minmax(0, 1fr));
  gap: 1rem;
}

@media (max-width: 1180px) {
  .grid-4 {
    grid-template-columns: repeat(2, minmax(0, 1fr));
  }
}

@media (max-width: 640px) {
  .grid-4 {
    grid-template-columns: 1fr;
  }
}

.row-link {
  background: transparent;
  border: 0;
  padding: 0;
  color: inherit;
  cursor: pointer;
  display: block;
  width: 100%;
}

.row-link:focus-visible,
.activity-btn:focus-visible {
  outline: 2px solid var(--navy, #0b1d3a);
  outline-offset: 2px;
  border-radius: 6px;
}

.activity-btn {
  width: 100%;
  text-align: left;
  background: transparent;
  border: 0;
}

.spin {
  animation: kpi-spin 0.9s linear infinite;
}

@keyframes kpi-spin {
  from { transform: rotate(0deg); }
  to { transform: rotate(360deg); }
}
</style>