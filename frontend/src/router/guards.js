import { useAuthStore } from '../stores/auth.js';
import { ROLE_DASHBOARDS } from '../utils/constants.js';

function roleDashboard(role) {
  return ROLE_DASHBOARDS[role] ?? '/my-tickets';
}

export function setupGuards(router) {
  router.beforeEach((to) => {
    const auth = useAuthStore();

    // '/' is a placeholder redirect; send each role to its own dashboard.
    if (to.path === '/') {
      return auth.isAuthenticated
        ? roleDashboard(auth.role)
        : { path: '/login' };
    }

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
