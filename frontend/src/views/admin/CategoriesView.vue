<script setup>
import { computed, onMounted, ref } from 'vue';
import { adminApi } from '../../services/admin.service.js';
import AppShell from '../../layouts/AppShell.vue';
import PriorityBadge from '../../components/PriorityBadge.vue';
import {
  Tags,
  CircleCheck,
  X,
  Plus,
  TriangleAlert,
  Pencil,
  Trash2,
  Search,
  RefreshCw,
} from 'lucide-vue-next';

const categories = ref([]);
const departments = ref([]);
const busy = ref(false);
const error = ref('');
const notice = ref('');
const search = ref('');
const departmentFilter = ref('');

const showModal = ref(false);
const editingId = ref(null);
const saving = ref(false);
const formError = ref('');
const form = ref(emptyForm());

function emptyForm() {
  return {
    department_id: '',
    name: '',
    default_priority: 'medium',
    sla_hours: 24,
    is_active: true,
  };
}

const filteredCategories = computed(() => {
  const term = search.value.trim().toLowerCase();
  return categories.value.filter((c) => {
    const matchDept = !departmentFilter.value || String(c.department_id) === String(departmentFilter.value);
    const matchSearch = !term
      || c.name.toLowerCase().includes(term)
      || (c.department?.name ?? '').toLowerCase().includes(term);
    return matchDept && matchSearch;
  });
});

onMounted(load);

async function load() {
  busy.value = true;
  error.value = '';
  try {
    const [c, d] = await Promise.all([adminApi.listCategories(), adminApi.listDepartments()]);
    categories.value = c.data.data ?? c.data;
    departments.value = d.data.data ?? d.data;
  } catch {
    error.value = 'Could not load categories.';
  } finally {
    busy.value = false;
  }
}

function openCreate() {
  editingId.value = null;
  form.value = emptyForm();
  formError.value = '';
  showModal.value = true;
}

function openEdit(c) {
  editingId.value = c.id;
  form.value = {
    department_id: c.department_id,
    name: c.name,
    default_priority: c.default_priority ?? 'medium',
    sla_hours: Number(c.sla_hours ?? 24),
    is_active: c.is_active !== false,
  };
  formError.value = '';
  showModal.value = true;
}

async function saveCategory() {
  saving.value = true;
  formError.value = '';
  notice.value = '';
  try {
    const payload = {
      ...form.value,
      department_id: Number(form.value.department_id),
      sla_hours: Number(form.value.sla_hours),
    };
    if (editingId.value) {
      await adminApi.updateCategory(editingId.value, payload);
      notice.value = 'Category updated.';
    } else {
      await adminApi.createCategory(payload);
      notice.value = 'Category created.';
    }
    showModal.value = false;
    await load();
  } catch (e) {
    formError.value = e.response?.data?.message ?? 'Could not save category.';
  } finally {
    saving.value = false;
  }
}

async function toggleActive(c) {
  notice.value = '';
  error.value = '';
  try {
    await adminApi.updateCategory(c.id, { is_active: !c.is_active });
    notice.value = `${c.name} is now ${c.is_active ? 'inactive' : 'active'}.`;
    await load();
  } catch (e) {
    error.value = e.response?.data?.message ?? 'Could not update category.';
  }
}

async function removeCategory(c) {
  if (!window.confirm(`Delete category "${c.name}"? Categories linked to existing support requests cannot be deleted.`)) return;
  notice.value = '';
  error.value = '';
  try {
    await adminApi.deleteCategory(c.id);
    notice.value = `Deleted category "${c.name}".`;
    await load();
  } catch (e) {
    error.value = e.response?.data?.message ?? 'Could not delete category. It may be referenced by support requests.';
  }
}
</script>

<template>
  <AppShell>
    <div class="page-header">
      <h1 class="page-title"><Tags :size="20" /> Categories</h1>
      <div class="flex items-center gap-2 flex-wrap">
        <span class="text-sm text-muted">{{ filteredCategories.length }} of {{ categories.length }}</span>
        <button type="button" class="btn btn-secondary btn-sm" :disabled="busy" @click="load">
          <RefreshCw :size="14" /> Refresh
        </button>
        <button type="button" class="btn btn-primary" @click="openCreate">
          <Plus :size="15" /> New Category
        </button>
      </div>
    </div>

    <div v-if="notice" class="alert alert-success mb-4">
      <CircleCheck :size="15" /> {{ notice }}
    </div>
    <div v-if="error" class="alert alert-error mb-4" style="justify-content:space-between">
      <span class="flex items-center gap-2"><TriangleAlert :size="15" /> {{ error }}</span>
      <button type="button" class="btn btn-secondary btn-sm" @click="load">Retry</button>
    </div>

    <div class="flex gap-3 mb-4 flex-wrap">
      <div class="input-with-icon">
        <Search :size="15" class="input-icon" />
        <input v-model="search" class="input" style="min-width:240px;padding-left:2.1rem" placeholder="Search categories…" />
      </div>
      <select v-model="departmentFilter" class="input" style="width:auto">
        <option value="">All departments</option>
        <option v-for="d in departments" :key="d.id" :value="d.id">{{ d.name }}</option>
      </select>
    </div>

    <div v-if="busy" class="skeleton" style="height:240px" />
    <div v-else class="card" style="padding:0;overflow:hidden">
      <div class="table-wrap" style="border:none;border-radius:0">
        <table>
          <thead>
            <tr>
              <th>Category</th>
              <th>Department</th>
              <th>Default Priority</th>
              <th>SLA (hours)</th>
              <th>Status</th>
              <th>Actions</th>
            </tr>
          </thead>
          <tbody>
            <tr v-for="c in filteredCategories" :key="c.id">
              <td style="font-weight:600">{{ c.name }}</td>
              <td>{{ c.department?.name ?? '—' }}</td>
              <td>
                <PriorityBadge v-if="c.default_priority" :priority="c.default_priority" />
                <span v-else class="text-muted">—</span>
              </td>
              <td>{{ c.sla_hours ?? '—' }}</td>
              <td>
                <span :class="c.is_active !== false ? 'badge badge-green' : 'badge badge-red'">
                  <CircleCheck v-if="c.is_active !== false" :size="12" /> <X v-else :size="12" />
                  {{ c.is_active !== false ? 'Active' : 'Inactive' }}
                </span>
              </td>
              <td>
                <div class="flex gap-2">
                  <button type="button" class="btn btn-secondary btn-sm" @click="openEdit(c)">
                    <Pencil :size="13" /> Edit
                  </button>
                  <button
                    type="button"
                    class="btn btn-sm"
                    :class="c.is_active !== false ? 'btn-secondary' : 'btn-success'"
                    @click="toggleActive(c)"
                  >
                    {{ c.is_active !== false ? 'Deactivate' : 'Activate' }}
                  </button>
                  <button type="button" class="btn btn-secondary btn-sm" title="Delete category" @click="removeCategory(c)">
                    <Trash2 :size="13" style="color:var(--danger)" />
                  </button>
                </div>
              </td>
            </tr>
          </tbody>
        </table>
      </div>
      <div v-if="!filteredCategories.length" class="empty-state" style="padding:2.5rem">
        <div class="empty-icon"><Tags :size="26" /></div>
        <p>No categories found.</p>
      </div>
    </div>

    <!-- Create / Edit Category Modal -->
    <div v-if="showModal" class="modal-backdrop" @click.self="showModal = false">
      <div class="modal-panel">
        <div class="modal-header">
          <h3>{{ editingId ? 'Edit Category' : 'New Category' }}</h3>
          <button type="button" class="icon-btn" aria-label="Close" @click="showModal = false">
            <X :size="18" />
          </button>
        </div>
        <form @submit.prevent="saveCategory">
          <div class="modal-body">
            <div v-if="formError" class="alert alert-error">
              <TriangleAlert :size="15" /> {{ formError }}
            </div>
            <div class="form-group">
              <label class="label">Department *</label>
              <select v-model="form.department_id" class="input" required>
                <option value="">Select department…</option>
                <option v-for="d in departments" :key="d.id" :value="d.id">{{ d.name }}</option>
              </select>
            </div>
            <div class="form-group">
              <label class="label">Category Name *</label>
              <input v-model="form.name" class="input" required placeholder="e.g. Wi-Fi & Network" />
            </div>
            <div class="grid-2">
              <div class="form-group">
                <label class="label">Default Priority *</label>
                <select v-model="form.default_priority" class="input" required>
                  <option value="low">Low</option>
                  <option value="medium">Medium</option>
                  <option value="high">High</option>
                </select>
              </div>
              <div class="form-group">
                <label class="label">SLA Hours *</label>
                <input v-model.number="form.sla_hours" type="number" min="1" max="720" class="input" required />
              </div>
            </div>
          </div>
          <div class="modal-footer">
            <button type="button" class="btn btn-secondary" @click="showModal = false">Cancel</button>
            <button type="submit" class="btn btn-primary" :disabled="saving">
              <span v-if="saving" class="spinner" />
              {{ saving ? 'Saving…' : editingId ? 'Save Changes' : 'Create Category' }}
            </button>
          </div>
        </form>
      </div>
    </div>
  </AppShell>
</template>
