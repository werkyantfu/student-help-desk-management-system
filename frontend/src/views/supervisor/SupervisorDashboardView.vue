<script setup>
import { onMounted, ref } from 'vue';
import { adminApi } from '../../api/admin.js';
import { useTicketsStore } from '../../stores/tickets.js';
import SupervisorLayout from '../../layouts/SupervisorLayout.vue';
import TicketCard from '../../components/TicketCard.vue';
import { Inbox, UserCheck, Timer, TriangleAlert, CircleCheck } from 'lucide-vue-next';

const store   = useTicketsStore();
const summary = ref(null);
const error   = ref('');

const STATUS_ICONS = {
  open: Inbox, assigned: UserCheck, in_progress: Timer,
  pending_user: Timer, resolved: CircleCheck, closed: CircleCheck,
  reopened: Inbox,
};

onMounted(async () => {
  try {
    await store.fetchList({ status: 'open' });
    const r = await adminApi.reportSummary();
    summary.value = r.data;
  } catch (e) { error.value = 'Could not load department summary.'; }
});
</script>

<template>
  <SupervisorLayout>
    <div class="page-header">
      <h1 class="page-title">Supervisor Dashboard</h1>
      <router-link to="/supervisor/reports" class="btn btn-secondary">View reports</router-link>
    </div>

    <div v-if="error" class="alert alert-error">{{ error }}</div>

    <div v-if="summary" class="grid-4" style="margin-bottom:2rem">
      <div v-for="(count, st) in summary.by_status" :key="st" class="stat-card">
        <component :is="STATUS_ICONS[st] ?? Inbox" :size="22" class="stat-icon-svg" />
        <div class="stat-value">{{ count }}</div>
        <div class="stat-label">{{ st.replace('_', ' ') }}</div>
      </div>
      <div class="stat-card" style="border-left:3px solid var(--danger)">
        <TriangleAlert :size="22" class="stat-icon-svg" style="color:var(--danger)" />
        <div class="stat-value" style="color:var(--danger)">{{ summary.overdue }}</div>
        <div class="stat-label">Overdue</div>
      </div>
      <div v-if="summary.avg_resolution_hours !== null" class="stat-card">
        <Timer :size="22" class="stat-icon-svg" />
        <div class="stat-value">{{ summary.avg_resolution_hours }}h</div>
        <div class="stat-label">Avg resolution</div>
      </div>
    </div>

    <h2 style="margin-bottom:1rem">Open tickets</h2>
    <div v-if="store.loading" class="grid-3">
      <div v-for="i in 3" :key="i" class="skeleton" style="height:130px" />
    </div>
    <div v-else-if="store.tickets.length" class="grid-3">
      <TicketCard v-for="t in store.tickets" :key="t.id" :ticket="t" />
    </div>
    <div v-else class="empty-state card">
      <div class="empty-icon"><Inbox :size="34" /></div>
      <p>No open tickets in your department.</p>
    </div>
  </SupervisorLayout>
</template>
