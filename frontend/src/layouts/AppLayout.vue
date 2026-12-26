<script setup>
import { computed, ref } from 'vue';
import { useRouter, useRoute } from 'vue-router';
import { useAuthStore } from '../stores/auth.js';
import NotificationBell from '../components/NotificationBell.vue';
import {
  LayoutDashboard, Ticket, TicketPlus, BookOpen, ClipboardList,
  Users, ScrollText, Settings, LogOut, Menu,
} from 'lucide-vue-next';

const auth   = useAuthStore();
const router = useRouter();
const route  = useRoute();
const profileOpen = ref(false);
const ROLE_LABELS = { student: 'Student', technician: 'Technician', facility_service_manager: 'Supervisor', admin: 'Admin' };
const roleLabel = computed(() => ROLE_LABELS[auth.role] ?? '');
const pageTitle = computed(() => route.name === 'TicketDetail'
  ? `Ticket ${route.params.code}`
  : navLinks.value.find((l) => l.to === route.path)?.label ?? 'KIoT Help Desk');
const mobileOpen = ref(false);

const navLinks = computed(() => {
  const r = auth.role;
  if (r === 'student')    return [
    { to: '/student/dashboard', label: 'Dashboard',     icon: LayoutDashboard },
    { to: '/my-tickets',      label: 'My Tickets',     icon: Ticket },
    { to: '/tickets/new',      label: 'New Ticket',    icon: TicketPlus },
    { to: '/kb',               label: 'Knowledge Base', icon: BookOpen },
  ];
  if (r === 'technician') return [
    { to: '/technician/dashboard', label: 'Dashboard',     icon: LayoutDashboard },
    { to: '/queue',               label: 'My Queue',       icon: ClipboardList },
    { to: '/kb',                  label: 'Knowledge Base',  icon: BookOpen },
  ];
  if (r === 'facility_service_manager') return [
    { to: '/facility-service-manager/dashboard', label: 'Dashboard',     icon: LayoutDashboard },
    { to: '/board',                label: 'Open Board',    icon: Ticket },
    { to: '/facility-service-manager/reports',   label: 'Reports',       icon: ScrollText },
    { to: '/kb',                   label: 'Knowledge Base', icon: BookOpen },
  ];
  if (r === 'admin') return [
    { to: '/admin/dashboard', label: 'Dashboard',     icon: LayoutDashboard },
    { to: '/admin/users',    label: 'Users',         icon: Users },
    { to: '/admin/audit-logs', label: 'Audit Logs',  icon: ScrollText },
    { to: '/admin/settings',   label: 'Settings',    icon: Settings },
    { to: '/kb',               label: 'Knowledge Base', icon: BookOpen },
  ];
  return [];
});

async function logout() {
  await auth.logout();
  router.push('/login');
}
</script>

<template>
  <div class="app-shell">
    <!-- Sidebar -->
    <aside class="sidebar" :class="{ open: mobileOpen }">
      <div class="sidebar-brand">
        <div class="sidebar-logo">K</div>
        <div>
          <div class="sidebar-name">KIoT Help Desk</div>
          <div class="sidebar-role">{{ roleLabel }}</div>
        </div>
      </div>

      <nav class="sidebar-nav">
        <router-link
          v-for="link in navLinks"
          :key="link.to"
          :to="link.to"
          class="nav-item"
          active-class="nav-item-active"
          @click="mobileOpen = false"
        >
          <component :is="link.icon" :size="16" class="nav-icon-svg" />
          <span>{{ link.label }}</span>
        </router-link>
      </nav>

      <div class="sidebar-user">
        <div class="user-avatar">{{ auth.user?.full_name?.charAt(0) ?? '?' }}</div>
        <div class="user-info">
          <div class="user-name">{{ auth.user?.full_name }}</div>
          <div class="user-email">{{ auth.user?.email }}</div>
        </div>
        <button @click="logout" class="logout-btn" title="Logout"><LogOut :size="18" /></button>
      </div>
    </aside>

    <!-- Mobile overlay -->
    <div v-if="mobileOpen" class="mobile-overlay" @click="mobileOpen = false" />

    <!-- Main area -->
    <div class="main-area">
      <!-- Top bar -->
      <header class="topbar">
        <button class="mobile-menu-btn" @click="mobileOpen = !mobileOpen"><Menu :size="22" /></button>
        <div class="topbar-title">{{ pageTitle }}</div>
        <div class="topbar-actions">
          <NotificationBell />
          <div class="profile">
            <button class="user-avatar" aria-label="Profile menu" :aria-expanded="profileOpen" @click="profileOpen = !profileOpen">
              {{ auth.user?.full_name?.charAt(0) ?? '?' }}
            </button>
            <div v-if="profileOpen" class="card profile-menu">
              <strong>{{ auth.user?.full_name }}</strong>
              <span class="text-xs">{{ auth.user?.email }} · {{ roleLabel }}</span>
              <button class="btn btn-secondary" @click="logout">Log out</button>
            </div>
          </div>
        </div>
      </header>

      <!-- Page content -->
      <main class="page-content">
        <slot />
      </main>
    </div>
  </div>
</template>

<style scoped>
.app-shell   { display: flex; min-height: 100vh; background: var(--gray-50); }

/* Sidebar */
.sidebar {
  width: 240px;
  background: var(--navy);
  display: flex;
  flex-direction: column;
  flex-shrink: 0;
  position: sticky;
  top: 0;
  height: 100vh;
  overflow-y: auto;
}

.sidebar-brand {
  display: flex;
  align-items: center;
  gap: 0.75rem;
  padding: 1.25rem 1rem;
  border-bottom: 1px solid rgba(255,255,255,0.08);
}
.sidebar-logo {
  width: 40px; height: 40px;
  background: var(--primary);
  border-radius: 10px;
  display: flex; align-items: center; justify-content: center;
  font-size: 1.1rem; font-weight: 900; color: #fff;
  flex-shrink: 0;
}
.sidebar-name { font-size: 0.9rem; font-weight: 700; color: #fff; }
.sidebar-role { color: var(--primary-light); font-size: 0.7rem; font-weight: 600; text-transform: capitalize; letter-spacing: 0.05em; }

.sidebar-nav { flex: 1; padding: 1rem 0.75rem; display: flex; flex-direction: column; gap: 0.2rem; }

.nav-item {
  display: flex;
  align-items: center;
  gap: 0.65rem;
  padding: 0.65rem 0.85rem;
  border-radius: 8px;
  color: rgba(255,255,255,0.6);
  font-size: 0.875rem;
  font-weight: 500;
  text-decoration: none;
  transition: background 0.15s, color 0.15s;
}
.nav-item:hover { background: rgba(255,255,255,0.08); color: #fff; text-decoration: none; }
.nav-item-active { background: var(--primary) !important; color: #fff !important; font-weight: 600; }
.nav-item-active .nav-icon-svg { color: #fff; }
.nav-icon-svg { width: 16px; height: 16px; color: rgba(255,255,255,0.65); flex-shrink: 0; }

.sidebar-user {
  display: flex;
  align-items: center;
  gap: 0.6rem;
  padding: 1rem;
  border-top: 1px solid rgba(255,255,255,0.08);
}
.user-avatar {
  width: 34px; height: 34px;
  background: var(--primary);
  border-radius: 50%;
  display: flex; align-items: center; justify-content: center;
  font-size: 0.875rem; font-weight: 700; color: #fff;
  flex-shrink: 0;
}
.user-info   { flex: 1; min-width: 0; }
.user-name   { font-size: 0.8rem; font-weight: 600; color: #fff; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
.user-email  { font-size: 0.65rem; color: rgba(255,255,255,0.4); white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
.logout-btn  { background: none; border: none; color: rgba(255,255,255,0.4); cursor: pointer; font-size: 1.1rem; padding: 0.25rem; border-radius: 6px; transition: color 0.15s; flex-shrink: 0; }
.logout-btn:hover { color: var(--danger); }
.logout-btn svg { display:block; }

/* Main */
.main-area   { flex: 1; display: flex; flex-direction: column; min-width: 0; }
.topbar {
  height: 56px;
  background: var(--white);
  border-bottom: 1px solid var(--gray-200);
  display: flex;
  align-items: center;
  justify-content: space-between;
  padding: 0 1.5rem;
  position: sticky;
  top: 0;
  z-index: 10;
}
.topbar-title   { font-size: 0.95rem; font-weight: 700; color: var(--gray-800); }
.topbar-actions { display: flex; align-items: center; gap: 0.75rem; }
.mobile-menu-btn { display: none; background: none; border: none; font-size: 1.3rem; cursor: pointer; color: var(--gray-700); }
.page-content    { flex: 1; width: 100%; max-width: 1280px; margin: 0 auto; padding: 1.75rem 2rem; }
.profile      { position: relative; }
.profile .user-avatar { border: none; cursor: pointer; }
.profile-menu { position: absolute; right: 0; top: 44px; width: 250px; display: flex; flex-direction: column; gap: 0.5rem; overflow-wrap: anywhere; }

/* Mobile */
@media (max-width: 768px) {
  .sidebar {
    position: fixed;
    left: -260px;
    top: 0;
    height: 100vh;
    z-index: 100;
    transition: left 0.25s ease;
    width: 240px;
  }
  .sidebar.open { left: 0; }
  .mobile-overlay {
    position: fixed;
    inset: 0;
    background: rgba(0,0,0,0.4);
    z-index: 99;
  }
  .mobile-menu-btn { display: block; }
  .page-content { padding: 1.25rem 1rem; }
}
</style>