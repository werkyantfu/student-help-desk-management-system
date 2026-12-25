<script setup>
import { onMounted, ref, watch } from 'vue';
import { useRoute } from 'vue-router';
import { adminApi } from '../../services/admin.service.js';
import { usePagination } from '../../composables/usePagination.js';
import { ROLE_LABELS } from '../../utils/constants.js';
import { getInitials, extractPagination } from '../../utils/supportRequestMetrics.js';
import AppShell from '../../layouts/AppShell.vue';
import {
  Users,
  Search,
  CircleCheck,
  X,
  UserPlus,
  TriangleAlert,
  Pencil,
  ChevronLeft,
  ChevronRight,
  RefreshCw,
} from 'lucide-vue-next';

const route = useRoute();
const users = ref([]);
const departments = ref([]);
const pagination = ref(null);
const busy = ref(false);
const error = ref('');
const notice = ref('');
const search = ref(String(route.query.q ?? ''));
const role = ref('');

const showModal = ref(false);
const editingId = ref(null);
const saving = ref(false);
const formError = ref('');
const formErrors = ref({});
const form = ref(emptyForm());

const pager = usePagination(
  () => pagination.value,
  (page) => load(page),
);

function emptyForm() {
  return {
    university_id: '',
    full_name: '',
    email: '',
    password: '',
    role: 'technician',
    department_id: '',
    is_active: true,
  };
}

const roleClasses = {
  student: 'badge badge-blue',
  technician: 'badge badge-purple',
  facility_service_manager: 'badge badge-orange',
  admin: 'badge badge-red',
};

watch(
  () => route.query.q,
  (val) => {
    search.value = String(val ?? '');
    load(1);
  },
);

onMounted(async () => {
  try {
    const d = await adminApi.listDepartments();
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
    const r = await adminApi.listUsers({
      role: role.value || undefined,
      q: search.value.trim() || undefined,
      page,
    });
    const payload = r.data;
    const list = Array.isArray(payload) ? payload : (payload.data ?? []);
    users.value = list;
    pagination.value = extractPagination(payload, list.length);
  } catch {
    error.value = 'Could not load users.';
  } finally {
    busy.value = false;
  }
}

function deptName(id) {
  if (!id) return '—';
  return departments.value.find((d) => Number(d.id) === Number(id))?.name ?? `#${id}`;
}

async function toggle(u) {
  notice.value = '';
  error.value = '';
  try {
    await adminApi.updateUser(u.id, { is_active: !u.is_active });
    notice.value = `${u.full_name} is now ${u.is_active ? 'inactive' : 'active'}.`;
    await load(pager.currentPage.value);
  } catch (e) {
    error.value = e.response?.data?.message ?? 'Could not update user status.';
  }
}

function openCreate() {
  editingId.value = null;
  form.value = emptyForm();
  formError.value = '';
  formErrors.value = {};
  showModal.value = true;
}

function openEdit(u) {
  editingId.value = u.id;
  form.value = {
    university_id: u.university_id,
    full_name: u.full_name,
    email: u.email,
    password: '',
    role: u.role,
    department_id: u.department_id ?? '',
    is_active: Boolean(u.is_active),
  };
  formError.value = '';
  formErrors.value = {};
  showModal.value = true;
}

async function saveUser() {
  saving.value = true;
  formError.value = '';
  formErrors.value = {};
  notice.value = '';
  try {
    if (editingId.value) {
      const payload = {
        full_name: form.value.full_name,
        email: form.value.email,
        role: form.value.role,
        department_id: form.value.department_id ? Number(form.value.department_id) : null,
        is_active: form.value.is_active,
      };
      await adminApi.updateUser(editingId.value, payload);
      notice.value = 'User updated successfully.';
    } else {
      const payload = {
        ...form.value,
        department_id: form.value.department_id ? Number(form.value.department_id) : null,
      };
      await adminApi.createUser(payload);
      notice.value = 'User account created successfully.';
    }
    showModal.value = false;
    await load(editingId.value ? pager.currentPage.value : 1);
  } catch (e) {
    formErrors.value = e.response?.data?.errors ?? {};
    if (!Object.keys(formErrors.value).length) {
      formError.value = e.response?.data?.message ?? 'Could not save user.';
    }
  } finally {
    saving.value = false;
  }
}
</script>

<template>
  <AppShell>
    <div class="page-header">
      <h1 class="page-title"><Users :size="21" /> Users</h1>
      <div class="flex items-center gap-2 flex-wrap">
        <span v-if="pager.total.value" class="text-sm text-muted">{{ pager.total.value }} total</span>
        <button type="button" class="btn btn-secondary btn-sm" :disabled="busy" @click="load(pager.currentPage.value)">
          <RefreshCw :size="14" /> Refresh
        </button>
        <button type="button" class="btn btn-primary" @click="openCreate">
          <UserPlus :size="15" /> Add User / Staff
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

    <div class="flex gap-3 mb-4 flex-wrap">
      <form class="input-with-icon" @submit.prevent="load(1)">
        <Search :size="15" class="input-icon" />
        <input v-model="search" class="input" style="min-width:260px;padding-left:2.2rem" placeholder="Search name, email, or ID…" />
      </form>
      <select v-model="role" class="input" style="width:auto" @change="load(1)">
        <option value="">All roles</option>
        <option value="student">Service Requester</option>
        <option value="technician">Support Technician</option>
        <option value="facility_service_manager">Facility Service Manager</option>
        <option value="admin">System Administrator</option>
      </select>
    </div>

    <div v-if="busy" class="skeleton" style="height:260px" />
    <div v-else class="card" style="padding:0;overflow:hidden">
      <div class="table-wrap" style="border:none;border-radius:0">
        <table>
          <thead>
            <tr>
              <th>Name</th>
              <th>University ID</th>
              <th>Email</th>
              <th>Role</th>
              <th>Department</th>
              <th>Status</th>
              <th>Actions</th>
            </tr>
          </thead>
          <tbody>
            <tr v-for="u in users" :key="u.id">
              <td>
                <span class="table-user">
                  <span class="avatar avatar--sm">{{ getInitials(u.full_name) }}</span>
                  <span style="font-weight:600">{{ u.full_name }}</span>
                </span>
              </td>
              <td><code>{{ u.university_id }}</code></td>
              <td class="text-muted">{{ u.email }}</td>
              <td>
                <span :class="roleClasses[u.role] ?? 'badge badge-gray'">
                  {{ ROLE_LABELS[u.role] ?? u.role?.replace(/_/g, ' ') }}
                </span>
              </td>
              <td class="text-muted">{{ deptName(u.department_id) }}</td>
              <td>
                <span :class="u.is_active ? 'badge badge-green' : 'badge badge-red'">
                  <CircleCheck v-if="u.is_active" :size="12" /> <X v-else :size="12" />
                  {{ u.is_active ? 'Active' : 'Inactive' }}
                </span>
              </td>
              <td>
                <div class="flex gap-2">
                  <button type="button" class="btn btn-secondary btn-sm" @click="openEdit(u)">
                    <Pencil :size="13" /> Edit
                  </button>
                  <button type="button" class="btn btn-sm" :class="u.is_active ? 'btn-secondary' : 'btn-success'" @click="toggle(u)">
                    {{ u.is_active ? 'Deactivate' : 'Activate' }}
                  </button>
                </div>
              </td>
            </tr>
          </tbody>
        </table>
      </div>
      <div v-if="!users.length" class="empty-state" style="padding:2.5rem">
        <div class="empty-icon"><Users :size="26" /></div>
        <p>No users found.</p>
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

    <!-- Create / Edit User Modal -->
    <div v-if="showModal" class="modal-backdrop" @click.self="showModal = false">
      <div class="modal-panel">
        <div class="modal-header">
          <h3>{{ editingId ? 'Edit User Account' : 'Create User / Staff Account' }}</h3>
          <button type="button" class="icon-btn" aria-label="Close" @click="showModal = false">
            <X :size="18" />
          </button>
        </div>
        <form @submit.prevent="saveUser">
          <div class="modal-body">
            <div v-if="formError" class="alert alert-error">
              <TriangleAlert :size="15" /> {{ formError }}
            </div>
            <div class="grid-2">
              <div class="form-group">
                <label class="label">University ID *</label>
                <input v-model="form.university_id" class="input" required :disabled="Boolean(editingId)" placeholder="e.g. TECH-003" />
                <span v-if="formErrors.university_id" class="field-error">{{ formErrors.university_id[0] }}</span>
              </div>
              <div class="form-group">
                <label class="label">Role *</label>
                <select v-model="form.role" class="input" required>
                  <option value="student">Service Requester</option>
                  <option value="technician">Support Technician</option>
                  <option value="facility_service_manager">Facility Service Manager</option>
                  <option value="admin">System Administrator</option>
                </select>
                <span v-if="formErrors.role" class="field-error">{{ formErrors.role[0] }}</span>
              </div>
            </div>
            <div class="form-group">
              <label class="label">Full name *</label>
              <input v-model="form.full_name" class="input" required />
              <span v-if="formErrors.full_name" class="field-error">{{ formErrors.full_name[0] }}</span>
            </div>
            <div class="form-group">
              <label class="label">Email *</label>
              <input v-model="form.email" type="email" class="input" required />
              <span v-if="formErrors.email" class="field-error">{{ formErrors.email[0] }}</span>
            </div>
            <div class="grid-2">
              <div v-if="!editingId" class="form-group">
                <label class="label">Password *</label>
                <input v-model="form.password" type="password" class="input" required placeholder="Min 8, mixed & number" />
                <span v-if="formErrors.password" class="field-error">{{ formErrors.password[0] }}</span>
              </div>
              <div class="form-group" :style="editingId ? 'grid-column:span 2' : ''">
                <label class="label">Department</label>
                <select v-model="form.department_id" class="input">
                  <option value="">None</option>
                  <option v-for="d in departments" :key="d.id" :value="d.id">{{ d.name }}</option>
                </select>
                <span v-if="formErrors.department_id" class="field-error">{{ formErrors.department_id[0] }}</span>
              </div>
            </div>
          </div>
          <div class="modal-footer">
            <button type="button" class="btn btn-secondary" @click="showModal = false">Cancel</button>
            <button type="submit" class="btn btn-primary" :disabled="saving">
              <span v-if="saving" class="spinner" />
              {{ saving ? 'Saving…' : editingId ? 'Save Changes' : 'Create Account' }}
            </button>
          </div>
        </form>
      </div>
    </div>
  </AppShell>
</template>
