import { useAuthStore } from '../stores/auth.js';

function roleDashboard(role) {
  const map = {
    student:    '/my-tickets',
    technician: '/queue',
    supervisor: '/board',
    admin:      '/admin/users',
  };
  return map[role] ?? '/my-tickets';
}

export function setupGuards(router) {
  router.beforeEach((to) => {
    const auth = useAuthStore();

    if (to.meta.requiresAuth && !auth.isAuthenticated) {
      return { path: '/login', query: { redirect: to.fullPath } };
    }

    if (to.meta.guest && auth.isAuthenticated) {
      return roleDashboard(auth.role);
    }

    if (to.meta.roles && auth.role && !to.meta.roles.includes(auth.role)) {
      return roleDashboard(auth.role);
    }
  });
}
