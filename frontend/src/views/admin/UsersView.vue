<script setup>
import { ref, onMounted } from 'vue';
import { adminApi } from '../../api/admin.js';
import AdminLayout from '../../layouts/AdminLayout.vue';
import { Users, Search, CircleCheck, X } from 'lucide-vue-next';

const users  = ref([]);
const busy   = ref(false);
const search = ref('');
const role   = ref('');

onMounted(() => load());

async function load() {
  busy.value = true;
  const r = await adminApi.listUsers({ role: role.value || undefined });
  users.value = r.data.data ?? r.data;
  busy.value  = false;
}

async function toggle(u) { await adminApi.updateUser(u.id, { is_active: !u.is_active }); load(); }

const filtered = () => users.value.filter(u =>
  !search.value || u.full_name.toLowerCase().includes(search.value.toLowerCase()) || u.email.toLowerCase().includes(search.value.toLowerCase())
);

const roleClasses = { student:'badge badge-blue', technician:'badge badge-purple', supervisor:'badge badge-yellow', admin:'badge badge-red' };
</script>

<template>
  <AdminLayout>
    <div class="page-header">
      <h1 class="page-title"><Users :size="20" style="vertical-align:-3px" /> Users</h1>
      <span style="font-size:0.85rem;color:var(--gray-500)">{{ users.length }} total</span>
    </div>

    <div style="display:flex;gap:0.75rem;margin-bottom:1.25rem;flex-wrap:wrap">
      <div class="input-with-icon">
        <Search :size="15" class="input-icon" />
        <input v-model="search" class="input" style="max-width:280px;padding-left:2.1rem" placeholder="Search name or email…" />
      </div>
      <select v-model="role" @change="load" class="input" style="width:auto">
        <option value="">All roles</option>
        <option value="student">Student</option>
        <option value="technician">Technician</option>
        <option value="supervisor">Supervisor</option>
        <option value="admin">Admin</option>
      </select>
    </div>

    <div v-if="busy" class="card" style="padding:3rem;text-align:center;color:var(--gray-400)">Loading users…</div>
    <div v-else class="table-wrap">
      <table>
        <thead><tr>
          <th>Name</th><th>University ID</th><th>Email</th><th>Role</th><th>Status</th><th>Actions</th>
        </tr></thead>
        <tbody>
          <tr v-for="u in filtered()" :key="u.id">
            <td style="font-weight:600">{{ u.full_name }}</td>
            <td><code style="font-size:0.78rem;background:var(--gray-100);padding:2px 6px;border-radius:4px">{{ u.university_id }}</code></td>
            <td style="color:var(--gray-600)">{{ u.email }}</td>
            <td><span :class="roleClasses[u.role] ?? 'badge badge-gray'">{{ u.role }}</span></td>
            <td>
              <span :class="u.is_active ? 'badge badge-green' : 'badge badge-red'">
                <CircleCheck v-if="u.is_active" :size="12" /> <X v-else :size="12" />
                {{ u.is_active ? 'Active' : 'Inactive' }}
              </span>
            </td>
            <td>
              <button @click="toggle(u)" class="btn btn-sm" :class="u.is_active ? 'btn-secondary' : 'btn-success'">
                {{ u.is_active ? 'Deactivate' : 'Activate' }}
              </button>
            </td>
          </tr>
        </tbody>
      </table>
      <div v-if="!filtered().length" class="empty-state" style="padding:2rem">
        <div class="empty-icon"><Users :size="30" /></div><p>No users found.</p>
      </div>
    </div>
  </AdminLayout>
</template>
