<script setup>
import { computed, onMounted, ref } from 'vue';
import { useTicketsStore } from '../../stores/tickets.js';
import { usePagination } from '../../composables/usePagination.js';
import StudentLayout from '../../layouts/StudentLayout.vue';
import TicketCard from '../../components/TicketCard.vue';
import { Ticket, TicketPlus, ChevronLeft, ChevronRight } from 'lucide-vue-next';

const store  = useTicketsStore();
const status = ref('');
const error  = ref('');

const pager = usePagination(
  () => store.pagination,
  (page) => load(page),
);

onMounted(() => load());

async function load(page = 1) {
  error.value = '';
  try {
    await store.fetchList({
      status: status.value || undefined,
      page,
    });
  } catch (e) {
    error.value = 'Could not load your tickets.';
  }
}

function filter() { load(1); }
</script>

<template>
  <StudentLayout>
    <div class="page-header">
      <h1 class="page-title"><Ticket :size="20" style="vertical-align:-3px" /> My Tickets</h1>
      <router-link to="/tickets/new" class="btn btn-primary"><TicketPlus :size="16" /> New Ticket</router-link>
    </div>

    <div v-if="error" class="alert alert-error" style="margin-bottom:1rem">{{ error }}</div>

    <!-- Filter bar -->
    <div style="display:flex;gap:0.5rem;margin-bottom:1.5rem;flex-wrap:wrap;align-items:center">
      <select v-model="status" @change="filter" class="input" style="width:auto">
        <option value="">All statuses</option>
        <option value="open">Open</option>
        <option value="assigned">Assigned</option>
        <option value="in_progress">In Progress</option>
        <option value="pending_user">Pending User</option>
        <option value="resolved">Resolved</option>
        <option value="closed">Closed</option>
      </select>
      <span v-if="pager.total.value" style="font-size:0.8rem;color:var(--gray-500)">
        {{ pager.total.value }} ticket(s)
      </span>
    </div>

    <div v-if="store.loading" class="grid-3">
      <div v-for="i in 6" :key="i" style="height:130px" class="skeleton"></div>
    </div>

    <div v-else-if="store.tickets.length" class="grid-3">
      <TicketCard v-for="t in store.tickets" :key="t.id" :ticket="t" />
    </div>

    <div v-else class="empty-state card">
      <div class="empty-icon"><Ticket :size="34" /></div>
      <p>You haven't submitted any tickets yet.</p>
      <router-link to="/tickets/new" class="btn btn-primary" style="margin-top:1rem">Submit your first ticket</router-link>
    </div>

    <!-- Pagination -->
    <div v-if="pager.lastPage.value > 1" class="pagination">
      <button class="btn btn-secondary btn-sm" :disabled="!pager.canPrev.value" @click="pager.prev">
        <ChevronLeft :size="14" /> Prev
      </button>
      <span class="pagination-status">
        Page {{ pager.currentPage.value }} of {{ pager.lastPage.value }}
      </span>
      <button class="btn btn-secondary btn-sm" :disabled="!pager.canNext.value" @click="pager.next">
        Next <ChevronRight :size="14" />
      </button>
    </div>
  </StudentLayout>
</template>
