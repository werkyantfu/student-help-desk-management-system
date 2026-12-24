<script setup>
import { ref, onMounted, computed } from 'vue';
import { useRoute } from 'vue-router';
import { useTicketsStore } from '../../stores/tickets.js';
import { ticketsApi } from '../../api/tickets.js';
import { catalogApi } from '../../api/catalog.js';
import { useAuthStore } from '../../stores/auth.js';
import StudentLayout from '../../layouts/StudentLayout.vue';
import { Paperclip, MessageSquare, Star } from 'lucide-vue-next';
import { formatDateTime } from '../../utils/formatDate.js';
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

// Staff workflow controls (status, assignment) + student reopen.
const technicians = ref([]);
const techId      = ref('');
const actionBusy  = ref(false);
const actionError = ref('');

const TRANSITIONS = {
  open:        ['assigned'],
  assigned:    ['in_progress'],
  in_progress: ['pending_user', 'resolved'],
  pending_user: ['in_progress'],
  resolved:    ['closed', 'reopened'],
  reopened:    ['assigned'],
  closed:      [],
};

const isStaff  = computed(() => ['technician', 'supervisor', 'admin'].includes(auth.role));
const canAssign = computed(() =>
  ['supervisor', 'admin'].includes(auth.role)
  && ['open', 'reopened'].includes(ticket.value?.status));
const canReopen = computed(() =>
  auth.role === 'student' && ticket.value?.status === 'resolved');
const nextStatuses = computed(() =>
  TRANSITIONS[ticket.value?.status] ?? []);

async function changeStatus(status) {
  actionBusy.value = true; actionError.value = '';
  try { await store.updateStatus(code, status); }
  catch (e) { actionError.value = e.response?.data?.errors?.status?.[0] ?? e.response?.data?.message ?? 'Status update failed.'; }
  finally { actionBusy.value = false; }
}

async function assignTechnician() {
  if (!techId.value) return;
  actionBusy.value = true; actionError.value = '';
  try {
    await ticketsApi.assign(code, techId.value);
    await load();
  } catch (e) {
    actionError.value = e.response?.data?.errors?.technician_id?.[0] ?? e.response?.data?.message ?? 'Assignment failed.';
  } finally { actionBusy.value = false; }
}

async function reopenTicket() {
  actionBusy.value = true; actionError.value = '';
  try {
    await ticketsApi.reopen(code, 'Issue is not fully resolved.');
    await load();
  } catch (e) {
    actionError.value = e.response?.data?.errors?.reason?.[0] ?? e.response?.data?.message ?? 'Reopen failed.';
  } finally { actionBusy.value = false; }
}

onMounted(async () => {
  await load();
  if (['supervisor', 'admin'].includes(auth.role)) {
    const r = await catalogApi.technicians(
      auth.role === 'supervisor' && auth.user?.department_id
        ? { department_id: auth.user.department_id }
        : {}
    );
    technicians.value = r.data;
  }
});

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
  <StudentLayout>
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

      <!-- Workflow actions -->
      <div v-if="isStaff || canReopen" class="card" style="margin-bottom:1.25rem">
        <h3 style="margin-bottom:0.75rem">⚡ Actions</h3>
        <div v-if="actionError" class="alert alert-error" style="margin-bottom:0.75rem">⚠ {{ actionError }}</div>
        <div style="display:flex;gap:0.75rem;flex-wrap:wrap;align-items:center">
          <template v-if="isStaff && nextStatuses.length">
            <button
              v-for="s in nextStatuses" :key="s" type="button" class="btn btn-secondary"
              :disabled="actionBusy" @click="changeStatus(s)">
              {{ s === 'in_progress' ? 'Start work' : s === 'pending_user' ? 'Wait for student' : s }}
            </button>
          </template>
          <template v-if="canAssign">
            <select v-model="techId" class="input" style="width:auto">
              <option value="">Choose technician…</option>
              <option v-for="t in technicians" :key="t.id" :value="t.id">{{ t.full_name }}</option>
            </select>
            <button type="button" class="btn btn-primary" :disabled="actionBusy || !techId" @click="assignTechnician">
              Assign
            </button>
          </template>
          <button v-if="canReopen" type="button" class="btn btn-danger" :disabled="actionBusy" @click="reopenTicket">
            Reopen ticket
          </button>
        </div>
      </div>

      <!-- Details -->
      <div class="card" style="margin-bottom:1.25rem">
        <div class="grid-2" style="margin-bottom:1rem">
          <div><p class="label">Department</p><p style="font-size:0.9rem;font-weight:500">{{ ticket.department?.name }}</p></div>
          <div><p class="label">Category</p><p style="font-size:0.9rem;font-weight:500">{{ ticket.category?.name }}</p></div>
          <div><p class="label">Location</p><p style="font-size:0.9rem;font-weight:500">{{ ticket.building_room }}</p></div>
          <div><p class="label">Assigned to</p><p style="font-size:0.9rem;font-weight:500">{{ ticket.assignee?.full_name ?? '— Unassigned' }}</p></div>
          <div><p class="label">Submitted</p><p style="font-size:0.9rem">{{ formatDateTime(ticket.created_at) }}</p></div>
          <div><p class="label">SLA deadline</p><SlaTimer :due-at="ticket.due_at" :is-overdue="ticket.is_overdue" /></div>
        </div>
        <hr />
        <p style="font-size:0.9rem;color:var(--gray-700);white-space:pre-wrap;line-height:1.7">{{ ticket.description }}</p>
      </div>

      <!-- Attachments -->
      <div class="card" style="margin-bottom:1.25rem">
        <h3 style="margin-bottom:0.75rem;display:flex;align-items:center;gap:0.4rem"><Paperclip :size="16" /> Attachments</h3>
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
        <h3 style="margin-bottom:0.75rem;display:flex;align-items:center;gap:0.4rem"><Star :size="16" /> Rate your experience</h3>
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
      <div v-if="fbSent" class="alert alert-success">Thank you for your feedback!</div>
    </div>
  </StudentLayout>
</template>
