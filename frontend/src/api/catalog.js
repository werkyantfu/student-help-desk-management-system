import http from './http.js';

export const catalogApi = {
  departments: () => http.get('/catalog/departments'),
  categories: (params) => http.get('/catalog/categories', { params }),
  technicians: (params) => http.get('/catalog/technicians', { params }),
};
