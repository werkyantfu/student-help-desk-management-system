<script setup>
import { onMounted, ref } from 'vue';
import { adminApi } from '../../api/admin.js';
import SupervisorLayout from '../../layouts/SupervisorLayout.vue';
import StatusBadge from '../../components/StatusBadge.vue';
import PriorityBadge from '../../components/PriorityBadge.vue';
import { formatDateTime } from '../../utils/formatDate.js';
import { TriangleAlert, Timer, FileBarChart } from 'lucide-vue-next';

const summary = ref(null);
const overdue = ref([]);
const error   = ref('');
const busy    = ref(false);

onMounted(load);

async function load() {
  busy.value = true; error.value = '';
  try {
    const [s, o] = await Promise.all([adminApi.reportSummary(), adminApi.reportOverdue()]);
    summary.value = s.data;
    overdue.value = o.data;
  } catch (e) { error.value = 'Could not load reports.'; }
  finally { busy.value = false; }
}
</script>

<template>
  <SupervisorLayout>
    <div class="page-header">
      <h1 class="page-title">Department Reports</h1>
      <button class="btn btn-secondary" :disabled="busy" @click="load">Refresh</button>
    </div>

    <div v-if="error" class="alert alert-error">{{ error }}</div>

    <div v-if="summary" class="grid-4" style="margin-bottom:2rem">
      <div class="stat-card" style="border-left:3px solid var(--danger)">
        <TriangleAlert :size="22" class="stat-icon-svg" style="color:var(--danger)" />
        <div class="stat-value" style="color:var(--danger)">{{ summary.overdue }}</div>
        <div class="stat-label">Overdue</div>
      </div>
      <div class="stat-card">
        <FileBarChart :size="22" class="stat-icon-svg" />
        <div class="stat-value">{{ Object.values(summary.by_status).reduce((a, b) => a + b, 0) }}</div>
        <div class="stat-label">Total tickets</div>
      </div>
      <div class="stat-card">
        <Timer :size="22" class="stat-icon-svg" />
        <div class="stat-value">{{ summary.avg_resolution_hours ?? '—' }}{{ summary.avg_resolution_hours !== null ? 'h' : '' }}</div>
        <div class="stat-label">Avg resolution</div>
      </div>
    </div>

    <div class="card">
      <h3 style="margin-bottom:0.75rem">Overdue tickets</h3>
      <div class="table-wrap">
        <table v-if="overdue.length">
          <thead>
            <tr><th>Code</th><th>Title</th><th>Department</th><th>Status</th><th>Priority</th><th>Due</th></tr>
          </thead>
          <tbody>
            <tr v-for="t in overdue" :key="t.id">
              <td><code>{{ t.ticket_code }}</code></td>
              <td>{{ t.title }}</td>
              <td>{{ t.department?.name }}</td>
              <td><StatusBadge :status="t.status" /></td>
              <td><PriorityBadge :priority="t.priority" /></td>
              <td>{{ formatDateTime(t.due_at) }}</td>
            </tr>
          </tbody>
        </table>
      </div>
      <p v-if="!overdue.length && !busy" style="color:var(--gray-400);font-size:0.9rem;margin-top:0.75rem">
        No overdue tickets — SLA is healthy.
      </p>
    </div>
  </SupervisorLayout>
</template>
