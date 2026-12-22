<script setup>
import { ref, onMounted } from 'vue';
import { adminApi } from '../../api/admin.js';
import StaffLayout from '../../layouts/StaffLayout.vue';

const logs = ref([]);
const busy = ref(false);

onMounted(async () => {
  busy.value = true;
  const r = await adminApi.auditLogs().catch(() => ({ data: { data: [] } }));
  logs.value = r.data.data ?? r.data;
  busy.value = false;
});
</script>

<template>
  <StaffLayout>
    <div class="page-header"><h1 class="page-title">📜 Audit Logs</h1></div>

    <div v-if="busy" class="card" style="padding:3rem;text-align:center;color:var(--gray-400)">Loading…</div>
    <div v-else class="table-wrap">
      <table>
        <thead><tr>
          <th>Time</th><th>Actor</th><th>Action</th><th>Entity</th>
        </tr></thead>
        <tbody>
          <tr v-for="log in logs" :key="log.id">
            <td style="font-size:0.8rem;color:var(--gray-400);white-space:nowrap">{{ new Date(log.created_at).toLocaleString() }}</td>
            <td style="font-weight:500">{{ log.actor?.full_name ?? '🤖 System' }}</td>
            <td><code style="font-size:0.78rem;background:var(--gray-100);padding:2px 6px;border-radius:4px">{{ log.action }}</code></td>
            <td style="font-size:0.82rem;color:var(--gray-500)">{{ log.entity_type }} #{{ log.entity_id }}</td>
          </tr>
        </tbody>
      </table>
      <div v-if="!logs.length" class="empty-state" style="padding:2rem">
        <div class="empty-icon">📜</div><p>No audit logs yet.</p>
      </div>
    </div>
  </StaffLayout>
</template>
