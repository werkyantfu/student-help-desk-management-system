<script setup>
import { ref, onMounted, computed, watch } from 'vue';
import { useRoute } from 'vue-router';
import { useSupportRequestsStore } from '../../stores/supportRequests.js';
import { useNotificationsStore } from '../../stores/notifications.js';
import { supportRequestsApi } from '../../services/supportRequests.service.js';
import { catalogApi } from '../../services/catalog.service.js';
import { useAuthStore } from '../../stores/auth.js';
import AppShell from '../../layouts/AppShell.vue';
import {
  Paperclip,
  Star,
  Zap,
  TriangleAlert,
  ArrowLeft,
  Download,
  User as UserIcon,
  Building2,
  MapPin,
  Calendar,
  Clock,
  CheckCircle2,
  Trash2,
} from 'lucide-vue-next';
import { formatDateTime } from '../../utils/formatDate.js';
import { formatFileSize } from '../../utils/formatFileSize.js';
import { STATUS_LABELS, STATUS_TRANSITIONS } from '../../utils/constants.js';
import StatusBadge from '../../components/StatusBadge.vue';
import PriorityBadge from '../../components/PriorityBadge.vue';
import SlaTimer from '../../components/SlaTimer.vue';
import CommentThread from '../../components/CommentThread.vue';
import FileUpload from '../../components/FileUpload.vue';

const route = useRoute();
const store = useSupportRequestsStore();
const notifications = useNotificationsStore();
const auth = useAuthStore();
const justSubmitted = computed(() => route.query.submitted === '1');

const code = computed(() => String(route.params.code));
const supportRequest = computed(() => store.current);
const comments = ref([]);
const loadError = ref('');

const fb = ref({ rating: 0, comment: '' });
const fbSent = ref(false);
const fbBusy = ref(false);
const fbError = ref('');

const technicians = ref([]);
const techId = ref('');
const actionBusy = ref(false);
const actionError = ref('');
const actionSuccess = ref('');
const reopenReason = ref('Issue is not fully resolved.');

const isStaff = computed(() => ['technician', 'facility_service_manager', 'admin'].includes(auth.role));
const canAssign = computed(() =>
  ['facility_service_manager', 'admin'].includes(auth.role)
  && ['open', 'reopened'].includes(supportRequest.value?.status),
);
const canReopen = computed(() =>
  auth.role === 'student' && supportRequest.value?.status === 'resolved',
);

const nextStatuses = computed(() => {
  const list = STATUS_TRANSITIONS[supportRequest.value?.status] ?? [];
  return list.filter((s) => s !== 'assigned');
});

const backRoute = computed(() => {
  if (auth.role === 'technician') return '/queue';
  if (auth.role === 'facility_service_manager') return '/facility-service-manager/dashboard';
  if (auth.role === 'admin') return '/admin/requests';
  return '/my-support-requests';
});

const canFb = computed(() =>
  auth.role === 'student'
  && ['resolved', 'closed'].includes(supportRequest.value?.status)
  && !supportRequest.value?.feedback,
);

const commentDisabled = computed(() =>
  auth.role === 'student' && supportRequest.value?.status === 'closed',
);

function statusActionLabel(s) {
  const map = {
    in_progress: 'Start work',
    pending_user: 'Wait for requester',
    resolved: 'Mark resolved',
    closed: 'Close support request',
    reopened: 'Reopen support request',
  };
  return map[s] ?? STATUS_LABELS[s] ?? s;
}

async function load() {
  loadError.value = '';
  actionError.value = '';
  try {
    await store.fetchOne(code.value);
    const r = await supportRequestsApi.listComments(code.value);
    comments.value = r.data;
    fbSent.value = Boolean(store.current?.feedback);
    if (['facility_service_manager', 'admin'].includes(auth.role)) {
      const techRes = await catalogApi.technicians(
        auth.role === 'facility_service_manager' && auth.user?.department_id
          ? { department_id: auth.user.department_id }
          : {},
      );
      technicians.value = techRes.data;
    }
  } catch (e) {
    loadError.value = e.response?.data?.message ?? 'Could not load support request details.';
  }
}

async function changeStatus(status) {
  actionBusy.value = true;
  actionError.value = '';
  actionSuccess.value = '';
  try {
    await store.updateStatus(code.value, status);
    actionSuccess.value = `Status updated to ${STATUS_LABELS[status] ?? status}.`;
    notifications.fetchUnreadCount().catch(() => {});
  } catch (e) {
    actionError.value = e.response?.data?.errors?.status?.[0]
      ?? e.response?.data?.message
      ?? 'Status update failed.';
  } finally {
    actionBusy.value = false;
  }
}

async function assignTechnician() {
  if (!techId.value) return;
  actionBusy.value = true;
  actionError.value = '';
  actionSuccess.value = '';
  try {
    const { data } = await supportRequestsApi.assign(code.value, techId.value);
    store.current = data;
    techId.value = '';
    actionSuccess.value = 'Support technician assigned successfully.';
    notifications.fetchUnreadCount().catch(() => {});
    const r = await supportRequestsApi.listComments(code.value);
    comments.value = r.data;
  } catch (e) {
    actionError.value = e.response?.data?.errors?.technician_id?.[0]
      ?? e.response?.data?.message
      ?? 'Assignment failed.';
  } finally {
    actionBusy.value = false;
  }
}

async function reopenRequest() {
  actionBusy.value = true;
  actionError.value = '';
  actionSuccess.value = '';
  try {
    const { data } = await supportRequestsApi.reopen(code.value, reopenReason.value.trim() || 'Issue is not fully resolved.');
    store.current = data;
    actionSuccess.value = 'Support request reopened.';
    const r = await supportRequestsApi.listComments(code.value);
    comments.value = r.data;
  } catch (e) {
    actionError.value = e.response?.data?.errors?.reason?.[0]
      ?? e.response?.data?.message
      ?? 'Reopen failed.';
  } finally {
    actionBusy.value = false;
  }
}

async function downloadFile(attachment) {
  try {
    const res = await supportRequestsApi.downloadAttachment(code.value, attachment.id);
    const url = URL.createObjectURL(res.data);
    const a = document.createElement('a');
    a.href = url;
    a.download = attachment.file_path.split('/').pop();
    document.body.appendChild(a);
    a.click();
    a.remove();
    URL.revokeObjectURL(url);
  } catch {
    actionError.value = 'Could not download attachment.';
  }
}

async function removeAttachment(attachment) {
  if (!window.confirm('Remove this attachment?')) return;
  try {
    await supportRequestsApi.deleteAttachment(code.value, attachment.id);
    await load();
  } catch {
    actionError.value = 'Could not remove attachment.';
  }
}

async function sendFeedback() {
  fbBusy.value = true;
  fbError.value = '';
  try {
    await supportRequestsApi.submitFeedback(code.value, fb.value);
    fbSent.value = true;
    await store.fetchOne(code.value);
  } catch (e) {
    fbError.value = e.response?.data?.message ?? 'Could not submit feedback.';
  } finally {
    fbBusy.value = false;
  }
}

onMounted(load);
watch(code, () => {
  actionSuccess.value = '';
  load();
});
</script>

<template>
  <AppShell>
    <div style="margin-bottom:1rem">
      <router-link :to="backRoute" class="btn btn-secondary btn-sm">
        <ArrowLeft :size="14" /> Back
      </router-link>
    </div>

    <div v-if="loadError" class="alert alert-error" style="justify-content:space-between">
      <span class="flex items-center gap-2"><TriangleAlert :size="16" /> {{ loadError }}</span>
      <button type="button" class="btn btn-secondary btn-sm" @click="load">Retry</button>
    </div>

    <div v-else-if="!supportRequest && store.loading" class="detail-columns">
      <div class="dashboard-main-col">
        <div class="skeleton" style="height:220px" />
        <div class="skeleton" style="height:260px" />
      </div>
      <div class="dashboard-side-col">
        <div class="skeleton" style="height:280px" />
      </div>
    </div>

    <div v-else-if="supportRequest">
      <div v-if="justSubmitted" class="alert alert-success mb-4">
        <CheckCircle2 :size="16" />
        <span>
          Your support request <strong>{{ supportRequest.ticket_code }}</strong> has been submitted to
          <strong>{{ supportRequest.department?.name ?? 'the selected department' }}</strong>.
        </span>
      </div>

      <div class="page-header">
        <div style="min-width:0">
          <div style="display:flex;align-items:center;gap:0.5rem;flex-wrap:wrap;margin-bottom:0.35rem">
            <span class="text-xs text-muted">Reference Number:</span>
            <code>{{ supportRequest.ticket_code }}</code>
            <StatusBadge :status="supportRequest.status" />
            <PriorityBadge :priority="supportRequest.priority" />
          </div>
          <h1 class="page-title">{{ supportRequest.title }}</h1>
        </div>
      </div>

      <div class="detail-columns">
        <div class="dashboard-main-col">
          <div class="card">
            <div class="card-title"><span>Support Request Details</span></div>
            <p class="request-desc">{{ supportRequest.description }}</p>
          </div>

          <div class="card">
            <div class="card-title">
              <span style="display:inline-flex;align-items:center;gap:0.4rem">
                <Paperclip :size="16" /> Attachments
              </span>
              <span class="badge badge-gray">{{ supportRequest.attachments?.length ?? 0 }}</span>
            </div>

            <div v-if="supportRequest.attachments?.length" class="attachment-list">
              <div
                v-for="a in supportRequest.attachments"
                :key="a.id"
                class="attachment-chip"
              >
                <button type="button" class="attachment-dl" @click="downloadFile(a)">
                  <Download :size="14" />
                  <span>{{ a.file_path.split('/').pop() }}</span>
                  <span v-if="a.size_bytes" class="text-xs text-muted">{{ formatFileSize(a.size_bytes) }}</span>
                </button>
                <button
                  v-if="isStaff || auth.user?.id === supportRequest.student_id"
                  type="button"
                  class="attachment-rm"
                  title="Remove attachment"
                  @click="removeAttachment(a)"
                >
                  <Trash2 :size="13" />
                </button>
              </div>
            </div>
            <p v-else class="text-sm text-muted mb-3">No files attached yet.</p>
            <FileUpload :request-code="code" @uploaded="load" />
          </div>

          <div class="card">
            <CommentThread
              :request-code="code"
              :comments="comments"
              :is-staff="isStaff"
              :disabled="commentDisabled"
              @refresh="load"
            />
          </div>

          <div v-if="canFb && !fbSent" class="card">
            <div class="card-title">
              <span style="display:inline-flex;align-items:center;gap:0.4rem">
                <Star :size="16" style="color:#f59e0b" /> Rate your experience
              </span>
            </div>
            <div v-if="fbError" class="alert alert-error mb-3">{{ fbError }}</div>
            <div style="display:flex;gap:0.4rem;margin-bottom:0.9rem">
              <button
                v-for="n in 5"
                :key="n"
                type="button"
                class="star-btn"
                :aria-label="`Rate ${n} out of 5`"
                @click="fb.rating = n"
              >
                <Star
                  :size="24"
                  :fill="fb.rating >= n ? '#f59e0b' : 'none'"
                  :color="fb.rating >= n ? '#f59e0b' : '#cbd5e1'"
                />
              </button>
            </div>
            <textarea v-model="fb.comment" class="input mb-3" placeholder="Tell us more (optional)…" />
            <button type="button" class="btn btn-success" :disabled="fbBusy || !fb.rating" @click="sendFeedback">
              {{ fbBusy ? 'Sending…' : 'Submit feedback' }}
            </button>
          </div>
          <div v-else-if="supportRequest.feedback" class="alert alert-success">
            <CheckCircle2 :size="16" />
            <span>Thank you for your feedback ({{ supportRequest.feedback.rating }}/5).</span>
          </div>
        </div>

        <div class="dashboard-side-col">
          <div v-if="isStaff && (nextStatuses.length || canAssign) || canReopen" class="card">
            <div class="card-title">
              <span style="display:inline-flex;align-items:center;gap:0.4rem">
                <Zap :size="16" style="color:var(--primary)" /> Workflow Actions
              </span>
            </div>
            <div v-if="actionSuccess" class="alert alert-success mb-3">
              <CheckCircle2 :size="14" /> {{ actionSuccess }}
            </div>
            <div v-if="actionError" class="alert alert-error mb-3">
              <TriangleAlert :size="14" /> {{ actionError }}
            </div>

            <div class="flex flex-col gap-3">
              <template v-if="canAssign">
                <div class="form-group">
                  <label class="label">Assign Support Technician</label>
                  <select v-model="techId" class="input">
                    <option value="">Choose support technician…</option>
                    <option v-for="t in technicians" :key="t.id" :value="t.id">{{ t.full_name }}</option>
                  </select>
                </div>
                <button type="button" class="btn btn-primary btn-block" :disabled="actionBusy || !techId" @click="assignTechnician">
                  Assign support request
                </button>
              </template>

              <template v-if="isStaff && nextStatuses.length">
                <button
                  v-for="s in nextStatuses"
                  :key="s"
                  type="button"
                  class="btn btn-block"
                  :class="s === 'resolved' ? 'btn-success' : s === 'closed' ? 'btn-secondary' : 'btn-primary'"
                  :disabled="actionBusy"
                  @click="changeStatus(s)"
                >
                  {{ statusActionLabel(s) }}
                </button>
              </template>

              <template v-if="canReopen">
                <div class="form-group">
                  <label class="label">Reason for reopening</label>
                  <input v-model="reopenReason" class="input" placeholder="Explain what is still unresolved" />
                </div>
                <button type="button" class="btn btn-danger btn-block" :disabled="actionBusy" @click="reopenRequest">
                  Reopen support request
                </button>
              </template>
            </div>
          </div>

          <div class="card">
            <div class="card-title"><span>Requester Information</span></div>
            <div class="meta-list">
              <div class="meta-item">
                <UserIcon :size="15" class="meta-icon" />
                <div>
                  <div class="meta-label">Name</div>
                  <div class="meta-value">{{ supportRequest.student?.full_name ?? '—' }}</div>
                </div>
              </div>
              <div v-if="supportRequest.student?.university_id" class="meta-item">
                <div class="meta-spacer" />
                <div>
                  <div class="meta-label">University ID</div>
                  <div class="meta-value"><code>{{ supportRequest.student.university_id }}</code></div>
                </div>
              </div>
              <div v-if="supportRequest.student?.email" class="meta-item">
                <div class="meta-spacer" />
                <div>
                  <div class="meta-label">Email</div>
                  <div class="meta-value">{{ supportRequest.student.email }}</div>
                </div>
              </div>
            </div>
          </div>

          <div class="card">
            <div class="card-title"><span>Properties</span></div>
            <div class="meta-list">
              <div class="meta-item">
                <Building2 :size="15" class="meta-icon" />
                <div>
                  <div class="meta-label">Department / Category</div>
                  <div class="meta-value">{{ supportRequest.department?.name ?? '—' }} · {{ supportRequest.category?.name ?? '—' }}</div>
                </div>
              </div>
              <div class="meta-item">
                <MapPin :size="15" class="meta-icon" />
                <div>
                  <div class="meta-label">Location</div>
                  <div class="meta-value">{{ supportRequest.building_room ?? '—' }}</div>
                </div>
              </div>
              <div class="meta-item">
                <UserIcon :size="15" class="meta-icon" />
                <div>
                  <div class="meta-label">Assigned Technician</div>
                  <div class="meta-value">{{ supportRequest.assignee?.full_name ?? 'Unassigned' }}</div>
                </div>
              </div>
              <div class="meta-item">
                <Calendar :size="15" class="meta-icon" />
                <div>
                  <div class="meta-label">Submitted</div>
                  <div class="meta-value">{{ formatDateTime(supportRequest.created_at) }}</div>
                </div>
              </div>
              <div class="meta-item">
                <Clock :size="15" class="meta-icon" />
                <div>
                  <div class="meta-label">SLA Deadline</div>
                  <div class="meta-value">
                    <SlaTimer v-if="supportRequest.due_at" :due-at="supportRequest.due_at" :is-overdue="supportRequest.is_overdue" />
                    <span v-else class="text-muted">No SLA set</span>
                  </div>
                </div>
              </div>
            </div>
          </div>
        </div>
      </div>
    </div>
  </AppShell>
</template>

<style scoped>
.request-desc {
  font-size: 0.92rem;
  color: var(--gray-700);
  white-space: pre-wrap;
  line-height: 1.7;
}
.attachment-list {
  display: flex;
  flex-wrap: wrap;
  gap: 0.5rem;
  margin-bottom: 1rem;
}
.attachment-chip {
  display: inline-flex;
  align-items: center;
  background: var(--primary-light);
  border: 1px solid #bfdbfe;
  border-radius: 8px;
  overflow: hidden;
}
.attachment-dl {
  display: inline-flex;
  align-items: center;
  gap: 0.4rem;
  background: transparent;
  border: none;
  padding: 0.4rem 0.65rem;
  font-size: 0.8rem;
  font-weight: 500;
  color: var(--primary-dark);
  cursor: pointer;
}
.attachment-dl:hover { background: #dbeafe; }
.attachment-rm {
  background: transparent;
  border: none;
  border-left: 1px solid #bfdbfe;
  color: var(--danger);
  padding: 0.4rem 0.5rem;
  cursor: pointer;
  display: inline-flex;
  align-items: center;
}
.attachment-rm:hover { background: var(--danger-light); }
.star-btn {
  background: none;
  border: none;
  cursor: pointer;
  padding: 0.15rem;
  transition: transform 0.12s;
}
.star-btn:hover { transform: scale(1.12); }
.meta-list {
  display: flex;
  flex-direction: column;
  gap: 0.85rem;
}
.meta-item {
  display: flex;
  align-items: flex-start;
  gap: 0.65rem;
}
.meta-icon {
  color: var(--gray-400);
  flex-shrink: 0;
  margin-top: 0.15rem;
}
.meta-spacer { width: 15px; flex-shrink: 0; }
.meta-label {
  font-size: 0.7rem;
  font-weight: 600;
  text-transform: uppercase;
  letter-spacing: 0.04em;
  color: var(--gray-400);
}
.meta-value {
  font-size: 0.85rem;
  font-weight: 500;
  color: var(--gray-800);
  margin-top: 0.1rem;
  word-break: break-word;
}
</style>
