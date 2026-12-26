<script setup>
import { computed, onMounted, onUnmounted, ref, watch } from 'vue';
import { useRouter, useRoute } from 'vue-router';
import { useAuthStore } from '../stores/auth.js';
import { useNotificationsStore } from '../stores/notifications.js';
import { ROLE_LABELS } from '../utils/constants.js';
import { getInitials } from '../utils/supportRequestMetrics.js';
import NotificationBell from '../components/NotificationBell.vue';
import {
  LayoutGrid,
  FileText,
  FilePlus2,
  BookOpen,
  Bell,
  ClipboardList,
  Users,
  Tags,
  BarChart3,
  ScrollText,
  Settings,
  LogOut,
  Menu,
  Search,
  ChevronsLeft,
  ChevronsRight,
  Headset,
  GraduationCap,
  X,
} from 'lucide-vue-next';

const auth = useAuthStore();
const notifications = useNotificationsStore();
const router = useRouter();
const route = useRoute();

onMounted(() => {
  if (auth.isAuthenticated) {
    notifications.fetchUnreadCount().catch(() => {});
    notifications.startPolling(30000);
  }
});

onUnmounted(() => {
  notifications.stopPolling();
});

watch(
  () => route.fullPath,
  () => {
    if (auth.isAuthenticated) {
      notifications.fetchUnreadCount().catch(() => {});
    }
  },
);

const mobileOpen = ref(false);
const collapsed = ref(false);
const searchQuery = ref('');

const navLinks = computed(() => {
  const r = auth.role;
  if (r === 'student') {
    return [
      { to: '/student/dashboard', label: 'Dashboard', icon: LayoutGrid },
      { to: '/support-requests/new', label: 'New Support Request', icon: FilePlus2 },
      { to: '/my-support-requests', label: 'My Support Requests', icon: FileText },
      { to: '/kb', label: 'Knowledge Base', icon: BookOpen },
      { to: '/notifications', label: 'Notifications', icon: Bell },
    ];
  }
  if (r === 'technician') {
    return [
      { to: '/technician/dashboard', label: 'Dashboard', icon: LayoutGrid },
      { to: '/queue', label: 'Queue', icon: ClipboardList },
      { to: '/kb', label: 'Knowledge Base', icon: BookOpen },
      { to: '/notifications', label: 'Notifications', icon: Bell },
    ];
  }
  if (r === 'facility_service_manager') {
    return [
      { to: '/facility-service-manager/dashboard', label: 'Dashboard', icon: LayoutGrid },
      { to: '/board', label: 'Board', icon: FileText },
      { to: '/facility-service-manager/reports', label: 'Reports', icon: BarChart3 },
      { to: '/kb', label: 'Knowledge Base', icon: BookOpen },
      { to: '/notifications', label: 'Notifications', icon: Bell },
    ];
  }
  if (r === 'admin') {
    return [
      { to: '/admin/dashboard', label: 'Dashboard', icon: LayoutGrid },
      { to: '/admin/requests', label: 'Support Requests', icon: FileText },
      { to: '/admin/users', label: 'Users', icon: Users },
      { to: '/admin/categories', label: 'Categories', icon: Tags },
      { to: '/facility-service-manager/reports', label: 'Reports', icon: BarChart3 },
      { to: '/admin/audit-logs', label: 'Audit Logs', icon: ScrollText },
      { to: '/admin/settings', label: 'Settings', icon: Settings },
      { to: '/kb', label: 'Knowledge Base', icon: BookOpen },
      { to: '/notifications', label: 'Notifications', icon: Bell },
    ];
  }
  return [];
});

const roleLabel = computed(() => ROLE_LABELS[auth.role] ?? 'User');

const pageTitle = computed(() => {
  if (route.name === 'SupportRequestDetail' && route.params.code) {
    return `Support Request ${route.params.code}`;
  }
  const titles = {
    StudentDashboard: 'Dashboard',
    TechnicianDashboard: 'Dashboard',
    FacilityServiceManagerDashboard: 'Dashboard',
    AdminDashboard: 'Dashboard',
    MySupportRequests: 'My Support Requests',
    CreateSupportRequest: 'New Support Request',
    TechnicianQueue: 'Queue',
    FacilityServiceManagerBoard: 'Board',
    FacilityServiceManagerReports: 'Reports',
    AdminRequests: 'Support Requests',
    AdminUsers: 'Users',
    AdminCategories: 'Categories',
    AuditLogs: 'Audit Logs',
    Settings: 'Settings',
    KnowledgeBase: 'Knowledge Base',
    Notifications: 'Notifications',
  };
  return titles[route.name] ?? 'KIoT HelpDesk';
});

watch(
  pageTitle,
  (title) => {
    document.title = `${title} — Wollo University KIOT HelpDesk`;
  },
  { immediate: true },
);

const userInitials = computed(() => getInitials(auth.user?.full_name, 'U'));

function isActive(path) {
  return route.path === path || (path !== '/' && route.path.startsWith(`${path}/`));
}

function submitSearch() {
  const q = searchQuery.value.trim();
  if (!q) return;
  if (/^KIOT-/i.test(q)) {
    router.push({ name: 'SupportRequestDetail', params: { code: q.toUpperCase() } });
    return;
  }
  if (auth.role === 'student') {
    router.push({ path: '/my-support-requests', query: { q } });
  } else if (auth.role === 'technician') {
    router.push({ path: '/queue', query: { q } });
  } else if (auth.role === 'admin') {
    router.push({ path: '/admin/requests', query: { q } });
  } else {
    router.push({ path: '/kb', query: { q } });
  }
}

async function logout() {
  await auth.logout();
  router.push('/login');
}
</script>

<template>
  <div class="app-shell">
    <!-- Primary Navy Fixed Left Sidebar (#14243A) -->
    <aside class="sidebar" :class="{ open: mobileOpen, collapsed }">
      <div class="sidebar-brand">
        <router-link to="/" class="brand-link" @click="mobileOpen = false">
          <span class="brand-mark"><GraduationCap :size="18" /></span>
          <span v-if="!collapsed" class="brand-text-wrap">
            <span class="brand-text">Wollo University</span>
            <span class="brand-sub">KIOT Campus Support</span>
          </span>
        </router-link>

        <button
          type="button"
          class="collapse-btn desktop-only"
          :title="collapsed ? 'Expand sidebar' : 'Collapse sidebar'"
          @click="collapsed = !collapsed"
        >
          <ChevronsRight v-if="collapsed" :size="17" />
          <ChevronsLeft v-else :size="17" />
        </button>

        <button
          type="button"
          class="collapse-btn mobile-only"
          aria-label="Close menu"
          @click="mobileOpen = false"
        >
          <X :size="18" />
        </button>
      </div>

      <div v-if="!collapsed" class="sidebar-section-label">Navigation</div>

      <nav class="sidebar-nav">
        <router-link
          v-for="item in navLinks"
          :key="item.to"
          :to="item.to"
          class="nav-item"
          :class="{ 'nav-item-active': isActive(item.to) }"
          :title="collapsed ? item.label : undefined"
          @click="mobileOpen = false"
        >
          <component :is="item.icon" :size="18" class="nav-icon-svg" />
          <span v-if="!collapsed" class="nav-label">{{ item.label }}</span>
          <span
            v-if="item.to === '/notifications' && notifications.unreadCount > 0"
            class="nav-badge"
            :class="{ 'nav-badge--collapsed': collapsed }"
          >
            {{ notifications.unreadCount > 99 ? '99+' : notifications.unreadCount }}
          </span>
        </router-link>
      </nav>

      <div class="sidebar-footer">
        <button
          type="button"
          class="nav-item logout-action"
          :title="collapsed ? 'Logout' : undefined"
          @click="logout"
        >
          <LogOut :size="18" class="nav-icon-svg" />
          <span v-if="!collapsed" class="nav-label">Logout</span>
        </button>
      </div>
    </aside>

    <!-- Mobile overlay -->
    <div v-if="mobileOpen" class="mobile-overlay" @click="mobileOpen = false" />

    <!-- Main area -->
    <div class="main-area">
      <header class="topbar">
        <div class="topbar-left">
          <button
            type="button"
            class="mobile-menu-btn"
            aria-label="Open menu"
            @click="mobileOpen = !mobileOpen"
          >
            <Menu :size="20" />
          </button>

          <form class="search-box" @submit.prevent="submitSearch">
            <Search :size="16" class="search-icon" />
            <input
              v-model="searchQuery"
              type="search"
              class="search-input"
              placeholder="Search support requests, articles, or KIOT-2026-…"
            />
          </form>
        </div>

        <div class="topbar-actions">
          <NotificationBell />

          <div class="topbar-user">
            <div class="avatar">{{ userInitials }}</div>
            <div class="topbar-user-meta">
              <div class="topbar-user-name">{{ auth.user?.full_name ?? 'Guest User' }}</div>
              <div class="topbar-user-role">{{ roleLabel }}</div>
            </div>
          </div>
        </div>
      </header>

      <main class="page-content">
        <slot />
      </main>
    </div>
  </div>
</template>

<style scoped>
.app-shell {
  display: flex;
  min-height: 100vh;
  background: var(--canvas);
}

/* ── Primary Navy Sidebar (#14243A) ── */
.sidebar {
  width: 248px;
  background: var(--navy);
  border-right: 1px solid rgba(255, 255, 255, 0.06);
  display: flex;
  flex-direction: column;
  flex-shrink: 0;
  position: sticky;
  top: 0;
  height: 100vh;
  overflow-y: auto;
  transition: width 0.2s ease, left 0.25s ease;
  z-index: 20;
}

.sidebar.collapsed {
  width: 74px;
}

.sidebar-brand {
  height: 64px;
  display: flex;
  align-items: center;
  justify-content: space-between;
  padding: 0 1rem 0 1.15rem;
  border-bottom: 1px solid rgba(255, 255, 255, 0.08);
  flex-shrink: 0;
  gap: 0.5rem;
}

.sidebar.collapsed .sidebar-brand {
  padding: 0 0.65rem;
  justify-content: center;
}

.brand-link {
  display: inline-flex;
  align-items: center;
  gap: 0.65rem;
  text-decoration: none;
  min-width: 0;
}
.brand-link:hover { text-decoration: none; }

.brand-mark {
  width: 34px;
  height: 34px;
  border-radius: 9px;
  background: var(--amber);
  color: var(--navy);
  display: inline-flex;
  align-items: center;
  justify-content: center;
  flex-shrink: 0;
  box-shadow: 0 3px 10px rgba(245, 184, 0, 0.3);
}

.brand-text-wrap {
  display: flex;
  flex-direction: column;
  line-height: 1.15;
  min-width: 0;
}

.brand-text {
  font-size: 0.98rem;
  font-weight: 700;
  letter-spacing: -0.02em;
  color: #ffffff;
  white-space: nowrap;
}

.brand-sub {
  font-size: 0.66rem;
  color: rgba(255, 255, 255, 0.55);
  font-weight: 500;
  letter-spacing: 0.02em;
}

.collapse-btn {
  background: rgba(255, 255, 255, 0.06);
  border: none;
  color: rgba(255, 255, 255, 0.72);
  cursor: pointer;
  padding: 0.3rem;
  border-radius: 6px;
  display: inline-flex;
  align-items: center;
  justify-content: center;
  transition: background 0.15s, color 0.15s;
  flex-shrink: 0;
}
.collapse-btn:hover {
  background: rgba(255, 255, 255, 0.14);
  color: #ffffff;
}

.sidebar-section-label {
  padding: 1.05rem 1.25rem 0.35rem;
  font-size: 0.66rem;
  font-weight: 700;
  text-transform: uppercase;
  letter-spacing: 0.08em;
  color: rgba(255, 255, 255, 0.42);
}

.sidebar-nav {
  flex: 1;
  padding: 0.35rem 0.75rem 1rem;
  display: flex;
  flex-direction: column;
  gap: 0.22rem;
}

.nav-item {
  display: flex;
  align-items: center;
  gap: 0.72rem;
  padding: 0.66rem 0.85rem;
  border-radius: 8px;
  color: rgba(255, 255, 255, 0.78);
  font-size: 0.85rem;
  font-weight: 500;
  text-decoration: none;
  transition: background 0.15s, color 0.15s;
  border: none;
  background: transparent;
  cursor: pointer;
  width: 100%;
  text-align: left;
  position: relative;
}

.sidebar.collapsed .nav-item {
  padding: 0.68rem 0;
  justify-content: center;
}

.nav-item:hover {
  background: var(--navy-hover);
  color: #ffffff;
  text-decoration: none;
}

.nav-item-active {
  background: var(--amber) !important;
  color: var(--navy) !important;
  font-weight: 700;
  box-shadow: 0 3px 10px rgba(245, 184, 0, 0.28);
}

.nav-item-active .nav-icon-svg {
  color: var(--navy);
}

.nav-icon-svg {
  flex-shrink: 0;
  color: rgba(255, 255, 255, 0.62);
  transition: color 0.15s;
}

.nav-item:hover .nav-icon-svg {
  color: #ffffff;
}

.nav-label {
  white-space: nowrap;
  overflow: hidden;
  text-overflow: ellipsis;
}

.nav-badge {
  margin-left: auto;
  min-width: 20px;
  height: 20px;
  padding: 0 6px;
  border-radius: 9999px;
  background: var(--danger);
  color: #ffffff;
  font-size: 0.7rem;
  font-weight: 700;
  display: inline-flex;
  align-items: center;
  justify-content: center;
  line-height: 1;
}

.nav-badge--collapsed {
  position: absolute;
  top: 4px;
  right: 8px;
  min-width: 16px;
  height: 16px;
  padding: 0 4px;
  font-size: 0.62rem;
  margin-left: 0;
}

.sidebar-footer {
  padding: 0.75rem 0.75rem 1rem;
  border-top: 1px solid rgba(255, 255, 255, 0.08);
  display: flex;
  flex-direction: column;
  gap: 0.15rem;
}

.logout-action:hover {
  color: #fca5a5;
  background: rgba(220, 38, 38, 0.16);
}
.logout-action:hover .nav-icon-svg {
  color: #fca5a5;
}

/* ── Main Area & Topbar ── */
.main-area {
  flex: 1;
  display: flex;
  flex-direction: column;
  min-width: 0;
}

.topbar {
  height: 64px;
  background: var(--surface);
  border-bottom: 1px solid var(--border);
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 1rem;
  padding: 0 1.75rem;
  position: sticky;
  top: 0;
  z-index: 10;
}

.topbar-left {
  display: flex;
  align-items: center;
  gap: 0.85rem;
  flex: 1;
  min-width: 0;
}

.search-box {
  position: relative;
  display: flex;
  align-items: center;
  width: 100%;
  max-width: 400px;
}

.search-icon {
  position: absolute;
  left: 0.9rem;
  color: var(--gray-400);
  pointer-events: none;
}

.search-input {
  width: 100%;
  height: 38px;
  padding: 0 1rem 0 2.4rem;
  background: var(--canvas);
  border: 1px solid var(--border);
  border-radius: 10px;
  font-size: 0.84rem;
  color: var(--gray-800);
  outline: none;
  transition: border-color 0.15s, background 0.15s, box-shadow 0.15s;
}

.search-input::placeholder { color: var(--gray-400); }

.search-input:focus {
  background: var(--white);
  border-color: var(--primary);
  box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.12);
}

.topbar-actions {
  display: flex;
  align-items: center;
  gap: 1rem;
  flex-shrink: 0;
}

.topbar-user {
  display: flex;
  align-items: center;
  gap: 0.65rem;
  padding-left: 0.85rem;
  border-left: 1px solid var(--border);
}

.topbar-user-meta {
  display: flex;
  flex-direction: column;
  line-height: 1.25;
}

.topbar-user-name {
  font-size: 0.83rem;
  font-weight: 600;
  color: var(--navy);
  white-space: nowrap;
}

.topbar-user-role {
  font-size: 0.7rem;
  color: var(--gray-500);
  font-weight: 500;
}

.page-content {
  flex: 1;
  padding: 1.5rem 1.75rem 2.25rem;
  max-width: 1440px;
  width: 100%;
  margin: 0 auto;
}

.mobile-menu-btn {
  display: none;
  background: var(--white);
  border: 1px solid var(--border);
  border-radius: 8px;
  padding: 0.4rem;
  cursor: pointer;
  color: var(--gray-700);
  align-items: center;
  justify-content: center;
}

.mobile-only { display: none; }
.desktop-only { display: inline-flex; }

@media (max-width: 900px) {
  .topbar-user-meta { display: none; }
  .topbar-user { padding-left: 0; border-left: none; }
}

@media (max-width: 768px) {
  .sidebar {
    position: fixed;
    left: -264px;
    top: 0;
    height: 100vh;
    z-index: 100;
    width: 248px !important;
    box-shadow: var(--shadow-lg);
  }
  .sidebar.open { left: 0; }
  .mobile-overlay {
    position: fixed;
    inset: 0;
    background: rgba(20, 36, 58, 0.5);
    backdrop-filter: blur(2px);
    z-index: 99;
  }
  .mobile-menu-btn { display: inline-flex; }
  .mobile-only { display: inline-flex; }
  .desktop-only { display: none; }
  .topbar { padding: 0 1rem; }
  .page-content { padding: 1.15rem 1rem 1.75rem; }
  .search-box { max-width: none; }
}
</style>
