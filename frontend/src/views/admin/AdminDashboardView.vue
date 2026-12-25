<script setup>
import { computed, onMounted, ref } from 'vue';
import { useRouter } from 'vue-router';
import { adminApi } from '../../services/admin.service.js';
import { catalogApi } from '../../services/catalog.service.js';
import { supportRequestsApi } from '../../services/supportRequests.service.js';
import { useSupportRequestsStore } from '../../stores/supportRequests.js';
import { useNotificationsStore } from '../../stores/notifications.js';
import AppShell from '../../layouts/AppShell.vue';
import SupportRequestStatCard from '../../components/SupportRequestStatCard.vue';
import PriorityBadge from '../../components/PriorityBadge.vue';
import StatusBadge from '../../components/StatusBadge.vue';
import PriorityBreakdownCard from '../../components/PriorityBreakdownCard.vue';
import { formatDate } from '../../utils/formatDate.js';
import {
  getInitials,
  extractTotal,
  computeStatusTotals,
} from '../../utils/supportRequestMetrics.js';
import {
  Users,
  Building2,
  Tags,
  ScrollText,
  FileText,
  Inbox,
  RefreshCw,
  TriangleAlert,
  Clock,
  CheckCircle2,
  AlertOctagon,
  Bell,
} from 'lucide-vue-next';

const router = useRouter();
const store = useSupportRequestsStore();
const notifications = useNotificationsStore();

const totals = ref({ users: null, departments: null, categories: null });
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
    const [u, d, c, s, t] = await Promise.all([
      adminApi.listUsers({ per_page: 1 }),
      adminApi.listDepartments(),
      adminApi.listCategories(),
      adminApi.reportSummary(),
      catalogApi.technicians(),
      store.fetchList({ per_page: 10 }),
      notifications.fetchUnreadCount().catch(() => {}),
    ]);
    totals.value.users = extractTotal(u.data);
    totals.value.departments = extractTotal(d.data);
    totals.value.categories = extractTotal(c.data);
    summary.value = s.data;
    technicians.value = Array.isArray(t.data) ? t.data : (t.data?.data ?? []);
  } catch {
    error.value = 'Could not load administration dashboard data.';
  } finally {
    loading.value = false;
  }
}

function techsForDept(departmentId) {
  return technicians.value.filter((t) => Number(t.department_id) === Number(departmentId));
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

const stats = computed(() => computeStatusTotals(summary.value?.by_status));
const unassignedCount = computed(() => Number(summary.value?.unassigned ?? 0));
const overdueCount = computed(() => Number(summary.value?.overdue ?? 0));
const agentRows = computed(() => (summary.value?.by_agent ?? []).slice(0, 6));
const recentRequests = computed(() => store.supportRequests.slice(0, 8));
</script>

<template>
  <AppShell>
    <div class="page-header">
      <div>
        <h1 class="page-title">Admin Dashboard</h1>
        <p class="text-sm text-muted mt-1">Campus-wide support requests, SLA compliance, departments, and user access.</p>
      </div>
      <div class="flex items-center gap-2 flex-wrap">
        <router-link to="/notifications" class="btn btn-secondary btn-sm">
          <Bell :size="14" /> Notifications
          <span v-if="notifications.unreadCount > 0" class="badge badge-red">{{ notifications.unreadCount }}</span>
        </router-link>
        <button type="button" class="btn btn-secondary btn-sm" :disabled="loading" @click="load">
          <RefreshCw :size="14" /> Refresh
        </button>
        <router-link to="/admin/audit-logs" class="btn btn-primary btn-sm">
          <ScrollText :size="15" /> Audit Logs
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

    <div
      v-if="summary?.unmanaged_departments_count > 0"
      class="alert alert-warning mb-4"
      style="justify-content:space-between;flex-wrap:wrap"
    >
      <span class="flex items-center gap-2">
        <Building2 :size="15" />
        <strong>{{ summary.unmanaged_departments_count }} active department(s)</strong> do not have a Facility Service Manager assigned yet.
        Requests sent to them notify System Administrators instead.
      </span>
      <router-link to="/admin/settings" class="btn btn-secondary btn-sm">Assign Managers</router-link>
    </div>

    <div class="section-label">Support request overview</div>
    <div class="grid-4 mb-6">
      <SupportRequestStatCard
        label="Open / Unassigned"
        :value="stats.open"
        :meta="`Unassigned: ${unassignedCount} of ${stats.total}`"
        :pill="unassignedCount ? 'Triage' : 'Live'"
        :pill-tone="unassignedCount ? 'warn' : 'neutral'"
        variant="navy"
        :icon="Inbox"
        :loading="loading && !summary"
        to="/admin/requests?status=open,assigned"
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
        to="/admin/requests?status=in_progress,pending_user"
      />
      <SupportRequestStatCard
        label="Resolved / Closed"
        :value="stats.resolved"
        meta="Completed campus requests"
        :pill="`${stats.resolutionRate}%`"
        pill-tone="ok"
        variant="teal"
        :icon="CheckCircle2"
        :loading="loading && !summary"
        to="/admin/requests?status=resolved,closed"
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
        to="/admin/requests?overdue=1"
      />
    </div>

    <div class="section-label">System administration</div>
    <div class="grid-3 mb-6">
      <SupportRequestStatCard
        label="Total Users"
        :value="totals.users ?? '—'"
        meta="Students, technicians, managers & admins"
        pill="Manage"
        variant="blue"
        :icon="Users"
        :loading="loading && totals.users === null"
        to="/admin/users"
      />
      <SupportRequestStatCard
        label="Departments"
        :value="totals.departments ?? '—'"
        :meta="summary?.unmanaged_departments_count ? `${summary.unmanaged_departments_count} without manager` : 'All managed'"
        :pill="summary?.unmanaged_departments_count ? 'Assign' : 'OK'"
        :pill-tone="summary?.unmanaged_departments_count ? 'warn' : 'ok'"
        variant="navy"
        :icon="Building2"
        :loading="loading && totals.departments === null"
        to="/admin/settings"
      />
      <SupportRequestStatCard
        label="Service Categories"
        :value="totals.categories ?? '—'"
        meta="SLA hours & default priorities"
        pill="Configure"
        variant="teal"
        :icon="Tags"
        :loading="loading && totals.categories === null"
        to="/admin/categories"
      />
    </div>

    <div class="dashboard-columns">
      <div class="dashboard-main-col">
        <div class="card">
          <div class="card-title">
            <span>Support Request Triage</span>
            <router-link to="/admin/requests" class="text-xs" style="font-weight:600">View all</router-link>
          </div>
          <div v-if="store.loading" class="skeleton" style="height:180px" />
          <div v-else-if="recentRequests.length" class="table-wrap">
            <table>
              <thead class="thead-blue">
                <tr>
                  <th>Reference</th>
                  <th>Title / Department</th>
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
                  <td style="cursor:pointer;max-width:230px" @click="router.push({ name: 'SupportRequestDetail', params: { code: r.ticket_code } })">
                    <div style="font-weight:600" class="truncate">{{ r.title }}</div>
                    <div class="text-xs text-muted">{{ r.department?.name ?? '—' }} · {{ r.student?.full_name ?? '' }}</div>
                  </td>
                  <td><PriorityBadge :priority="r.priority" /></td>
                  <td>
                    <span v-if="r.assignee" class="table-user">
                      <span class="avatar avatar--sm avatar--soft">{{ getInitials(r.assignee.full_name) }}</span>
                      {{ r.assignee.full_name }}
                    </span>
                    <div v-else-if="['open', 'reopened'].includes(r.status) && techsForDept(r.department_id).length" class="flex items-center gap-2">
                      <select
                        v-model="selectedTechByCode[r.ticket_code]"
                        class="input"
                        style="min-width:130px;padding:0.3rem 1.7rem 0.3rem 0.5rem;font-size:0.78rem"
                      >
                        <option value="">Assign…</option>
                        <option v-for="t in techsForDept(r.department_id)" :key="t.id" :value="t.id">{{ t.full_name }}</option>
                      </select>
                      <button
                        type="button"
                        class="btn btn-primary btn-sm"
                        :disabled="!selectedTechByCode[r.ticket_code] || busyCode === r.ticket_code"
                        @click="assignInline(r)"
                      >
                        Go
                      </button>
                    </div>
                    <router-link v-else to="/admin/users" class="text-xs" style="font-weight:600">
                      No tech in dept
                    </router-link>
                  </td>
                  <td><StatusBadge :status="r.status" /></td>
                </tr>
              </tbody>
            </table>
          </div>
          <div v-else class="empty-state" style="padding:2rem 1rem">
            <div class="empty-icon"><Inbox :size="24" /></div>
            <p>No support requests recorded yet.</p>
          </div>
        </div>

        <div class="card">
          <div class="card-title">
            <span>Agent Performance</span>
            <router-link to="/admin/users" class="text-xs" style="font-weight:600">Manage users</router-link>
          </div>
          <div v-if="agentRows.length" class="table-wrap">
            <table>
              <thead>
                <tr>
                  <th>Agent</th>
                  <th>Total Requests</th>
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
            No assigned support requests yet.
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
                <div class="activity-sub">{{ r.department?.name ?? r.ticket_code }}</div>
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
