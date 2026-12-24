import { createRouter, createWebHistory } from 'vue-router';
import { setupGuards } from './guards.js';

const routes = [
  // ── Guest ─────────────────────────────────────────────────────────
  { path: '/login',           name: 'Login',          component: () => import('../views/auth/LoginView.vue'),          meta: { guest: true } },
  { path: '/register',        name: 'Register',       component: () => import('../views/auth/RegisterView.vue'),       meta: { guest: true } },
  { path: '/forgot-password', name: 'ForgotPassword', component: () => import('../views/auth/ForgotPasswordView.vue'), meta: { guest: true } },
  { path: '/reset-password',  name: 'ResetPassword',  component: () => import('../views/auth/ResetPasswordView.vue'),  meta: { guest: true } },

  // ── Root redirect (role-aware, resolved in guards) ─────────────────
  { path: '/', name: 'Root', redirect: '/login' },

  // ── Role dashboards ──────────────────────────────────────────────────
  { path: '/student/dashboard',     name: 'StudentDashboard',     component: () => import('../views/student/StudentDashboardView.vue'),        meta: { requiresAuth: true, roles: ['student'] } },
  { path: '/technician/dashboard',  name: 'TechnicianDashboard',  component: () => import('../views/technician/TechnicianDashboardView.vue'),   meta: { requiresAuth: true, roles: ['technician'] } },
  { path: '/supervisor/dashboard',  name: 'SupervisorDashboard',  component: () => import('../views/supervisor/SupervisorDashboardView.vue'),   meta: { requiresAuth: true, roles: ['supervisor'] } },
  { path: '/admin/dashboard',       name: 'AdminDashboard',      component: () => import('../views/admin/AdminDashboardView.vue'),            meta: { requiresAuth: true, roles: ['admin'] } },
  { path: '/supervisor/reports',    name: 'SupervisorReports',    component: () => import('../views/supervisor/ReportsView.vue'),              meta: { requiresAuth: true, roles: ['supervisor', 'admin'] } },

  // ── Student ───────────────────────────────────────────────────────
  { path: '/my-tickets',  name: 'MyTickets',    component: () => import('../views/student/MyTicketsView.vue'),    meta: { requiresAuth: true, roles: ['student'] } },
  { path: '/tickets/new', name: 'CreateTicket', component: () => import('../views/student/CreateTicketView.vue'), meta: { requiresAuth: true, roles: ['student'] } },
  { path: '/tickets/:code', name: 'TicketDetail', component: () => import('../views/student/TicketDetailView.vue'), meta: { requiresAuth: true } },

  // ── Technician ────────────────────────────────────────────────────
  { path: '/queue', name: 'TechnicianQueue', component: () => import('../views/staff/TechnicianQueueView.vue'), meta: { requiresAuth: true, roles: ['technician'] } },

  // ── Supervisor ────────────────────────────────────────────────────
  { path: '/board', name: 'SupervisorBoard', component: () => import('../views/supervisor/SupervisorBoardView.vue'), meta: { requiresAuth: true, roles: ['supervisor'] } },

  // ── Admin ─────────────────────────────────────────────────────────
  { path: '/admin/users',      name: 'AdminUsers', component: () => import('../views/admin/UsersView.vue'),     meta: { requiresAuth: true, roles: ['admin'] } },
  { path: '/admin/audit-logs', name: 'AuditLogs',  component: () => import('../views/admin/AuditLogsView.vue'), meta: { requiresAuth: true, roles: ['admin'] } },
  { path: '/admin/settings',   name: 'Settings',   component: () => import('../views/admin/SettingsView.vue'),  meta: { requiresAuth: true, roles: ['admin'] } },

  // ── Knowledge Base ────────────────────────────────────────────────
  { path: '/kb', name: 'KnowledgeBase', component: () => import('../views/kb/KnowledgeBaseView.vue'), meta: { requiresAuth: true } },

  // ── 404 ───────────────────────────────────────────────────────────
  { path: '/:pathMatch(.*)*', name: 'NotFound', component: () => import('../views/NotFoundView.vue') },
];

const router = createRouter({
  history: createWebHistory(),
  routes,
});

setupGuards(router);

export default router;
