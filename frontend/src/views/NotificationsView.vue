<script setup>
import { onMounted, ref } from 'vue';
import { useRouter } from 'vue-router';
import { Bell, CheckCheck, RefreshCw, TriangleAlert, ChevronLeft, ChevronRight } from 'lucide-vue-next';
import { useNotificationsStore } from '../stores/notifications.js';
import { notificationsApi } from '../services/notifications.service.js';
import { usePagination } from '../composables/usePagination.js';
import { extractPagination } from '../utils/supportRequestMetrics.js';
import AppShell from '../layouts/AppShell.vue';
import { formatDateTime } from '../utils/formatDate.js';

const router = useRouter();
const store = useNotificationsStore();
const items = ref([]);
const pagination = ref(null);
const unreadOnly = ref(false);
const busy = ref(false);
const error = ref('');

const pager = usePagination(
  () => pagination.value,
  (page) => load(page),
);

const typeLabels = {
  'ticket.submitted': 'New Support Request',
  'ticket.assigned': 'Support Request Assigned',
  'ticket.status_changed': 'Status Updated',
  'ticket.commented': 'New Comment',
  'ticket.overdue': 'Overdue Support Request',
  'ticket.reopened': 'Support Request Reopened',
  'support_request.submitted': 'New Support Request',
  'support_request.assigned': 'Support Request Assigned',
  'support_request.status_changed': 'Status Updated',
  'support_request.commented': 'New Comment',
  'support_request.overdue': 'Overdue Support Request',
  'support_request.reopened': 'Support Request Reopened',
};

onMounted(() => load(1));

async function load(page = 1) {
  busy.value = true;
  error.value = '';
  try {
    const [listRes] = await Promise.all([
      notificationsApi.list({
        unread_only: unreadOnly.value ? 1 : undefined,
        page,
      }),
      store.fetchUnread(),
    ]);
    const payload = listRes.data;
    const list = Array.isArray(payload) ? payload : (payload.data ?? []);
    items.value = list;
    pagination.value = extractPagination(payload, list.length);
  } catch {
    error.value = 'Could not load notifications.';
  } finally {
    busy.value = false;
  }
}

async function markAll() {
  await store.markAllRead().catch(() => {});
  await load(1);
}

async function openNotification(n) {
  if (!n.read_at) {
    await store.markRead(n.id).catch(() => {});
    n.read_at = new Date().toISOString();
  }
  const code = n.data?.support_request_code ?? n.data?.ticket_code;
  if (code) {
    router.push({ name: 'SupportRequestDetail', params: { code } });
  }
}
</script>

<template>
  <AppShell>
    <div class="page-header">
      <h1 class="page-title"><Bell :size="20" /> Notifications</h1>
      <div class="flex items-center gap-2 flex-wrap">
        <label class="flex items-center gap-2 text-sm" style="cursor:pointer;margin-right:0.5rem">
          <input v-model="unreadOnly" type="checkbox" @change="load(1)" />
          <span>Unread only</span>
        </label>
        <button type="button" class="btn btn-secondary btn-sm" :disabled="busy" @click="load(pager.currentPage.value)">
          <RefreshCw :size="14" /> Refresh
        </button>
        <button
          v-if="store.unreadCount > 0"
          type="button"
          class="btn btn-secondary btn-sm"
          @click="markAll"
        >
          <CheckCheck :size="15" /> Mark all read
        </button>
      </div>
    </div>

    <div v-if="error" class="alert alert-error mb-4" style="justify-content:space-between">
      <span class="flex items-center gap-2"><TriangleAlert :size="15" /> {{ error }}</span>
      <button type="button" class="btn btn-secondary btn-sm" @click="load(pager.currentPage.value)">Retry</button>
    </div>

    <div v-if="busy" class="skeleton" style="height:220px" />
    <div v-else-if="items.length" class="card" style="padding:0;overflow:hidden">
      <div class="table-wrap" style="border:none;border-radius:0">
        <table>
          <thead class="thead-blue">
            <tr>
              <th>Type</th>
              <th>Support Request</th>
              <th>Reference Number</th>
              <th>Received</th>
              <th>Status</th>
            </tr>
          </thead>
          <tbody>
            <tr
              v-for="n in items"
              :key="n.id"
              style="cursor:pointer"
              :style="!n.read_at ? { background: 'var(--primary-light)' } : {}"
              @click="openNotification(n)"
            >
              <td style="font-weight:600">
                {{ typeLabels[n.data?.type] ?? 'Support request update' }}
              </td>
              <td>{{ n.data?.message ?? n.data?.title ?? '—' }}</td>
              <td>
                <code v-if="n.data?.support_request_code || n.data?.ticket_code">
                  {{ n.data.support_request_code ?? n.data.ticket_code }}
                </code>
                <span v-else class="text-muted">—</span>
              </td>
              <td style="white-space:nowrap;color:var(--gray-500)">{{ formatDateTime(n.created_at) }}</td>
              <td>
                <span :class="n.read_at ? 'badge badge-gray' : 'badge badge-blue'">
                  {{ n.read_at ? 'Read' : 'Unread' }}
                </span>
              </td>
            </tr>
          </tbody>
        </table>
      </div>
    </div>
    <div v-else class="empty-state card">
      <div class="empty-icon"><Bell :size="30" /></div>
      <p>{{ unreadOnly ? 'You have no unread notifications.' : 'You have no notifications yet.' }}</p>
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
  </AppShell>
</template>
