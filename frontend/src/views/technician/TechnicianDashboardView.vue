<script setup>
import { computed, onMounted, ref } from 'vue';
import { useTicketsStore } from '../../stores/tickets.js';
import TechnicianLayout from '../../layouts/TechnicianLayout.vue';
import TicketCard from '../../components/TicketCard.vue';
import { ClipboardList, Wrench, CircleCheck } from 'lucide-vue-next';

const store = useTicketsStore();
const error = ref('');

onMounted(async () => {
  try { await store.fetchList(); }
  catch (e) { error.value = 'Could not load your queue.'; }
});

const counts = computed(() => {
  const c = { assigned: 0, active: 0, resolved: 0 };
  store.tickets.forEach((t) => {
    if (t.status === 'assigned' || t.status === 'reopened') c.assigned += 1;
    else if (t.status === 'in_progress' || t.status === 'pending_user') c.active += 1;
    else if (t.status === 'resolved') c.resolved += 1;
  });
  return c;
});

const stats = computed(() => [
  { label: 'Assigned', value: counts.value.assigned, icon: ClipboardList },
  { label: 'In progress', value: counts.value.active, icon: Wrench },
  { label: 'Resolved', value: counts.value.resolved, icon: CircleCheck },
]);
</script>

<template>
  <TechnicianLayout>
    <div class="page-header">
      <h1 class="page-title">Technician Dashboard</h1>
      <router-link to="/queue" class="btn btn-secondary">Open my queue</router-link>
    </div>

    <div v-if="error" class="alert alert-error">{{ error }}</div>

    <div class="grid-4" style="margin-bottom:2rem">
      <div v-for="s in stats" :key="s.label" class="stat-card">
        <component :is="s.icon" :size="22" class="stat-icon-svg" />
        <div class="stat-value">{{ s.value }}</div>
        <div class="stat-label">{{ s.label }}</div>
      </div>
    </div>

    <h2 style="margin-bottom:1rem">Latest assigned tickets</h2>
    <div v-if="store.loading" class="grid-3">
      <div v-for="i in 3" :key="i" class="skeleton" style="height:130px" />
    </div>
    <div v-else-if="store.tickets.length" class="grid-3">
      <TicketCard v-for="t in store.tickets.slice(0, 6)" :key="t.id" :ticket="t" />
    </div>
    <div v-else class="empty-state card">
      <div class="empty-icon"><ClipboardList :size="34" /></div>
      <p>No tickets are assigned to you right now.</p>
    </div>
  </TechnicianLayout>
</template>
