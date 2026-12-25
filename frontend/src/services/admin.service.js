import http from './http.js';

export const adminApi = {
  // Users
  listUsers: (params) => http.get('/admin/users', { params }),
  createUser: (data) => http.post('/admin/users', data),
  getUser: (id) => http.get(`/admin/users/${id}`),
  updateUser: (id, data) => http.patch(`/admin/users/${id}`, data),
  deleteUser: (id) => http.delete(`/admin/users/${id}`),

  // Departments
  listDepartments: () => http.get('/admin/departments'),
  createDepartment: (data) => http.post('/admin/departments', data),
  getDepartment: (id) => http.get(`/admin/departments/${id}`),
  updateDepartment: (id, data) => http.patch(`/admin/departments/${id}`, data),
  deleteDepartment: (id) => http.delete(`/admin/departments/${id}`),

  // Categories
  listCategories: () => http.get('/admin/categories'),
  createCategory: (data) => http.post('/admin/categories', data),
  getCategory: (id) => http.get(`/admin/categories/${id}`),
  updateCategory: (id, data) => http.patch(`/admin/categories/${id}`, data),
  deleteCategory: (id) => http.delete(`/admin/categories/${id}`),

  // Reports
  reportSummary: (params) => http.get('/reports/summary', { params }),
  reportOverdue: (params) => http.get('/reports/overdue', { params }),

  // Audit logs
  auditLogs: (params) => http.get('/admin/audit-logs', { params }),
  auditLogsForSupportRequest: (supportRequestId) => http.get(`/admin/audit-logs/support-request/${supportRequestId}`),
};
