<script setup>
import { ref, onMounted, watch, computed } from 'vue';
import { useRoute } from 'vue-router';
import { kbApi } from '../../services/kb.service.js';
import { catalogApi } from '../../services/catalog.service.js';
import { useAuthStore } from '../../stores/auth.js';
import { usePagination } from '../../composables/usePagination.js';
import { extractPagination } from '../../utils/supportRequestMetrics.js';
import AppShell from '../../layouts/AppShell.vue';
import {
  BookOpen,
  Search,
  Plus,
  X,
  TriangleAlert,
  Pencil,
  Trash2,
  CircleCheck,
  ChevronLeft,
  ChevronRight,
} from 'lucide-vue-next';
import { formatDate } from '../../utils/formatDate.js';

const route = useRoute();
const auth = useAuthStore();
const articles = ref([]);
const departments = ref([]);
const pagination = ref(null);
const search = ref(String(route.query.q ?? ''));
const departmentId = ref('');
const busy = ref(false);
const error = ref('');
const notice = ref('');

const selectedArticle = ref(null);
const showModal = ref(false);
const editingId = ref(null);
const saving = ref(false);
const formError = ref('');
const form = ref({ department_id: '', title: '', body: '', is_published: true });

const isStaff = computed(() =>
  ['technician', 'facility_service_manager', 'admin'].includes(auth.role),
);

const pager = usePagination(
  () => pagination.value,
  (page) => load(page),
);

watch(() => route.query.q, (val) => {
  search.value = String(val ?? '');
  load(1);
});

onMounted(async () => {
  try {
    const d = await catalogApi.departments();
    departments.value = d.data?.data ?? d.data ?? [];
  } catch {
    // Non-blocking
  }
  load(1);
});

async function load(page = 1) {
  busy.value = true;
  error.value = '';
  try {
    const r = await kbApi.list({
      q: search.value.trim() || undefined,
      department_id: departmentId.value || undefined,
      page,
    });
    const payload = r.data;
    const list = Array.isArray(payload) ? payload : (payload.data ?? []);
    articles.value = list;
    pagination.value = extractPagination(payload, list.length);
  } catch (e) {
    const status = e.response?.status;
    error.value = e.response?.data?.message
      ?? (status ? `Could not load knowledge base articles (HTTP ${status}).` : 'Could not reach the backend server to load knowledge base articles.');
  } finally {
    busy.value = false;
  }
}

function openCreate() {
  editingId.value = null;
  form.value = {
    department_id: auth.user?.department_id ?? '',
    title: '',
    body: '',
    is_published: true,
  };
  formError.value = '';
  showModal.value = true;
}

function openEdit(article) {
  editingId.value = article.id;
  form.value = {
    department_id: article.department_id,
    title: article.title,
    body: article.body,
    is_published: Boolean(article.is_published),
  };
  selectedArticle.value = null;
  formError.value = '';
  showModal.value = true;
}

async function saveArticle() {
  saving.value = true;
  formError.value = '';
  notice.value = '';
  try {
    if (editingId.value) {
      await kbApi.update(editingId.value, {
        title: form.value.title,
        body: form.value.body,
        is_published: form.value.is_published,
      });
      notice.value = 'Article updated.';
    } else {
      await kbApi.create({
        ...form.value,
        department_id: Number(form.value.department_id),
      });
      notice.value = 'Article created.';
    }
    showModal.value = false;
    await load(editingId.value ? pager.currentPage.value : 1);
  } catch (e) {
    formError.value = e.response?.data?.message ?? 'Could not save article.';
  } finally {
    saving.value = false;
  }
}

async function deleteArticle(article) {
  if (!window.confirm(`Delete article "${article.title}"?`)) return;
  notice.value = '';
  error.value = '';
  try {
    await kbApi.delete(article.id);
    selectedArticle.value = null;
    notice.value = 'Article deleted.';
    await load(pager.currentPage.value);
  } catch (e) {
    error.value = e.response?.data?.message ?? 'Could not delete article.';
  }
}
</script>

<template>
  <AppShell>
    <div class="page-header">
      <h1 class="page-title"><BookOpen :size="20" /> Knowledge Base</h1>
      <div class="flex items-center gap-3 flex-wrap">
        <form class="input-with-icon" @submit.prevent="load(1)">
          <Search :size="15" class="input-icon" />
          <input v-model="search" class="input" style="min-width:220px;padding-left:2.1rem" placeholder="Search articles…" />
        </form>
        <select v-model="departmentId" class="input" style="width:auto" @change="load(1)">
          <option value="">All departments</option>
          <option v-for="d in departments" :key="d.id" :value="d.id">{{ d.name }}</option>
        </select>
        <button v-if="isStaff" type="button" class="btn btn-primary" @click="openCreate">
          <Plus :size="15" /> New Article
        </button>
      </div>
    </div>

    <div v-if="notice" class="alert alert-success mb-4">
      <CircleCheck :size="15" /> {{ notice }}
    </div>
    <div v-if="error" class="alert alert-error mb-4" style="justify-content:space-between">
      <span class="flex items-center gap-2"><TriangleAlert :size="15" /> {{ error }}</span>
      <button type="button" class="btn btn-secondary btn-sm" @click="load(pager.currentPage.value)">Retry</button>
    </div>

    <div v-if="busy" class="grid-2">
      <div v-for="i in 4" :key="i" style="height:150px" class="skeleton" />
    </div>
    <div v-else-if="articles.length" class="grid-2">
      <div
        v-for="a in articles"
        :key="a.id"
        class="card card-hover"
        @click="selectedArticle = a"
      >
        <div class="flex justify-between items-start gap-2 mb-3">
          <h3>{{ a.title }}</h3>
          <div class="flex gap-2 shrink-0">
            <span v-if="!a.is_published" class="badge badge-orange">Draft</span>
            <span v-if="a.department?.name" class="badge badge-blue">{{ a.department.name }}</span>
          </div>
        </div>
        <p style="font-size:0.85rem;color:var(--gray-600);line-height:1.6;display:-webkit-box;-webkit-line-clamp:3;-webkit-box-orient:vertical;overflow:hidden">
          {{ a.body }}
        </p>
        <p class="text-xs text-muted mt-3">
          By {{ a.author?.full_name ?? 'Staff' }} · {{ formatDate(a.updated_at) }}
        </p>
      </div>
    </div>
    <div v-else class="empty-state card">
      <div class="empty-icon"><BookOpen :size="30" /></div>
      <p>No articles found.</p>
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

    <!-- Read Article Modal -->
    <div v-if="selectedArticle" class="modal-backdrop" @click.self="selectedArticle = null">
      <div class="modal-panel modal-panel--lg">
        <div class="modal-header">
          <div class="min-w-0">
            <h3 class="truncate">{{ selectedArticle.title }}</h3>
            <p class="text-xs text-muted mt-1">
              {{ selectedArticle.department?.name ?? 'General' }} · By {{ selectedArticle.author?.full_name ?? 'Staff' }} · {{ formatDate(selectedArticle.updated_at) }}
            </p>
          </div>
          <button type="button" class="icon-btn" aria-label="Close" @click="selectedArticle = null">
            <X :size="18" />
          </button>
        </div>
        <div class="modal-body">
          <div style="font-size:0.9rem;color:var(--gray-700);white-space:pre-wrap;line-height:1.75">
            {{ selectedArticle.body }}
          </div>
        </div>
        <div class="modal-footer" style="justify-content:space-between">
          <div v-if="isStaff" class="flex gap-2">
            <button type="button" class="btn btn-secondary btn-sm" @click="openEdit(selectedArticle)">
              <Pencil :size="13" /> Edit
            </button>
            <button type="button" class="btn btn-danger btn-sm" @click="deleteArticle(selectedArticle)">
              <Trash2 :size="13" /> Delete
            </button>
          </div>
          <div v-else />
          <button type="button" class="btn btn-secondary" @click="selectedArticle = null">Close</button>
        </div>
      </div>
    </div>

    <!-- Create / Edit Article Modal (Staff only) -->
    <div v-if="showModal" class="modal-backdrop" @click.self="showModal = false">
      <div class="modal-panel modal-panel--lg">
        <div class="modal-header">
          <h3>{{ editingId ? 'Edit Knowledge Base Article' : 'New Knowledge Base Article' }}</h3>
          <button type="button" class="icon-btn" aria-label="Close" @click="showModal = false">
            <X :size="18" />
          </button>
        </div>
        <form @submit.prevent="saveArticle">
          <div class="modal-body">
            <div v-if="formError" class="alert alert-error">
              <TriangleAlert :size="15" /> {{ formError }}
            </div>
            <div v-if="!editingId" class="form-group">
              <label class="label">Department *</label>
              <select v-model="form.department_id" class="input" required>
                <option value="">Select department…</option>
                <option v-for="d in departments" :key="d.id" :value="d.id">{{ d.name }}</option>
              </select>
            </div>
            <div class="form-group">
              <label class="label">Title *</label>
              <input v-model="form.title" class="input" required maxlength="255" placeholder="e.g. How to reset your campus Wi-Fi password" />
            </div>
            <div class="form-group">
              <label class="label">Article Content *</label>
              <textarea v-model="form.body" class="input" required style="min-height:180px" placeholder="Write clear step-by-step instructions…" />
            </div>
            <label class="flex items-center gap-2 text-sm" style="cursor:pointer">
              <input v-model="form.is_published" type="checkbox" />
              <span>Publish immediately (visible to Service Requesters)</span>
            </label>
          </div>
          <div class="modal-footer">
            <button type="button" class="btn btn-secondary" @click="showModal = false">Cancel</button>
            <button type="submit" class="btn btn-primary" :disabled="saving">
              <span v-if="saving" class="spinner" />
              {{ saving ? 'Saving…' : editingId ? 'Save Changes' : 'Save Article' }}
            </button>
          </div>
        </form>
      </div>
    </div>
  </AppShell>
</template>
