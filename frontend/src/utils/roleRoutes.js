// src/utils/roleRoutes.js
export const ROLE_DASHBOARD = {
  student: '/student/dashboard',
  technician: '/technician/dashboard',
  facility_service_manager: '/manager/dashboard',
  admin: '/admin/dashboard',
};

export function dashboardForRole(role) {
  return ROLE_DASHBOARD[role] ?? '/student/dashboard';
}