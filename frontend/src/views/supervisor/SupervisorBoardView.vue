<script setup>
import { ref, onMounted } from 'vue';
import { adminApi } from '../../api/admin.js';
import { useTicketsStore } from '../../stores/tickets.js';
import StaffLayout from '../../layouts/StaffLayout.vue';
import TicketCard from '../../components/TicketCard.vue';

const store   = useTicketsStore();
const summary = ref(null);

const statColors = { open:'var(--primary)', assigned:'#7c3aed', in_progress:'#d97706', pending_user:'#c2410c', resolved:'var(--success)', closed:'var(--gray-500)', reopened:'var(--danger)' };
const statIcons  = { open:'🔵', assigned:'🟣', in_progress:'🟡', pending_user:'🟠', resolved:'🟢', closed:'⚫', reopened:'🔴' };

onMounted(async () => {
  await store.fetchList({ status: 'open' });
  const r = await adminApi.reportSummary();
  summary.value = r.data;
});
</script>

<template>
  <StaffLayout>
    <div class="page-header">
      <h1 class="page-title">📊 Supervisor Dashboard</h1>
    </div>

    <!-- Stats -->
    <div v-if="summary" class="grid-4" style="margin-bottom:2rem">
      <div v-for="(count, st) in summary.by_status" :key="st" class="stat-card">
        <div class="stat-icon">{{ statIcons[st] ?? '📋' }}</div>
        <div class="stat-value" :style="{ color: statColors[st] ?? 'var(--primary)' }">{{ count }}</div>
        <div class="stat-label">{{ st.replace('_', ' ') }}</div>
      </div>
      <div class="stat-card" style="border-left:3px solid var(--danger)">
        <div class="stat-icon">⚠️</div>
        <div class="stat-value" style="color:var(--danger)">{{ summary.overdue }}</div>
        <div class="stat-label">Overdue</div>
      </div>
      <div v-if="summary.avg_resolution_hours" class="stat-card">
        <div class="stat-icon">⏱</div>
        <div class="stat-value" style="color:var(--gray-700)">{{ summary.avg_resolution_hours }}h</div>
        <div class="stat-label">Avg resolution</div>
      </div>
    </div>

    <!-- Open tickets -->
    <h2 style="margin-bottom:1rem">Open Tickets</h2>
    <div v-if="store.loading" class="grid-3">
      <div v-for="i in 3" :key="i" style="height:130px" class="skeleton"></div>
    </div>
    <div v-else-if="store.tickets.length" class="grid-3">
      <TicketCard v-for="t in store.tickets" :key="t.id" :ticket="t" />
    </div>
    <div v-else class="empty-state card">
      <div class="empty-icon">✅</div>
      <p>No open tickets. All clear!</p>
    </div>
  </StaffLayout>
</template>
