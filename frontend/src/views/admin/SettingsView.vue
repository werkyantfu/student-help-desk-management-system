<script setup>
import AdminLayout from '../../layouts/AdminLayout.vue';
import { Settings } from 'lucide-vue-next';
import { useAuthStore } from '../../stores/auth.js';
const auth = useAuthStore();
const roleColor = { student:'var(--success)', technician:'#7c3aed', supervisor:'var(--warning)', admin:'var(--danger)' };
</script>

<template>
  <AdminLayout>
    <div class="page-header"><h1 class="page-title"><Settings :size="20" style="vertical-align:-3px" /> Settings</h1></div>
    <div style="max-width:520px">
      <div class="card" style="margin-bottom:1rem">
        <h3 style="margin-bottom:1rem">Account Information</h3>
        <div style="display:flex;align-items:center;gap:1rem;margin-bottom:1.5rem">
          <div style="width:60px;height:60px;border-radius:50%;background:var(--primary);color:#fff;display:flex;align-items:center;justify-content:center;font-size:1.5rem;font-weight:800">
            {{ auth.user?.full_name?.charAt(0) }}
          </div>
          <div>
            <div style="font-size:1.1rem;font-weight:700">{{ auth.user?.full_name }}</div>
            <div style="font-size:0.85rem;color:var(--gray-500)">{{ auth.user?.email }}</div>
          </div>
        </div>
        <div style="display:grid;grid-template-columns:1fr 1fr;gap:1rem">
          <div>
            <p class="label">Role</p>
            <span class="badge" :style="{ background: roleColor[auth.role] + '20', color: roleColor[auth.role], border: '1px solid ' + roleColor[auth.role] + '40' }">{{ auth.role }}</span>
          </div>
          <div>
            <p class="label">University ID</p>
            <code style="font-size:0.85rem">{{ auth.user?.university_id }}</code>
          </div>
        </div>
      </div>

      <div class="card">
        <h3 style="margin-bottom:0.75rem">System Information</h3>
        <div style="font-size:0.85rem;color:var(--gray-600);line-height:2">
          <div style="display:flex;justify-content:space-between;border-bottom:1px solid var(--gray-100);padding:0.3rem 0"><span>Application</span><span style="font-weight:500">KIoT Help Desk</span></div>
          <div style="display:flex;justify-content:space-between;border-bottom:1px solid var(--gray-100);padding:0.3rem 0"><span>Version</span><span style="font-weight:500">1.0.0</span></div>
          <div style="display:flex;justify-content:space-between;padding:0.3rem 0"><span>Stack</span><span style="font-weight:500">Laravel 12 · Vue 3 · PostgreSQL 17</span></div>
        </div>
      </div>
    </div>
  </AdminLayout>
</template>
