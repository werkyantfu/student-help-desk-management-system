<script setup>
import { ref, onMounted, computed } from 'vue';
import { useRoute } from 'vue-router';
import { useTicketsStore } from '../../stores/tickets.js';
import { ticketsApi } from '../../api/tickets.js';
import { useAuthStore } from '../../stores/auth.js';
import StaffLayout from '../../layouts/StaffLayout.vue';
import StatusBadge from '../../components/StatusBadge.vue';
import PriorityBadge from '../../components/PriorityBadge.vue';
import SlaTimer from '../../components/SlaTimer.vue';
import CommentThread from '../../components/CommentThread.vue';
import FileUpload from '../../components/FileUpload.vue';

const route    = useRoute();
const store    = useTicketsStore();
const auth     = useAuthStore();
const code     = route.params.code;
const ticket   = computed(() => store.current);
const comments = ref([]);
const fb       = ref({ rating: 0, comment: '' });
const fbSent   = ref(false);
const fbBusy   = ref(false);

onMounted(() => load());

async function load() {
  await store.fetchOne(code);
  const r = await ticketsApi.listComments(code);
  comments.value = r.data;
}

async function sendFeedback() {
  fbBusy.value = true;
  try { await ticketsApi.submitFeedback(code, fb.value); fbSent.value = true; }
  finally { fbBusy.value = false; }
}

const canFb = computed(() =>
  auth.role === 'student' && ['resolved','closed'].includes(ticket.value?.status) && !ticket.value?.feedback
);
</script>

<template>
  <StaffLayout>
    <div v-if="!ticket" style="text-align:center;padding:5rem;color:var(--gray-400)">
      <div class="skeleton" style="height:2rem;width:200px;margin:0 auto 1rem"></div>
      <div class="skeleton" style="height:120px;max-width:600px;margin:0 auto"></div>
    </div>

    <div v-else style="max-width:760px">
      <!-- Header -->
      <div class="page-header">
        <div>
          <code style="font-size:0.75rem;color:var(--gray-400)">{{ ticket.ticket_code }}</code>
          <h1 class="page-title" style="margin-top:0.25rem">{{ ticket.title }}</h1>
        </div>
        <div style="display:flex;gap:0.5rem;flex-wrap:wrap;align-items:center">
          <StatusBadge :status="ticket.status" />
          <PriorityBadge :priority="ticket.priority" />
        </div>
      </div>

      <!-- Details -->
      <div class="card" style="margin-bottom:1.25rem">
        <div class="grid-2" style="margin-bottom:1rem">
          <div><p class="label">Department</p><p style="font-size:0.9rem;font-weight:500">{{ ticket.department?.name }}</p></div>
          <div><p class="label">Category</p><p style="font-size:0.9rem;font-weight:500">{{ ticket.category?.name }}</p></div>
          <div><p class="label">Location</p><p style="font-size:0.9rem;font-weight:500">{{ ticket.building_room }}</p></div>
          <div><p class="label">Assigned to</p><p style="font-size:0.9rem;font-weight:500">{{ ticket.assignee?.full_name ?? '— Unassigned' }}</p></div>
          <div><p class="label">Submitted</p><p style="font-size:0.9rem">{{ new Date(ticket.created_at).toLocaleString() }}</p></div>
          <div><p class="label">SLA deadline</p><SlaTimer :due-at="ticket.due_at" :is-overdue="ticket.is_overdue" /></div>
        </div>
        <hr />
        <p style="font-size:0.9rem;color:var(--gray-700);white-space:pre-wrap;line-height:1.7">{{ ticket.description }}</p>
      </div>

      <!-- Attachments -->
      <div class="card" style="margin-bottom:1.25rem">
        <h3 style="margin-bottom:0.75rem">📎 Attachments</h3>
        <div v-if="ticket.attachments?.length" style="display:flex;flex-wrap:wrap;gap:0.5rem;margin-bottom:0.75rem">
          <span v-for="a in ticket.attachments" :key="a.id"
            style="background:var(--gray-100);border:1px solid var(--gray-200);border-radius:8px;padding:0.3rem 0.7rem;font-size:0.78rem;color:var(--gray-700)">
            📄 {{ a.file_path.split('/').pop() }}
          </span>
        </div>
        <p v-else style="font-size:0.85rem;color:var(--gray-400);margin-bottom:0.75rem">No attachments.</p>
        <FileUpload :ticket-code="code" @uploaded="load" />
      </div>

      <!-- Comments -->
      <div class="card" style="margin-bottom:1.25rem">
        <CommentThread :ticket-code="code" :comments="comments" @refresh="load" />
      </div>

      <!-- Feedback -->
      <div v-if="canFb && !fbSent" class="card">
        <h3 style="margin-bottom:0.75rem">⭐ Rate your experience</h3>
        <div style="display:flex;gap:0.5rem;margin-bottom:1rem">
          <button v-for="n in 5" :key="n" type="button" @click="fb.rating = n"
            style="font-size:1.8rem;background:none;border:none;cursor:pointer;transition:transform 0.1s"
            :style="{ color: fb.rating >= n ? '#f59e0b' : 'var(--gray-300)', transform: fb.rating >= n ? 'scale(1.1)' : 'scale(1)' }">★</button>
        </div>
        <textarea v-model="fb.comment" class="input" placeholder="Tell us more (optional)…" style="margin-bottom:0.75rem" />
        <button @click="sendFeedback" class="btn btn-primary" :disabled="fbBusy || !fb.rating">
          {{ fbBusy ? 'Sending…' : 'Submit feedback' }}
        </button>
      </div>
      <div v-if="fbSent" class="alert alert-success">⭐ Thank you for your feedback!</div>
    </div>
  </StaffLayout>
</template>
