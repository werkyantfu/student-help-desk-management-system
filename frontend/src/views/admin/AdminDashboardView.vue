<script setup>
import { onMounted, ref } from 'vue';
import { adminApi } from '../../api/admin.js';
import AdminLayout from '../../layouts/AdminLayout.vue';
import { Users, Building2, Tags, ScrollText, ShieldCheck } from 'lucide-vue-next';

const totals = ref({ users: null, departments: null, categories: null });
const error  = ref('');

onMounted(async () => {
  try {
    const [u, d, c] = await Promise.all([
      adminApi.listUsers({ per_page: 1 }),
      adminApi.listDepartments(),
      adminApi.listCategories(),
    ]);
    totals.value.users       = u.data?.total ?? null;
    totals.value.departments = Array.isArray(d.data) ? d.data.length : (d.data?.total ?? null);
    totals.value.categories  = Array.isArray(c.data) ? c.data.length : (c.data?.total ?? null);
  } catch (e) { error.value = 'Could not load administration totals.'; }
});
</script>

<template>
  <AdminLayout>
    <div class="page-header">
      <h1 class="page-title">Administration</h1>
      <router-link to="/admin/audit-logs" class="btn btn-secondary"><ScrollText :size="16" /> Audit logs</router-link>
    </div>

    <div v-if="error" class="alert alert-error">{{ error }}</div>

    <div class="grid-4" style="margin-bottom:2rem">
      <div class="stat-card">
        <Users :size="22" class="stat-icon-svg" />
        <div class="stat-value">{{ totals.users ?? '—' }}</div>
        <div class="stat-label">Users</div>
      </div>
      <div class="stat-card">
        <Building2 :size="22" class="stat-icon-svg" />
        <div class="stat-value">{{ totals.departments ?? '—' }}</div>
        <div class="stat-label">Departments</div>
      </div>
      <div class="stat-card">
        <Tags :size="22" class="stat-icon-svg" />
        <div class="stat-value">{{ totals.categories ?? '—' }}</div>
        <div class="stat-label">Categories</div>
      </div>
      <div class="stat-card">
        <ShieldCheck :size="22" class="stat-icon-svg" />
        <div class="stat-value">4</div>
        <div class="stat-label">Roles</div>
      </div>
    </div>

    <div class="card">
      <h3 style="margin-bottom:0.75rem">Quick links</h3>
      <div style="display:flex;gap:0.75rem;flex-wrap:wrap">
        <router-link to="/admin/users" class="btn btn-secondary"><Users :size="16" /> Manage users</router-link>
        <router-link to="/admin/settings" class="btn btn-secondary">Departments &amp; categories</router-link>
        <router-link to="/admin/audit-logs" class="btn btn-secondary">Audit trail</router-link>
      </div>
    </div>
  </AdminLayout>
</template>
