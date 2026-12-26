import { createRouter, createWebHistory } from 'vue-router';
import { setupGuards } from './guards.js';

const routes = [
  // â”€â”€ Guest â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€
  { path: '/login',           name: 'Login',          component: () => import('../views/auth/LoginView.vue'),          meta: { guest: true } },
  { path: '/register',        name: 'Register',       component: () => import('../views/auth/RegisterView.vue'),       meta: { guest: true } },
  { path: '/forgot-password', name: 'ForgotPassword', component: () => import('../views/auth/ForgotPasswordView.vue'), meta: { guest: true } },
  { path: '/reset-password',  name: 'ResetPassword',  component: () => import('../views/auth/ResetPasswordView.vue'),  meta: { guest: true } },

  // â”€â”€ Public landing page (authenticated users redirect to dashboard in guards) â”€â”€
  { path: '/', name: 'Home', component: () => import('../views/LandingView.vue') },

  // â”€â”€ Role dashboards â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€
  { path: '/student/dashboard',                 name: 'StudentDashboard',                component: () => import('../views/student/StudentDashboardView.vue'),                                   meta: { requiresAuth: true, roles: ['student'] } },
  { path: '/technician/dashboard',              name: 'TechnicianDashboard',             component: () => import('../views/technician/TechnicianDashboardView.vue'),                             meta: { requiresAuth: true, roles: ['technician'] } },
  { path: '/facility-service-manager/dashboard', name: 'FacilityServiceManagerDashboard', component: () => import('../views/facility-service-manager/FacilityServiceManagerDashboardView.vue'), meta: { requiresAuth: true, roles: ['facility_service_manager'] } },
  { path: '/admin/dashboard',                   name: 'AdminDashboard',                  component: () => import('../views/admin/AdminDashboardView.vue'),                                       meta: { requiresAuth: true, roles: ['admin'] } },
  { path: '/facility-service-manager/reports',  name: 'FacilityServiceManagerReports',   component: () => import('../views/facility-service-manager/ReportsView.vue'),                             meta: { requiresAuth: true, roles: ['facility_service_manager', 'admin'] } },

  // â”€â”€ Student (canonical support-request routes) â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€
  { path: '/my-support-requests',    name: 'MySupportRequests',    component: () => import('../views/student/MySupportRequestsView.vue'),    meta: { requiresAuth: true, roles: ['student'] } },
  { path: '/support-requests/new',   name: 'CreateSupportRequest', component: () => import('../views/student/CreateSupportRequestView.vue'), meta: { requiresAuth: true, roles: ['student'] } },
  { path: '/support-requests/:code', name: 'SupportRequestDetail', component: () => import('../views/student/SupportRequestDetailView.vue'), meta: { requiresAuth: true } },

  // Legacy path redirects for backwards compatibility
  { path: '/my-tickets',    redirect: '/my-support-requests' },
  { path: '/tickets/new',   redirect: '/support-requests/new' },
  { path: '/tickets/:code', redirect: (to) => `/support-requests/${to.params.code}` },

  // â”€â”€ Technician â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€
  { path: '/queue', name: 'TechnicianQueue', component: () => import('../views/staff/TechnicianQueueView.vue'), meta: { requiresAuth: true, roles: ['technician'] } },

  // â”€â”€ Facility Service Manager â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€
  { path: '/board', name: 'FacilityServiceManagerBoard', component: () => import('../views/facility-service-manager/BoardView.vue'), meta: { requiresAuth: true, roles: ['facility_service_manager'] } },

  // â”€â”€ Admin â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€
  { path: '/admin/requests',   name: 'AdminRequests',   component: () => import('../views/admin/AllRequestsView.vue'), meta: { requiresAuth: true, roles: ['admin'] } },
  { path: '/admin/users',      name: 'AdminUsers',      component: () => import('../views/admin/UsersView.vue'),       meta: { requiresAuth: true, roles: ['admin'] } },
  { path: '/admin/categories', name: 'AdminCategories', component: () => import('../views/admin/CategoriesView.vue'),  meta: { requiresAuth: true, roles: ['admin'] } },
  { path: '/admin/audit-logs', name: 'AuditLogs',       component: () => import('../views/admin/AuditLogsView.vue'),   meta: { requiresAuth: true, roles: ['admin'] } },
  { path: '/admin/settings',   name: 'Settings',        component: () => import('../views/admin/SettingsView.vue'),    meta: { requiresAuth: true, roles: ['admin'] } },

  // â”€â”€ Shared authenticated â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€
  { path: '/kb',            name: 'KnowledgeBase', component: () => import('../views/kb/KnowledgeBaseView.vue'), meta: { requiresAuth: true } },
  { path: '/notifications', name: 'Notifications', component: () => import('../views/NotificationsView.vue'),    meta: { requiresAuth: true } },

  // â”€â”€ 404 â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€
  { path: '/:pathMatch(.*)*', name: 'NotFound', component: () => import('../views/NotFoundView.vue') },
];

const router = createRouter({
  history: createWebHistory(),
  routes,
});

setupGuards(router);

export default router;
