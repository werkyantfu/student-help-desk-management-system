<script setup>
import { onMounted, ref } from 'vue';
import { useTicketsStore } from '../../stores/tickets.js';
import TechnicianLayout from '../../layouts/TechnicianLayout.vue';
import TicketCard from '../../components/TicketCard.vue';
import { ClipboardList } from 'lucide-vue-next';

const store  = useTicketsStore();
const status = ref('assigned');

onMounted(() => load());
function load() { store.fetchList({ status: status.value || undefined }); }
</script>

<template>
  <TechnicianLayout>
    <div class="page-header">
      <h1 class="page-title"><ClipboardList :size="20" style="vertical-align:-3px" /> My Queue</h1>
      <select v-model="status" @change="load" class="input" style="width:auto">
        <option value="">All</option>
        <option value="assigned">Assigned</option>
        <option value="in_progress">In Progress</option>
        <option value="pending_user">Pending User</option>
        <option value="resolved">Resolved</option>
      </select>
    </div>

    <div v-if="store.loading" class="grid-3">
      <div v-for="i in 6" :key="i" style="height:130px" class="skeleton"></div>
    </div>
    <div v-else-if="store.tickets.length" class="grid-3">
      <TicketCard v-for="t in store.tickets" :key="t.id" :ticket="t" />
    </div>
    <div v-else class="empty-state card">
      <div class="empty-icon"><ClipboardList :size="34" /></div>
      <p>Your queue is empty.</p>
    </div>
  </TechnicianLayout>
</template>
