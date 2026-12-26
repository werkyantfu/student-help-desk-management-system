<script setup>
import { ref, computed, onMounted } from 'vue';
import { useRouter } from 'vue-router';
import { supportRequestsApi } from '../../services/supportRequests.service.js';
import { catalogApi }          from '../../services/catalog.service.js';
import { useAuthStore }        from '../../stores/auth.js';
import AppShell      from '../../layouts/AppShell.vue';
import StatusBadge   from '../../components/StatusBadge.vue';
import PriorityBadge from '../../components/PriorityBadge.vue';
import { getInitials } from '../../utils/supportRequestMetrics.js';
import { formatDate }  from '../../utils/formatDate.js';
import {
  RefreshCw,
  LayoutDashboard,
  Inbox,
  Clock,
  CheckCircle2,
  TriangleAlert,
  CheckCircle,
  UserCheck,
  ChevronRight,
} from 'lucide-vue-next';

/* ── State ──────────────────────────────────────────────────────────── */
const router = useRouter();
const auth   = useAuthStore();

const requests    = ref([]);   // all requests for this department
const technicians = ref([]);   // assignable technicians in dept
const loading     = ref(false);
const error       = ref('');
const notice      = ref('');

// Per-card assignment picker state
const selectedTech = ref({});  // { [ticket_code]: techId }
const busyAssign   = ref('');  // ticket_code currently being assigned

/* ── Load ───────────────────────────────────────────────────────────── */
async function load() {
  loading.value = true;
  error.value   = '';
  notice.value  = '';
  try {
    const deptId = auth.user?.department_id;

    const [reqRes, techRes] = await Promise.all([
      supportRequestsApi.list({
        per_page: 100,
        ...(deptId ? { department_id: deptId } : {}),
      }),
      catalogApi.technicians(deptId ? { department_id: deptId } : {}),
    ]);

    // Handle both paginator envelope ({ data: [...] }) and plain array
    const raw = reqRes.data;
    requests.value   = Array.isArray(raw) ? raw : (raw.data ?? []);

    const techRaw = techRes.data;
    technicians.value = Array.isArray(techRaw) ? techRaw : (techRaw.data ?? []);

  } catch (e) {
    error.value = e?.response?.data?.message ?? 'Failed to load board data.';
  } finally {
    loading.value = false;
  }
}

/* ── Assign ─────────────────────────────────────────────────────────── */
async function assign(request) {
  const techId = selectedTech.value[request.ticket_code];
  if (!techId) return;

  busyAssign.value = request.ticket_code;
  error.value  = '';
  notice.value = '';
  try {
    await supportRequestsApi.assign(request.ticket_code, Number(techId));
    selectedTech.value[request.ticket_code] = '';
    notice.value = `${request.ticket_code} assigned successfully.`;
    await load();
  } catch (e) {
    error.value = e?.response?.data?.errors?.technician_id?.[0]
      ?? e?.response?.data?.message
      ?? 'Could not assign technician.';
  } finally {
    busyAssign.value = '';
  }
}

/* ── Board columns ──────────────────────────────────────────────────── */
const OPEN_STATUSES       = ['open', 'assigned', 'reopened'];
const IN_PROGRESS_STATUSES = ['in_progress', 'pending_user'];
const DONE_STATUSES       = ['resolved', 'closed'];

const columns = computed(() => [
  {
    key:    'open',
    label:  'Open / Assigned',
    icon:   Inbox,
    color:  '--status-open',
    items:  requests.value.filter(r => OPEN_STATUSES.includes(r.status)),
  },
  {
    key:    'in_progress',
    label:  'In Progress',
    icon:   Clock,
    color:  '--status-progress',
    items:  requests.value.filter(r => IN_PROGRESS_STATUSES.includes(r.status)),
  },
  {
    key:    'done',
    label:  'Resolved / Closed',
    icon:   CheckCircle2,
    color:  '--status-resolved',
    items:  requests.value.filter(r => DONE_STATUSES.includes(r.status)),
  },
]);

const totalCount    = computed(() => requests.value.length);
const overdueCount  = computed(() => requests.value.filter(r => r.is_overdue).length);
const unassignedCount = computed(() =>
  requests.value.filter(r => ['open', 'reopened'].includes(r.status) && !r.assigned_to).length,
);

/* ── Init ───────────────────────────────────────────────────────────── */
onMounted(load);
</script>

<template>
  <AppShell>

    <!-- ── Page header ── -->
    <div class="page-header">
      <div>
        <h1 class="page-title">
          <LayoutDashboard :size="20" /> Department Board
        </h1>
        <p class="text-sm text-muted mt-1">
          Kanban-style overview of all support requests in your department.
        </p>
      </div>
      <div class="flex items-center gap-2 flex-wrap">
        <router-link to="/facility-service-manager/dashboard" class="btn btn-secondary btn-sm">
          Dashboard
        </router-link>
        <router-link to="/facility-service-manager/reports" class="btn btn-secondary btn-sm">
          Reports
        </router-link>
        <button
          type="button"
          class="btn btn-primary btn-sm"
          :disabled="loading"
          @click="load"
        >
          <RefreshCw :size="14" :class="{ spin: loading }" />
          Refresh
        </button>
      </div>
    </div>

    <!-- ── Summary strip ── -->
    <div class="summary-strip mb-6">
      <div class="summary-chip">
        <span class="summary-val">{{ totalCount }}</span>
        <span class="summary-lbl">Total requests</span>
      </div>
      <div class="summary-chip summary-chip--warn" v-if="unassignedCount > 0">
        <span class="summary-val">{{ unassignedCount }}</span>
        <span class="summary-lbl">Unassigned</span>
      </div>
      <div class="summary-chip summary-chip--ok" v-else>
        <span class="summary-val">{{ unassignedCount }}</span>
        <span class="summary-lbl">Unassigned</span>
      </div>
      <div class="summary-chip" :class="overdueCount ? 'summary-chip--danger' : 'summary-chip--ok'">
        <span class="summary-val">{{ overdueCount }}</span>
        <span class="summary-lbl">Overdue SLA</span>
      </div>
    </div>

    <!-- ── Alerts ── -->
    <div v-if="notice" class="alert alert-success mb-4">
      <CheckCircle :size="15" /> {{ notice }}
    </div>
    <div v-if="error" class="alert alert-error mb-4" style="justify-content:space-between">
      <span class="flex items-center gap-2">
        <TriangleAlert :size="15" /> {{ error }}
      </span>
      <button type="button" class="btn btn-secondary btn-sm" @click="load">Retry</button>
    </div>

    <!-- ── Board skeleton ── -->
    <div v-if="loading && !requests.length" class="board-grid">
      <div v-for="i in 3" :key="i" class="board-col card">
        <div class="skeleton" style="height:36px;margin-bottom:0.75rem;border-radius:8px" />
        <div v-for="j in 3" :key="j" class="skeleton board-skeleton-card" />
      </div>
    </div>

    <!-- ── Kanban board ── -->
    <div v-else class="board-grid">
      <section
        v-for="col in columns"
        :key="col.key"
        class="board-col card"
      >
        <!-- Column header -->
        <div class="col-header">
          <div class="col-header-left">
            <div class="col-icon" :class="`col-icon--${col.key}`">
              <component :is="col.icon" :size="15" />
            </div>
            <span class="col-title">{{ col.label }}</span>
          </div>
          <span class="col-count">{{ col.items.length }}</span>
        </div>

        <!-- Empty column -->
        <div v-if="!col.items.length" class="col-empty">
          <component :is="col.icon" :size="22" class="col-empty-icon" />
          <span>No requests</span>
        </div>

        <!-- Request cards -->
        <div v-else class="col-items">
          <article
            v-for="r in col.items"
            :key="r.id"
            class="req-card"
            :class="{ 'req-card--overdue': r.is_overdue }"
          >
            <!-- Card header: code + badges -->
            <div class="req-card-top">
              <code
                class="req-code"
                title="Open full request"
                style="cursor:pointer"
                @click="router.push({ name: 'SupportRequestDetail', params: { code: r.ticket_code } })"
              >{{ r.ticket_code }}</code>
              <div class="req-badges">
                <PriorityBadge :priority="r.priority" />
                <span v-if="r.is_overdue" class="badge badge-red" style="font-size:0.65rem">Overdue</span>
              </div>
            </div>

            <!-- Title -->
            <p
              class="req-title"
              style="cursor:pointer"
              @click="router.push({ name: 'SupportRequestDetail', params: { code: r.ticket_code } })"
            >{{ r.title }}</p>

            <!-- Meta: requester + department/category -->
            <div class="req-meta">
              <span v-if="r.student?.full_name">
                {{ r.student.full_name }}
              </span>
              <span>{{ r.category?.name ?? r.department?.name ?? '' }}</span>
            </div>

            <!-- Status + date footer -->
            <div class="req-footer">
              <StatusBadge :status="r.status" />
              <span class="req-date">{{ formatDate(r.created_at) }}</span>
            </div>

            <!-- Assignee row -->
            <div v-if="r.assignee" class="req-assignee">
              <span class="avatar avatar--sm avatar--soft">{{ getInitials(r.assignee.full_name) }}</span>
              <span class="req-assignee-name">{{ r.assignee.full_name }}</span>
              <ChevronRight :size="13" class="req-assignee-arrow" />
            </div>

            <!-- Assignment picker (open/unassigned/reopened only) -->
            <div
              v-else-if="['open', 'reopened'].includes(r.status) && technicians.length"
              class="req-assign-row"
            >
              <select
                v-model="selectedTech[r.ticket_code]"
                class="input req-select"
                :disabled="busyAssign === r.ticket_code"
              >
                <option value="">Assign technician…</option>
                <option
                  v-for="t in technicians"
                  :key="t.id"
                  :value="t.id"
                >{{ t.full_name }}</option>
              </select>
              <button
                type="button"
                class="btn btn-primary btn-sm req-assign-btn"
                :disabled="!selectedTech[r.ticket_code] || busyAssign === r.ticket_code"
                @click="assign(r)"
              >
                <span v-if="busyAssign === r.ticket_code" class="spinner" />
                <UserCheck v-else :size="13" />
                {{ busyAssign === r.ticket_code ? '' : 'Assign' }}
              </button>
            </div>

            <div v-else-if="['open', 'reopened'].includes(r.status)" class="req-no-tech">
              No technicians in this department yet.
            </div>
          </article>
        </div>
      </section>
    </div>

  </AppShell>
</template>

<style scoped>
/* ── Summary strip ─────────────────────────────────────────────────── */
.summary-strip {
  display: flex;
  gap: 0.75rem;
  flex-wrap: wrap;
}
.summary-chip {
  display: inline-flex;
  align-items: center;
  gap: 0.5rem;
  padding: 0.5rem 0.9rem;
  border-radius: 10px;
  background: var(--canvas);
  border: 1px solid var(--border);
  box-shadow: var(--shadow-xs);
}
.summary-chip--warn   { background: var(--warning-light);  border-color: #fed7aa; }
.summary-chip--ok     { background: var(--teal-light);     border-color: #99f6e4; }
.summary-chip--danger { background: var(--danger-light);   border-color: #fecaca; }
.summary-val {
  font-size: 1.15rem;
  font-weight: 800;
  color: var(--navy);
  line-height: 1;
}
.summary-lbl {
  font-size: 0.72rem;
  font-weight: 600;
  color: var(--gray-600);
  text-transform: uppercase;
  letter-spacing: 0.04em;
}

/* ── Board grid (3 equal columns, stack on tablet) ─────────────────── */
.board-grid {
  display: grid;
  grid-template-columns: repeat(3, minmax(0, 1fr));
  gap: 1.1rem;
  align-items: start;
}
@media (max-width: 1100px) {
  .board-grid { grid-template-columns: 1fr 1fr; }
}
@media (max-width: 680px) {
  .board-grid { grid-template-columns: 1fr; }
}

/* ── Column ────────────────────────────────────────────────────────── */
.board-col {
  padding: 1rem;
  display: flex;
  flex-direction: column;
  gap: 0.6rem;
  min-height: 220px;
}

.col-header {
  display: flex;
  align-items: center;
  justify-content: space-between;
  padding-bottom: 0.65rem;
  border-bottom: 1px solid var(--border);
  gap: 0.5rem;
}
.col-header-left {
  display: flex;
  align-items: center;
  gap: 0.55rem;
}
.col-icon {
  width: 28px;
  height: 28px;
  border-radius: 7px;
  display: inline-flex;
  align-items: center;
  justify-content: center;
  flex-shrink: 0;
}
.col-icon--open        { background: var(--status-open-bg);     color: var(--status-open); }
.col-icon--in_progress { background: var(--status-progress-bg); color: var(--status-progress); }
.col-icon--done        { background: var(--teal-light);         color: var(--teal-dark); }

.col-title {
  font-size: 0.84rem;
  font-weight: 700;
  color: var(--gray-800);
}
.col-count {
  min-width: 22px;
  height: 22px;
  border-radius: 9999px;
  background: var(--gray-100);
  color: var(--gray-600);
  font-size: 0.72rem;
  font-weight: 700;
  display: inline-flex;
  align-items: center;
  justify-content: center;
  padding: 0 6px;
}

.col-empty {
  flex: 1;
  display: flex;
  flex-direction: column;
  align-items: center;
  justify-content: center;
  gap: 0.5rem;
  color: var(--gray-400);
  font-size: 0.82rem;
  padding: 2rem 0;
}
.col-empty-icon { color: var(--gray-300); }

.col-items {
  display: flex;
  flex-direction: column;
  gap: 0.65rem;
}

/* ── Request card ──────────────────────────────────────────────────── */
.req-card {
  background: var(--surface);
  border: 1px solid var(--border);
  border-radius: 10px;
  padding: 0.85rem 0.9rem;
  display: flex;
  flex-direction: column;
  gap: 0.45rem;
  box-shadow: var(--shadow-xs);
  transition: box-shadow 0.15s, border-color 0.15s;
}
.req-card:hover {
  box-shadow: var(--shadow);
  border-color: var(--border-strong);
}
.req-card--overdue {
  border-left: 3px solid var(--danger);
}

.req-card-top {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 0.4rem;
  flex-wrap: wrap;
}
.req-code {
  font-size: 0.72rem;
  font-weight: 700;
  color: var(--primary);
  background: var(--primary-light);
  padding: 0.1rem 0.4rem;
  border-radius: 5px;
  transition: background 0.12s;
}
.req-code:hover { background: var(--primary-soft); }

.req-badges {
  display: flex;
  gap: 0.3rem;
  flex-wrap: wrap;
}

.req-title {
  font-size: 0.84rem;
  font-weight: 600;
  color: var(--gray-800);
  line-height: 1.35;
  margin: 0;
  display: -webkit-box;
  -webkit-line-clamp: 2;
  -webkit-box-orient: vertical;
  overflow: hidden;
}
.req-title:hover { color: var(--primary); }

.req-meta {
  display: flex;
  flex-direction: column;
  gap: 0.1rem;
  font-size: 0.72rem;
  color: var(--gray-500);
}

.req-footer {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 0.5rem;
  padding-top: 0.4rem;
  border-top: 1px solid var(--gray-100);
}
.req-date {
  font-size: 0.68rem;
  color: var(--gray-400);
}

/* Assignee chip */
.req-assignee {
  display: flex;
  align-items: center;
  gap: 0.4rem;
  padding: 0.3rem 0.5rem;
  background: var(--canvas);
  border-radius: 7px;
  border: 1px solid var(--border);
}
.req-assignee-name {
  flex: 1;
  font-size: 0.75rem;
  font-weight: 600;
  color: var(--gray-700);
  overflow: hidden;
  text-overflow: ellipsis;
  white-space: nowrap;
}
.req-assignee-arrow { color: var(--gray-400); flex-shrink: 0; }

/* Assignment picker */
.req-assign-row {
  display: flex;
  gap: 0.4rem;
  align-items: center;
}
.req-select {
  flex: 1;
  min-width: 0;
  padding: 0.32rem 1.6rem 0.32rem 0.5rem;
  font-size: 0.75rem;
  height: auto;
}
.req-assign-btn {
  flex-shrink: 0;
  min-width: 68px;
  display: inline-flex;
  align-items: center;
  gap: 0.3rem;
  justify-content: center;
}

.req-no-tech {
  font-size: 0.72rem;
  color: var(--gray-400);
  font-style: italic;
}

/* Skeleton cards */
.board-skeleton-card {
  height: 90px;
  border-radius: 10px;
  margin-bottom: 0.5rem;
}

/* Spin animation for refresh icon */
.spin {
  animation: board-spin 0.8s linear infinite;
}
@keyframes board-spin {
  to { transform: rotate(360deg); }
}
</style>
