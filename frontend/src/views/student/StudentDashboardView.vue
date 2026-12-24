<script setup>
import { onMounted, ref, computed } from 'vue';
import { useTicketsStore } from '../../stores/tickets.js';
import { useAuthStore } from '../../stores/auth.js';
import StudentLayout from '../../layouts/StudentLayout.vue';
import TicketCard from '../../components/TicketCard.vue';
import { Ticket, TicketPlus, Clock3 } from 'lucide-vue-next';

const store = useTicketsStore();
const auth  = useAuthStore();
const error = ref('');

onMounted(async () => {
  try { await store.fetchList(); }
  catch (e) { error.value = 'Could not load your tickets.'; }
});

const counts = computed(() => {
  const c = { open: 0, in_progress: 0, resolved: 0, other: 0 };
  store.tickets.forEach((t) => {
    if (t.status === 'open' || t.status === 'assigned' || t.status === 'reopened') c.open += 1;
    else if (t.status === 'in_progress' || t.status === 'pending_user') c.in_progress += 1;
    else if (t.status === 'resolved') c.resolved += 1;
    else c.other += 1;
  });
  return c;
});

const stats = computed(() => [
  { label: 'Active', value: counts.value.open, icon: Ticket },
  { label: 'In progress', value: counts.value.in_progress, icon: Clock3 },
  { label: 'Resolved', value: counts.value.resolved, icon: TicketPlus },
]);
</script>

<template>
  <StudentLayout>
    <div class="page-header">
      <h1 class="page-title">Welcome, {{ auth.user?.full_name?.split(' ')[0] }}</h1>
      <router-link to="/tickets/new" class="btn btn-primary"><TicketPlus :size="16" /> New Ticket</router-link>
    </div>

    <div v-if="error" class="alert alert-error">{{ error }}</div>

    <div class="grid-4" style="margin-bottom:2rem">
      <div v-for="s in stats" :key="s.label" class="stat-card">
        <component :is="s.icon" :size="22" class="stat-icon-svg" />
        <div class="stat-value">{{ s.value }}</div>
        <div class="stat-label">{{ s.label }}</div>
      </div>
    </div>

    <h2 style="margin-bottom:1rem">Recent tickets</h2>
    <div v-if="store.loading" class="grid-3">
      <div v-for="i in 3" :key="i" class="skeleton" style="height:130px" />
    </div>
    <div v-else-if="store.tickets.length" class="grid-3">
      <TicketCard v-for="t in store.tickets.slice(0, 6)" :key="t.id" :ticket="t" />
    </div>
    <div v-else class="empty-state card">
      <div class="empty-icon"><Ticket :size="34" /></div>
      <p>You have no tickets yet.</p>
      <router-link to="/tickets/new" class="btn btn-primary" style="margin-top:1rem">Submit your first ticket</router-link>
    </div>
  </StudentLayout>
</template>
