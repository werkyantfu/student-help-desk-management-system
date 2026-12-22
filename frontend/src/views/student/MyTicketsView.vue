<script setup>
import { onMounted, ref } from 'vue';
import { useTicketsStore } from '../../stores/tickets.js';
import StaffLayout from '../../layouts/StaffLayout.vue';
import TicketCard from '../../components/TicketCard.vue';

const store  = useTicketsStore();
const status = ref('');

onMounted(() => store.fetchList());

function filter() { store.fetchList({ status: status.value || undefined }); }
</script>

<template>
  <StaffLayout>
    <div class="page-header">
      <h1 class="page-title">🎫 My Tickets</h1>
      <router-link to="/tickets/new" class="btn btn-primary">+ New Ticket</router-link>
    </div>

    <!-- Filter bar -->
    <div style="display:flex;gap:0.5rem;margin-bottom:1.5rem;flex-wrap:wrap">
      <select v-model="status" @change="filter" class="input" style="width:auto">
        <option value="">All statuses</option>
        <option value="open">Open</option>
        <option value="assigned">Assigned</option>
        <option value="in_progress">In Progress</option>
        <option value="pending_user">Pending User</option>
        <option value="resolved">Resolved</option>
        <option value="closed">Closed</option>
      </select>
    </div>

    <div v-if="store.loading" class="grid-3">
      <div v-for="i in 6" :key="i" style="height:130px" class="skeleton"></div>
    </div>

    <div v-else-if="store.tickets.length" class="grid-3">
      <TicketCard v-for="t in store.tickets" :key="t.id" :ticket="t" />
    </div>

    <div v-else class="empty-state card">
      <div class="empty-icon">🎫</div>
      <p>You haven't submitted any tickets yet.</p>
      <router-link to="/tickets/new" class="btn btn-primary" style="margin-top:1rem">Submit your first ticket</router-link>
    </div>
  </StaffLayout>
</template>
