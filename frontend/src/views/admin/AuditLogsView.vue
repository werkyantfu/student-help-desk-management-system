<script setup>
import { ref, onMounted } from 'vue';
import { adminApi } from '../../services/admin.service.js';
import { usePagination } from '../../composables/usePagination.js';
import AppShell from '../../layouts/AppShell.vue';
import { formatDateTime } from '../../utils/formatDate.js';
import { getInitials, extractPagination } from '../../utils/supportRequestMetrics.js';
import {
  ScrollText,
  Bot,
  Search,
  RefreshCw,
  TriangleAlert,
  ChevronLeft,
  ChevronRight,
  Eye,
  X,
} from 'lucide-vue-next';

const logs = ref([]);
const pagination = ref(null);
const busy = ref(false);
const error = ref('');
const search = ref('');
const entityType = ref('');
const selectedLog = ref(null);

const pager = usePagination(
  () => pagination.value,
  (page) => load(page),
);

onMounted(() => load(1));

async function load(page = 1) {
  busy.value = true;
  error.value = '';
  try {
    const r = await adminApi.auditLogs({
      q: search.value.trim() || undefined,
      entity_type: entityType.value || undefined,
      page,
    });
    const payload = r.data;
    const list = Array.isArray(payload) ? payload : (payload.data ?? []);
    logs.value = list;
    pagination.value = extractPagination(payload, list.length);
  } catch {
    error.value = 'Could not load audit logs.';
  } finally {
    busy.value = false;
  }
}

function formatEntityLabel(type) {
  if (!type) return '—';
  if (type === 'ticket') return 'support_request';
  return type;
}
</script>

<template>
  <AppShell>
    <div class="page-header">
      <h1 class="page-title"><ScrollText :size="20" /> Audit Logs</h1>
      <div class="flex items-center gap-2">
        <span v-if="pager.total.value" class="text-sm text-muted">{{ pager.total.value }} entries</span>
        <button type="button" class="btn btn-secondary btn-sm" :disabled="busy" @click="load(pager.currentPage.value)">
          <RefreshCw :size="14" /> Refresh
        </button>
      </div>
    </div>

    <div v-if="error" class="alert alert-error mb-4" style="justify-content:space-between">
      <span class="flex items-center gap-2"><TriangleAlert :size="15" /> {{ error }}</span>
      <button type="button" class="btn btn-secondary btn-sm" @click="load(pager.currentPage.value)">Retry</button>
    </div>

    <div class="flex gap-3 mb-4 flex-wrap">
      <form class="input-with-icon" @submit.prevent="load(1)">
        <Search :size="15" class="input-icon" />
        <input v-model="search" class="input" style="min-width:240px;padding-left:2.1rem" placeholder="Filter by action…" />
      </form>
      <select v-model="entityType" class="input" style="width:auto" @change="load(1)">
        <option value="">All entities</option>
        <option value="ticket">Support Request</option>
        <option value="comment">Comment</option>
        <option value="user">User</option>
        <option value="department">Department</option>
        <option value="category">Category</option>
      </select>
    </div>

    <div v-if="busy" class="skeleton" style="height:260px" />
    <div v-else class="card" style="padding:0;overflow:hidden">
      <div class="table-wrap" style="border:none;border-radius:0">
        <table>
          <thead class="thead-blue">
            <tr>
              <th>Time</th>
              <th>Actor</th>
              <th>Action</th>
              <th>Entity</th>
              <th>Details</th>
            </tr>
          </thead>
          <tbody>
            <tr v-for="log in logs" :key="log.id">
              <td style="font-size:0.8rem;color:var(--gray-500);white-space:nowrap">{{ formatDateTime(log.created_at) }}</td>
              <td style="font-weight:500">
                <span class="table-user">
                  <Bot v-if="!log.actor" :size="14" style="color:var(--gray-500)" />
                  <span v-else class="avatar avatar--sm avatar--soft">{{ getInitials(log.actor.full_name) }}</span>
                  {{ log.actor?.full_name ?? 'System' }}
                </span>
              </td>
              <td><code style="font-size:0.78rem;background:var(--primary-light);color:var(--primary-dark);padding:2px 7px;border-radius:6px">{{ log.action }}</code></td>
              <td style="font-size:0.82rem;color:var(--gray-500)">{{ formatEntityLabel(log.entity_type) }} #{{ log.entity_id }}</td>
              <td>
                <button
                  v-if="log.old_values || log.new_values"
                  type="button"
                  class="btn btn-secondary btn-sm"
                  @click="selectedLog = log"
                >
                  <Eye :size="13" /> View
                </button>
                <span v-else class="text-xs text-muted">—</span>
              </td>
            </tr>
          </tbody>
        </table>
      </div>
      <div v-if="!logs.length" class="empty-state" style="padding:2.5rem">
        <div class="empty-icon"><ScrollText :size="26" /></div>
        <p>No audit logs found.</p>
      </div>
    </div>

    <div v-if="pager.lastPage.value > 1" class="pagination">
      <button type="button" class="btn btn-secondary btn-sm" :disabled="!pager.canPrev.value" @click="pager.prev">
        <ChevronLeft :size="14" /> Prev
      </button>
      <span class="pagination-status">Page {{ pager.currentPage.value }} of {{ pager.lastPage.value }}</span>
      <button type="button" class="btn btn-secondary btn-sm" :disabled="!pager.canNext.value" @click="pager.next">
        Next <ChevronRight :size="14" />
      </button>
    </div>

    <!-- Audit Detail Modal -->
    <div v-if="selectedLog" class="modal-backdrop" @click.self="selectedLog = null">
      <div class="modal-panel">
        <div class="modal-header">
          <h3>Audit Entry #{{ selectedLog.id }}</h3>
          <button type="button" class="icon-btn" aria-label="Close" @click="selectedLog = null">
            <X :size="18" />
          </button>
        </div>
        <div class="modal-body">
          <div class="text-sm"><strong>Action:</strong> <code>{{ selectedLog.action }}</code></div>
          <div class="text-sm"><strong>Actor:</strong> {{ selectedLog.actor?.full_name ?? 'System' }}</div>
          <div class="text-sm"><strong>Recorded:</strong> {{ formatDateTime(selectedLog.created_at) }}</div>
          <div v-if="selectedLog.old_values">
            <p class="label mb-1">Previous values</p>
            <pre class="audit-pre">{{ JSON.stringify(selectedLog.old_values, null, 2) }}</pre>
          </div>
          <div v-if="selectedLog.new_values">
            <p class="label mb-1">New values</p>
            <pre class="audit-pre">{{ JSON.stringify(selectedLog.new_values, null, 2) }}</pre>
          </div>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-secondary" @click="selectedLog = null">Close</button>
        </div>
      </div>
    </div>
  </AppShell>
</template>

<style scoped>
.audit-pre {
  background: var(--gray-50);
  border: 1px solid var(--border);
  border-radius: 8px;
  padding: 0.75rem;
  font-size: 0.76rem;
  overflow-x: auto;
  color: var(--gray-800);
}
</style>
