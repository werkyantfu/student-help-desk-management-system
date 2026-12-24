<script setup>
import { useRouter } from 'vue-router';
import StatusBadge from './StatusBadge.vue';
import PriorityBadge from './PriorityBadge.vue';
import SlaTimer from './SlaTimer.vue';
import { formatDate } from '../utils/formatDate.js';
const props = defineProps({ ticket: Object });
const router = useRouter();
</script>
<template>
  <div class="card card-hover ticket-card" @click="router.push({ name: 'TicketDetail', params: { code: props.ticket.ticket_code } })">
    <div class="ticket-top">
      <div class="ticket-left">
        <code class="ticket-code">{{ ticket.ticket_code }}</code>
        <h3 class="ticket-title">{{ ticket.title }}</h3>
        <p class="ticket-meta">{{ ticket.department?.name }} › {{ ticket.category?.name }}</p>
      </div>
      <div class="ticket-badges">
        <StatusBadge :status="ticket.status" />
        <PriorityBadge :priority="ticket.priority" />
      </div>
    </div>
    <div class="ticket-footer">
      <SlaTimer :due-at="ticket.due_at" :is-overdue="ticket.is_overdue" />
      <span style="font-size:0.72rem;color:var(--gray-400)">{{ formatDate(ticket.created_at) }}</span>
    </div>
  </div>
</template>
<style scoped>
.ticket-card  { cursor:pointer; }
.ticket-top   { display:flex; align-items:flex-start; justify-content:space-between; gap:0.75rem; }
.ticket-left  { flex:1; min-width:0; }
.ticket-code  { font-size:0.72rem; color:var(--gray-400); font-family:monospace; }
.ticket-title { font-size:0.95rem; font-weight:600; color:var(--gray-900); margin:0.2rem 0; overflow:hidden; text-overflow:ellipsis; white-space:nowrap; }
.ticket-meta  { font-size:0.78rem; color:var(--gray-500); overflow:hidden; text-overflow:ellipsis; white-space:nowrap; }
.ticket-badges { display:flex; flex-direction:column; gap:0.3rem; align-items:flex-end; flex-shrink:0; }
.ticket-footer { display:flex; align-items:center; justify-content:space-between; margin-top:0.85rem; padding-top:0.75rem; border-top:1px solid var(--gray-100); }
</style>
