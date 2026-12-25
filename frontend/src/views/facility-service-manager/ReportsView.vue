<script setup>
import { computed, onMounted, ref } from 'vue';
import { useRouter } from 'vue-router';
import { adminApi } from '../../services/admin.service.js';
import { catalogApi } from '../../services/catalog.service.js';
import { useAuthStore } from '../../stores/auth.js';
import AppShell from '../../layouts/AppShell.vue';
import StatusBadge from '../../components/StatusBadge.vue';
import PriorityBadge from '../../components/PriorityBadge.vue';
import PriorityBreakdownCard from '../../components/PriorityBreakdownCard.vue';
import { formatDateTime } from '../../utils/formatDate.js';
import { getInitials, computeStatusTotals } from '../../utils/supportRequestMetrics.js';
import { BarChart3, Download, RefreshCw, TriangleAlert, CheckCircle2 } from 'lucide-vue-next';

const router = useRouter();
const auth = useAuthStore();
const summary = ref(null);
const overdue = ref([]);
const departments = ref([]);
const departmentId = ref('');
const error = ref('');
const busy = ref(false);

const isAdmin = computed(() => auth.role === 'admin');
const stats = computed(() => computeStatusTotals(summary.value?.by_status));
const agentRows = computed(() => summary.value?.by_agent ?? []);

onMounted(async () => {
  if (isAdmin.value) {
    try {
      const d = await catalogApi.departments();
      departments.value = d.data?.data ?? d.data ?? [];
    } catch {
      // Non-blocking
    }
  }
  await load();
});

async function load() {
  busy.value = true;
  error.value = '';
  try {
    const params = departmentId.value ? { department_id: Number(departmentId.value) } : {};
    const [s, o] = await Promise.all([adminApi.reportSummary(params), adminApi.reportOverdue(params)]);
    summary.value = s.data;
    overdue.value = Array.isArray(o.data) ? o.data : (o.data?.data ?? []);
  } catch {
    error.value = 'Could not load department reports.';
  } finally {
    busy.value = false;
  }
}

function exportCsv() {
  const rows = [
    ['Reference Number', 'Title', 'Department', 'Category', 'Status', 'Priority', 'Due At'],
    ...overdue.value.map((r) => [
      r.ticket_code,
      r.title,
      r.department?.name ?? '',
      r.category?.name ?? '',
      r.status,
      r.priority,
      r.due_at ?? '',
    ]),
  ];
  const csv = rows
    .map((row) => row.map((v) => `"${String(v ?? '').replaceAll('"', '""')}"`).join(','))
    .join('\n');
  const blob = new Blob([csv], { type: 'text/csv;charset=utf-8;' });
  const url = URL.createObjectURL(blob);
  const a = document.createElement('a');
  a.href = url;
  a.download = `overdue-support-requests-${new Date().toISOString().slice(0, 10)}.csv`;
  document.body.appendChild(a);
  a.click();
  a.remove();
  URL.revokeObjectURL(url);
}
</script>

<template>
  <AppShell>
    <div class="page-header">
      <h1 class="page-title"><BarChart3 :size="20" /> Department Reports</h1>
      <div class="flex items-center gap-2 flex-wrap">
        <select v-if="isAdmin" v-model="departmentId" class="input" style="width:auto" @change="load">
          <option value="">All departments</option>
          <option v-for="d in departments" :key="d.id" :value="d.id">{{ d.name }}</option>
        </select>
        <button type="button" class="btn btn-secondary" :disabled="busy || !overdue.length" @click="exportCsv">
          <Download :size="15" /> Export Overdue CSV
        </button>
        <button type="button" class="btn btn-secondary" :disabled="busy" @click="load">
          <RefreshCw :size="14" /> Refresh
        </button>
      </div>
    </div>

    <div v-if="error" class="alert alert-error mb-4" style="justify-content:space-between">
      <span class="flex items-center gap-2"><TriangleAlert :size="15" /> {{ error }}</span>
      <button type="button" class="btn btn-secondary btn-sm" @click="load">Retry</button>
    </div>

    <div v-if="busy && !summary" class="grid-4 mb-6">
      <div v-for="i in 4" :key="i" class="skeleton" style="height:118px" />
    </div>

    <div v-else-if="summary" class="grid-4 mb-6">
      <div class="kpi-card kpi-card--blue">
        <div class="kpi-top"><span class="kpi-title">Total Requests</span></div>
        <div class="kpi-value">{{ stats.total }}</div>
        <div class="kpi-footer"><span class="kpi-meta">All statuses</span></div>
      </div>
      <div class="kpi-card kpi-card--sky">
        <div class="kpi-top"><span class="kpi-title">Avg Resolution</span></div>
        <div class="kpi-value">{{ summary.avg_resolution_hours ?? '—' }}{{ summary.avg_resolution_hours !== null ? 'h' : '' }}</div>
        <div class="kpi-footer"><span class="kpi-meta">Mean turnaround</span></div>
      </div>
      <div class="kpi-card kpi-card--green">
        <div class="kpi-top"><span class="kpi-title">Resolved</span></div>
        <div class="kpi-value">{{ stats.resolved }}</div>
        <div class="kpi-footer"><span class="kpi-meta">{{ stats.resolutionRate }}% completion</span></div>
      </div>
      <div class="kpi-card kpi-card--red">
        <div class="kpi-top"><span class="kpi-title">Overdue SLA</span></div>
        <div class="kpi-value">{{ summary.overdue }}</div>
        <div class="kpi-footer"><span class="kpi-meta">Needs escalation</span></div>
      </div>
    </div>

    <div class="dashboard-columns mb-6">
      <div class="dashboard-main-col">
        <div class="card">
          <div class="card-title"><span>Agent Performance</span></div>
          <div v-if="agentRows.length" class="table-wrap">
            <table>
              <thead>
                <tr>
                  <th>Agent</th>
                  <th>Total</th>
                  <th>Resolved</th>
                  <th>Pending</th>
                  <th>Rate</th>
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
                  <td>{{ a.resolved }}</td>
                  <td>{{ a.pending }}</td>
                  <td>{{ a.rate }} %</td>
                </tr>
              </tbody>
            </table>
          </div>
          <p v-else class="text-sm text-muted">No technician assignments recorded for this scope.</p>
        </div>
      </div>

      <div class="dashboard-side-col">
        <PriorityBreakdownCard
          :resolution-rate="stats.resolutionRate"
          :by-priority="summary?.by_priority"
        />
      </div>
    </div>

    <div class="card">
      <div class="card-title">
        <span>Overdue Support Requests</span>
        <span class="badge" :class="overdue.length ? 'badge-red' : 'badge-green'">{{ overdue.length }}</span>
      </div>
      <div v-if="overdue.length" class="table-wrap">
        <table>
          <thead class="thead-blue">
            <tr><th>Reference Number</th><th>Title</th><th>Department</th><th>Status</th><th>Priority</th><th>Due</th></tr>
          </thead>
          <tbody>
            <tr
              v-for="r in overdue"
              :key="r.id"
              style="cursor:pointer"
              @click="router.push({ name: 'SupportRequestDetail', params: { code: r.ticket_code } })"
            >
              <td><code>{{ r.ticket_code }}</code></td>
              <td style="font-weight:500">{{ r.title }}</td>
              <td>{{ r.department?.name ?? '—' }}</td>
              <td><StatusBadge :status="r.status" /></td>
              <td><PriorityBadge :priority="r.priority" /></td>
              <td style="white-space:nowrap;color:var(--gray-500)">{{ formatDateTime(r.due_at) }}</td>
            </tr>
          </tbody>
        </table>
      </div>
      <div v-else-if="!busy" class="alert alert-success">
        <CheckCircle2 :size="15" /> No overdue support requests — SLA is healthy.
      </div>
    </div>
  </AppShell>
</template>
