<script setup>
import { onMounted, ref } from 'vue';
import AppShell from '../../layouts/AppShell.vue';
import {
  Settings,
  Building2,
  Plus,
  CircleCheck,
  X,
  Server,
  Pencil,
  Trash2,
  TriangleAlert,
} from 'lucide-vue-next';
import { useAuthStore } from '../../stores/auth.js';
import { adminApi } from '../../services/admin.service.js';
import http from '../../services/http.js';
import { ROLE_LABELS } from '../../utils/constants.js';
import { getInitials } from '../../utils/supportRequestMetrics.js';

const auth = useAuthStore();
const departments = ref([]);
const managers = ref([]);
const healthStatus = ref('checking');
const deptError = ref('');
const deptNotice = ref('');
const deptForm = ref({ code: '', name: '' });
const saving = ref(false);

const editingDept = ref(null);
const editForm = ref({ code: '', name: '', facility_service_manager_id: '' });
const editSaving = ref(false);
const editError = ref('');

const roleBadge = {
  student: 'badge badge-blue',
  technician: 'badge badge-purple',
  facility_service_manager: 'badge badge-orange',
  admin: 'badge badge-red',
};

onMounted(async () => {
  checkHealth();
  await Promise.all([loadDepartments(), loadManagers()]);
});

async function checkHealth() {
  try {
    const r = await http.get('/health');
    healthStatus.value = r.data?.status === 'ok' ? 'online' : 'degraded';
  } catch {
    healthStatus.value = 'offline';
  }
}

async function loadDepartments() {
  deptError.value = '';
  try {
    const r = await adminApi.listDepartments();
    departments.value = r.data.data ?? r.data;
  } catch {
    deptError.value = 'Could not load departments.';
  }
}

async function loadManagers() {
  try {
    const r = await adminApi.listUsers({ role: 'facility_service_manager', per_page: 100 });
    managers.value = r.data.data ?? r.data ?? [];
  } catch {
    // Non-blocking
  }
}

async function addDepartment() {
  if (!deptForm.value.code.trim() || !deptForm.value.name.trim()) return;
  saving.value = true;
  deptError.value = '';
  deptNotice.value = '';
  try {
    await adminApi.createDepartment({
      code: deptForm.value.code.trim().toUpperCase(),
      name: deptForm.value.name.trim(),
      is_active: true,
    });
    deptForm.value = { code: '', name: '' };
    deptNotice.value = 'Department created.';
    await loadDepartments();
  } catch (e) {
    deptError.value = e.response?.data?.message ?? 'Could not create department.';
  } finally {
    saving.value = false;
  }
}

function openEdit(d) {
  editingDept.value = d;
  editForm.value = {
    code: d.code,
    name: d.name,
    facility_service_manager_id: d.facility_service_manager_id ?? '',
  };
  editError.value = '';
}

async function saveEdit() {
  if (!editingDept.value) return;
  editSaving.value = true;
  editError.value = '';
  deptNotice.value = '';
  try {
    await adminApi.updateDepartment(editingDept.value.id, {
      code: editForm.value.code.trim().toUpperCase(),
      name: editForm.value.name.trim(),
      facility_service_manager_id: editForm.value.facility_service_manager_id
        ? Number(editForm.value.facility_service_manager_id)
        : null,
    });
    editingDept.value = null;
    deptNotice.value = 'Department updated.';
    await loadDepartments();
  } catch (e) {
    editError.value = e.response?.data?.message ?? 'Could not update department.';
  } finally {
    editSaving.value = false;
  }
}

async function toggleDept(d) {
  deptError.value = '';
  deptNotice.value = '';
  try {
    await adminApi.updateDepartment(d.id, { is_active: !d.is_active });
    deptNotice.value = `${d.name} is now ${d.is_active ? 'inactive' : 'active'}.`;
    await loadDepartments();
  } catch (e) {
    deptError.value = e.response?.data?.message ?? 'Could not update department.';
  }
}

async function removeDept(d) {
  if (!window.confirm(`Delete department "${d.name}"? Departments with linked users or support requests cannot be deleted.`)) return;
  deptError.value = '';
  deptNotice.value = '';
  try {
    await adminApi.deleteDepartment(d.id);
    deptNotice.value = `Deleted department "${d.name}".`;
    await loadDepartments();
  } catch (e) {
    deptError.value = e.response?.data?.message ?? 'Could not delete department. It may be referenced by existing records.';
  }
}
</script>

<template>
  <AppShell>
    <div class="page-header">
      <h1 class="page-title"><Settings :size="20" /> Settings</h1>
    </div>

    <div class="dashboard-columns">
      <div class="dashboard-main-col">
        <div class="card">
          <div class="card-title">
            <span style="display:inline-flex;align-items:center;gap:0.45rem">
              <Building2 :size="17" /> Departments
            </span>
            <span class="badge badge-gray">{{ departments.length }}</span>
          </div>

          <div v-if="deptNotice" class="alert alert-success mb-3">
            <CircleCheck :size="15" /> {{ deptNotice }}
          </div>
          <div v-if="deptError" class="alert alert-error mb-3">
            <TriangleAlert :size="15" /> {{ deptError }}
          </div>

          <form class="flex gap-2 mb-4 flex-wrap" @submit.prevent="addDepartment">
            <input v-model="deptForm.code" class="input" style="max-width:130px" placeholder="Code (e.g. IT)" required maxlength="20" />
            <input v-model="deptForm.name" class="input" style="flex:1;min-width:200px" placeholder="Department name" required maxlength="150" />
            <button type="submit" class="btn btn-primary" :disabled="saving">
              <Plus :size="15" /> {{ saving ? 'Adding…' : 'Add' }}
            </button>
          </form>

          <div class="table-wrap">
            <table>
              <thead>
                <tr>
                  <th>Code</th>
                  <th>Name</th>
                  <th>Manager</th>
                  <th>Status</th>
                  <th>Actions</th>
                </tr>
              </thead>
              <tbody>
                <tr v-for="d in departments" :key="d.id">
                  <td><code>{{ d.code }}</code></td>
                  <td style="font-weight:600">{{ d.name }}</td>
                  <td class="text-muted text-sm">{{ d.facility_service_manager?.full_name ?? 'Unassigned' }}</td>
                  <td>
                    <span :class="d.is_active !== false ? 'badge badge-green' : 'badge badge-red'">
                      <CircleCheck v-if="d.is_active !== false" :size="12" /> <X v-else :size="12" />
                      {{ d.is_active !== false ? 'Active' : 'Inactive' }}
                    </span>
                  </td>
                  <td>
                    <div class="flex gap-2">
                      <button type="button" class="btn btn-secondary btn-sm" @click="openEdit(d)">
                        <Pencil :size="13" /> Edit
                      </button>
                      <button
                        type="button"
                        class="btn btn-sm"
                        :class="d.is_active !== false ? 'btn-secondary' : 'btn-success'"
                        @click="toggleDept(d)"
                      >
                        {{ d.is_active !== false ? 'Deactivate' : 'Activate' }}
                      </button>
                      <button type="button" class="btn btn-secondary btn-sm" title="Delete department" @click="removeDept(d)">
                        <Trash2 :size="13" style="color:var(--danger)" />
                      </button>
                    </div>
                  </td>
                </tr>
              </tbody>
            </table>
          </div>
        </div>
      </div>

      <div class="dashboard-side-col">
        <div class="card">
          <div class="card-title"><span>Account Information</span></div>
          <div class="flex items-center gap-3 mb-4">
            <div class="avatar avatar--lg">{{ getInitials(auth.user?.full_name) }}</div>
            <div class="min-w-0">
              <div style="font-size:1rem;font-weight:700;color:var(--navy)">{{ auth.user?.full_name }}</div>
              <div class="text-xs text-muted truncate">{{ auth.user?.email }}</div>
            </div>
          </div>
          <div class="grid-2">
            <div>
              <p class="label mb-1">Role</p>
              <span :class="roleBadge[auth.role] ?? 'badge badge-gray'">
                {{ ROLE_LABELS[auth.role] ?? auth.role }}
              </span>
            </div>
            <div>
              <p class="label mb-1">University ID</p>
              <code>{{ auth.user?.university_id }}</code>
            </div>
          </div>
        </div>

        <div class="card">
          <div class="card-title">
            <span style="display:inline-flex;align-items:center;gap:0.4rem"><Server :size="16" /> System Information</span>
          </div>
          <div style="font-size:0.84rem;color:var(--gray-600);line-height:2">
            <div class="flex justify-between" style="border-bottom:1px solid var(--gray-100);padding:0.25rem 0">
              <span>API Server</span>
              <span
                class="badge"
                :class="healthStatus === 'online' ? 'badge-green' : healthStatus === 'offline' ? 'badge-red' : 'badge-gray'"
              >
                {{ healthStatus === 'online' ? 'Connected' : healthStatus === 'offline' ? 'Offline' : 'Checking…' }}
              </span>
            </div>
            <div class="flex justify-between" style="border-bottom:1px solid var(--gray-100);padding:0.25rem 0">
              <span>Application</span><span style="font-weight:600">KIoT HelpDesk</span>
            </div>
            <div class="flex justify-between" style="border-bottom:1px solid var(--gray-100);padding:0.25rem 0">
              <span>Version</span><span style="font-weight:600">1.0.0</span>
            </div>
            <div class="flex justify-between" style="padding:0.25rem 0">
              <span>Stack</span><span style="font-weight:600">Laravel 12 · Vue 3 · PostgreSQL</span>
            </div>
          </div>
        </div>
      </div>
    </div>

    <!-- Edit Department Modal -->
    <div v-if="editingDept" class="modal-backdrop" @click.self="editingDept = null">
      <div class="modal-panel">
        <div class="modal-header">
          <h3>Edit Department</h3>
          <button type="button" class="icon-btn" aria-label="Close" @click="editingDept = null">
            <X :size="18" />
          </button>
        </div>
        <form @submit.prevent="saveEdit">
          <div class="modal-body">
            <div v-if="editError" class="alert alert-error">
              <TriangleAlert :size="15" /> {{ editError }}
            </div>
            <div class="grid-2">
              <div class="form-group">
                <label class="label">Code *</label>
                <input v-model="editForm.code" class="input" required maxlength="20" />
              </div>
              <div class="form-group">
                <label class="label">Name *</label>
                <input v-model="editForm.name" class="input" required maxlength="150" />
              </div>
            </div>
            <div class="form-group">
              <label class="label">Facility Service Manager</label>
              <select v-model="editForm.facility_service_manager_id" class="input">
                <option value="">Unassigned</option>
                <option v-for="m in managers" :key="m.id" :value="m.id">{{ m.full_name }} ({{ m.email }})</option>
              </select>
            </div>
          </div>
          <div class="modal-footer">
            <button type="button" class="btn btn-secondary" @click="editingDept = null">Cancel</button>
            <button type="submit" class="btn btn-primary" :disabled="editSaving">
              <span v-if="editSaving" class="spinner" />
              {{ editSaving ? 'Saving…' : 'Save Changes' }}
            </button>
          </div>
        </form>
      </div>
    </div>
  </AppShell>
</template>
