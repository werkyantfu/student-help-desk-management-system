<script setup>
import { computed, onMounted, ref, watch } from 'vue';
import { useRoute, useRouter } from 'vue-router';
import { useSupportRequestsStore } from '../stores/supportRequests.js';
import { usePagination } from '../composables/usePagination.js';
import { SUPPORT_REQUEST_STATUSES, STATUS_LABELS } from '../utils/constants.js';
import { catalogApi } from '../services/catalog.service.js';
import SupportRequestCard from './SupportRequestCard.vue';
import {
  Search,
  ChevronLeft,
  ChevronRight,
  RotateCcw,
  RefreshCw,
  TriangleAlert,
  Inbox,
} from 'lucide-vue-next';

const props = defineProps({
  title: { type: String, required: true },
  icon: { type: [Object, Function], required: true },
  emptyMessage: { type: String, default: 'No support requests match your filters.' },
  statuses: { type: Array, default: () => SUPPORT_REQUEST_STATUSES },
  showDepartmentFilter: { type: Boolean, default: false },
  ctaLabel: { type: String, default: '' },
  ctaTo: { type: String, default: '' },
});

const route = useRoute();
const router = useRouter();
const store = useSupportRequestsStore();

const status = ref(String(route.query.status ?? ''));
const priority = ref(String(route.query.priority ?? ''));
const departmentId = ref(String(route.query.department_id ?? ''));
const overdue = ref(route.query.overdue === '1' || route.query.overdue === 'true');
const unassigned = ref(route.query.unassigned === '1' || route.query.unassigned === 'true');
const departments = ref([]);
const search = ref(String(route.query.q ?? ''));
const error = ref('');

const pager = usePagination(
  () => store.pagination,
  (page) => load(page),
);

const isMultiStatus = computed(() => status.value.includes(','));
const hasFilters = computed(() =>
  Boolean(search.value.trim() || status.value || priority.value || departmentId.value || overdue.value || unassigned.value),
);

const activeChipLabel = computed(() => {
  const parts = [];
  if (unassigned.value) parts.push('Unassigned');
  if (overdue.value) parts.push('Overdue SLA');
  if (isMultiStatus.value) {
    parts.push(status.value.split(',').map((s) => STATUS_LABELS[s] ?? s).join(' + '));
  }
  return parts.join(' · ');
});

watch(
  () => route.query,
  (q) => {
    status.value = String(q.status ?? '');
    priority.value = String(q.priority ?? '');
    departmentId.value = String(q.department_id ?? '');
    overdue.value = q.overdue === '1' || q.overdue === 'true';
    unassigned.value = q.unassigned === '1' || q.unassigned === 'true';
    search.value = String(q.q ?? '');
    load(1);
  },
);

onMounted(async () => {
  if (props.showDepartmentFilter) {
    try {
      const r = await catalogApi.departments();
      departments.value = r.data?.data ?? r.data ?? [];
    } catch {
      // Non-blocking
    }
  }
  load(1);
});

async function load(page = 1) {
  error.value = '';
  try {
    await store.fetchList({
      status: status.value || undefined,
      priority: priority.value || undefined,
      department_id: departmentId.value || undefined,
      overdue: overdue.value ? 1 : undefined,
      unassigned: unassigned.value ? 1 : undefined,
      q: search.value.trim() || undefined,
      page,
    });
  } catch {
    error.value = 'Could not load support requests.';
  }
}

function applyFilters() {
  load(1);
}

function clearFilters() {
  search.value = '';
  status.value = '';
  priority.value = '';
  departmentId.value = '';
  overdue.value = false;
  unassigned.value = false;
  if (Object.keys(route.query).length) {
    router.replace({ path: route.path, query: {} });
  } else {
    load(1);
  }
}
</script>

<template>
  <div>
    <div class="page-header">
      <h1 class="page-title"><component :is="icon" :size="20" /> {{ title }}</h1>
      <div class="flex items-center gap-3 flex-wrap">
        <span v-if="activeChipLabel" class="badge badge-amber">{{ activeChipLabel }}</span>
        <span v-if="pager.total.value" class="text-sm text-muted">
          {{ pager.total.value }} request(s)
        </span>
        <button type="button" class="btn btn-secondary btn-sm" :disabled="store.loading" @click="load(pager.currentPage.value)">
          <RefreshCw :size="14" /> Refresh
        </button>
        <router-link v-if="ctaTo && ctaLabel" :to="ctaTo" class="btn btn-primary">
          <slot name="cta-icon" /> {{ ctaLabel }}
        </router-link>
      </div>
    </div>

    <div v-if="error" class="alert alert-error mb-4" style="justify-content:space-between">
      <span class="flex items-center gap-2"><TriangleAlert :size="15" /> {{ error }}</span>
      <button type="button" class="btn btn-secondary btn-sm" @click="load(pager.currentPage.value)">Retry</button>
    </div>

    <div class="flex gap-3 mb-4 flex-wrap items-center">
      <form class="input-with-icon" @submit.prevent="applyFilters">
        <Search :size="15" class="input-icon" />
        <input
          v-model="search"
          class="input"
          style="min-width:240px;padding-left:2.1rem"
          placeholder="Search title or reference…"
        />
      </form>

      <select v-if="showDepartmentFilter" v-model="departmentId" class="input" style="width:auto" @change="applyFilters">
        <option value="">All departments</option>
        <option v-for="d in departments" :key="d.id" :value="d.id">{{ d.name }}</option>
      </select>

      <select v-model="status" class="input" style="width:auto" @change="applyFilters">
        <option value="">All statuses</option>
        <option v-if="isMultiStatus" :value="status">{{ status.split(',').map((s) => STATUS_LABELS[s] ?? s).join(' + ') }}</option>
        <option v-for="s in statuses" :key="s" :value="s">{{ STATUS_LABELS[s] ?? s }}</option>
      </select>

      <select v-model="priority" class="input" style="width:auto" @change="applyFilters">
        <option value="">All priorities</option>
        <option value="high">High</option>
        <option value="medium">Medium</option>
        <option value="low">Low</option>
      </select>

      <button v-if="hasFilters" type="button" class="btn btn-secondary btn-sm" @click="clearFilters">
        <RotateCcw :size="13" /> Clear filters
      </button>
    </div>

    <div v-if="store.loading" class="grid-3">
      <div v-for="i in 6" :key="i" style="height:130px" class="skeleton" />
    </div>

    <div v-else-if="store.supportRequests.length" class="grid-3">
      <SupportRequestCard v-for="r in store.supportRequests" :key="r.id" :support-request="r" />
    </div>

    <div v-else class="empty-state card">
      <div class="empty-icon"><Inbox :size="30" /></div>
      <p>{{ emptyMessage }}</p>
      <div class="flex gap-2 justify-center mt-4">
        <button v-if="hasFilters" type="button" class="btn btn-secondary" @click="clearFilters">
          Clear filters
        </button>
        <router-link v-if="ctaTo && ctaLabel" :to="ctaTo" class="btn btn-primary">
          {{ ctaLabel }}
        </router-link>
      </div>
    </div>

    <div v-if="pager.lastPage.value > 1" class="pagination">
      <button type="button" class="btn btn-secondary btn-sm" :disabled="!pager.canPrev.value" @click="pager.prev">
        <ChevronLeft :size="14" /> Prev
      </button>
      <span class="pagination-status">
        Page {{ pager.currentPage.value }} of {{ pager.lastPage.value }}
      </span>
      <button type="button" class="btn btn-secondary btn-sm" :disabled="!pager.canNext.value" @click="pager.next">
        Next <ChevronRight :size="14" />
      </button>
    </div>
  </div>
</template>
